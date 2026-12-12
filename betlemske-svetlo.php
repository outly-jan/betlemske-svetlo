<?php
/**
 * Plugin Name: Betlémské světlo – rozpis rozdávání
 * Description: Rozpis, které dítě rozdává Betlémské světlo v jaké hodině. Středisko Chlumec nad Cidlinou. Shortcode [betlemske_svetlo].
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Text Domain: betlemske-svetlo
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BS_VERZE', '1.0.2' );
define( 'BS_DB_VERZE', '1' );
define( 'BS_SOUBOR', __FILE__ );
define( 'BS_DIR', plugin_dir_path( __FILE__ ) );
define( 'BS_URL', plugin_dir_url( __FILE__ ) );

// Kdo smí rozpis vidět a zapisovat (author a vyšší).
define( 'BS_CAPABILITY', 'edit_posts' );

require_once BS_DIR . 'includes/db.php';
require_once BS_DIR . 'includes/nastaveni.php';
require_once BS_DIR . 'includes/admin.php';
require_once BS_DIR . 'includes/shortcode.php';
require_once BS_DIR . 'includes/ajax.php';
require_once BS_DIR . 'includes/export.php';

final class BetlemskeSvetlo {

	public function __construct() {
		register_activation_hook( BS_SOUBOR, [ $this, 'activate' ] );

		// Deploy přes webhook přepisuje soubory bez nové aktivace pluginu —
		// změny tabulky se proto dotahují i podle verze uložené v databázi.
		add_action( 'plugins_loaded', 'bs_db_aktualizovat_pokud_treba' );
		add_action( 'init', [ $this, 'load_textdomain' ] );

		add_shortcode( 'betlemske_svetlo', 'bs_shortcode' );
		add_action( 'template_redirect', 'bs_vypnout_cache_pro_stranku' );

		add_action( 'wp_ajax_bs_stav', 'bs_ajax_stav' );
		add_action( 'wp_ajax_bs_pridat', 'bs_ajax_pridat' );
		add_action( 'wp_ajax_bs_upravit', 'bs_ajax_upravit' );
		add_action( 'wp_ajax_bs_smazat', 'bs_ajax_smazat' );
		add_action( 'wp_ajax_bs_export', 'bs_ajax_export' );

		add_action( 'admin_menu', 'bs_admin_menu' );
		add_action( 'admin_post_bs_ulozit_nastaveni', 'bs_admin_ulozit' );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'betlemske-svetlo', false, dirname( plugin_basename( BS_SOUBOR ) ) . '/languages' );
	}

	public function activate(): void {
		bs_db_instalovat();
		bs_nastaveni_zajistit_vychozi();
	}
}

new BetlemskeSvetlo();
