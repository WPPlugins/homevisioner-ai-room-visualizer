<?php
/**
 * The store's connection to services/woocommerce-integration.
 *
 * @package HomeVisioner
 */

defined( 'ABSPATH' ) || exit;

/**
 * What the plugin remembers, and the connect handshake.
 *
 * Two options:
 *  - `homevisioner_connection` (autoloaded): the public storefront token, read
 *    on every product page, and the id of the REST key WooCommerce issued.
 *  - `homevisioner_site_secret` (not autoloaded): the secret shared with the
 *    service. It signs the open-panel link, the admin page's summary request
 *    and lifecycle events, and is only read in WP admin and when sending an
 *    event.
 * The admin page's summary is cached in the `homevisioner_summary` transient
 * (HomeVisioner_Summary); claim() and forget() drop it.
 * While a connect is in progress, two more (`homevisioner_connect_verifier`,
 * `homevisioner_connect_key_floor`) hold its state; claim() deletes them.
 *
 * Connecting, from this side (the service's routes/connect.ts has the other):
 *  1. `start()` makes a random verifier, keeps it, and sends the merchant to the
 *     service with only its SHA-256.
 *  2. The service sends them to WooCommerce's own consent page; WooCommerce
 *     posts a read-only REST key to the service and returns the merchant here.
 *  3. `claim()` presents the verifier to the service, server to server, and
 *     receives the site secret and storefront token.
 *
 * Every address at the service — the widget, the open-panel link, the summary
 * and the lifecycle events — is built from the configured origin
 * (service_url()) and a fixed path, never from an address the service sent at
 * connect time. A store connected while the service had another host keeps
 * working once the plugin points at the new one.
 */
final class HomeVisioner_Connection {

	const OPTION           = 'homevisioner_connection';
	const SECRET_OPTION    = 'homevisioner_site_secret';
	const VERIFIER_OPTION  = 'homevisioner_connect_verifier';
	const KEY_FLOOR_OPTION = 'homevisioner_connect_key_floor';

	/** The cached summary on the admin page; see HomeVisioner_Summary. */
	const SUMMARY_TRANSIENT = 'homevisioner_summary';

	/**
	 * The nonce on the return address WooCommerce sends the merchant back to
	 * after its consent page; HomeVisioner_Admin::render() checks it before
	 * claim().
	 */
	const RETURN_NONCE_ARG    = 'homevisioner_nonce';
	const RETURN_NONCE_ACTION = 'homevisioner_connect_return';

	/** The `app_name` the service sends to `/wc-auth`; WooCommerce puts it in the key's description. */
	const REST_APP_NAME = 'HomeVisioner';

	/** Paths at the service origin (services/woocommerce-integration). */
	const WIDGET_PATH   = '/storefront/woocommerce/widget.js';
	const APP_OPEN_PATH = '/app-open/woocommerce';
	const WEBHOOK_PATH  = '/webhooks/woocommerce';

	/** The service origin, without a trailing slash, or '' when unset. */
	public static function service_url() {
		$url = (string) apply_filters( 'homevisioner_service_url', HOMEVISIONER_SERVICE_URL );
		return untrailingslashit( esc_url_raw( $url ) );
	}

	/**
	 * An address at the service: the configured origin plus one of the fixed
	 * paths above, or '' when no service is configured.
	 *
	 * @param string $path A path starting with `/`.
	 * @return string
	 */
	public static function service_endpoint( $path ) {
		$service = self::service_url();
		return '' === $service ? '' : $service . $path;
	}

	/**
	 * The host of the configured service origin, the only host the plugin
	 * sends the merchant to (HomeVisioner_Admin::redirect_to_service()), or ''
	 * when no service is configured.
	 *
	 * @return string
	 */
	public static function service_host() {
		$service = self::service_url();
		$host    = '' === $service ? '' : wp_parse_url( $service, PHP_URL_HOST );
		return is_string( $host ) ? strtolower( $host ) : '';
	}

	/** This store as the service keys it: the WordPress home URL. */
	public static function store_url() {
		return untrailingslashit( home_url() );
	}

	/**
	 * The stored connection (`homevisioner_connection`), or an empty array.
	 *
	 * @return array
	 */
	public static function get() {
		$value = get_option( self::OPTION );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Whether the store holds both a storefront token and a site secret.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		$connection = self::get();
		return ! empty( $connection['storefront_token'] ) && '' !== self::site_secret();
	}

	/**
	 * The secret shared with the service, or '' when not connected.
	 *
	 * @return string
	 */
	public static function site_secret() {
		return (string) get_option( self::SECRET_OPTION, '' );
	}

	/**
	 * Step 1: the URL to send the merchant to.
	 *
	 * @return string|WP_Error
	 */
	public static function start_url() {
		$service = self::service_url();
		if ( '' === $service ) {
			return new WP_Error( 'homevisioner_no_service', __( 'The HomeVisioner service address is not configured.', 'homevisioner-ai-room-visualizer' ) );
		}
		if ( ! is_ssl() && 0 !== strpos( self::store_url(), 'https://' ) ) {
			return new WP_Error( 'homevisioner_no_https', __( 'HomeVisioner needs the store to be served over HTTPS.', 'homevisioner-ai-room-visualizer' ) );
		}

		$verifier = self::base64url( random_bytes( 32 ) );
		update_option( self::VERIFIER_OPTION, $verifier, false );
		// Every REST key WooCommerce issues from here on has a larger id; see
		// find_issued_rest_key().
		update_option( self::KEY_FLOOR_OPTION, self::max_rest_key_id(), false );

		return add_query_arg(
			array(
				'store'     => rawurlencode( self::store_url() ),
				'challenge' => self::base64url( hash( 'sha256', $verifier, true ) ),
				'return'    => rawurlencode(
					add_query_arg(
						array(
							'page'                 => 'homevisioner',
							'homevisioner_connect' => 'return',
							self::RETURN_NONCE_ARG => wp_create_nonce( self::RETURN_NONCE_ACTION ),
						),
						admin_url( 'admin.php' )
					)
				),
			),
			$service . '/connect/woocommerce/start'
		);
	}

	/**
	 * Step 3: exchange the verifier for this store's secrets.
	 *
	 * @return true|WP_Error
	 */
	public static function claim() {
		$verifier = (string) get_option( self::VERIFIER_OPTION, '' );
		if ( '' === $verifier ) {
			return new WP_Error( 'homevisioner_no_verifier', __( 'There is no connection in progress. Start again.', 'homevisioner-ai-room-visualizer' ) );
		}

		$response = wp_remote_post(
			self::service_url() . '/connect/woocommerce/claim',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'store'         => self::store_url(),
						'verifier'      => $verifier,
						// The site language; the service keeps it as the merchant's email language.
						'locale'        => get_locale(),
						'pluginVersion' => HOMEVISIONER_WC_VERSION,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || ! is_array( $body ) || empty( $body['ok'] ) || empty( $body['siteSecret'] ) || empty( $body['storefrontToken'] ) || ! is_string( $body['siteSecret'] ) || ! is_string( $body['storefrontToken'] ) ) {
			return new WP_Error( 'homevisioner_claim_failed', __( 'HomeVisioner could not complete the connection. Start again.', 'homevisioner-ai-room-visualizer' ) );
		}

		// The service is given WooCommerce's `key_id` by the consent callback;
		// if it hands it back, that is the exact key. Otherwise find it here.
		$rest_key_id = isset( $body['restKeyId'] ) ? absint( $body['restKeyId'] ) : 0;
		if ( 0 === $rest_key_id ) {
			$rest_key_id = self::find_issued_rest_key();
		}

		delete_option( self::VERIFIER_OPTION );
		delete_option( self::KEY_FLOOR_OPTION );
		delete_transient( self::SUMMARY_TRANSIENT );
		update_option( self::SECRET_OPTION, sanitize_text_field( $body['siteSecret'] ), false );
		update_option(
			self::OPTION,
			array(
				'storefront_token' => sanitize_text_field( $body['storefrontToken'] ),
				'rest_key_id'      => $rest_key_id,
				'connected_at'     => time(),
			),
			true
		);

		return true;
	}

	/** Forget the connection locally. The service is told separately. */
	public static function forget() {
		delete_option( self::OPTION );
		delete_option( self::SECRET_OPTION );
		delete_option( self::VERIFIER_OPTION );
		delete_option( self::KEY_FLOOR_OPTION );
		delete_transient( self::SUMMARY_TRANSIENT );
	}

	/**
	 * The signed link that opens the HomeVisioner panel, in a new tab, at the
	 * service. Valid for two minutes on the service side, so it is built only
	 * when the merchant clicks (HomeVisioner_Admin::handle_open()) and never
	 * printed into a page. Always at the configured service origin
	 * (APP_OPEN_PATH), whatever host the store was connected under.
	 *
	 * @param string $to A page from HomeVisioner_Admin::PANEL_PAGES, or '' for
	 *                   the dashboard. The signature covers it, and the service
	 *                   accepts only its own allowlist of pages.
	 * @return string The URL, or '' when the store is not connected.
	 */
	public static function app_open_url( $to = '' ) {
		$base = self::service_endpoint( self::APP_OPEN_PATH );
		if ( '' === $base || ! self::is_connected() ) {
			return '';
		}
		$store     = self::store_url();
		$timestamp = (string) time();
		$message   = $store . "\n" . $timestamp;
		$args      = array(
			'store' => rawurlencode( $store ),
			'ts'    => $timestamp,
		);
		if ( '' !== $to ) {
			$message   .= "\n" . $to;
			$args['to'] = rawurlencode( $to );
		}
		$args['sig'] = hash_hmac( 'sha256', $message, self::site_secret() );
		return add_query_arg( $args, $base );
	}

	/**
	 * Headers that sign one summary request (`GET /plugin/summary/woocommerce`):
	 * the store, a timestamp, and hex HMAC-SHA256 of "summary\n<store>\n<ts>"
	 * under the site secret. The label keeps it apart from the open-panel link.
	 *
	 * @return array Header name => value; empty when not connected.
	 */
	public static function summary_headers() {
		$secret = self::site_secret();
		if ( '' === $secret ) {
			return array();
		}
		$store     = self::store_url();
		$timestamp = (string) time();
		return array(
			'Accept'                   => 'application/json',
			'X-HomeVisioner-Store'     => $store,
			'X-HomeVisioner-Timestamp' => $timestamp,
			'X-HomeVisioner-Signature' => hash_hmac( 'sha256', "summary\n" . $store . "\n" . $timestamp, $secret ),
		);
	}

	/**
	 * Revoke the REST key WooCommerce issued for this connection, and only that one.
	 *
	 * The key is remembered by id (`rest_key_id`, set in claim()). Matching by
	 * description alone ("HomeVisioner - API (<date>)", as `/wc-auth` names it),
	 * as this used to, would also delete the keys of an earlier connection,
	 * another admin's, or anything else named "HomeVisioner".
	 *
	 * The description check stays as a second condition, so a wrong id can never
	 * delete a key that is not HomeVisioner's. With no id remembered (the key was
	 * not found at claim time) nothing is deleted; the merchant can revoke it
	 * under WooCommerce → Settings → Advanced → REST API. Deleting the row is
	 * what WooCommerce's own "Revoke" button does.
	 */
	public static function revoke_rest_keys() {
		global $wpdb;
		$connection = self::get();
		$key_id     = isset( $connection['rest_key_id'] ) ? absint( $connection['rest_key_id'] ) : 0;
		if ( 0 === $key_id ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce has no API to revoke a REST key; its own "Revoke" deletes the row the same way, and there is nothing to cache.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE key_id = %d AND description LIKE %s', $wpdb->prefix . 'woocommerce_api_keys', $key_id, '%' . $wpdb->esc_like( self::REST_APP_NAME ) . '%' ) );
	}

	/**
	 * The key WooCommerce issued during this connect, found without seeing it.
	 *
	 * The narrowest match the plugin can make on its own: issued after start()
	 * (id above the floor recorded there), for the admin completing the connect
	 * (WooCommerce issues the key to the user who approved the consent page,
	 * and the same user lands back here), read-only, with HomeVisioner in the
	 * description. The newest such key wins.
	 *
	 * @return int The key id, or 0 when none matches.
	 */
	private static function find_issued_rest_key() {
		global $wpdb;
		$floor = absint( get_option( self::KEY_FLOOR_OPTION, 0 ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce has no API to look up REST keys; a one-off read at connect time, which a cache would make stale.
		$key_id = $wpdb->get_var( $wpdb->prepare( "SELECT key_id FROM %i WHERE key_id > %d AND user_id = %d AND permissions = 'read' AND description LIKE %s ORDER BY key_id DESC LIMIT 1", $wpdb->prefix . 'woocommerce_api_keys', $floor, get_current_user_id(), '%' . $wpdb->esc_like( self::REST_APP_NAME ) . '%' ) );
		return absint( $key_id );
	}

	/** The largest REST key id so far, 0 when there are none. */
	private static function max_rest_key_id() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce has no API to look up REST keys; a one-off read at connect time, which a cache would make stale.
		return absint( $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(key_id) FROM %i', $wpdb->prefix . 'woocommerce_api_keys' ) ) );
	}

	/**
	 * Unpadded base64url (RFC 4648 §5), the encoding of the connect verifier
	 * and its SHA-256 challenge.
	 *
	 * @param string $bytes Raw bytes.
	 * @return string
	 */
	private static function base64url( $bytes ) {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- encodes random bytes and a hash for the connect handshake, not code.
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
	}
}
