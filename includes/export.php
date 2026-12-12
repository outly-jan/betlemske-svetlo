<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── EXPORT CSV ───────────────────────────────────────────────────────
// Přes admin-ajax.php (GET), protože ten funguje i pro vedoucí, kteří
// do administrace běžně nechodí. UTF-8 s BOM a středník jako oddělovač —
// tak CSV otevře český Excel rovnou dvojklikem a se správnou diakritikou.

function bs_export_url( int $rok ): string {
	return add_query_arg( [
		'action' => 'bs_export',
		'rocnik' => $rok,
		'nonce'  => wp_create_nonce( 'bs_export' ),
	], admin_url( 'admin-ajax.php' ) );
}

function bs_ajax_export(): void {
	if ( ! check_ajax_referer( 'bs_export', 'nonce', false ) || ! bs_muze() ) {
		wp_die( esc_html__( 'Nemáte oprávnění nebo vypršela platnost odkazu — načtěte stránku znovu.', 'betlemske-svetlo' ), '', [ 'response' => 403 ] );
	}

	$rok  = absint( $_GET['rocnik'] ?? 0 ) ?: bs_aktualni_rocnik();
	$stav = bs_stav( $rok );

	$bunky = [];
	foreach ( $stav['zapisy'] as $z ) {
		$bunky[ $z['slot'] ][ $z['oddil'] ][] = $z;
	}

	$hlavicka = [ 'Hodina' ];
	foreach ( $stav['sloupce'] as $s ) $hlavicka[] = $s['nazev'];
	$hlavicka[] = 'Dětí celkem';
	$hlavicka[] = 'Vedoucích celkem';

	$radky       = [ $hlavicka ];
	$soucet_sl   = [];
	$celkem_deti = 0;
	$celkem_ved  = 0;

	foreach ( $stav['sloty'] as $slot ) {
		$radek = [ $slot['nazev'] ];
		$deti  = 0;
		$ved   = 0;
		foreach ( $stav['sloupce'] as $s ) {
			$zapisy = $bunky[ $slot['klic'] ][ $s['klic'] ] ?? [];
			$radek[] = implode( ', ', array_map( 'bs_export_jmeno', $zapisy ) );
			$soucet_sl[ $s['klic'] ] = ( $soucet_sl[ $s['klic'] ] ?? 0 ) + count( $zapisy );
			if ( $s['vedouci'] ) $ved += count( $zapisy ); else $deti += count( $zapisy );
		}
		$radek[] = $deti;
		$radek[] = $ved;
		$celkem_deti += $deti;
		$celkem_ved  += $ved;
		$radky[] = $radek;
	}

	$radek = [ 'Celkem' ];
	foreach ( $stav['sloupce'] as $s ) $radek[] = $soucet_sl[ $s['klic'] ] ?? 0;
	$radek[] = $celkem_deti;
	$radek[] = $celkem_ved;
	$radky[] = $radek;

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="betlemske-svetlo-' . $rok . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	foreach ( $radky as $r ) {
		fputcsv( $out, array_map( 'bs_export_bunka', $r ), ';', '"', '\\' );
	}
	fclose( $out );
	exit;
}

function bs_export_jmeno( array $z ): string {
	$text = $z['prezdivka'] . ( $z['nejiste'] ? ' (?)' : '' );
	return '' !== $z['poznamka'] ? $text . ' [' . $z['poznamka'] . ']' : $text;
}

/** Ochrana proti CSV injection: buňka začínající =, +, -, @ by se v Excelu spustila jako vzorec. */
function bs_export_bunka( $hodnota ): string {
	$hodnota = (string) $hodnota;
	if ( '' !== $hodnota && in_array( $hodnota[0], [ '=', '+', '-', '@', "\t", "\r" ], true ) ) {
		$hodnota = "'" . $hodnota;
	}
	return $hodnota;
}
