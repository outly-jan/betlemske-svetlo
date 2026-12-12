<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── NASTAVENÍ PO ROČNÍCÍCH ───────────────────────────────────────────
// Option bs_rocniky: [ rok => [ datum, misto, poznamka, prah, sloty, sloupce ] ].
// Každý ročník má vlastní kopii hodin a sloupců, takže starší ročníky se
// zobrazují tak, jak tehdy vypadaly, i když se nastavení později změní.
// Option bs_aktualni_rocnik: rok, do kterého se zapisuje (ostatní jen čtení).

function bs_nastaveni_vychozi( int $rok = 2026 ): array {
	$sloty = [];
	for ( $h = 10; $h < 16; $h++ ) {
		$sloty[] = [
			'klic' => 's' . $h,
			'od'   => sprintf( '%02d:00', $h ),
			'do'   => sprintf( '%02d:00', $h + 1 ),
		];
	}

	$sloupce = [];
	foreach ( [ 'Vedoucí', 'Benjamínci', 'Lišky', 'Braši', 'Skautky', 'Skauti', 'Roveři' ] as $nazev ) {
		$sloupce[] = [
			'klic'    => sanitize_title( $nazev ),
			'nazev'   => $nazev,
			'vedouci' => 'Vedoucí' === $nazev,
		];
	}

	return [
		'datum'    => $rok . '-12-20',
		'misto'    => '',
		'poznamka' => '',
		'prah'     => 3,
		'sloty'    => $sloty,
		'sloupce'  => $sloupce,
	];
}

function bs_nastaveni_zajistit_vychozi(): void {
	$rocniky = get_option( 'bs_rocniky' );
	if ( ! is_array( $rocniky ) || ! $rocniky ) {
		update_option( 'bs_rocniky', [ 2026 => bs_nastaveni_vychozi( 2026 ) ], false );
	}
	if ( ! get_option( 'bs_aktualni_rocnik' ) ) {
		update_option( 'bs_aktualni_rocnik', 2026, false );
	}
}

function bs_aktualni_rocnik(): int {
	$rok = (int) get_option( 'bs_aktualni_rocnik', 2026 );
	return $rok > 2000 ? $rok : 2026;
}

function bs_vsechny_rocniky_nastaveni(): array {
	$rocniky = get_option( 'bs_rocniky', [] );
	return is_array( $rocniky ) ? $rocniky : [];
}

/** Nastavení ročníku; chybějící ročník (jen data v tabulce) dostane výchozí hodiny a sloupce. */
function bs_rocnik_nastaveni( int $rok ): array {
	$rocniky = bs_vsechny_rocniky_nastaveni();
	$vychozi = bs_nastaveni_vychozi( $rok );
	if ( empty( $rocniky[ $rok ] ) || ! is_array( $rocniky[ $rok ] ) ) {
		return $vychozi;
	}
	$nastaveni = array_merge( $vychozi, $rocniky[ $rok ] );
	usort( $nastaveni['sloty'], fn( $a, $b ) => strcmp( $a['od'], $b['od'] ) );
	return $nastaveni;
}

function bs_ulozit_rocnik_nastaveni( int $rok, array $nastaveni ): void {
	$rocniky         = bs_vsechny_rocniky_nastaveni();
	$rocniky[ $rok ] = $nastaveni;
	krsort( $rocniky );
	update_option( 'bs_rocniky', $rocniky, false );
}

/** @return int[] všechny ročníky (s nastavením nebo se zápisy), od nejnovějšího */
function bs_rocniky_seznam(): array {
	$roky = array_merge(
		array_map( 'intval', array_keys( bs_vsechny_rocniky_nastaveni() ) ),
		bs_db_rocniky_se_zapisy(),
		[ bs_aktualni_rocnik() ]
	);
	$roky = array_values( array_unique( array_filter( $roky ) ) );
	rsort( $roky );
	return $roky;
}

function bs_slot_nazev( array $slot ): string {
	return $slot['od'] . '–' . $slot['do'];
}

function bs_datum_cesky( string $datum ): string {
	$cas = strtotime( $datum );
	return $cas ? wp_date( 'j. n. Y', $cas, new DateTimeZone( 'UTC' ) ) : $datum;
}
