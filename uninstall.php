<?php
/**
 * Removing the plugin: tell the service, revoke the REST key, forget everything.
 *
 * @package HomeVisioner
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The main plugin file is not loaded here, so the service origin is defined
// again, with the same default (the release zip carries the same value in both).
if ( ! defined( 'HOMEVISIONER_SERVICE_URL' ) ) {
	define( 'HOMEVISIONER_SERVICE_URL', 'https://panel.homevisioner.com' );
}
if ( ! defined( 'HOMEVISIONER_WC_VERSION' ) ) {
	define( 'HOMEVISIONER_WC_VERSION', '0.1.1' );
}

require_once __DIR__ . '/includes/class-homevisioner-connection.php';
require_once __DIR__ . '/includes/class-homevisioner-events.php';

// Blocking, so the service has marked the store disconnected before the secret
// that signs this event is deleted below.
HomeVisioner_Events::send( 'homevisioner.uninstalled', array( 'reason' => 'uninstall' ) );
HomeVisioner_Connection::revoke_rest_keys();
HomeVisioner_Connection::forget();
