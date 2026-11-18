<?php
/**
 * The figures on the plugin's admin page, read from the service.
 *
 * @package HomeVisioner
 */

defined( 'ABSPATH' ) || exit;

/**
 * A small summary for WooCommerce → HomeVisioner: plan, this period's usage
 * and two 30-day figures, as the HomeVisioner dashboard computes them.
 *
 * Read server to server from `GET <service>/plugin/summary/woocommerce`, signed
 * under the site secret (HomeVisioner_Connection::summary_headers()), only
 * when a store admin opens the page while the store is connected. The answer
 * is kept for five minutes in a transient, a failure for one minute, so the
 * page never waits on the service more than once in a while and never more
 * than five seconds.
 */
final class HomeVisioner_Summary {

	const ROUTE       = '/plugin/summary/woocommerce';
	const TTL         = 300;
	const FAILURE_TTL = 60;
	const TIMEOUT     = 5;

	/** Plan slugs the service sends; names other than Free stay English. */
	const PLANS = array( 'free', 'starter', 'growth', 'pro' );

	/**
	 * The summary, from the cache or the service.
	 *
	 * @return array {
	 *     @type string $status 'ok', 'not_installed' (the service no longer has
	 *                          this store) or 'unavailable'.
	 *     @type array  $data   With 'ok' only: see normalize().
	 * }
	 */
	public static function get() {
		$cached = get_transient( HomeVisioner_Connection::SUMMARY_TRANSIENT );
		if ( is_array( $cached ) && isset( $cached['status'] ) ) {
			return $cached;
		}
		$result = self::fetch();
		set_transient( HomeVisioner_Connection::SUMMARY_TRANSIENT, $result, 'ok' === $result['status'] ? self::TTL : self::FAILURE_TTL );
		return $result;
	}

	/**
	 * One request to the service.
	 *
	 * @return array See get().
	 */
	private static function fetch() {
		$service = HomeVisioner_Connection::service_url();
		$headers = HomeVisioner_Connection::summary_headers();
		if ( '' === $service || empty( $headers ) ) {
			return array( 'status' => 'unavailable' );
		}

		$response = wp_remote_get(
			$service . self::ROUTE,
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'headers'     => $headers,
			)
		);
		if ( is_wp_error( $response ) ) {
			return array( 'status' => 'unavailable' );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return array( 'status' => 'not_installed' );
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) || empty( $body['ok'] ) || ! isset( $body['summary'] ) || ! is_array( $body['summary'] ) ) {
			return array( 'status' => 'unavailable' );
		}

		$data = self::normalize( $body['summary'] );
		return null === $data ? array( 'status' => 'unavailable' ) : array(
			'status' => 'ok',
			'data'   => $data,
		);
	}

	/**
	 * The service's answer, reduced to plain values the page can print.
	 *
	 * @param array $summary The `summary` object of the response.
	 * @return array|null {
	 *     @type string   $store          The store as the service keys it, e.g. `shop.example.com`.
	 *     @type string   $plan           A slug from PLANS.
	 *     @type int      $used           Visualizations used this period.
	 *     @type int      $quota          Included visualizations this period.
	 *     @type int      $period_end     When the quota resets, Unix seconds; 0 when unknown.
	 *     @type int      $visualizations Completed visualizations, last 30 days.
	 *     @type int|null $shoppers       Distinct shopper emails, last 30 days; null when unknown.
	 * }
	 */
	public static function normalize( array $summary ) {
		$plan  = isset( $summary['plan'] ) && is_array( $summary['plan'] ) ? $summary['plan'] : array();
		$usage = isset( $summary['usage'] ) && is_array( $summary['usage'] ) ? $summary['usage'] : array();
		$last  = isset( $summary['last30Days'] ) && is_array( $summary['last30Days'] ) ? $summary['last30Days'] : array();
		$slug  = isset( $plan['slug'] ) ? (string) $plan['slug'] : '';
		if ( ! in_array( $slug, self::PLANS, true ) || ! isset( $usage['used'], $usage['includedQuota'], $last['visualizations'] ) ) {
			return null;
		}
		$period_end = isset( $usage['periodEnd'] ) ? strtotime( (string) $usage['periodEnd'] ) : false;
		return array(
			'store'          => isset( $summary['store'] ) ? sanitize_text_field( (string) $summary['store'] ) : '',
			'plan'           => $slug,
			'used'           => absint( $usage['used'] ),
			'quota'          => absint( $usage['includedQuota'] ),
			'period_end'     => false === $period_end ? 0 : (int) $period_end,
			'visualizations' => absint( $last['visualizations'] ),
			'shoppers'       => isset( $last['shoppers'] ) && is_numeric( $last['shoppers'] ) ? absint( $last['shoppers'] ) : null,
		);
	}

	/**
	 * The plan's name as the page shows it: "Free" in the site's language,
	 * Starter, Growth and Pro in English everywhere, as in every HomeVisioner
	 * admin.
	 *
	 * @param string $slug A slug from PLANS.
	 * @return string
	 */
	public static function plan_label( $slug ) {
		switch ( $slug ) {
			case 'starter':
				return 'Starter';
			case 'growth':
				return 'Growth';
			case 'pro':
				return 'Pro';
			default:
				return __( 'Free', 'homevisioner-ai-room-visualizer' );
		}
	}
}
