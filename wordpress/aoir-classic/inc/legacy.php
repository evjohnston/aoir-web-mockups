<?php
/**
 * Living with content imported from the old aoir.org (Divi) and with WordPress.com extras.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages imported from the old site are wrapped in Divi layout shortcodes
 * ([et_pb_section …][et_pb_text …]). Without Divi they print as raw code, so strip
 * them when the page is shown. The text inside stays. Also drop a first heading that
 * just repeats the page title, since the template already shows it.
 */
function aoir_strip_divi( $content ) {
	if ( false === strpos( $content, '[et_pb_' ) && false === strpos( $content, '[/et_pb_' ) ) {
		return $content;
	}
	$content = preg_replace( '/\[\/?et_pb_[^\]]*\]/', '', $content );
	$title   = get_the_title();
	if ( $title && preg_match( '/^\s*(?:<p>\s*<\/p>\s*)*<h[1-3][^>]*>(.*?)<\/h[1-3]>/is', $content, $m ) ) {
		$norm = function ( $s ) {
			return strtolower( preg_replace( '/[^a-z0-9]/i', '', html_entity_decode( wp_strip_all_tags( $s ) ) ) );
		};
		if ( $norm( $m[1] ) === $norm( $title ) ) {
			$content = substr( $content, strlen( $m[0] ) );
		}
	}
	return $content;
}
add_filter( 'the_content', 'aoir_strip_divi', 8 );

/** Shortcode blocks inside patterns and template parts (e.g. the home page search boxes). */
add_filter( 'render_block_core/shortcode', function ( $html ) {
	return do_shortcode( $html );
} );

/** Jetpack's "Share this" and "Like this" belong on news posts, not on pages. */
add_filter( 'sharing_show', function ( $show ) {
	return is_page() ? false : $show;
}, 20 );
add_filter( 'wpl_is_likes_visible', function ( $show ) {
	return is_page() ? false : $show;
}, 20 );

/* -------------------------------------------- tidy up imported posts */

/**
 * Posts that appear more than once with the same title and date (e.g. the export was
 * imported twice), keeping the oldest copy, plus WordPress's sample "Hello world!".
 *
 * @return int[] Post IDs that can go to the Trash.
 */
function aoir_duplicate_posts() {
	global $wpdb;
	$ids = $wpdb->get_col(
		"SELECT p.ID FROM {$wpdb->posts} p
		 JOIN {$wpdb->posts} q ON q.post_type = p.post_type AND q.post_title = p.post_title
		   AND q.post_date = p.post_date AND q.post_status = 'publish' AND q.ID < p.ID
		 WHERE p.post_type = 'post' AND p.post_status = 'publish'"
	);
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && 'publish' === $hello->post_status ) {
		$ids[] = $hello->ID;
	}
	return array_values( array_unique( array_map( 'intval', $ids ) ) );
}

add_action( 'admin_post_aoir_clean_posts', function () {
	check_admin_referer( 'aoir_clean_posts' );
	if ( ! current_user_can( 'delete_others_posts' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'aoir-classic' ) );
	}
	$n = 0;
	foreach ( aoir_duplicate_posts() as $id ) {
		if ( wp_trash_post( $id ) ) {
			$n++;
		}
	}
	wp_safe_redirect( add_query_arg( 'cleaned', $n, admin_url( 'themes.php?page=aoir-setup' ) ) );
	exit;
} );
