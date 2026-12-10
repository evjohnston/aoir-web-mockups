<?php
/**
 * Demo content for trying the theme in WordPress Playground or a fresh local site.
 * Not loaded by the theme. Run once: wp eval-file tools/demo-content.php
 */
defined( 'ABSPATH' ) || exit;

$reg = WP_Block_Patterns_Registry::get_instance();
$pat = function ( $slug ) use ( $reg ) {
	$p = $reg->get_registered( 'aoir-classic/' . $slug );
	return $p ? $p['content'] : '';
};
$page = function ( $title, $slug, $content, $template = '', $parent = 0 ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_parent' => $parent ) );
	if ( $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return $id;
};
$p = function ( $text ) {
	return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->\n";
};

$about = $page( 'About', 'about', $p( 'The Association of Internet Researchers is an academic association dedicated to the advancement of the cross-disciplinary field of internet studies. It is a member-based support network promoting critical and scholarly internet research independent from traditional disciplines and existing across academic borders.' ) );
$page( 'Professional Staff', 'professional-staff', $p( 'Communications and Membership Coordinator, and the Executive Director.' ), '', $about );
$page( 'Membership', 'membership', $p( 'AoIR is an inclusive community of researchers from cultural studies through the social sciences to informatics, and beyond. Standard membership is $65 a year, students $45, and individuals in non-OECD countries $15.' ) );
$page( 'Members', 'members', $pat( 'members-dashboard' ), 'members-area' );
$page( 'Mailing List', 'mailing-lists', $pat( 'airl-hub' ), 'page-wide' );
$page( 'Shop', 'shop', $pat( 'shop' ), 'page-wide' );
$page( 'Executive Committee', 'executivecommittee', $pat( 'executive-committee' ), 'page-wide', $about );
foreach ( array( 'Publications' => 'publications', 'Awards' => 'awards', 'Ethics' => 'ethics', 'AoIR 2026' => 'aoir2026', 'Past Conferences' => 'past-conferences', 'Contact' => 'contact' ) as $t => $s ) {
	$page( $t, $s, $p( 'Placeholder copy for ' . $t . '. Edit this page in the block editor.' ) );
}
$home = $page( 'Home', 'home', '' );
$news = $page( 'News', 'news', '' );
update_option( 'show_on_front', 'page' );   // "/" uses the Front page template
update_option( 'page_on_front', $home );
update_option( 'page_for_posts', $news );   // "/news/" lists posts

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
