<?php
/**
 * Plugin Name: AoIR SPIR archive
 * Description: Selected Papers of Internet Research on aoir.org: a "SPIR paper" content type with authors, keywords, year and type; search and filters; Google Scholar tags; redirects from the old spir.aoir.org addresses. Import the 2,021 bundled papers from Tools → Import SPIR papers.
 * Version: 0.1.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: Association of Internet Researchers
 * License: GPL-2.0-or-later
 * Text Domain: aoir-spir
 *
 * Kept as a plugin (not part of the theme) so the papers stay put if the theme ever changes.
 */

defined( 'ABSPATH' ) || exit;

const AOIR_SPIR_CONFERENCE = 'AoIR Selected Papers of Internet Research';

/* ------------------------------------------------------------ content types */

add_action( 'init', function () {
	register_post_type( 'spir_paper', array(
		'labels'       => array(
			'name'          => __( 'SPIR papers', 'aoir-spir' ),
			'singular_name' => __( 'SPIR paper', 'aoir-spir' ),
			'add_new_item'  => __( 'Add paper', 'aoir-spir' ),
			'edit_item'     => __( 'Edit paper', 'aoir-spir' ),
			'search_items'  => __( 'Search papers', 'aoir-spir' ),
		),
		'public'       => true,
		'has_archive'  => 'spir',
		'rewrite'      => array( 'slug' => 'spir/paper', 'with_front' => false ),
		'menu_icon'    => 'dashicons-media-document',
		'supports'     => array( 'title', 'editor', 'custom-fields', 'revisions' ),
		'show_in_rest' => true,
		'template'     => array( array( 'core/paragraph', array( 'placeholder' => __( 'Abstract', 'aoir-spir' ) ) ) ),
	) );

	$tax = array(
		'spir_author'  => array( __( 'Authors', 'aoir-spir' ), __( 'Author', 'aoir-spir' ), false ),
		'spir_keyword' => array( __( 'Keywords', 'aoir-spir' ), __( 'Keyword', 'aoir-spir' ), false ),
		'spir_year'    => array( __( 'Years', 'aoir-spir' ), __( 'Year', 'aoir-spir' ), true ),
		'spir_type'    => array( __( 'Types', 'aoir-spir' ), __( 'Type', 'aoir-spir' ), true ),
	);
	foreach ( $tax as $name => $l ) {
		register_taxonomy( $name, 'spir_paper', array(
			'labels'            => array( 'name' => $l[0], 'singular_name' => $l[1] ),
			'hierarchical'      => $l[2],
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => false, // term links go to the filtered archive instead, see below
		) );
	}

	foreach ( array( 'doi', 'pdf_url', 'ojs_id', 'ojs_url' ) as $key ) {
		register_post_meta( 'spir_paper', 'spir_' . $key, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
	}
	register_post_meta( 'spir_paper', 'spir_pdf_id', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true ) );
} );

register_activation_hook( __FILE__, function () {
	do_action( 'init' );
	flush_rewrite_rules();
} );

/** Author, keyword, year and type links open the archive filtered to that value. */
add_filter( 'term_link', function ( $url, $term, $taxonomy ) {
	// Parameter names avoid WordPress's own (author, year), which would turn this into a date or user archive.
	$map = array( 'spir_author' => 'who', 'spir_keyword' => 'kw', 'spir_year' => 'conf', 'spir_type' => 'type' );
	return isset( $map[ $taxonomy ] ) ? add_query_arg( $map[ $taxonomy ], $term->slug, get_post_type_archive_link( 'spir_paper' ) ) : $url;
}, 10, 3 );

/* ------------------------------------------------------- search and filters */

/** Find a term from either its slug (links) or its name (typed in the form). */
function aoir_spir_term( $value, $taxonomy ) {
	if ( '' === $value ) {
		return null;
	}
	$t = get_term_by( 'slug', sanitize_title( $value ), $taxonomy );
	if ( ! $t ) {
		$t = get_term_by( 'name', $value, $taxonomy );
	}
	return $t ?: null;
}

function aoir_spir_filters_from_request() {
	$get = function ( $k ) {
		return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	};
	return array(
		'q'      => $get( 'q' ),
		'who'    => $get( 'who' ),   // author: a name typed in the form, or a slug from a link
		'kw'     => $get( 'kw' ),
		'conf'   => preg_replace( '/\D/', '', $get( 'conf' ) ),
		'type'   => sanitize_title( $get( 'type' ) ),
		'sort'   => in_array( $get( 'sort' ), array( 'old', 'title', 'author' ), true ) ? $get( 'sort' ) : 'new',
	);
}

add_action( 'pre_get_posts', function ( WP_Query $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'spir_paper' ) ) {
		return;
	}
	$f = aoir_spir_filters_from_request();
	$q->set( 'posts_per_page', 25 );
	if ( $f['q'] ) {
		$q->set( 's', $f['q'] ); // title and abstract
	}
	$tax = array();
	foreach ( array( 'who' => 'spir_author', 'kw' => 'spir_keyword', 'conf' => 'spir_year', 'type' => 'spir_type' ) as $k => $taxonomy ) {
		if ( '' === $f[ $k ] ) {
			continue;
		}
		$t     = aoir_spir_term( $f[ $k ], $taxonomy );
		$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $t ? $t->term_id : 0 ); // 0: no match, no results
	}
	if ( $tax ) {
		$q->set( 'tax_query', array_merge( array( 'relation' => 'AND' ), $tax ) );
	}
	switch ( $f['sort'] ) {
		case 'old':
			$q->set( 'orderby', array( 'date' => 'ASC', 'title' => 'ASC' ) );
			break;
		case 'title':
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
			break;
		case 'author':
			$q->set( 'meta_key', 'spir_first_author' );
			$q->set( 'orderby', array( 'meta_value' => 'ASC', 'date' => 'DESC' ) );
			break;
		default:
			$q->set( 'orderby', array( 'date' => 'DESC', 'title' => 'ASC' ) );
	}
} );

/** Keyword search also matches paper keywords and author names, not just title and abstract. */
add_filter( 'posts_search', function ( $search, WP_Query $q ) {
	global $wpdb;
	if ( ! $search || ! $q->is_main_query() || ! $q->is_post_type_archive( 'spir_paper' ) ) {
		return $search;
	}
	$term = '%' . $wpdb->esc_like( $q->get( 's' ) ) . '%';
	$ids  = $wpdb->get_col( $wpdb->prepare(
		"SELECT tr.object_id FROM {$wpdb->term_relationships} tr
		 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		 JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		 WHERE tt.taxonomy IN ('spir_keyword','spir_author') AND t.name LIKE %s",
		$term
	) );
	if ( $ids ) {
		// Either a keyword/author match, or WordPress's own title/abstract search (with its password check).
		$search = ' AND ( ' . $wpdb->posts . '.ID IN (' . implode( ',', array_map( 'intval', $ids ) ) . ') OR ( 1=1 ' . $search . ' ) )';
	}
	return $search;
}, 10, 2 );

/**
 * [aoir_spir_filters]: the "Find papers" form. Plain GET form, so every search has
 * a shareable address and works without JavaScript.
 */
add_shortcode( 'aoir_spir_filters', function () {
	$f       = aoir_spir_filters_from_request();
	$action  = get_post_type_archive_link( 'spir_paper' );
	$years   = get_terms( array( 'taxonomy' => 'spir_year', 'orderby' => 'name', 'order' => 'DESC', 'hide_empty' => true ) );
	$authors = get_terms( array( 'taxonomy' => 'spir_author', 'orderby' => 'name', 'hide_empty' => true, 'fields' => 'id=>name' ) );
	$kws     = get_terms( array( 'taxonomy' => 'spir_keyword', 'orderby' => 'count', 'order' => 'DESC', 'number' => 600, 'hide_empty' => true ) );
	$author_term = aoir_spir_term( $f['who'], 'spir_author' );
	$author_name = $author_term ? $author_term->name : $f['who'];
	$kw_term     = aoir_spir_term( $f['kw'], 'spir_keyword' );
	$kw_name     = $kw_term ? $kw_term->name : $f['kw'];
	ob_start();
	?>
	<form class="aoir-spir-filters" role="search" method="get" action="<?php echo esc_url( $action ); ?>" aria-label="<?php esc_attr_e( 'Filter SPIR papers', 'aoir-spir' ); ?>">
		<p><label><?php esc_html_e( 'Words in the title, abstract or keywords', 'aoir-spir' ); ?><input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'Author', 'aoir-spir' ); ?><input type="search" name="who" list="aoir-spir-authors" value="<?php echo esc_attr( $author_name ); ?>"></label></p>
		<datalist id="aoir-spir-authors"><?php foreach ( $authors as $name ) { echo '<option value="' . esc_attr( $name ) . '">'; } ?></datalist>
		<p><label><?php esc_html_e( 'Keyword', 'aoir-spir' ); ?><input type="search" name="kw" list="aoir-spir-kws" value="<?php echo esc_attr( $kw_name ); ?>"></label></p>
		<datalist id="aoir-spir-kws"><?php foreach ( $kws as $t ) { echo '<option value="' . esc_attr( $t->name ) . '">'; } ?></datalist>
		<p><label><?php esc_html_e( 'Year', 'aoir-spir' ); ?>
			<select name="conf"><option value=""><?php esc_html_e( 'All years', 'aoir-spir' ); ?></option>
			<?php foreach ( $years as $y ) { printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $y->slug ), selected( $f['conf'], $y->slug, false ), esc_html( $y->name . ( $y->description ? ' · ' . $y->description : '' ) ) ); } ?>
			</select></label></p>
		<fieldset><legend><?php esc_html_e( 'Type', 'aoir-spir' ); ?></legend>
			<?php foreach ( array( '' => __( 'All', 'aoir-spir' ), 'paper' => __( 'Papers', 'aoir-spir' ), 'panel' => __( 'Panels', 'aoir-spir' ) ) as $v => $label ) { printf( '<label><input type="radio" name="type" value="%1$s"%2$s> %3$s</label> ', esc_attr( $v ), checked( $f['type'], $v, false ), esc_html( $label ) ); } ?>
		</fieldset>
		<p><label><?php esc_html_e( 'Sort by', 'aoir-spir' ); ?>
			<select name="sort">
			<?php foreach ( array( 'new' => __( 'Newest first', 'aoir-spir' ), 'old' => __( 'Oldest first', 'aoir-spir' ), 'title' => __( 'Title, A to Z', 'aoir-spir' ), 'author' => __( 'First author, A to Z', 'aoir-spir' ) ) as $v => $label ) { printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $v ), selected( $f['sort'], $v, false ), esc_html( $label ) ); } ?>
			</select></label></p>
		<p class="aoir-spir-actions"><button type="submit" class="wp-element-button"><?php esc_html_e( 'Find Papers', 'aoir-spir' ); ?></button> <a href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Clear all', 'aoir-spir' ); ?></a></p>
	</form>
	<?php
	return ob_get_clean();
} );

/** [aoir_spir_count]: "312 of 2,021 papers" for the infobar. */
add_shortcode( 'aoir_spir_count', function () {
	global $wp_query;
	$total = (int) wp_count_posts( 'spir_paper' )->publish;
	$found = (int) $wp_query->found_posts;
	return '<span role="status">' . esc_html( $found === $total ? sprintf( _n( '%s paper', '%s papers', $total, 'aoir-spir' ), number_format_i18n( $total ) ) : sprintf( __( '%1$s of %2$s papers', 'aoir-spir' ), number_format_i18n( $found ), number_format_i18n( $total ) ) ) . '</span>';
} );

/**
 * [aoir_spir_paper part="byline|pdf|details"]: pieces of one paper's page.
 * byline = linked authors; pdf = the Read button; details = type, conference, DOI, citation, keywords.
 */
add_shortcode( 'aoir_spir_paper', function ( $atts ) {
	$part = shortcode_atts( array( 'part' => 'details' ), $atts )['part'];
	$post = get_post();
	if ( ! $post || 'spir_paper' !== $post->post_type ) {
		return '';
	}
	$authors = get_the_terms( $post, 'spir_author' ) ?: array();
	usort( $authors, function ( $a, $b ) use ( $post ) {
		$order = (array) get_post_meta( $post->ID, 'spir_author_order', true );
		return array_search( $a->term_id, $order, true ) <=> array_search( $b->term_id, $order, true );
	} );
	$year  = get_the_terms( $post, 'spir_year' );
	$year  = $year ? $year[0] : null;
	$type  = get_the_terms( $post, 'spir_type' );
	$doi   = get_post_meta( $post->ID, 'spir_doi', true );
	$pdf   = aoir_spir_pdf_url( $post->ID );
	$links = array_map( function ( $t ) {
		return '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
	}, $authors );

	$names = array_map( function ( $t ) {
		$parts = explode( ' ', $t->name );
		$last  = array_pop( $parts );
		return $last . ( $parts ? ', ' . implode( ' ', array_map( function ( $p ) { return mb_substr( $p, 0, 1 ) . '.'; }, $parts ) ) : '' );
	}, $authors );
	$who  = count( $names ) > 1 ? implode( ', ', array_slice( $names, 0, -1 ) ) . ', & ' . end( $names ) : implode( '', $names );
	$cite = $who . ' (' . ( $year ? $year->name : '' ) . '). ' . get_the_title( $post ) . '. <i>Selected Papers of Internet Research</i>.' . ( $doi ? ' https://doi.org/' . $doi : '' );

	if ( 'byline' === $part ) {
		return '<p class="aoir-spir-byline">' . implode( ', ', $links ) . '</p>';
	}
	if ( 'pdf' === $part ) {
		return $pdf ? '<p><a class="wp-element-button" href="' . esc_url( $pdf ) . '">' . esc_html__( 'Read the Paper (PDF)', 'aoir-spir' ) . '</a></p>' : '';
	}
	$out  = '<dl class="aoir-spir-facts">';
	$out .= $type ? '<dt>' . esc_html__( 'Type', 'aoir-spir' ) . '</dt><dd>' . esc_html( $type[0]->name ) . '</dd>' : '';
	$out .= $year ? '<dt>' . esc_html__( 'Conference', 'aoir-spir' ) . '</dt><dd><a href="' . esc_url( get_term_link( $year ) ) . '">AoIR' . esc_html( $year->name . ( $year->description ? ', ' . $year->description : '' ) ) . '</a></dd>' : '';
	$out .= $doi ? '<dt>DOI</dt><dd><a href="' . esc_url( 'https://doi.org/' . $doi ) . '">' . esc_html( $doi ) . '</a></dd>' : '';
	$out .= '</dl>';
	$out .= '<details class="aoir-spir-cite"><summary>' . esc_html__( 'Cite this paper', 'aoir-spir' ) . '</summary><p>' . wp_kses( $cite, array( 'i' => array() ) ) . '</p></details>';
	$kw = get_the_terms( $post, 'spir_keyword' );
	if ( $kw ) {
		$out .= '<h3 class="aoir-spir-kw-h">' . esc_html__( 'Keywords', 'aoir-spir' ) . '</h3><ul class="aoir-spir-kw">' . implode( '', array_map( function ( $t ) {
			return '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>';
		}, $kw ) ) . '</ul>';
	}
	return $out;
} );

/** The paper's PDF: the copy in the Media Library if imported, else the original. */
function aoir_spir_pdf_url( $post_id ) {
	$id = (int) get_post_meta( $post_id, 'spir_pdf_id', true );
	if ( $id && wp_get_attachment_url( $id ) ) {
		return wp_get_attachment_url( $id );
	}
	return get_post_meta( $post_id, 'spir_pdf_url', true );
}

/* ---------------------------------------------------- Google Scholar tags */

add_action( 'wp_head', function () {
	if ( ! is_singular( 'spir_paper' ) ) {
		return;
	}
	$post = get_post();
	$tags = array( 'citation_title' => get_the_title( $post ), 'citation_conference_title' => AOIR_SPIR_CONFERENCE, 'citation_publisher' => 'Association of Internet Researchers' );
	echo "\n";
	foreach ( $tags as $k => $v ) {
		printf( '<meta name="%s" content="%s">' . "\n", esc_attr( $k ), esc_attr( $v ) );
	}
	foreach ( (array) get_the_terms( $post, 'spir_author' ) as $t ) {
		if ( $t ) {
			printf( '<meta name="citation_author" content="%s">' . "\n", esc_attr( $t->name ) );
		}
	}
	$year = get_the_terms( $post, 'spir_year' );
	if ( $year ) {
		printf( '<meta name="citation_publication_date" content="%s">' . "\n", esc_attr( $year[0]->name ) );
	}
	$doi = get_post_meta( $post->ID, 'spir_doi', true );
	if ( $doi ) {
		printf( '<meta name="citation_doi" content="%s">' . "\n", esc_attr( $doi ) );
	}
	$pdf = aoir_spir_pdf_url( $post->ID );
	if ( $pdf ) {
		printf( '<meta name="citation_pdf_url" content="%s">' . "\n", esc_url( $pdf ) );
	}
} );

/* ------------------------------------------- old spir.aoir.org addresses */

/**
 * Once spir.aoir.org points at this site, send its old OJS addresses to the new ones
 * with permanent (301) redirects, so links and citations keep working:
 *   /ojs/index.php/spir/article/view/15128        → the paper's page
 *   /ojs/index.php/spir/article/view/15128/12262  → the paper's PDF
 *   /ojs/index.php/spir[/anything else]           → /spir/
 */
add_action( 'template_redirect', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	if ( ! $path || false === strpos( $path, '/ojs/index.php/spir' ) ) {
		return;
	}
	if ( preg_match( '#/article/(?:view|download)/(\d+)(?:/(\d+))?#', $path, $m ) ) {
		$found = get_posts( array( 'post_type' => 'spir_paper', 'meta_key' => 'spir_ojs_id', 'meta_value' => $m[1], 'fields' => 'ids', 'numberposts' => 1 ) );
		if ( $found ) {
			$to = ! empty( $m[2] ) && aoir_spir_pdf_url( $found[0] ) ? aoir_spir_pdf_url( $found[0] ) : get_permalink( $found[0] );
			wp_safe_redirect( $to, 301 );
			exit;
		}
	}
	wp_safe_redirect( get_post_type_archive_link( 'spir_paper' ), 301 );
	exit;
} );
add_filter( 'allowed_redirect_hosts', function ( $hosts ) {
	return array_merge( $hosts, array( 'spir.aoir.org' ) );
} );

/* ------------------------------------------------------------- importer */

require_once __DIR__ . '/import.php';   // Tools → Import SPIR papers
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/cli.php';
}
