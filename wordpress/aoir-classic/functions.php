<?php
/**
 * AoIR Classic theme.
 *
 * Most of the theme lives in theme.json, templates/, parts/ and patterns/.
 * This file adds what those can't: window title bars, block styles,
 * the Members-only block and its settings, and feed tweaks for AIR-L and SPIR.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

define( 'AOIR_CLASSIC_VERSION', '0.2.8' );

require_once __DIR__ . '/inc/members.php';
require_once __DIR__ . '/inc/services.php';
require_once __DIR__ . '/inc/shop.php';
require_once __DIR__ . '/inc/photos.php';
require_once __DIR__ . '/inc/wildapricot.php';
require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/legacy.php';

/* ------------------------------------------------------------------ setup */

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_editor_style( array( 'style.css', 'assets/editor.css' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'aoir-classic', get_stylesheet_uri(), array(), AOIR_CLASSIC_VERSION );
	wp_enqueue_script( 'aoir-classic', get_theme_file_uri( 'assets/windows.js' ), array(), AOIR_CLASSIC_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	// "Take me back": past aoir.org designs. Turn off with add_filter( 'aoir_time_machine', '__return_false' ).
	if ( apply_filters( 'aoir_time_machine', true ) ) {
		wp_enqueue_script( 'aoir-timemachine', get_theme_file_uri( 'assets/timemachine/timemachine.js' ), array(), AOIR_CLASSIC_VERSION, array( 'in_footer' => true ) );
	}
} );

/* --------------------------------------------------------- block styles */

add_action( 'init', function () {
	$styles = array(
		'core/group'      => array(
			'window' => __( 'Window', 'aoir-classic' ),
			'note'   => __( 'Note (alert window)', 'aoir-classic' ),
			'band'   => __( 'Dithered band', 'aoir-classic' ),
			'inset'  => __( 'Inset box', 'aoir-classic' ),
		),
		'core/paragraph'  => array(
			'chip' => __( 'Chip', 'aoir-classic' ),
			'slab' => __( 'Slab', 'aoir-classic' ),
		),
		'core/list'       => array( 'ruled' => __( 'Ruled', 'aoir-classic' ) ),
		'core/table'      => array( 'finder' => __( 'Finder list', 'aoir-classic' ) ),
		'core/rss'        => array( 'finder' => __( 'Finder list', 'aoir-classic' ) ),
		'core/button'     => array( 'default-action' => __( 'Default (ringed)', 'aoir-classic' ) ),
		'core/navigation' => array( 'desktop-icons' => __( 'Desktop icons', 'aoir-classic' ) ),
		'core/image'      => array(
			'plain'         => __( 'No border', 'aoir-classic' ),
			'window-header' => __( 'Window header picture', 'aoir-classic' ),
		),
	);
	foreach ( $styles as $block => $list ) {
		foreach ( $list as $name => $label ) {
			register_block_style( $block, array( 'name' => $name, 'label' => $label ) );
		}
	}

	register_block_pattern_category( 'aoir', array( 'label' => __( 'AoIR', 'aoir-classic' ) ) );
	register_block_pattern_category( 'aoir-members', array( 'label' => __( 'AoIR members area', 'aoir-classic' ) ) );

	register_block_type( __DIR__ . '/blocks/members-only' );
} );

/* --------------------------------------------------------- window chrome */

/**
 * Title bar text for a window. The block's List View name is the title;
 * %title% means the current post's title and %section% its top-level page.
 */
function aoir_window_title( $name ) {
	if ( '' === $name ) {
		return '';
	}
	$post = get_queried_object();
	$title = $post instanceof WP_Post ? get_the_title( $post ) : wp_get_document_title();
	$section = $title;
	if ( $post instanceof WP_Post && $post->post_parent ) {
		$ancestors = get_post_ancestors( $post );
		$section   = get_the_title( end( $ancestors ) );
	} elseif ( is_home() || is_singular( 'post' ) || is_category() || is_tag() ) {
		$section = __( 'News', 'aoir-classic' );
	}
	return strtr( $name, array( '%title%' => $title, '%section%' => $section ) );
}

/**
 * Groups styled Window or Note get a title bar (with a windowshade button)
 * and a body wrapper. Done at render time so editors only see a plain Group.
 */
add_filter( 'render_block_core/group', function ( $html, $block ) {
	$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( ! preg_match( '/\bis-style-(window|note)\b/', $class ) ) {
		return $html;
	}
	static $n = 0;
	$n++;
	$id    = 'aoir-win-' . $n;
	$name  = isset( $block['attrs']['metadata']['name'] ) ? $block['attrs']['metadata']['name'] : '';
	$title = aoir_window_title( $name );

	/*
	 * Headings: if the window has its own main heading (an h1, or an h2 from a
	 * Heading block), the title bar is decoration and the window is labelled by
	 * that heading. Otherwise the title bar becomes the window's h2, so screen
	 * reader users can jump between windows by heading.
	 */
	$own_heading_id = '';
	$p              = new WP_HTML_Tag_Processor( $html );
	if ( ! $p->next_tag() ) {
		return $html;
	}
	$is_region = in_array( strtolower( $p->get_tag() ), array( 'section', 'aside', 'article', 'nav' ), true );
	$p->set_bookmark( 'outer' );
	while ( $p->next_tag() ) {
		$tag = $p->get_tag();
		if ( 'H1' === $tag || ( 'H2' === $tag && $p->has_class( 'wp-block-heading' ) ) ) {
			$own_heading_id = $p->get_attribute( 'id' );
			if ( ! $own_heading_id ) {
				$own_heading_id = $id . '-h';
				$p->set_attribute( 'id', $own_heading_id );
			}
			break;
		}
	}
	$p->seek( 'outer' );
	if ( $is_region && ! $p->get_attribute( 'aria-label' ) ) {
		if ( $own_heading_id ) {
			$p->set_attribute( 'aria-labelledby', $own_heading_id );
		} elseif ( $title ) {
			$p->set_attribute( 'aria-labelledby', $id . '-t' );
		}
	}
	$p->release_bookmark( 'outer' );
	$html = $p->get_updated_html();

	$open_end    = strpos( $html, '>' ) + 1;
	$close_start = strrpos( $html, '</' );
	if ( false === $close_start || $close_start < $open_end ) {
		return $html;
	}

	$label = $title ? $title : __( 'window', 'aoir-classic' );
	$bar   = '<div class="aoir-titlebar">'
		. '<span class="aoir-box" aria-hidden="true"></span>'
		. ( ! $title ? '<span class="aoir-t-empty"></span>'
			: ( $own_heading_id
				? '<span class="aoir-t" id="' . esc_attr( $id ) . '-t" aria-hidden="true">' . esc_html( $title ) . '</span>'
				: '<h2 class="aoir-t" id="' . esc_attr( $id ) . '-t">' . esc_html( $title ) . '</h2>' ) )
		. '<button type="button" class="aoir-shade" aria-expanded="true" aria-controls="' . esc_attr( $id ) . '-b"'
		. ' data-collapse="' . esc_attr( sprintf( /* translators: %s: window title */ __( 'Collapse %s', 'aoir-classic' ), $label ) ) . '"'
		. ' data-expand="' . esc_attr( sprintf( /* translators: %s: window title */ __( 'Expand %s', 'aoir-classic' ), $label ) ) . '">'
		. '<span class="screen-reader-text">' . esc_html( sprintf( __( 'Collapse %s', 'aoir-classic' ), $label ) ) . '</span></button>'
		. '</div>';

	return substr( $html, 0, $open_end )
		. $bar
		. '<div class="aoir-wbody" id="' . esc_attr( $id ) . '-b">' . substr( $html, $open_end, $close_start - $open_end ) . '</div>'
		. substr( $html, $close_start );
}, 10, 2 );

/** The desktop icons repeat the menu bar, so take them out of keyboard and screen-reader paths. */
add_filter( 'render_block_core/navigation', function ( $html, $block ) {
	$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
	if ( false === strpos( $class, 'is-style-desktop-icons' ) ) {
		return $html;
	}
	// Same links as the menu bar: kept for mouse users, but out of the tab order
	// and hidden from screen readers so nobody has to get through them twice.
	$p = new WP_HTML_Tag_Processor( $html );
	if ( $p->next_tag( 'nav' ) ) {
		$p->set_attribute( 'aria-hidden', 'true' );
		$p->remove_attribute( 'aria-label' );
	}
	while ( $p->next_tag( 'a' ) ) {
		$p->set_attribute( 'tabindex', '-1' );
	}
	return $p->get_updated_html();
}, 10, 2 );
