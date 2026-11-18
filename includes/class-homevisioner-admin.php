<?php
/**
 * The HomeVisioner page in WP admin.
 *
 * @package HomeVisioner
 */

defined( 'ABSPATH' ) || exit;

/**
 * One page under WooCommerce → HomeVisioner.
 *
 * Not connected: a "Connect store" card. Connected: a short summary (plan,
 * usage, the last 30 days) and an "Open HomeVisioner" button that opens the
 * full HomeVisioner panel in a new tab at the service, signed in through a
 * one-time link from WordPress (handle_open()). The panel is not framed here:
 * the WordPress.org guidelines do not allow a plugin's admin page to embed its
 * service in an iframe.
 */
final class HomeVisioner_Admin {

	const CAPABILITY = 'manage_woocommerce';
	const SLUG       = 'homevisioner';

	/**
	 * Panel pages a quick link may open. The service accepts only the same list
	 * (`APP_OPEN_PANEL_PAGES` in its routes/app-open.ts).
	 */
	const PANEL_PAGES = array( 'products', 'settings', 'analytics', 'billing' );

	/**
	 * The admin page's hook suffix, for loading its stylesheet there only.
	 *
	 * @var string
	 */
	private static $hook_suffix = '';

	/**
	 * Hooks the admin page, its stylesheet, its form and link handlers and the
	 * plugin-list link.
	 */
	public static function register() {
		// Priority 11: WooCommerce adds its setup-task count to the first
		// WooCommerce submenu item whose title starts with "Home"
		// (TaskLists::menu_task_count(), admin_menu at 10). Added after it, this
		// "HomeVisioner" item never carries WooCommerce's badge.
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_homevisioner_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_homevisioner_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_post_homevisioner_open', array( __CLASS__, 'handle_open' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( HOMEVISIONER_WC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds WooCommerce → HomeVisioner.
	 */
	public static function menu() {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'HomeVisioner', 'homevisioner-ai-room-visualizer' ),
			__( 'HomeVisioner', 'homevisioner-ai-room-visualizer' ),
			self::CAPABILITY,
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		self::$hook_suffix = is_string( $hook ) ? $hook : '';
	}

	/**
	 * The page's own stylesheet and script, local files, on this page only.
	 * The script asks before Disconnect; its text is in the form's
	 * `data-homevisioner-confirm` attribute.
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public static function enqueue( $hook_suffix ) {
		if ( '' === self::$hook_suffix || $hook_suffix !== self::$hook_suffix ) {
			return;
		}
		wp_enqueue_style( 'homevisioner-admin', plugins_url( 'css/admin.css', HOMEVISIONER_WC_FILE ), array(), HOMEVISIONER_WC_VERSION );
		wp_enqueue_script(
			'homevisioner-admin',
			plugins_url( 'js/admin.js', HOMEVISIONER_WC_FILE ),
			array(),
			HOMEVISIONER_WC_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Puts an "Open" link first in the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links The row's action links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Open', 'homevisioner-ai-room-visualizer' ) . '</a>'
		);
		return $links;
	}

	/**
	 * The "Connect store" form: sends the merchant to the service, which
	 * forwards them to WooCommerce's own consent page.
	 */
	public static function handle_connect() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'homevisioner-ai-room-visualizer' ), 403 );
		}
		check_admin_referer( 'homevisioner_connect' );

		$url = HomeVisioner_Connection::start_url();
		if ( is_wp_error( $url ) ) {
			self::redirect_with_error( $url->get_error_code() );
		}
		// To the service, which forwards to WooCommerce's own consent page on
		// this same store.
		self::redirect_to_service( $url );
	}

	/**
	 * The "Open HomeVisioner" button and the quick links (opened in a new tab):
	 * builds a fresh signed link to the panel and redirects to it.
	 *
	 * The link is valid for two minutes, so it is made here, on the click, and
	 * never printed into the page. `to` picks a panel page from PANEL_PAGES;
	 * anything else opens the dashboard.
	 */
	public static function handle_open() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'homevisioner-ai-room-visualizer' ), 403 );
		}
		check_admin_referer( 'homevisioner_open' );

		$to = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : '';
		if ( ! in_array( $to, self::PANEL_PAGES, true ) ) {
			$to = '';
		}

		$url = HomeVisioner_Connection::app_open_url( $to );
		if ( '' === $url ) {
			self::redirect_with_error( 'homevisioner_not_connected' );
		}
		self::redirect_to_service( $url );
	}

	/**
	 * Redirects to the HomeVisioner service with wp_safe_redirect(), allowing,
	 * for this one redirect only, the host of the configured service origin
	 * (HOMEVISIONER_SERVICE_URL) — never a host taken from the request. Any
	 * other target goes back to the plugin page with an error.
	 *
	 * @param string $url The service URL, built by HomeVisioner_Connection.
	 */
	private static function redirect_to_service( $url ) {
		$host  = HomeVisioner_Connection::service_host();
		$allow = static function ( $hosts ) use ( $host ) {
			$hosts   = (array) $hosts;
			$hosts[] = $host;
			return $hosts;
		};
		$valid = '';
		if ( '' !== $host ) {
			add_filter( 'allowed_redirect_hosts', $allow );
			$valid = wp_validate_redirect( $url, '' );
		}
		if ( '' === $valid ) {
			remove_filter( 'allowed_redirect_hosts', $allow );
			self::redirect_with_error( '' === $host ? 'homevisioner_no_service' : 'homevisioner_bad_redirect' );
		}
		wp_safe_redirect( $valid );
		remove_filter( 'allowed_redirect_hosts', $allow );
		exit;
	}

	/**
	 * The "Disconnect" form: tells the service, revokes the REST key and
	 * forgets the connection.
	 */
	public static function handle_disconnect() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'homevisioner-ai-room-visualizer' ), 403 );
		}
		check_admin_referer( 'homevisioner_disconnect' );

		HomeVisioner_Events::send( 'homevisioner.uninstalled', array( 'reason' => 'disconnect' ) );
		HomeVisioner_Connection::revoke_rest_keys();
		HomeVisioner_Connection::forget();

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	/**
	 * Back to the page with an error code. Only a code travels in the URL, never
	 * text, so a crafted link cannot put its own words on this admin page.
	 *
	 * @param string $code A WP_Error code from HomeVisioner_Connection, or a key of error_message().
	 */
	private static function redirect_with_error( $code ) {
		wp_safe_redirect(
			add_query_arg(
				array( 'homevisioner_error' => sanitize_key( $code ) ),
				admin_url( 'admin.php?page=' . self::SLUG )
			)
		);
		exit;
	}

	/**
	 * The message for an error code. Codes are HomeVisioner_Connection's
	 * WP_Error codes plus `homevisioner_cancelled` and
	 * `homevisioner_not_connected`; anything else (including a WordPress HTTP
	 * error from talking to the service, `homevisioner_bad_return` for a return
	 * from WooCommerce without a valid nonce and `homevisioner_bad_redirect` for
	 * a service URL off the service's host) gets the generic one.
	 *
	 * @param string $code Error code.
	 * @return string Translated message.
	 */
	private static function error_message( $code ) {
		switch ( $code ) {
			case 'homevisioner_no_service':
				return __( 'The HomeVisioner service address is not configured (HOMEVISIONER_SERVICE_URL).', 'homevisioner-ai-room-visualizer' );
			case 'homevisioner_no_https':
				return __( 'HomeVisioner needs the store to be served over HTTPS.', 'homevisioner-ai-room-visualizer' );
			case 'homevisioner_no_verifier':
				return __( 'There is no connection in progress. Start again.', 'homevisioner-ai-room-visualizer' );
			case 'homevisioner_claim_failed':
				return __( 'HomeVisioner could not complete the connection. Start again.', 'homevisioner-ai-room-visualizer' );
			case 'homevisioner_cancelled':
				return __( 'The connection was cancelled in WooCommerce.', 'homevisioner-ai-room-visualizer' );
			case 'homevisioner_not_connected':
				return __( 'HomeVisioner is not connected to this store yet. Connect your store first.', 'homevisioner-ai-room-visualizer' );
			default:
				return __( 'Something went wrong while connecting to HomeVisioner. Start again.', 'homevisioner-ai-room-visualizer' );
		}
	}

	/**
	 * The page: the connect card, or the summary once connected.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$error = '';
		// WooCommerce returns here after its consent page with `success=1|0`,
		// to the return address start_url() built, which carries a nonce.
		if ( isset( $_GET['homevisioner_connect'] ) && 'return' === sanitize_key( wp_unslash( $_GET['homevisioner_connect'] ) ) ) {
			$nonce = isset( $_GET[ HomeVisioner_Connection::RETURN_NONCE_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ HomeVisioner_Connection::RETURN_NONCE_ARG ] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, HomeVisioner_Connection::RETURN_NONCE_ACTION ) ) {
				$error = self::error_message( 'homevisioner_bad_return' );
			} elseif ( isset( $_GET['success'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['success'] ) ) ) {
				$claimed = HomeVisioner_Connection::claim();
				if ( is_wp_error( $claimed ) ) {
					$error = self::error_message( $claimed->get_error_code() );
				}
			} else {
				$error = self::error_message( 'homevisioner_cancelled' );
			}
		}
		// Only picks which fixed message to show; see redirect_with_error().
		if ( isset( $_GET['homevisioner_error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, see above.
			$error = self::error_message( sanitize_key( wp_unslash( $_GET['homevisioner_error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, see above.
		}

		echo '<div class="wrap homevisioner-admin">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'HomeVisioner', 'homevisioner-ai-room-visualizer' ) . '</h1>';
		echo '<hr class="wp-header-end" />';

		if ( '' !== $error ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
		}

		if ( HomeVisioner_Connection::is_connected() ) {
			self::render_connected();
		} else {
			self::render_connect();
		}

		echo '</div>';
	}

	/**
	 * Not connected: what connecting grants, and the "Connect store" button.
	 */
	private static function render_connect() {
		$service_missing = '' === HomeVisioner_Connection::service_url();
		echo '<div class="homevisioner-card homevisioner-hero">';
		echo '<h2>' . esc_html__( 'Show your products in your customers’ rooms', 'homevisioner-ai-room-visualizer' ) . '</h2>';
		echo '<p>' . esc_html__( 'Connecting gives HomeVisioner read-only access, through WooCommerce’s own REST API consent screen, to your product catalog and to your orders (billing email included) for the analytics you see in HomeVisioner. Nothing in your store is changed.', 'homevisioner-ai-room-visualizer' ) . '</p>';
		if ( $service_missing ) {
			echo '<p><strong>' . esc_html__( 'The HomeVisioner service address is not configured (HOMEVISIONER_SERVICE_URL).', 'homevisioner-ai-room-visualizer' ) . '</strong></p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="homevisioner_connect" />';
		wp_nonce_field( 'homevisioner_connect' );
		submit_button( __( 'Connect store', 'homevisioner-ai-room-visualizer' ), 'primary button-hero', 'submit', false, $service_missing ? array( 'disabled' => 'disabled' ) : array() );
		echo '</form></div>';
	}

	/**
	 * The admin-post link that opens the panel, or one of its pages, in a new tab.
	 *
	 * @param string $to '' for the dashboard, or a page from PANEL_PAGES.
	 * @return string
	 */
	private static function open_url( $to = '' ) {
		$args = array( 'action' => 'homevisioner_open' );
		if ( '' !== $to ) {
			$args['to'] = $to;
		}
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'homevisioner_open' );
	}

	/**
	 * Connected: the summary, the "Open HomeVisioner" button and quick links,
	 * and "Disconnect".
	 */
	private static function render_connected() {
		$summary  = HomeVisioner_Summary::get();
		$data     = 'ok' === $summary['status'] ? $summary['data'] : null;
		$host     = null !== $data && '' !== $data['store'] ? $data['store'] : wp_parse_url( HomeVisioner_Connection::store_url(), PHP_URL_HOST );
		$new_tab  = '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'homevisioner-ai-room-visualizer' ) . '</span>';
		$links    = array(
			'products'  => __( 'Products', 'homevisioner-ai-room-visualizer' ),
			'settings'  => __( 'Settings', 'homevisioner-ai-room-visualizer' ),
			'analytics' => __( 'Analytics', 'homevisioner-ai-room-visualizer' ),
			'billing'   => __( 'Billing', 'homevisioner-ai-room-visualizer' ),
		);

		if ( 'not_installed' === $summary['status'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'HomeVisioner no longer has access to this store. Disconnect below, then connect again.', 'homevisioner-ai-room-visualizer' ) . '</p></div>';
		}

		echo '<div class="homevisioner-card homevisioner-hero">';
		if ( 'not_installed' !== $summary['status'] ) {
			echo '<p class="homevisioner-status"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ';
			/* translators: %s: the store's address, e.g. shop.example.com */
			echo esc_html( sprintf( __( 'Connected to %s', 'homevisioner-ai-room-visualizer' ), (string) $host ) );
			echo '</p>';
		}
		echo '<h2>' . esc_html__( 'Your AI room visualizer', 'homevisioner-ai-room-visualizer' ) . '</h2>';
		echo '<p>' . esc_html__( 'Products, button settings, analytics and your plan are managed in the HomeVisioner panel. It opens in a new tab, signed in from WordPress.', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '<p class="homevisioner-actions">';
		echo '<a class="button button-primary button-hero" href="' . esc_url( self::open_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open HomeVisioner', 'homevisioner-ai-room-visualizer' ) . ' <span class="dashicons dashicons-external" aria-hidden="true"></span>' . $new_tab . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $new_tab is built from esc_html__() above.
		echo '</p>';
		echo '<ul class="homevisioner-links">';
		foreach ( $links as $page => $label ) {
			echo '<li><a href="' . esc_url( self::open_url( $page ) ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . $new_tab . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $new_tab is built from esc_html__() above.
		}
		echo '</ul>';
		echo '</div>';

		if ( null !== $data ) {
			self::render_figures( $data );
		} elseif ( 'unavailable' === $summary['status'] ) {
			echo '<p class="homevisioner-quiet">' . esc_html__( 'Summary unavailable right now.', 'homevisioner-ai-room-visualizer' ) . '</p>';
		}

		// js/admin.js asks with this text before the form is sent.
		echo '<form class="homevisioner-disconnect" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-homevisioner-confirm="' . esc_attr__( 'Disconnect HomeVisioner? The button disappears from your product pages.', 'homevisioner-ai-room-visualizer' ) . '">';
		echo '<input type="hidden" name="action" value="homevisioner_disconnect" />';
		wp_nonce_field( 'homevisioner_disconnect' );
		submit_button( __( 'Disconnect', 'homevisioner-ai-room-visualizer' ), 'link-delete', 'submit', false );
		echo '</form>';
	}

	/**
	 * The three cards: plan and usage, visualizations and leads in the last 30
	 * days. The same figures, and the same words, as the panel's dashboard.
	 *
	 * @param array $data HomeVisioner_Summary::normalize() output.
	 */
	private static function render_figures( array $data ) {
		$quota   = $data['quota'];
		$used    = $data['used'];
		$percent = $quota > 0 ? min( 100, (int) round( $used / $quota * 100 ) ) : 0;
		$extras  = $used > $quota ? $used - $quota : 0;

		echo '<div class="homevisioner-grid">';

		echo '<div class="homevisioner-card homevisioner-stat">';
		echo '<p class="homevisioner-eyebrow">' . esc_html__( 'Plan', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '<p class="homevisioner-value">' . esc_html( HomeVisioner_Summary::plan_label( $data['plan'] ) ) . '</p>';
		echo '<p class="homevisioner-label">' . esc_html__( 'Included visualizations', 'homevisioner-ai-room-visualizer' ) . ' <strong>' . esc_html( number_format_i18n( min( $used, $quota ) ) . ' / ' . number_format_i18n( $quota ) ) . '</strong></p>';
		echo '<progress class="homevisioner-meter" max="100" value="' . esc_attr( (string) $percent ) . '">' . esc_html( number_format_i18n( $percent ) . '%' ) . '</progress>';
		if ( $extras > 0 ) {
			/* translators: %s: number of visualizations used beyond the plan's included ones */
			echo '<p class="homevisioner-note">' . esc_html( sprintf( _n( '+%s extra visualization', '+%s extra visualizations', $extras, 'homevisioner-ai-room-visualizer' ), number_format_i18n( $extras ) ) ) . '</p>';
		}
		if ( $data['period_end'] > 0 ) {
			/* translators: %s: a date, in the site's date format */
			echo '<p class="homevisioner-note">' . esc_html( sprintf( __( 'Resets on %s', 'homevisioner-ai-room-visualizer' ), wp_date( get_option( 'date_format' ), $data['period_end'] ) ) ) . '</p>';
		}
		echo '</div>';

		echo '<div class="homevisioner-card homevisioner-stat">';
		echo '<p class="homevisioner-eyebrow">' . esc_html__( 'Last 30 days', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '<p class="homevisioner-value">' . esc_html( number_format_i18n( $data['visualizations'] ) ) . '</p>';
		echo '<p class="homevisioner-label">' . esc_html__( 'Total visualizations', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '</div>';

		echo '<div class="homevisioner-card homevisioner-stat">';
		echo '<p class="homevisioner-eyebrow">' . esc_html__( 'Last 30 days', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '<p class="homevisioner-value">' . esc_html( null === $data['shoppers'] ? '–' : number_format_i18n( $data['shoppers'] ) ) . '</p>';
		echo '<p class="homevisioner-label">' . esc_html__( 'Leads', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '<p class="homevisioner-note">' . esc_html__( 'Email addresses collected by the app.', 'homevisioner-ai-room-visualizer' ) . '</p>';
		echo '</div>';

		echo '</div>';
	}
}
