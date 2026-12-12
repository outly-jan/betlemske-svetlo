<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function bs_muze(): bool {
	return is_user_logged_in() && current_user_can( BS_CAPABILITY );
}

/**
 * Stránka s rozpisem se nesmí cachovat (WP Super Cache). Shortcode se
 * vykresluje až po odeslání hlaviček, proto se nocache_headers() volá už
 * na template_redirect, když obsah stránky (i Elementor data) shortcode obsahuje.
 */
function bs_vypnout_cache_pro_stranku(): void {
	if ( ! is_singular() ) return;
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) return;

	$obsah = $post->post_content . ' ' . (string) get_post_meta( $post->ID, '_elementor_data', true );
	if ( false === strpos( $obsah, '[betlemske_svetlo' ) ) return;

	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
}

function bs_shortcode( $atts ): string {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	if ( ! headers_sent() ) nocache_headers();

	wp_enqueue_style( 'betlemske-svetlo', BS_URL . 'assets/css/betlemske-svetlo.css', [], BS_VERZE );

	if ( ! is_user_logged_in() ) {
		$prihlasit = add_query_arg( 'redirect_to', rawurlencode( get_permalink() ?: home_url( '/' ) ), home_url( '/prihlasit/' ) );
		return '<div class="bs-hlaska">' . sprintf(
			/* translators: %s: odkaz na přihlášení */
			esc_html__( 'Rozpis rozdávání Betlémského světla je jen pro vedoucí. %s', 'betlemske-svetlo' ),
			'<a href="' . esc_url( $prihlasit ) . '">' . esc_html__( 'Přihlásit se', 'betlemske-svetlo' ) . '</a>'
		) . '</div>';
	}
	if ( ! bs_muze() ) {
		return '<div class="bs-hlaska">' . esc_html__( 'Rozpis rozdávání Betlémského světla je jen pro vedoucí — váš účet k němu nemá oprávnění.', 'betlemske-svetlo' ) . '</div>';
	}

	wp_enqueue_script( 'betlemske-svetlo', BS_URL . 'assets/js/betlemske-svetlo.js', [], BS_VERZE, true );
	wp_add_inline_script( 'betlemske-svetlo', 'window.bsData = ' . wp_json_encode( [
		'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
		'nonce'    => wp_create_nonce( 'bs_ajax' ),
		'aktualni' => bs_aktualni_rocnik(),
		'rocniky'  => bs_rocniky_seznam(),
		'stav'     => bs_stav( bs_aktualni_rocnik() ),
	] ) . ';', 'before' );

	return '<div class="bs-app" id="bs-app" data-bs-app><noscript>' .
		esc_html__( 'Rozpis potřebuje zapnutý JavaScript.', 'betlemske-svetlo' ) .
		'</noscript><p class="bs-nacitani">' . esc_html__( 'Načítám rozpis…', 'betlemske-svetlo' ) . '</p></div>';
}

/** Kompletní stav jednoho ročníku pro JS (malý objem dat — po každé změně se posílá celý). */
function bs_stav( int $rok ): array {
	$nastaveni = bs_rocnik_nastaveni( $rok );
	$autori    = [];
	$zapisy    = [];

	foreach ( bs_db_zapisy( $rok ) as $z ) {
		$uid = (int) $z->created_by;
		if ( ! isset( $autori[ $uid ] ) ) {
			$u = $uid ? get_userdata( $uid ) : false;
			$autori[ $uid ] = $u ? $u->display_name : __( 'neznámý uživatel', 'betlemske-svetlo' );
		}
		$zapisy[] = [
			'id'        => (int) $z->id,
			'slot'      => $z->slot,
			'oddil'     => $z->oddil,
			'prezdivka' => $z->prezdivka,
			'poznamka'  => $z->poznamka,
			'nejiste'   => (bool) $z->nejiste,
			'autor'     => $autori[ $uid ],
			'vytvoreno' => mysql2date( 'j. n. Y H:i', $z->created_at ),
		];
	}

	$sloty = array_map( fn( $s ) => [ 'klic' => $s['klic'], 'nazev' => bs_slot_nazev( $s ) ], $nastaveni['sloty'] );
	$sloupce = array_map( fn( $s ) => [
		'klic'    => $s['klic'],
		'nazev'   => $s['nazev'],
		'vedouci' => ! empty( $s['vedouci'] ),
	], $nastaveni['sloupce'] );

	return [
		'rocnik'    => $rok,
		'jenCteni'  => $rok !== bs_aktualni_rocnik(),
		'datum'     => bs_datum_cesky( $nastaveni['datum'] ),
		'misto'     => $nastaveni['misto'],
		'poznamka'  => $nastaveni['poznamka'],
		'prah'      => (int) $nastaveni['prah'],
		'sloty'     => array_values( $sloty ),
		'sloupce'   => array_values( $sloupce ),
		'zapisy'    => $zapisy,
		'exportUrl' => bs_export_url( $rok ),
	];
}
