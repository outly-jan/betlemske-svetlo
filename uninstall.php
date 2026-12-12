<?php
// Spouští WordPress při smazání pluginu v administraci. Data (zápisy všech
// ročníků a nastavení) se mažou jen tehdy, když to admin výslovně zaškrtl
// v Nastavení → Betlémské světlo; jinak zůstanou pro případnou reinstalaci.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

if ( ! get_option( 'bs_smazat_pri_odinstalaci' ) ) return;

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'bs_zapisy' );

foreach ( [ 'bs_rocniky', 'bs_aktualni_rocnik', 'bs_db_verze', 'bs_smazat_pri_odinstalaci' ] as $option ) {
	delete_option( $option );
}
