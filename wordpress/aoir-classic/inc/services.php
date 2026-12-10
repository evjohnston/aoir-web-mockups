<?php
/**
 * AIR-L (lists.aoir.org, Mailman 3), until its archive and settings move onto aoir.org.
 *
 * SPIR has moved: see the aoir-spir plugin. For AIR-L, the theme shows the latest
 * threads from the list's feed and a search box; the move to native pages needs
 * access to Mailman's REST API (see wordpress/MIGRATION.md).
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

/** Feeds and links used by the patterns. */
function aoir_services() {
	return array(
		'airl' => array(
			'feed'          => 'https://lists.aoir.org/archives/list/air-l@lists.aoir.org/feed/',
			'archive'       => 'https://lists.aoir.org/archives/list/air-l@lists.aoir.org/',
			'latest'        => 'https://lists.aoir.org/archives/list/air-l@lists.aoir.org/latest',
			'search'        => 'https://lists.aoir.org/archives/search',
			'info'          => 'https://lists.aoir.org/postorius/lists/air-l.lists.aoir.org/',
			'subscriptions' => 'https://lists.aoir.org/postorius/accounts/subscriptions/',
			'profile'       => 'https://lists.aoir.org/user-profile/',
			'signup'        => 'https://lists.aoir.org/accounts/signup/?next=/postorius/lists/air-l.lists.aoir.org/',
			'post'          => 'mailto:air-l@lists.aoir.org',
		),
	);
}

/** AIR-L moves fast: refresh its feed hourly instead of WordPress's default 12 hours. */
add_filter( 'wp_feed_cache_transient_lifetime', function ( $lifetime, $filename ) {
	$s = aoir_services();
	foreach ( array( $s['airl']['feed'] ) as $url ) {
		if ( md5( $url ) === $filename ) {
			return HOUR_IN_SECONDS;
		}
	}
	return $lifetime;
}, 10, 2 );

/** Tidy feed output: drop the "[Air-L]" subject prefix and use https links. */
add_filter( 'render_block_core/rss', function ( $html, $block ) {
	$url = isset( $block['attrs']['feedURL'] ) ? $block['attrs']['feedURL'] : '';
	if ( false !== strpos( $url, 'lists.aoir.org' ) ) {
		$html = str_replace( array( '[Air-L] ', '[Air-l] ', '[AIR-L] ' ), '', $html );
		$html = str_replace( 'http://lists.aoir.org/', 'https://lists.aoir.org/', $html );
	}
	return $html;
}, 10, 2 );

/**
 * [aoir_search service="airl|spir" label="…"]: a small GET search form that
 * opens results on the AIR-L archive or SPIR. Used by the patterns.
 */
add_shortcode( 'aoir_search', function ( $atts ) {
	static $n = 0;
	$n++;
	$atts = shortcode_atts( array( 'service' => 'airl', 'label' => '' ), $atts );
	$s    = aoir_services();
	if ( 'spir' === $atts['service'] ) {
		$action = get_post_type_archive_link( 'spir_paper' ) ?: home_url( '/spir/' ); // aoir-spir plugin
		$field  = 'q';
		$hidden = '';
		$label  = $atts['label'] ? $atts['label'] : __( 'Search conference papers', 'aoir-classic' );
	} else {
		$action = $s['airl']['search'];
		$field  = 'q';
		$hidden = '<input type="hidden" name="mlist" value="air-l@lists.aoir.org">';
		$label  = $atts['label'] ? $atts['label'] : __( 'Search the AIR-L archive', 'aoir-classic' );
	}
	$id = 'aoir-search-' . $n;
	return '<form class="aoir-search" role="search" method="get" action="' . esc_url( $action ) . '">'
		. '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>'
		. '<span class="aoir-search-row"><input id="' . esc_attr( $id ) . '" type="search" name="' . esc_attr( $field ) . '" required>'
		. $hidden
		. '<button type="submit" class="wp-element-button">' . esc_html__( 'Find', 'aoir-classic' ) . '</button></span>'
		. ( 'spir' === $atts['service'] ? '' : '<span class="screen-reader-text">' . esc_html__( '(results open on lists.aoir.org)', 'aoir-classic' ) . '</span>' )
		. '</form>';
} );
