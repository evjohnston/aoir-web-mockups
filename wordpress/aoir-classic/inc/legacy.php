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

/**
 * Pages imported twice: same title and date as an older page. Returns duplicate ID => original ID.
 */
function aoir_duplicate_pages() {
	global $wpdb;
	$rows = $wpdb->get_results(
		"SELECT p.ID AS dup, MIN(q.ID) AS orig FROM {$wpdb->posts} p
		 JOIN {$wpdb->posts} q ON q.post_type = 'page' AND q.post_title = p.post_title
		   AND q.post_date = p.post_date AND q.post_status = 'publish' AND q.ID < p.ID
		 WHERE p.post_type = 'page' AND p.post_status = 'publish'
		 GROUP BY p.ID"
	);
	$out = array();
	foreach ( $rows as $r ) {
		$out[ (int) $r->dup ] = (int) $r->orig;
	}
	return $out;
}

add_action( 'admin_post_aoir_clean_posts', function () {
	check_admin_referer( 'aoir_clean_posts' );
	if ( ! current_user_can( 'delete_others_posts' ) || ! current_user_can( 'delete_others_pages' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'aoir-classic' ) );
	}
	$n = 0;
	foreach ( aoir_duplicate_posts() as $id ) {
		if ( wp_trash_post( $id ) ) {
			$n++;
		}
	}
	// Duplicate pages: first move any child pages that only exist under the duplicate onto
	// the original, then trash the duplicate (and the duplicate copies of children).
	$dupes = aoir_duplicate_pages();
	foreach ( $dupes as $dup => $orig ) {
		foreach ( get_pages( array( 'parent' => $dup, 'post_status' => 'publish' ) ) as $child ) {
			if ( ! isset( $dupes[ $child->ID ] ) ) {
				wp_update_post( array( 'ID' => $child->ID, 'post_parent' => $orig ) );
			}
		}
	}
	foreach ( array_keys( $dupes ) as $dup ) {
		if ( wp_trash_post( $dup ) ) {
			$n++;
		}
	}
	wp_safe_redirect( add_query_arg( 'cleaned', $n, admin_url( 'themes.php?page=aoir-setup' ) ) );
	exit;
} );

/**
 * Old addresses that should still land somewhere: /executive-committee/ (older menus) and
 * copies with "-2" in the address from the double import.
 */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
	if ( '' === $path ) {
		return;
	}
	$aliases = array( 'executive-committee' => 'executivecommittee', 'conference-papers' => 'spir', 'aoir-home-page' => '' );
	$parts   = explode( '/', $path );
	if ( isset( $aliases[ $parts[0] ] ) ) {
		$parts[0] = $aliases[ $parts[0] ];
	}
	$parts = array_map( function ( $seg ) {
		return preg_replace( '/-\d$/', '', $seg );
	}, array_filter( $parts, 'strlen' ) );
	$try   = implode( '/', $parts );
	if ( $try !== $path && ( '' === $try || 'spir' === $try || get_page_by_path( $try ) ) ) {
		wp_safe_redirect( home_url( '/' . ( $try ? $try . '/' : '' ) ), 301 );
		exit;
	}
} );

/* ------------------------------------------------- small content fixes */

/** "Uncategorized" says nothing; leave it out of category lists and post rows. */
add_filter( 'render_block_core/post-terms', function ( $html ) {
	$sep  = '<span class="wp-block-post-terms__separator">[^<]*</span>';
	$link = '<a [^>]*rel="tag"[^>]*>Uncategori[sz]ed</a>';
	// Remove the link with one separator: the one before it, or (if it comes first) the one after.
	$out = preg_replace( "#{$sep}{$link}#", '', $html, -1, $n );
	if ( ! $n ) {
		$out = preg_replace( "#{$link}(?:{$sep})?#", '', $html );
	}
	return $out;
} );
add_filter( 'render_block_core/categories', function ( $html ) {
	return preg_replace( '#<li class="cat-item[^"]*">\s*<a [^>]*>Uncategori[sz]ed</a>[^<]*</li>#', '', $html );
} );

/**
 * Pages copied from the old site wrote email addresses as plain text, sometimes in
 * brackets ("[codeofconduct@aoir.org]"). Make them clickable.
 */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_page() || false === strpos( $content, '@' ) ) {
		return $content;
	}
	$parts   = preg_split( '#(<[^>]+>)#', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
	$in_link = 0;
	foreach ( $parts as $i => $part ) {
		if ( '' !== $part && '<' === $part[0] ) {
			if ( preg_match( '#^<a\b#i', $part ) ) {
				$in_link++;
			} elseif ( preg_match( '#^</a>#i', $part ) ) {
				$in_link = max( 0, $in_link - 1 );
			}
			continue;
		}
		if ( ! $in_link ) {
			// Not Mastodon handles like @name@aoir.social (an @ right before the name).
			$parts[ $i ] = preg_replace_callback( '#(?<![@\w.%+-])\[?([A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,})\b\]?#', function ( $m ) {
				return '<a href="mailto:' . esc_attr( $m[1] ) . '">' . esc_html( $m[1] ) . '</a>';
			}, $part );
		}
	}
	return implode( '', $parts );
}, 20 );
