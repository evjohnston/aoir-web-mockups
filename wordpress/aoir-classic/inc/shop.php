<?php
/**
 * AoIR merch from Fourthwall (shop.aoir.org), shown on aoir.org.
 *
 * shop.aoir.org can't be put in an iframe (Fourthwall only allows its own sites to frame it),
 * so products come from Fourthwall's Storefront API and are drawn here in the site's own style.
 * Payment, printing and shipping stay with Fourthwall: "Buy" opens the product there.
 *
 * Setup: Fourthwall dashboard → Settings → For developers → Storefront token (starts "ptkn_").
 * Paste it in Settings → AoIR shop. The token is public by design (it only reads the shop).
 *
 * Use: [aoir_shop collection="all" limit="8"], or the "Shop window" pattern.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

const AOIR_FOURTHWALL_API = 'https://storefront-api.fourthwall.com/v1';

function aoir_shop_settings() {
	return wp_parse_args( (array) get_option( 'aoir_shop', array() ), array(
		'token'    => '',
		'shop_url' => 'https://shop.aoir.org',
	) );
}

/**
 * Products in a Fourthwall collection, cached for an hour.
 *
 * @return array|WP_Error List of [name, url, image, price, currency].
 */
function aoir_shop_products( $collection = 'all' ) {
	$s = aoir_shop_settings();
	if ( ! $s['token'] ) {
		return new WP_Error( 'aoir_shop_token', __( 'Add the Fourthwall storefront token in Settings → AoIR shop.', 'aoir-classic' ) );
	}
	$key    = 'aoir_shop_' . md5( $collection . $s['token'] );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$url  = AOIR_FOURTHWALL_API . '/collections/' . rawurlencode( $collection ) . '/products?' . http_build_query( array( 'storefront_token' => $s['token'], 'size' => 50 ) );
	// Fourthwall's API refuses requests that identify as "WordPress" (403), so name ourselves.
	$resp = wp_remote_get( $url, array(
		'timeout'    => 10,
		'user-agent' => 'AoIR-site/' . AOIR_CLASSIC_VERSION . ' (+' . home_url( '/shop/' ) . ')',
		'headers'    => array( 'Accept' => 'application/json' ),
	) );
	$code = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
	if ( 200 !== $code ) {
		$why = is_wp_error( $resp ) ? $resp->get_error_message() : 'HTTP ' . $code . ( 401 === $code ? ' (the storefront token was not accepted)' : ( 404 === $code ? ' (no collection called "' . $collection . '")' : '' ) );
		return new WP_Error( 'aoir_shop_api', __( 'The shop could not be reached just now.', 'aoir-classic' ) . ' [' . $why . ']' );
	}
	$data = json_decode( wp_remote_retrieve_body( $resp ), true );
	$out  = array();
	$list = isset( $data['results'] ) ? $data['results'] : ( isset( $data['products'] ) ? $data['products'] : ( wp_is_numeric_array( $data ) ? $data : array() ) );
	foreach ( (array) $list as $p ) {
		$variant = isset( $p['variants'][0] ) ? $p['variants'][0] : array();
		$price   = isset( $variant['unitPrice']['value'] ) ? $variant['unitPrice']['value'] : ( isset( $variant['price']['value'] ) ? $variant['price']['value'] : null );
		$out[]   = array(
			'name'     => isset( $p['name'] ) ? $p['name'] : '',
			'url'      => trailingslashit( $s['shop_url'] ) . 'products/' . ( isset( $p['slug'] ) ? $p['slug'] : '' ),
			'image'    => isset( $p['images'][0]['url'] ) ? $p['images'][0]['url'] : '',
			'price'    => $price,
			'currency' => isset( $variant['unitPrice']['currency'] ) ? $variant['unitPrice']['currency'] : 'USD',
		);
	}
	set_transient( $key, $out, HOUR_IN_SECONDS );
	return $out;
}

add_shortcode( 'aoir_shop', function ( $atts ) {
	$a        = shortcode_atts( array( 'collection' => 'all', 'limit' => 8 ), $atts );
	$products = aoir_shop_products( sanitize_title( $a['collection'] ) );
	$shop     = aoir_shop_settings()['shop_url'];
	if ( is_wp_error( $products ) ) {
		$msg = current_user_can( 'manage_options' ) ? $products->get_error_message() . ' ' : __( 'Products are taking a moment to load.', 'aoir-classic' ) . ' ';
		return '<p class="aoir-shop-fallback">' . esc_html( $msg ) . '<a href="' . esc_url( $shop ) . '">' . esc_html__( 'Browse the shop', 'aoir-classic' ) . '</a></p>';
	}
	$products = array_slice( $products, 0, max( 1, (int) $a['limit'] ) );
	$html     = '<ul class="aoir-products">';
	foreach ( $products as $p ) {
		$price = null === $p['price'] ? '' : ( 'USD' === $p['currency'] ? '$' : $p['currency'] . ' ' ) . rtrim( rtrim( number_format( (float) $p['price'], 2 ), '0' ), '.' );
		$html .= '<li class="aoir-product">'
			. ( $p['image'] ? '<img src="' . esc_url( $p['image'] ) . '" alt="" loading="lazy" width="600" height="600">' : '' )
			. '<h3><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></h3>'
			. ( $price ? '<p class="aoir-price">' . esc_html( $price ) . '</p>' : '' )
			. '<a class="wp-element-button" href="' . esc_url( $p['url'] ) . '">' . esc_html__( 'Buy', 'aoir-classic' ) . '<span class="screen-reader-text">: ' . esc_html( $p['name'] ) . '</span></a>'
			. '</li>';
	}
	return $html . '</ul>';
} );

/* ----------------------------------------------------------- settings */

add_action( 'admin_init', function () {
	register_setting( 'aoir_shop', 'aoir_shop', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			delete_transient( 'aoir_shop_' . md5( 'all' . aoir_shop_settings()['token'] ) );
			return array(
				'token'    => sanitize_text_field( isset( $in['token'] ) ? $in['token'] : '' ),
				'shop_url' => esc_url_raw( isset( $in['shop_url'] ) ? $in['shop_url'] : 'https://shop.aoir.org' ),
			);
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_options_page( __( 'AoIR shop', 'aoir-classic' ), __( 'AoIR shop', 'aoir-classic' ), 'manage_options', 'aoir-shop', function () {
		$s = aoir_shop_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AoIR shop', 'aoir-classic' ); ?></h1>
			<p><?php esc_html_e( 'Shows products from the Fourthwall shop on aoir.org. Find the storefront token in Fourthwall: Settings → For developers. It starts with "ptkn_".', 'aoir-classic' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'aoir_shop' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="aoir-shop-token"><?php esc_html_e( 'Storefront token', 'aoir-classic' ); ?></label></th>
						<td><input id="aoir-shop-token" name="aoir_shop[token]" type="text" class="regular-text" value="<?php echo esc_attr( $s['token'] ); ?>"></td></tr>
					<tr><th scope="row"><label for="aoir-shop-url"><?php esc_html_e( 'Shop address', 'aoir-classic' ); ?></label></th>
						<td><input id="aoir-shop-url" name="aoir_shop[shop_url]" type="url" class="regular-text" value="<?php echo esc_attr( $s['shop_url'] ); ?>"></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	} );
} );
