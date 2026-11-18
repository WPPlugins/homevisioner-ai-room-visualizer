<?php
/**
 * Lifecycle events sent to the service.
 *
 * @package HomeVisioner
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sends a signed event to `/webhooks/woocommerce` at the configured service
 * origin (HomeVisioner_Connection::WEBHOOK_PATH).
 *
 * Signed exactly like a native WooCommerce webhook — `X-WC-Webhook-Signature`
 * is base64 HMAC-SHA256 of the raw body — under the site secret, with the same
 * topic, delivery-id and source headers. The service verifies it before
 * reading the body.
 */
final class HomeVisioner_Events {

	/**
	 * Posts one signed lifecycle event to the service's webhook route.
	 *
	 * @param string $topic    e.g. `homevisioner.uninstalled`.
	 * @param array  $data     JSON-serialisable payload.
	 * @param bool   $blocking Wait for the answer. Uninstall does; deactivation does not.
	 * @return bool Whether the service accepted it (always true when not blocking).
	 */
	public static function send( $topic, array $data, $blocking = true ) {
		$url    = HomeVisioner_Connection::service_endpoint( HomeVisioner_Connection::WEBHOOK_PATH );
		$secret = HomeVisioner_Connection::site_secret();
		if ( '' === $url || '' === $secret ) {
			return false;
		}

		// When it happened, in Unix seconds, inside the signed body: the service
		// ignores an uninstall that arrives after the store has reconnected.
		$data['occurredAt'] = time();

		$body = wp_json_encode( $data );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the HMAC signature format of WooCommerce's own webhooks, not code.
		$signature = base64_encode( hash_hmac( 'sha256', $body, $secret, true ) );
		$response  = wp_remote_post(
			$url,
			array(
				'timeout'  => $blocking ? 10 : 2,
				'blocking' => $blocking,
				'headers'  => array(
					'Content-Type'             => 'application/json',
					'X-WC-Webhook-Signature'   => $signature,
					'X-WC-Webhook-Topic'       => $topic,
					'X-WC-Webhook-Delivery-ID' => wp_generate_uuid4(),
					'X-WC-Webhook-Source'      => trailingslashit( HomeVisioner_Connection::store_url() ),
				),
				'body'     => $body,
			)
		);

		if ( ! $blocking ) {
			return true;
		}
		return ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );
	}
}
