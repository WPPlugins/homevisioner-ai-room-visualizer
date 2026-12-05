<?php
/**
 * Plugin Name:          HomeVisioner: AI Room Visualizer
 * Plugin URI:           https://www.homevisioner.com/woocommerce
 * Description:          Let shoppers see your products in their own room. Adds a "See it in your room" button to product pages and a HomeVisioner page to WooCommerce.
 * Version:              1.0.1
 * Requires at least:    6.3
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.2
 * Author:               HomeVisioner
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          homevisioner-ai-room-visualizer
 *
 * The WordPress half of services/woocommerce-integration. This plugin holds no
 * product logic: it connects the store (WooCommerce's own REST-key consent
 * page), prints the storefront script on product pages, shows a short summary
 * in WP admin with a button that opens the HomeVisioner panel in its own tab,
 * and tells the service when it is removed. Everything else happens in the
 * service.
 *
 * @package HomeVisioner
 */

defined( 'ABSPATH' ) || exit;

define( 'HOMEVISIONER_WC_VERSION', '1.0.1' );
define( 'HOMEVISIONER_WC_FILE', __FILE__ );
define( 'HOMEVISIONER_WC_DIR', plugin_dir_path( __FILE__ ) );

/*
 * The HomeVisioner service this plugin is the WordPress side of (see "External
 * services" in readme.txt). A development or staging service can be set in
 * wp-config.php instead:
 *   define( 'HOMEVISIONER_SERVICE_URL', 'https://staging.example.com' );
 */
if ( ! defined( 'HOMEVISIONER_SERVICE_URL' ) ) {
	define( 'HOMEVISIONER_SERVICE_URL', 'https://panel.homevisioner.com' );
}

require_once HOMEVISIONER_WC_DIR . 'includes/class-homevisioner-connection.php';
require_once HOMEVISIONER_WC_DIR . 'includes/class-homevisioner-events.php';
require_once HOMEVISIONER_WC_DIR . 'includes/class-homevisioner-summary.php';
require_once HOMEVISIONER_WC_DIR . 'includes/class-homevisioner-admin.php';
require_once HOMEVISIONER_WC_DIR . 'includes/class-homevisioner-storefront.php';

// HPOS: the plugin never reads or writes orders, so it is compatible by construction.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', HOMEVISIONER_WC_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					// Only to those who can fix it, by activating WooCommerce.
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>' . esc_html__( 'HomeVisioner: AI Room Visualizer needs WooCommerce to be installed and active.', 'homevisioner-ai-room-visualizer' ) . '</p></div>';
				}
			);
			return;
		}

		HomeVisioner_Admin::register();
		HomeVisioner_Storefront::register();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		// The script tag stops with the plugin; the connection is kept so that
		// reactivating needs no reconnect. The service only logs this.
		HomeVisioner_Events::send( 'homevisioner.deactivated', array( 'version' => HOMEVISIONER_WC_VERSION ), false );
	}
);
