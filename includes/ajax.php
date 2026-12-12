<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── AJAX (jen přihlášení: wp_ajax_*, bez nopriv) ─────────────────────
// Každá akce ověří nonce i oprávnění na serveru a vrací celý stav ročníku,
// aby se v prohlížeči hned přepočítaly součty (a ukázaly i změny ostatních).

function bs_ajax_kontrola(): void {
	if ( ! check_ajax_referer( 'bs_ajax', 'nonce', false ) ) {
		wp_send_json_error( [ 'zprava' => __( 'Platnost stránky vypršela, načtěte ji prosím znovu.', 'betlemske-svetlo' ) ], 403 );
	}
	if ( ! bs_muze() ) {
		wp_send_json_error( [ 'zprava' => __( 'Nemáte oprávnění k rozpisu.', 'betlemske-svetlo' ) ], 403 );
	}
}

/** Zápis je dovolen jen do aktuálního ročníku; vrací ho. */
function bs_ajax_zapisovatelny_zapis(): object {
	$id    = absint( $_POST['id'] ?? 0 );
	$zapis = $id ? bs_db_zapis( $id ) : null;
	if ( ! $zapis ) {
		wp_send_json_error( [
			'zprava' => __( 'Zápis už neexistuje (možná ho mezitím smazal někdo jiný).', 'betlemske-svetlo' ),
			'stav'   => bs_stav( bs_aktualni_rocnik() ),
		], 404 );
	}
	if ( (int) $zapis->rocnik !== bs_aktualni_rocnik() ) {
		wp_send_json_error( [ 'zprava' => __( 'Starší ročníky jsou jen pro čtení.', 'betlemske-svetlo' ) ], 403 );
	}
	return $zapis;
}

/**
 * Rozdělí vstup „Jarda, Péťa (do 11:30)“ na jména; text v závorce na konci
 * je poznámka. Čárky uvnitř závorky jméno nedělí.
 *
 * @return array<int, array{prezdivka: string, poznamka: string}>
 */
function bs_rozdelit_jmena( string $text ): array {
	$casti  = [];
	$aktual = '';
	$hloubka = 0;
	foreach ( preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $znak ) {
		if ( '(' === $znak ) $hloubka++;
		if ( ')' === $znak && $hloubka > 0 ) $hloubka--;
		if ( ( ',' === $znak || ';' === $znak ) && 0 === $hloubka ) {
			$casti[] = $aktual;
			$aktual  = '';
			continue;
		}
		$aktual .= $znak;
	}
	$casti[] = $aktual;

	$vysledek = [];
	foreach ( $casti as $cast ) {
		$polozka = bs_rozdelit_jmeno( $cast );
		if ( $polozka ) $vysledek[] = $polozka;
	}
	return $vysledek;
}

function bs_rozdelit_jmeno( string $cast ): ?array {
	$cast     = trim( sanitize_text_field( $cast ) );
	$poznamka = '';
	if ( preg_match( '/^(.*?)\s*\(([^()]*)\)$/u', $cast, $m ) ) {
		$cast     = trim( $m[1] );
		$poznamka = trim( $m[2] );
	}
	$cast = mb_substr( $cast, 0, 60 );
	if ( '' === $cast ) return null;
	return [ 'prezdivka' => $cast, 'poznamka' => mb_substr( $poznamka, 0, 200 ) ];
}

function bs_ajax_stav(): void {
	bs_ajax_kontrola();
	$rok = absint( $_POST['rocnik'] ?? 0 ) ?: bs_aktualni_rocnik();
	wp_send_json_success( [ 'stav' => bs_stav( $rok ) ] );
}

function bs_ajax_pridat(): void {
	bs_ajax_kontrola();

	$rok       = bs_aktualni_rocnik();
	$nastaveni = bs_rocnik_nastaveni( $rok );
	$slot      = sanitize_key( wp_unslash( $_POST['slot'] ?? '' ) );
	$oddil     = sanitize_key( wp_unslash( $_POST['oddil'] ?? '' ) );

	if ( ! in_array( $slot, array_column( $nastaveni['sloty'], 'klic' ), true )
		|| ! in_array( $oddil, array_column( $nastaveni['sloupce'], 'klic' ), true ) ) {
		wp_send_json_error( [
			'zprava' => __( 'Tahle hodina nebo sloupec už v rozpisu není — načítám aktuální stav.', 'betlemske-svetlo' ),
			'stav'   => bs_stav( $rok ),
		], 400 );
	}

	$jmena = bs_rozdelit_jmena( (string) wp_unslash( $_POST['text'] ?? '' ) );
	if ( ! $jmena ) {
		wp_send_json_error( [ 'zprava' => __( 'Napište aspoň jednu přezdívku.', 'betlemske-svetlo' ) ], 400 );
	}
	// Pojistka proti omylem vloženému dlouhému textu (nejde o limit počtu na hodinu).
	if ( count( $jmena ) > 30 ) {
		wp_send_json_error( [ 'zprava' => __( 'Najednou jde vložit nejvýš 30 jmen.', 'betlemske-svetlo' ) ], 400 );
	}

	foreach ( $jmena as $j ) {
		if ( ! bs_db_vlozit( $rok, $slot, $oddil, $j['prezdivka'], $j['poznamka'] ) ) {
			wp_send_json_error( [ 'zprava' => __( 'Uložení se nepovedlo.', 'betlemske-svetlo' ), 'stav' => bs_stav( $rok ) ], 500 );
		}
	}
	wp_send_json_success( [ 'stav' => bs_stav( $rok ) ] );
}

function bs_ajax_upravit(): void {
	bs_ajax_kontrola();
	$zapis = bs_ajax_zapisovatelny_zapis();
	$data  = [];

	if ( isset( $_POST['nejiste'] ) ) {
		$data['nejiste'] = '1' === $_POST['nejiste'] ? 1 : 0;
	}
	if ( isset( $_POST['text'] ) ) {
		$jmeno = bs_rozdelit_jmeno( (string) wp_unslash( $_POST['text'] ) );
		if ( ! $jmeno ) {
			wp_send_json_error( [ 'zprava' => __( 'Přezdívka nesmí být prázdná.', 'betlemske-svetlo' ) ], 400 );
		}
		$data['prezdivka'] = $jmeno['prezdivka'];
		$data['poznamka']  = $jmeno['poznamka'];
	}

	if ( $data && ! bs_db_upravit( (int) $zapis->id, $data ) ) {
		wp_send_json_error( [ 'zprava' => __( 'Uložení se nepovedlo.', 'betlemske-svetlo' ) ], 500 );
	}
	wp_send_json_success( [ 'stav' => bs_stav( (int) $zapis->rocnik ) ] );
}

function bs_ajax_smazat(): void {
	bs_ajax_kontrola();
	$zapis = bs_ajax_zapisovatelny_zapis();
	bs_db_smazat( (int) $zapis->id );
	wp_send_json_success( [ 'stav' => bs_stav( (int) $zapis->rocnik ) ] );
}
