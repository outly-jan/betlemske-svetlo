<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── STRÁNKA NASTAVENÍ (Nastavení → Betlémské světlo, jen administrator) ──

function bs_admin_menu(): void {
	add_options_page(
		__( 'Betlémské světlo', 'betlemske-svetlo' ),
		__( 'Betlémské světlo', 'betlemske-svetlo' ),
		'manage_options',
		'betlemske-svetlo',
		'bs_admin_stranka'
	);
}

function bs_admin_stranka(): void {
	if ( ! current_user_can( 'manage_options' ) ) return;

	$rok       = bs_aktualni_rocnik();
	$nastaveni = bs_rocnik_nastaveni( $rok );
	$zprava    = isset( $_GET['bs_zprava'] ) ? sanitize_key( wp_unslash( $_GET['bs_zprava'] ) ) : '';
	$chyby     = get_transient( 'bs_admin_chyby_' . get_current_user_id() );
	delete_transient( 'bs_admin_chyby_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Betlémské světlo – rozpis rozdávání', 'betlemske-svetlo' ); ?></h1>

		<?php if ( 'ulozeno' === $zprava ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Nastavení uloženo.', 'betlemske-svetlo' ); ?></p></div>
		<?php endif; ?>
		<?php if ( is_array( $chyby ) && $chyby ) : ?>
			<div class="notice notice-error">
				<?php foreach ( $chyby as $chyba ) : ?>
					<p><?php echo esc_html( $chyba ); ?></p>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Rozpis se zobrazuje shortcodem [betlemske_svetlo] — jen přihlášeným s oprávněním autor a vyšším.', 'betlemske-svetlo' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bs_ulozit_nastaveni">
			<?php wp_nonce_field( 'bs_ulozit_nastaveni' ); ?>

			<h2><?php esc_html_e( 'Aktuální ročník', 'betlemske-svetlo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="bs-datum"><?php esc_html_e( 'Datum rozdávání', 'betlemske-svetlo' ); ?></label></th>
					<td>
						<input type="date" id="bs-datum" name="bs_datum" value="<?php echo esc_attr( $nastaveni['datum'] ); ?>" required>
						<p class="description"><?php esc_html_e( 'Rok data určuje ročník. Změnou roku (např. na 2027) se začne nový čistý rozpis s kopií hodin a sloupců níže; starší ročníky zůstanou k nahlédnutí.', 'betlemske-svetlo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bs-misto"><?php esc_html_e( 'Místo (nepovinné)', 'betlemske-svetlo' ); ?></label></th>
					<td><input type="text" class="regular-text" id="bs-misto" name="bs_misto" value="<?php echo esc_attr( $nastaveni['misto'] ); ?>" maxlength="200"></td>
				</tr>
				<tr>
					<th scope="row"><label for="bs-poznamka"><?php esc_html_e( 'Poznámka (nepovinné)', 'betlemske-svetlo' ); ?></label></th>
					<td><textarea class="large-text" rows="3" id="bs-poznamka" name="bs_poznamka" maxlength="1000"><?php echo esc_textarea( $nastaveni['poznamka'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="bs-prah"><?php esc_html_e( 'Zvýraznit hodinu, když má dětí méně než', 'betlemske-svetlo' ); ?></label></th>
					<td>
						<input type="number" min="0" max="99" id="bs-prah" name="bs_prah" value="<?php echo esc_attr( (string) $nastaveni['prah'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Počítají se jen jistá jména dětí (bez otazníku a bez vedoucích). 0 = nezvýrazňovat.', 'betlemske-svetlo' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Hodiny', 'betlemske-svetlo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Řadí se podle začátku. Pro přidání vyplň prázdný řádek. Hodinu se zápisy nejde smazat — nejdřív v rozpisu smaž její jména.', 'betlemske-svetlo' ); ?></p>
			<table class="widefat striped" style="max-width:520px">
				<thead><tr>
					<th><?php esc_html_e( 'Od', 'betlemske-svetlo' ); ?></th>
					<th><?php esc_html_e( 'Do', 'betlemske-svetlo' ); ?></th>
					<th><?php esc_html_e( 'Smazat', 'betlemske-svetlo' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				$radky = $nastaveni['sloty'];
				for ( $i = 0; $i < 3; $i++ ) $radky[] = [ 'klic' => '', 'od' => '', 'do' => '' ];
				foreach ( $radky as $i => $slot ) :
					?>
					<tr>
						<td>
							<input type="hidden" name="bs_sloty[<?php echo (int) $i; ?>][klic]" value="<?php echo esc_attr( $slot['klic'] ); ?>">
							<input type="time" name="bs_sloty[<?php echo (int) $i; ?>][od]" value="<?php echo esc_attr( $slot['od'] ); ?>">
						</td>
						<td><input type="time" name="bs_sloty[<?php echo (int) $i; ?>][do]" value="<?php echo esc_attr( $slot['do'] ); ?>"></td>
						<td><?php if ( $slot['klic'] ) : ?><input type="checkbox" name="bs_sloty[<?php echo (int) $i; ?>][smazat]" value="1" aria-label="<?php esc_attr_e( 'Smazat hodinu', 'betlemske-svetlo' ); ?>"><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Sloupce', 'betlemske-svetlo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Pořadí určuje číslo. Sloupce označené „Vedoucí“ se v součtech počítají zvlášť od dětí. Přejmenování zápisy zachová; sloupec se zápisy nejde smazat.', 'betlemske-svetlo' ); ?></p>
			<table class="widefat striped" style="max-width:640px">
				<thead><tr>
					<th><?php esc_html_e( 'Pořadí', 'betlemske-svetlo' ); ?></th>
					<th><?php esc_html_e( 'Název', 'betlemske-svetlo' ); ?></th>
					<th><?php esc_html_e( 'Vedoucí', 'betlemske-svetlo' ); ?></th>
					<th><?php esc_html_e( 'Smazat', 'betlemske-svetlo' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				$radky = $nastaveni['sloupce'];
				for ( $i = 0; $i < 3; $i++ ) $radky[] = [ 'klic' => '', 'nazev' => '', 'vedouci' => false ];
				foreach ( $radky as $i => $sloupec ) :
					?>
					<tr>
						<td><input type="number" class="small-text" name="bs_sloupce[<?php echo (int) $i; ?>][poradi]" value="<?php echo esc_attr( (string) ( ( $i + 1 ) * 10 ) ); ?>"></td>
						<td>
							<input type="hidden" name="bs_sloupce[<?php echo (int) $i; ?>][klic]" value="<?php echo esc_attr( $sloupec['klic'] ); ?>">
							<input type="text" name="bs_sloupce[<?php echo (int) $i; ?>][nazev]" value="<?php echo esc_attr( $sloupec['nazev'] ); ?>" maxlength="40">
						</td>
						<td><input type="checkbox" name="bs_sloupce[<?php echo (int) $i; ?>][vedouci]" value="1" <?php checked( ! empty( $sloupec['vedouci'] ) ); ?> aria-label="<?php esc_attr_e( 'Sloupec vedoucích', 'betlemske-svetlo' ); ?>"></td>
						<td><?php if ( $sloupec['klic'] ) : ?><input type="checkbox" name="bs_sloupce[<?php echo (int) $i; ?>][smazat]" value="1" aria-label="<?php esc_attr_e( 'Smazat sloupec', 'betlemske-svetlo' ); ?>"><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Odinstalace', 'betlemske-svetlo' ); ?></h2>
			<label>
				<input type="checkbox" name="bs_smazat_pri_odinstalaci" value="1" <?php checked( (bool) get_option( 'bs_smazat_pri_odinstalaci' ) ); ?>>
				<?php esc_html_e( 'Při smazání pluginu smazat i všechny zápisy a nastavení všech ročníků (jinak data zůstanou v databázi).', 'betlemske-svetlo' ); ?>
			</label>

			<?php submit_button( __( 'Uložit nastavení', 'betlemske-svetlo' ) ); ?>
		</form>

		<h2><?php esc_html_e( 'Ročníky', 'betlemske-svetlo' ); ?></h2>
		<table class="widefat striped" style="max-width:520px">
			<thead><tr>
				<th><?php esc_html_e( 'Ročník', 'betlemske-svetlo' ); ?></th>
				<th><?php esc_html_e( 'Zápisů', 'betlemske-svetlo' ); ?></th>
				<th><?php esc_html_e( 'Export', 'betlemske-svetlo' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( bs_rocniky_seznam() as $r ) : ?>
				<tr>
					<td><?php echo esc_html( (string) $r ); ?><?php echo $r === $rok ? ' ' . esc_html__( '(aktuální)', 'betlemske-svetlo' ) : ''; ?></td>
					<td><?php echo esc_html( (string) array_sum( bs_db_pocty( $r, 'slot' ) ) ); ?></td>
					<td><a href="<?php echo esc_url( bs_export_url( $r ) ); ?>"><?php esc_html_e( 'Stáhnout CSV', 'betlemske-svetlo' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

function bs_admin_ulozit(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nemáte oprávnění.', 'betlemske-svetlo' ), '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'bs_ulozit_nastaveni' );

	$chyby = [];
	$datum = sanitize_text_field( wp_unslash( $_POST['bs_datum'] ?? '' ) );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $datum, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		$chyby[] = __( 'Neplatné datum — nastavení nebylo uloženo.', 'betlemske-svetlo' );
		bs_admin_konec( $chyby );
	}
	$rok = (int) $m[1];

	// Zápisy existují jen v cílovém ročníku — mazání hodin/sloupců se kontroluje proti němu.
	$pocty_slotu   = bs_db_pocty( $rok, 'slot' );
	$pocty_sloupcu = bs_db_pocty( $rok, 'oddil' );

	// ── Hodiny
	$sloty   = [];
	$pouzite = [];
	foreach ( (array) ( $_POST['bs_sloty'] ?? [] ) as $radek ) {
		$radek = is_array( $radek ) ? wp_unslash( $radek ) : [];
		$klic  = sanitize_key( $radek['klic'] ?? '' );
		$od    = sanitize_text_field( $radek['od'] ?? '' );
		$do    = sanitize_text_field( $radek['do'] ?? '' );
		$nazev = $od . '–' . $do;

		if ( $klic && ! empty( $radek['smazat'] ) ) {
			if ( ! empty( $pocty_slotu[ $klic ] ) ) {
				$chyby[] = sprintf( __( 'Hodinu %1$s nejde smazat, má zápisy (%2$d).', 'betlemske-svetlo' ), $nazev, $pocty_slotu[ $klic ] );
			} else {
				continue;
			}
		}
		if ( '' === $od && '' === $do ) {
			if ( $klic && ! empty( $pocty_slotu[ $klic ] ) ) {
				$chyby[] = __( 'Hodinu se zápisy nejde vyprázdnit — původní čas zůstal.', 'betlemske-svetlo' );
				$puvodni = bs_admin_najdi( bs_rocnik_nastaveni( $rok )['sloty'], $klic );
				if ( $puvodni ) { $sloty[] = $puvodni; $pouzite[ $klic ] = true; }
			}
			continue;
		}
		if ( ! preg_match( '/^\d{2}:\d{2}$/', $od ) || ! preg_match( '/^\d{2}:\d{2}$/', $do ) || $od >= $do ) {
			$chyby[] = sprintf( __( 'Hodina „%s“ má neplatný čas (začátek musí být před koncem).', 'betlemske-svetlo' ), $nazev );
			$puvodni = $klic ? bs_admin_najdi( bs_rocnik_nastaveni( $rok )['sloty'], $klic ) : null;
			if ( $puvodni ) { $sloty[] = $puvodni; $pouzite[ $klic ] = true; }
			continue;
		}
		if ( ! $klic || isset( $pouzite[ $klic ] ) ) {
			$klic = bs_admin_novy_klic( 's' . str_replace( ':', '', $od ), $pouzite, $pocty_slotu );
		}
		$pouzite[ $klic ] = true;
		$sloty[] = [ 'klic' => $klic, 'od' => $od, 'do' => $do ];
	}
	usort( $sloty, fn( $a, $b ) => strcmp( $a['od'], $b['od'] ) );

	// ── Sloupce
	$sloupce = [];
	$pouzite = [];
	foreach ( (array) ( $_POST['bs_sloupce'] ?? [] ) as $radek ) {
		$radek  = is_array( $radek ) ? wp_unslash( $radek ) : [];
		$klic   = sanitize_key( $radek['klic'] ?? '' );
		$nazev  = mb_substr( trim( sanitize_text_field( $radek['nazev'] ?? '' ) ), 0, 40 );
		$poradi = (int) ( $radek['poradi'] ?? 0 );

		if ( $klic && ( ! empty( $radek['smazat'] ) || '' === $nazev ) ) {
			if ( ! empty( $pocty_sloupcu[ $klic ] ) ) {
				$chyby[] = sprintf( __( 'Sloupec %1$s nejde smazat, má zápisy (%2$d).', 'betlemske-svetlo' ), $nazev ?: $klic, $pocty_sloupcu[ $klic ] );
				if ( '' === $nazev ) {
					$puvodni = bs_admin_najdi( bs_rocnik_nastaveni( $rok )['sloupce'], $klic );
					$nazev   = $puvodni['nazev'] ?? $klic;
				}
			} else {
				continue;
			}
		}
		if ( '' === $nazev ) continue;

		if ( ! $klic || isset( $pouzite[ $klic ] ) ) {
			$klic = bs_admin_novy_klic( substr( sanitize_title( $nazev ), 0, 30 ) ?: 'sloupec', $pouzite, $pocty_sloupcu );
		}
		$pouzite[ $klic ] = true;
		$sloupce[] = [
			'klic'    => $klic,
			'nazev'   => $nazev,
			'vedouci' => ! empty( $radek['vedouci'] ),
			'poradi'  => $poradi,
		];
	}
	usort( $sloupce, fn( $a, $b ) => $a['poradi'] <=> $b['poradi'] );
	$sloupce = array_map( function ( $s ) { unset( $s['poradi'] ); return $s; }, $sloupce );

	if ( ! $sloty || ! $sloupce ) {
		$chyby[] = __( 'Musí zůstat aspoň jedna hodina a jeden sloupec — nastavení nebylo uloženo.', 'betlemske-svetlo' );
		bs_admin_konec( $chyby );
	}

	bs_ulozit_rocnik_nastaveni( $rok, [
		'datum'    => $datum,
		'misto'    => mb_substr( sanitize_text_field( wp_unslash( $_POST['bs_misto'] ?? '' ) ), 0, 200 ),
		'poznamka' => mb_substr( sanitize_textarea_field( wp_unslash( $_POST['bs_poznamka'] ?? '' ) ), 0, 1000 ),
		'prah'     => max( 0, min( 99, (int) ( $_POST['bs_prah'] ?? 3 ) ) ),
		'sloty'    => $sloty,
		'sloupce'  => $sloupce,
	] );
	update_option( 'bs_aktualni_rocnik', $rok, false );
	update_option( 'bs_smazat_pri_odinstalaci', ! empty( $_POST['bs_smazat_pri_odinstalaci'] ), false );

	bs_admin_konec( $chyby, true );
}

function bs_admin_najdi( array $polozky, string $klic ): ?array {
	foreach ( $polozky as $p ) {
		if ( ( $p['klic'] ?? '' ) === $klic ) return $p;
	}
	return null;
}

/** Klíč, který není použitý v nastavení ani v datech ročníku (jinak by se nový řádek „přilepil“ ke starým zápisům). */
function bs_admin_novy_klic( string $zaklad, array $pouzite, array $pocty ): string {
	$zaklad = substr( sanitize_key( $zaklad ), 0, 30 ) ?: 'k';
	$klic   = $zaklad;
	$i      = 2;
	while ( isset( $pouzite[ $klic ] ) || isset( $pocty[ $klic ] ) ) {
		$klic = $zaklad . '-' . $i++;
	}
	return $klic;
}

function bs_admin_konec( array $chyby, bool $ulozeno = false ): void {
	if ( $chyby ) {
		set_transient( 'bs_admin_chyby_' . get_current_user_id(), $chyby, 120 );
	}
	$url = add_query_arg( [ 'page' => 'betlemske-svetlo' ], admin_url( 'options-general.php' ) );
	if ( $ulozeno ) $url = add_query_arg( 'bs_zprava', 'ulozeno', $url );
	wp_safe_redirect( $url );
	exit;
}
