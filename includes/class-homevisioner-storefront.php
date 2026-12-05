<?php
/**
 * The storefront script on product pages.
 *
 * @package HomeVisioner
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints the widget script and the product it is about, on single product
 * pages only.
 *
 * The widget (services/woocommerce-integration/src/widget) is loaded from the
 * configured service origin (HomeVisioner_Connection::WIDGET_PATH), so a
 * widget change ships with a service deploy and no plugin update. It reads
 * the product from the `#homevisioner-product` JSON block printed here, and the chosen variation from WooCommerce's own
 * `found_variation` event. The service resolves the id again under the store's
 * REST key before generating anything, so the block is a claim, not a fact.
 *
 * The script's URL carries the store's public storefront token, and the widget
 * talks to the origin that served it. A JavaScript optimiser can rewrite that
 * URL: WP Rocket's "Minify JavaScript" copies the file into the shop's own
 * cache and drops the query string, after which the widget knew neither and
 * showed no button to any visitor who was not logged in. Two defences, both
 * needed: the tag asks optimisers to leave it alone (exclude_from_minify(),
 * script_tag()), and a `#homevisioner-config` JSON block repeats the
 * token and the service origin for the widget to fall back on (print_config()).
 */
final class HomeVisioner_Storefront {

	const HANDLE = 'homevisioner-widget';

	/**
	 * Hooks the script and the product block.
	 */
	public static function register() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		// Priority 5: above the footer scripts, which WordPress prints at 20.
		add_action( 'wp_footer', array( __CLASS__, 'print_config' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'print_product' ), 5 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'script_tag' ), 10, 2 );
		// WP Rocket: keep the file at the service instead of a local minified copy.
		add_filter( 'rocket_minify_excluded_external_js', array( __CLASS__, 'exclude_from_minify' ) );
		add_filter( 'rocket_exclude_js', array( __CLASS__, 'exclude_from_minify' ) );
	}

	/**
	 * Marks the widget's tag for the optimisers that read a tag attribute:
	 * `data-no-minify` (WP Rocket), `data-no-optimize` (LiteSpeed Cache). The
	 * script may still be deferred or delayed; only its URL has to survive.
	 *
	 * @param string $tag    The script tag WordPress is about to print.
	 * @param string $handle The handle it was enqueued under.
	 * @return string
	 */
	public static function script_tag( $tag, $handle ) {
		if ( self::HANDLE !== $handle || ! is_string( $tag ) || false !== strpos( $tag, 'data-no-minify' ) ) {
			return $tag;
		}
		$marked = preg_replace( '/\ssrc=/', ' data-no-minify="1" data-no-optimize="1" src=', $tag, 1 );
		return is_string( $marked ) ? $marked : $tag;
	}

	/**
	 * Adds the service's host to WP Rocket's lists of JavaScript it does not
	 * minify or combine.
	 *
	 * @param array $excluded Hosts or URL patterns already excluded.
	 * @return array
	 */
	public static function exclude_from_minify( $excluded ) {
		$host = (string) wp_parse_url( HomeVisioner_Connection::service_url(), PHP_URL_HOST );
		if ( '' === $host ) {
			return $excluded;
		}
		$excluded   = is_array( $excluded ) ? $excluded : array();
		$excluded[] = $host;
		return $excluded;
	}

	/**
	 * Prints the `#homevisioner-config` JSON block: the storefront token and the
	 * service origin, for a widget whose own URL no longer says them. The token
	 * is public by construction (it is in the script URL too) and identifies the
	 * store rather than authorising anything.
	 */
	public static function print_config() {
		$service = HomeVisioner_Connection::service_url();
		if ( ! self::current_product() || '' === $service ) {
			return;
		}
		$connection = HomeVisioner_Connection::get();

		wp_print_inline_script_tag(
			(string) wp_json_encode(
				array(
					'token' => (string) $connection['storefront_token'],
					'api'   => $service,
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
			),
			array(
				'type' => 'application/json',
				'id'   => 'homevisioner-config',
			)
		);
	}

	/**
	 * The product of a single product page while the store is connected.
	 *
	 * @return WC_Product|null
	 */
	private static function current_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! HomeVisioner_Connection::is_connected() ) {
			return null;
		}
		$product = wc_get_product( get_queried_object_id() );
		return $product instanceof WC_Product ? $product : null;
	}

	/**
	 * Enqueues the widget script, served by the service, on product pages.
	 */
	public static function enqueue() {
		if ( ! self::current_product() ) {
			return;
		}
		$widget = HomeVisioner_Connection::service_endpoint( HomeVisioner_Connection::WIDGET_PATH );
		if ( '' === $widget ) {
			return;
		}
		$connection = HomeVisioner_Connection::get();

		$src = add_query_arg( 'token', rawurlencode( $connection['storefront_token'] ), $widget );
		// `null` version: the service sets its own cache headers, and a `?ver=`
		// would only defeat them.
		wp_enqueue_script(
			self::HANDLE,
			$src,
			array( 'jquery' ),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the service versions and caches the script itself, see above.
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Prints the `#homevisioner-product` JSON block the widget reads.
	 */
	public static function print_product() {
		$product = self::current_product();
		if ( ! $product ) {
			return;
		}

		$data = array(
			'id'           => $product->get_id(),
			// The id as a string, as the first widget read it. Kept for it.
			'productId'    => (string) $product->get_id(),
			'type'         => $product->get_type(),
			'name'         => $product->get_name(),
			'image'        => self::image_url( $product->get_image_id() ),
			'url'          => (string) get_permalink( $product->get_id() ),
			'currency'     => get_woocommerce_currency(),
			'price'        => (string) $product->get_price(),
			'purchasable'  => $product->is_purchasable(),
			'inStock'      => $product->is_in_stock(),
			'addToCartUrl' => WC_AJAX::get_endpoint( 'add_to_cart' ),
			'cartUrl'      => wc_get_cart_url(),
			'variations'   => $product instanceof WC_Product_Variable ? self::variations( $product ) : array(),
		);

		// JSON_HEX_* keep `</script>` and friends from ending the block early.
		wp_print_inline_script_tag(
			(string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ),
			array(
				'type' => 'application/json',
				'id'   => 'homevisioner-product',
			)
		);
	}

	/** At most this many variations go into the block; see variations(). */
	const MAX_VARIATIONS = 100;

	/**
	 * The variations a shopper can pick, as WooCommerce's own variation form
	 * offers them (`get_available_variations()`: hidden and, when the store hides
	 * them, out-of-stock variations are left out).
	 *
	 * Capped at MAX_VARIATIONS to keep the product page small: a product with
	 * hundreds of variations would otherwise add tens of kilobytes to every view.
	 * The widget still follows WooCommerce's `found_variation` event for a
	 * variation beyond the cap.
	 *
	 * @param WC_Product_Variable $product The product.
	 * @return array[]
	 */
	private static function variations( WC_Product_Variable $product ) {
		$out = array();
		foreach ( array_slice( $product->get_available_variations( 'objects' ), 0, self::MAX_VARIATIONS ) as $variation ) {
			if ( ! $variation instanceof WC_Product_Variation ) {
				continue;
			}
			// The same array get_available_variations() puts under `attributes`:
			// `attribute_pa_color => red`, '' where the variation takes any value.
			$attributes = $variation->get_variation_attributes();
			$out[]      = array(
				'id'          => $variation->get_id(),
				'attributes'  => $attributes,
				'label'       => self::variation_label( $attributes ),
				// A variation without its own image falls back to the product's, as on the product page.
				'image'       => self::image_url( $variation->get_image_id() ),
				'price'       => (string) $variation->get_price(),
				'inStock'     => $variation->is_in_stock(),
				'purchasable' => $variation->is_purchasable(),
			);
		}
		return $out;
	}

	/**
	 * "Red / M": the display names of a variation's attribute values, in order.
	 * Taxonomy attributes (`pa_*`) store a term slug, shown as the term's name;
	 * custom attributes store the value itself. An attribute the variation leaves
	 * open ("Any Size") adds nothing.
	 *
	 * @param array $attributes `attribute_<name> => value`.
	 * @return string
	 */
	private static function variation_label( array $attributes ) {
		$parts = array();
		foreach ( $attributes as $key => $value ) {
			$value = (string) $value;
			if ( '' === $value ) {
				continue;
			}
			$taxonomy = (string) substr( $key, strlen( 'attribute_' ) );
			if ( taxonomy_exists( $taxonomy ) ) {
				$term    = get_term_by( 'slug', $value, $taxonomy );
				$parts[] = $term && ! is_wp_error( $term ) ? $term->name : $value;
			} else {
				$parts[] = $value;
			}
		}
		return implode( ' / ', $parts );
	}

	/**
	 * Full-size URL of an attachment, or '' when there is none.
	 *
	 * @param int|string $attachment_id Attachment id; 0 or '' for none.
	 * @return string
	 */
	private static function image_url( $attachment_id ) {
		if ( ! $attachment_id ) {
			return '';
		}
		return (string) wp_get_attachment_image_url( $attachment_id, 'full' );
	}
}
