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
 * Use:
 *   [aoir_shop browse="yes"]               the whole shop, with Collection and Type buttons
 *                                          (?collection=slug&kind=slug; works without JavaScript)
 *   [aoir_shop collection="all" limit="8"] a plain grid of one collection; limit="0" shows all
 *
 * API (https://docs.fourthwall.com/open-api-docs/storefront.json):
 *   GET /v1/collections                  → { results: [ {id, name, slug, description} ], paging }
 *   GET /v1/collections/{slug}/products  → { results: [ product | bundle ], paging }
 *   Both are paged with ?page=0,1,… &size=…; paging.hasNextPage says whether to keep going.
 *   Products carry no category, so "Type" is worked out from the product name (aoir_shop_kinds()).
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

const AOIR_FOURTHWALL_API = 'https://storefront-api.fourthwall.com/v1';
const AOIR_SHOP_PAGE_SIZE = 50;  // per request; the loop follows paging.hasNextPage for the rest
const AOIR_SHOP_MAX_PAGES = 40;  // safety stop: 2,000 products

function aoir_shop_settings() {
	return wp_parse_args( (array) get_option( 'aoir_shop', array() ), array(
		'token'    => '',
		'shop_url' => 'https://shop.aoir.org',
	) );
}

/**
 * Transient key. Saving the settings bumps the generation, which drops every cached list at once.
 */
function aoir_shop_cache_key( $what ) {
	return 'aoir_shop_' . md5( (int) get_option( 'aoir_shop_cache_gen', 0 ) . '|' . aoir_shop_settings()['token'] . '|' . $what );
}

/**
 * Every page of a paged Storefront API list.
 *
 * @param string $path  For example "/collections" or "/collections/all/products".
 * @return array|WP_Error All the "results" items, in order.
 */
function aoir_shop_api_list( $path ) {
	$s   = aoir_shop_settings();
	$all = array();
	for ( $page = 0; $page < AOIR_SHOP_MAX_PAGES; $page++ ) {
		$url  = AOIR_FOURTHWALL_API . $path . '?' . http_build_query( array(
			'storefront_token' => $s['token'],
			'page'             => $page,
			'size'             => AOIR_SHOP_PAGE_SIZE,
		) );
		// Fourthwall's API refuses requests that identify as "WordPress" (403), so name ourselves.
		$resp = wp_remote_get( $url, array(
			'timeout'    => 10,
			'user-agent' => 'AoIR-site/' . AOIR_CLASSIC_VERSION . ' (+' . home_url( '/shop/' ) . ')',
			'headers'    => array( 'Accept' => 'application/json' ),
		) );
		$code = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
		if ( 200 !== $code ) {
			$why = is_wp_error( $resp ) ? $resp->get_error_message() : 'HTTP ' . $code . ( 401 === $code ? ' (the storefront token was not accepted)' : ( 404 === $code ? ' (nothing at ' . $path . ')' : '' ) );
			return new WP_Error( 'aoir_shop_api', __( 'The shop could not be reached just now.', 'aoir-classic' ) . ' [' . $why . ']', array( 'status' => $code ) );
		}
		$data = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'aoir_shop_api', __( 'The shop could not be reached just now.', 'aoir-classic' ) . ' [bad JSON from ' . $path . ']' );
		}
		$list = isset( $data['results'] ) ? $data['results'] : ( isset( $data['products'] ) ? $data['products'] : ( wp_is_numeric_array( $data ) ? $data : array() ) );
		$list = is_array( $list ) ? $list : array();
		$all  = array_merge( $all, $list );
		if ( isset( $data['paging']['hasNextPage'] ) ) {
			$more = (bool) $data['paging']['hasNextPage'];
		} elseif ( isset( $data['paging']['totalPages'] ) ) {
			$more = $page + 1 < (int) $data['paging']['totalPages'];
		} else {
			$more = count( $list ) >= AOIR_SHOP_PAGE_SIZE; // no paging info: a full page means there may be more
		}
		if ( ! $more || ! $list ) {
			break;
		}
	}
	return $all;
}

/**
 * The shop's collections (not including the built-in "all"), cached for an hour.
 *
 * @return array|WP_Error List of [slug, name, description].
 */
function aoir_shop_collections() {
	if ( ! aoir_shop_settings()['token'] ) {
		return new WP_Error( 'aoir_shop_token', __( 'Add the Fourthwall storefront token in Settings → AoIR shop.', 'aoir-classic' ) );
	}
	$key    = aoir_shop_cache_key( 'collections' );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$list = aoir_shop_api_list( '/collections' );
	if ( is_wp_error( $list ) ) {
		return $list;
	}
	$out = array();
	foreach ( $list as $c ) {
		$slug = isset( $c['slug'] ) ? sanitize_title( $c['slug'] ) : '';
		if ( ! $slug || 'all' === $slug || isset( $out[ $slug ] ) ) {
			continue;
		}
		$out[ $slug ] = array(
			'slug'        => $slug,
			'name'        => isset( $c['name'] ) && '' !== $c['name'] ? $c['name'] : $slug,
			'description' => isset( $c['description'] ) ? wp_strip_all_tags( $c['description'] ) : '',
		);
	}
	$out = array_values( $out );
	set_transient( $key, $out, HOUR_IN_SECONDS );
	return $out;
}

/**
 * Product types. Fourthwall's API has no category field, so a product's type comes from words in
 * its name; the first match wins. Change the list with the "aoir_shop_kinds" filter.
 *
 * @return array slug => [label, regex]. "bundle" and "other" are handled in aoir_shop_kind_of().
 */
function aoir_shop_kinds() {
	return apply_filters( 'aoir_shop_kinds', array(
		'bundles'    => array( __( 'Bundles', 'aoir-classic' ), '' ),
		'hoodies'    => array( __( 'Hoodies & sweatshirts', 'aoir-classic' ), '/\b(hoodies?|hoody|sweatshirts?|crew ?necks?|sweaters?|pullovers?)\b/i' ),
		'tees'       => array( __( 'T-shirts & tops', 'aoir-classic' ), '/\b(tees?|t-shirts?|tshirts?|shirts?|tanks?|polos?|long ?sleeves?)\b/i' ),
		'hats'       => array( __( 'Hats', 'aoir-classic' ), '/\b(hats?|caps?|beanies?)\b/i' ),
		'drinkware'  => array( __( 'Mugs & bottles', 'aoir-classic' ), '/\b(mugs?|tumblers?|bottles?|cups?|glass(es)?)\b/i' ),
		'bags'       => array( __( 'Bags', 'aoir-classic' ), '/\b(totes?|bags?|backpacks?|pouch(es)?)\b/i' ),
		'stickers'   => array( __( 'Stickers, patches & pins', 'aoir-classic' ), '/\b(stickers?|patch(es)?|pins?|magnets?|buttons?)\b/i' ),
		'prints'     => array( __( 'Prints & cards', 'aoir-classic' ), '/\b(posters?|prints?|postcards?|cards?)\b/i' ),
		'other'      => array( __( 'Other', 'aoir-classic' ), '' ),
	) );
}

function aoir_shop_kind_of( $name, $api_type ) {
	if ( 'BUNDLE' === $api_type ) {
		return 'bundles';
	}
	foreach ( aoir_shop_kinds() as $slug => $kind ) {
		if ( ! empty( $kind[1] ) && preg_match( $kind[1], $name ) ) {
			return $slug;
		}
	}
	return 'other';
}

/**
 * Products in a Fourthwall collection (every page of it), cached for an hour.
 *
 * @return array|WP_Error List of [name, slug, url, image, price, from, currency, kind, sold_out].
 */
function aoir_shop_products( $collection = 'all' ) {
	$s = aoir_shop_settings();
	if ( ! $s['token'] ) {
		return new WP_Error( 'aoir_shop_token', __( 'Add the Fourthwall storefront token in Settings → AoIR shop.', 'aoir-classic' ) );
	}
	$key    = aoir_shop_cache_key( 'products|' . $collection );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$list = aoir_shop_api_list( '/collections/' . rawurlencode( $collection ) . '/products' );
	if ( is_wp_error( $list ) ) {
		$data = $list->get_error_data();
		if ( isset( $data['status'] ) && 404 === $data['status'] ) {
			/* translators: %s: collection slug */
			return new WP_Error( 'aoir_shop_api', sprintf( __( 'There is no shop collection called "%s".', 'aoir-classic' ), $collection ) );
		}
		return $list;
	}
	$out  = array();
	$seen = array();
	foreach ( $list as $p ) {
		if ( ! is_array( $p ) ) {
			continue;
		}
		$slug = isset( $p['slug'] ) ? $p['slug'] : '';
		$id   = isset( $p['id'] ) ? $p['id'] : $slug;
		if ( '' === $slug || isset( $seen[ $id ] ) ) {
			continue;
		}
		$seen[ $id ] = true;
		$type        = isset( $p['type'] ) ? $p['type'] : 'PRODUCT';

		// Lowest price: bundles have one at the top level, products have one per variant.
		$prices   = array();
		$currency = '';
		if ( isset( $p['price']['value'] ) ) {
			$prices[] = (float) $p['price']['value'];
			$currency = isset( $p['price']['currency'] ) ? $p['price']['currency'] : '';
		}
		if ( ! empty( $p['variants'] ) && is_array( $p['variants'] ) ) {
			foreach ( $p['variants'] as $v ) {
				$money = isset( $v['unitPrice']['value'] ) ? $v['unitPrice'] : ( isset( $v['price']['value'] ) ? $v['price'] : null );
				if ( $money ) {
					$prices[] = (float) $money['value'];
					$currency = $currency ? $currency : ( isset( $money['currency'] ) ? $money['currency'] : '' );
				}
			}
		}
		$name  = isset( $p['name'] ) ? $p['name'] : $slug;
		$out[] = array(
			'name'     => $name,
			'slug'     => $slug,
			'url'      => trailingslashit( $s['shop_url'] ) . 'products/' . rawurlencode( $slug ),
			'image'    => isset( $p['images'][0]['url'] ) ? $p['images'][0]['url'] : '',
			'price'    => $prices ? min( $prices ) : null,
			'from'     => $prices && min( $prices ) < max( $prices ),
			'currency' => $currency ? $currency : 'USD',
			'kind'     => aoir_shop_kind_of( $name, $type ),
			'sold_out' => isset( $p['state']['type'] ) && 'SOLD_OUT' === $p['state']['type'],
		);
	}
	set_transient( $key, $out, HOUR_IN_SECONDS );
	return $out;
}

function aoir_shop_price( $p ) {
	if ( null === $p['price'] ) {
		return '';
	}
	$amount = ( 'USD' === $p['currency'] ? '$' : $p['currency'] . ' ' ) . rtrim( rtrim( number_format( (float) $p['price'], 2 ), '0' ), '.' );
	/* translators: %s: lowest price, e.g. "$33" */
	return $p['from'] ? sprintf( __( 'from %s', 'aoir-classic' ), $amount ) : $amount;
}

function aoir_shop_grid( $products ) {
	$html = '<ul class="aoir-products">';
	foreach ( $products as $p ) {
		$price = aoir_shop_price( $p );
		$html .= '<li class="aoir-product' . ( $p['sold_out'] ? ' is-sold-out' : '' ) . '" data-kind="' . esc_attr( $p['kind'] ) . '">'
			. ( $p['image'] ? '<img src="' . esc_url( $p['image'] ) . '" alt="" loading="lazy" width="600" height="600">' : '' )
			. '<h3><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></h3>'
			. ( $price ? '<p class="aoir-price">' . esc_html( $price ) . '</p>' : '' )
			. ( $p['sold_out']
				? '<p class="aoir-sold-out">' . esc_html__( 'Sold out', 'aoir-classic' ) . '</p>'
				: '<a class="wp-element-button" href="' . esc_url( $p['url'] ) . '">' . esc_html__( 'Buy', 'aoir-classic' ) . '<span class="screen-reader-text">: ' . esc_html( $p['name'] ) . '</span></a>' )
			. '</li>';
	}
	return $html . '</ul>';
}

/**
 * A row of Finder-style buttons. The current one is pressed (aria-current).
 *
 * @param string $label   Accessible name of the row.
 * @param array  $options slug => label. '' is the "All" button.
 * @param string $current Selected slug.
 * @param string $arg     Query argument the buttons set.
 */
function aoir_shop_filter_row( $label, $options, $current, $arg ) {
	$html = '<nav class="aoir-shop-filter" aria-label="' . esc_attr( $label ) . '"><span class="aoir-shop-filter-label" aria-hidden="true">' . esc_html( $label ) . ':</span><ul>';
	foreach ( $options as $slug => $text ) {
		$href  = '' === $slug ? remove_query_arg( $arg ) : add_query_arg( $arg, $slug );
		$href  = remove_query_arg( 'kind' === $arg ? array() : array( 'kind' ), $href ); // a new collection starts on "All types"
		$html .= '<li><a href="' . esc_url( $href . '#aoir-shop' ) . '"' . ( (string) $slug === (string) $current ? ' aria-current="true"' : '' ) . '>' . esc_html( $text ) . '</a></li>';
	}
	return $html . '</ul></nav>';
}

add_shortcode( 'aoir_shop', function ( $atts ) {
	$a      = shortcode_atts( array( 'collection' => 'all', 'limit' => '', 'browse' => 'no' ), $atts );
	$browse = in_array( strtolower( (string) $a['browse'] ), array( '1', 'yes', 'true', 'on' ), true );
	$limit  = '' === $a['limit'] ? ( $browse ? 0 : 8 ) : max( 0, (int) $a['limit'] );
	$shop   = aoir_shop_settings()['shop_url'];
	$fail   = function ( $err ) use ( $shop ) {
		$msg = current_user_can( 'manage_options' ) ? $err->get_error_message() . ' ' : __( 'Products are taking a moment to load.', 'aoir-classic' ) . ' ';
		return '<p class="aoir-shop-fallback">' . esc_html( $msg ) . '<a href="' . esc_url( $shop ) . '">' . esc_html__( 'Browse the shop', 'aoir-classic' ) . '</a></p>';
	};

	if ( ! $browse ) {
		$products = aoir_shop_products( sanitize_title( $a['collection'] ) );
		if ( is_wp_error( $products ) ) {
			return $fail( $products );
		}
		return aoir_shop_grid( $limit ? array_slice( $products, 0, $limit ) : $products );
	}

	/* ---- browse: Collection and Type buttons, chosen with ?collection= and ?kind= ---- */
	$collections = aoir_shop_collections();
	if ( is_wp_error( $collections ) ) {
		$collections = array(); // still show everything, just without collection buttons
	}
	$default = sanitize_title( $a['collection'] );
	$known   = array( 'all' => __( 'All items', 'aoir-classic' ) );
	foreach ( $collections as $c ) {
		$known[ $c['slug'] ] = $c['name'];
	}
	// Only collections the shop actually has, so query strings can't trigger arbitrary API calls.
	$asked   = isset( $_GET['collection'] ) && is_string( $_GET['collection'] ) ? sanitize_title( wp_unslash( $_GET['collection'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$current = isset( $known[ $asked ] ) ? $asked : ( isset( $known[ $default ] ) ? $default : 'all' );

	$products = aoir_shop_products( $current );
	if ( is_wp_error( $products ) ) {
		return $fail( $products );
	}

	// Type buttons: only the types present in this collection, in the order of aoir_shop_kinds().
	$counts = array();
	foreach ( $products as $p ) {
		$counts[ $p['kind'] ] = isset( $counts[ $p['kind'] ] ) ? $counts[ $p['kind'] ] + 1 : 1;
	}
	$kinds = array( '' => __( 'All types', 'aoir-classic' ) );
	foreach ( aoir_shop_kinds() as $slug => $kind ) {
		if ( isset( $counts[ $slug ] ) ) {
			$kinds[ $slug ] = $kind[0];
		}
	}
	$kind = isset( $_GET['kind'] ) && is_string( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$kind = isset( $kinds[ $kind ] ) ? $kind : '';
	if ( '' !== $kind ) {
		$products = array_values( array_filter( $products, function ( $p ) use ( $kind ) {
			return $p['kind'] === $kind;
		} ) );
	}
	$total = count( $products );
	if ( $limit ) {
		$products = array_slice( $products, 0, $limit );
	}

	// Collection buttons link to "?collection=slug"; "All items" is the default, so it clears the argument.
	$coll_opts = array();
	foreach ( $known as $slug => $name ) {
		$coll_opts[ $slug === $default ? '' : $slug ] = $name;
	}
	$html = '<div class="aoir-shop" id="aoir-shop">';
	if ( count( $coll_opts ) > 1 ) {
		$html .= aoir_shop_filter_row( __( 'Collection', 'aoir-classic' ), $coll_opts, $current === $default ? '' : $current, 'collection' );
	}
	if ( count( $kinds ) > 2 ) {
		$html .= aoir_shop_filter_row( __( 'Type', 'aoir-classic' ), $kinds, $kind, 'kind' );
	}
	$html .= '<p class="infobar aoir-shop-count" role="status"><span>'
		/* translators: %s: number of products */
		. esc_html( sprintf( _n( '%s item', '%s items', $total, 'aoir-classic' ), number_format_i18n( $total ) ) )
		. ( isset( $known[ $current ] ) && 'all' !== $current ? ' · ' . esc_html( $known[ $current ] ) : '' )
		. '</span><span><a href="' . esc_url( $shop ) . '">' . esc_html__( 'Open shop.aoir.org', 'aoir-classic' ) . '</a></span></p>';
	if ( $products ) {
		$html .= aoir_shop_grid( $products );
	} else {
		$html .= '<p class="aoir-shop-empty">' . esc_html__( 'Nothing here right now.', 'aoir-classic' ) . '</p>';
	}
	if ( $limit && $total > $limit ) {
		$html .= '<p class="aoir-shop-more"><a href="' . esc_url( trailingslashit( $shop ) . ( 'all' === $current ? '' : 'collections/' . rawurlencode( $current ) ) ) . '">' . esc_html__( 'See everything in the shop', 'aoir-classic' ) . '</a></p>';
	}
	return $html . '</div>';
} );

/* ----------------------------------------------------------- settings */

add_action( 'admin_init', function () {
	register_setting( 'aoir_shop', 'aoir_shop', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			// Saving (even unchanged) refreshes the products: every cached list is keyed on this number.
			update_option( 'aoir_shop_cache_gen', (int) get_option( 'aoir_shop_cache_gen', 0 ) + 1, false );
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
			<p><?php esc_html_e( 'Products refresh every hour. Save this page to refresh them now.', 'aoir-classic' ); ?></p>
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
