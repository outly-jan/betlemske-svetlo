<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ── TABULKA ZÁPISŮ ───────────────────────────────────────────────────
// Jeden řádek = jedno jméno v jedné buňce rozpisu (ročník × hodina × sloupec).
// slot a oddil jsou stabilní klíče z nastavení ročníku (ne zobrazované
// názvy), aby přejmenování sloupce nebo posun hodiny neosiřel zápisy.

function bs_tabulka(): string {
	global $wpdb;
	return $wpdb->prefix . 'bs_zapisy';
}

function bs_db_instalovat(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$tabulka = bs_tabulka();
	$charset = $wpdb->get_charset_collate();

	// dbDelta vyžaduje přesný formát: dvě mezery před PRIMARY KEY, každé pole na řádku.
	$sql = "CREATE TABLE $tabulka (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  rocnik smallint(5) unsigned NOT NULL,
  slot varchar(20) NOT NULL,
  oddil varchar(40) NOT NULL,
  prezdivka varchar(60) NOT NULL,
  nejiste tinyint(1) NOT NULL DEFAULT 0,
  poznamka varchar(200) NOT NULL DEFAULT '',
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY rocnik_slot (rocnik,slot)
) $charset;";

	dbDelta( $sql );
	update_option( 'bs_db_verze', BS_DB_VERZE, false );
}

function bs_db_aktualizovat_pokud_treba(): void {
	if ( get_option( 'bs_db_verze' ) !== BS_DB_VERZE ) {
		bs_db_instalovat();
		bs_nastaveni_zajistit_vychozi();
	}
}

// ── ČTENÍ ────────────────────────────────────────────────────────────

/** @return array<int, object> */
function bs_db_zapisy( int $rocnik ): array {
	global $wpdb;
	$tabulka = bs_tabulka();
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT * FROM $tabulka WHERE rocnik = %d ORDER BY id ASC",
		$rocnik
	) ) ?: [];
}

function bs_db_zapis( int $id ): ?object {
	global $wpdb;
	$tabulka = bs_tabulka();
	$radek   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tabulka WHERE id = %d", $id ) );
	return $radek ?: null;
}

/** Počty zápisů ročníku podle sloupce dané dimenze ('slot' nebo 'oddil'). */
function bs_db_pocty( int $rocnik, string $podle ): array {
	global $wpdb;
	if ( ! in_array( $podle, [ 'slot', 'oddil' ], true ) ) return [];
	$tabulka = bs_tabulka();
	$radky   = $wpdb->get_results( $wpdb->prepare(
		"SELECT $podle AS klic, COUNT(*) AS pocet FROM $tabulka WHERE rocnik = %d GROUP BY $podle",
		$rocnik
	) ) ?: [];
	$vysledek = [];
	foreach ( $radky as $r ) {
		$vysledek[ (string) $r->klic ] = (int) $r->pocet;
	}
	return $vysledek;
}

/** @return int[] ročníky, které mají v tabulce aspoň jeden zápis */
function bs_db_rocniky_se_zapisy(): array {
	global $wpdb;
	$tabulka = bs_tabulka();
	return array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT rocnik FROM $tabulka" ) ?: [] );
}

// ── ZÁPIS ────────────────────────────────────────────────────────────

function bs_db_vlozit( int $rocnik, string $slot, string $oddil, string $prezdivka, string $poznamka ): int {
	global $wpdb;
	$ted = current_time( 'mysql' );
	$ok  = $wpdb->insert( bs_tabulka(), [
		'rocnik'     => $rocnik,
		'slot'       => $slot,
		'oddil'      => $oddil,
		'prezdivka'  => $prezdivka,
		'nejiste'    => 0,
		'poznamka'   => $poznamka,
		'created_by' => get_current_user_id(),
		'created_at' => $ted,
		'updated_at' => $ted,
	], [ '%d', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s' ] );
	return $ok ? (int) $wpdb->insert_id : 0;
}

function bs_db_upravit( int $id, array $data ): bool {
	global $wpdb;
	$povolene = array_intersect_key( $data, array_flip( [ 'prezdivka', 'poznamka', 'nejiste' ] ) );
	if ( ! $povolene ) return false;
	$povolene['updated_at'] = current_time( 'mysql' );
	$formaty = [];
	foreach ( $povolene as $klic => $_ ) {
		$formaty[] = 'nejiste' === $klic ? '%d' : '%s';
	}
	return false !== $wpdb->update( bs_tabulka(), $povolene, [ 'id' => $id ], $formaty, [ '%d' ] );
}

function bs_db_smazat( int $id ): bool {
	global $wpdb;
	return (bool) $wpdb->delete( bs_tabulka(), [ 'id' => $id ], [ '%d' ] );
}
