<?php
/**
 * Demo content for trying the theme in WordPress Playground or a fresh local site.
 * Not loaded by the theme. Run once: wp eval-file tools/demo-content.php
 */
defined( 'ABSPATH' ) || exit;

// The same starter pages the theme builds on activation (About, Membership, Members, ...),
// plus Home and News as the front page and posts page.
aoir_build_starter_pages();
$p = function ( $text ) {
	return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->\n";
};

$cats = array();
foreach ( array( 'Conferences', 'Awards', 'Community', 'Lecture Series', 'Elections' ) as $c ) {
	$cats[ $c ] = wp_create_category( $c );
}
$posts = array(
	array( 'Call for AoIR conference hosts in 2029 and 2030', '2026-10-11', 'Conferences' ),
	array( 'AoIR2026 Dissertation Award winner and honorable mentions', '2026-09-17', 'Awards' ),
	array( 'Nancy Baym Book Award winner and runner up', '2026-09-17', 'Awards' ),
	array( 'Call for 2027 Flashpoint Symposium proposals', '2026-08-31', 'Conferences' ),
	array( 'Legacy Lecture: Alternative platforms roundtable', '2026-09-01', 'Lecture Series' ),
	array( 'Recordings from the 2026 Lecture Series are up', '2026-07-19', 'Lecture Series' ),
	array( 'Election results: 2025–2027 executive committee', '2026-04-02', 'Elections' ),
);
foreach ( $posts as $row ) {
	wp_insert_post( array( 'post_status' => 'publish', 'post_title' => $row[0], 'post_date' => $row[1] . ' 10:00:00', 'post_category' => array( $cats[ $row[2] ] ), 'post_content' => $p( 'Placeholder text for this news item.' ) ) );
}
wp_delete_post( 1, true ); // "Hello world!"
wp_delete_post( 2, true ); // "Sample Page"
