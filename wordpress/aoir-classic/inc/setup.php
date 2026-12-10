<?php
/**
 * Starter pages: when the theme is activated, create the AoIR pages that don't exist yet.
 *
 * Content comes from starter/ (built by tools/build_wp_pages.py from the mockup and from
 * the current aoir.org): About, Membership, AoIR 2026, Publications, Awards and the award
 * pages, Ethics, Code of Conduct, Bylaws, Privacy, Contact, Members, Mailing List, Shop,
 * Executive Committee and more. Existing pages are never changed or overwritten.
 *
 * Appearance → AoIR setup shows what's there and can build anything still missing.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

/** The starter page list. */
function aoir_starter_pages() {
	$file = get_theme_file_path( 'starter/pages.json' );
	$list = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return is_array( $list ) ? $list : array();
}

/** Full path of a starter page, e.g. "awards/student-paper". */
function aoir_starter_path( $page ) {
	return ( $page['parent'] ? $page['parent'] . '/' : '' ) . $page['slug'];
}

/** Block content for one starter page. */
function aoir_starter_content( $page ) {
	if ( ! empty( $page['pattern'] ) ) {
		$registered = WP_Block_Patterns_Registry::get_instance()->get_registered( 'aoir-classic/' . $page['pattern'] );
		$content    = $registered ? $registered['content'] : '<!-- wp:pattern {"slug":"aoir-classic/' . $page['pattern'] . '"} /-->';
	} else {
		$file    = get_theme_file_path( 'starter/' . $page['file'] );
		$content = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return str_replace( '{{home}}', trailingslashit( home_url() ), $content );
}

/**
 * Create every starter page that doesn't exist yet.
 *
 * @return array Created page titles.
 */
function aoir_build_starter_pages() {
	$made = array();
	foreach ( aoir_starter_pages() as $page ) {
		if ( get_page_by_path( aoir_starter_path( $page ) ) ) {
			continue;
		}
		$parent = 0;
		if ( $page['parent'] ) {
			$p = get_page_by_path( $page['parent'] );
			if ( ! $p ) {
				continue; // parent missing (e.g. deleted on purpose); skip the child too
			}
			$parent = $p->ID;
		}
		$id = wp_insert_post( wp_slash( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page['title'],
			'post_name'    => $page['slug'],
			'post_parent'  => $parent,
			'post_content' => aoir_starter_content( $page ),
			'menu_order'   => (int) $page['order'],
		) ), true );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		if ( $page['template'] ) {
			update_post_meta( $id, '_wp_page_template', $page['template'] );
		}
		$made[] = $page['title'];
	}

	// Home page and News page, only on a site that hasn't chosen its own yet.
	if ( 'posts' === get_option( 'show_on_front' ) && ! get_option( 'page_on_front' ) ) {
		$home = get_page_by_path( 'home' );
		$home = $home ? $home->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home' ) );
		$news = get_page_by_path( 'news' );
		$news = $news ? $news->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'News', 'post_name' => 'news' ) );
		if ( $home && $news && ! is_wp_error( $home ) && ! is_wp_error( $news ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home );
			update_option( 'page_for_posts', $news );
			$made[] = __( 'Home and News (set as the front page and posts page)', 'aoir-classic' );
		}
	}
	return $made;
}

/* Build on activation. Runs on the first admin page load after switching themes. */
add_action( 'after_switch_theme', function () {
	if ( ! current_user_can( 'publish_pages' ) ) {
		return;
	}
	set_transient( 'aoir_setup_built', aoir_build_starter_pages(), 10 * MINUTE_IN_SECONDS );
} );

add_action( 'admin_notices', function () {
	$made = get_transient( 'aoir_setup_built' );
	if ( false === $made ) {
		return;
	}
	delete_transient( 'aoir_setup_built' );
	$url = admin_url( 'themes.php?page=aoir-setup' );
	echo '<div class="notice notice-success is-dismissible"><p>';
	if ( $made ) {
		/* translators: 1: number of pages, 2: link */
		printf( wp_kses( __( 'AoIR Classic built %1$d starter pages. <a href="%2$s">See them in AoIR setup</a>.', 'aoir-classic' ), array( 'a' => array( 'href' => array() ) ) ), count( $made ), esc_url( $url ) );
	} else {
		echo esc_html__( 'AoIR Classic is active. All the starter pages already exist.', 'aoir-classic' );
	}
	echo '</p></div>';
} );

/* ------------------------------------------------ Appearance → AoIR setup */

add_action( 'admin_menu', function () {
	add_theme_page( __( 'AoIR setup', 'aoir-classic' ), __( 'AoIR setup', 'aoir-classic' ), 'publish_pages', 'aoir-setup', 'aoir_setup_page' );
} );

add_action( 'admin_post_aoir_build_pages', function () {
	check_admin_referer( 'aoir_build_pages' );
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'aoir-classic' ) );
	}
	$made = aoir_build_starter_pages();
	wp_safe_redirect( add_query_arg( 'built', count( $made ), admin_url( 'themes.php?page=aoir-setup' ) ) );
	exit;
} );

function aoir_setup_page() {
	$pages = aoir_starter_pages();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AoIR setup', 'aoir-classic' ); ?></h1>
		<?php if ( isset( $_GET['built'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( __( '%d pages created.', 'aoir-classic' ), (int) $_GET['built'] ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'These pages come with the theme, filled with text from the mockup and the current aoir.org. Edit them like any page. Building only adds pages that are missing; it never changes pages that already exist.', 'aoir-classic' ); ?></p>
		<table class="widefat striped" style="max-width:900px">
			<thead><tr><th><?php esc_html_e( 'Page', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'Address', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'Status', 'aoir-classic' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $pages as $page ) : $found = get_page_by_path( aoir_starter_path( $page ) ); ?>
				<tr>
					<td><?php echo esc_html( ( $page['parent'] ? '— ' : '' ) . $page['title'] ); ?></td>
					<td><code>/<?php echo esc_html( aoir_starter_path( $page ) ); ?>/</code></td>
					<td><?php echo $found ? '<a href="' . esc_url( get_edit_post_link( $found->ID ) ) . '">' . esc_html__( 'Edit', 'aoir-classic' ) . '</a> · <a href="' . esc_url( get_permalink( $found ) ) . '">' . esc_html__( 'View', 'aoir-classic' ) . '</a>' : esc_html__( 'Missing', 'aoir-classic' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px">
			<input type="hidden" name="action" value="aoir_build_pages">
			<?php wp_nonce_field( 'aoir_build_pages' ); ?>
			<?php submit_button( __( 'Build Missing Pages', 'aoir-classic' ), 'primary', 'submit', false ); ?>
		</form>
		<h2><?php esc_html_e( 'Next steps', 'aoir-classic' ); ?></h2>
		<ul style="list-style:disc;padding-left:20px">
			<li><?php esc_html_e( 'SPIR: install the AoIR SPIR archive plugin, then Tools → Import SPIR papers.', 'aoir-classic' ); ?></li>
			<li><?php esc_html_e( 'Shop: Settings → AoIR shop → paste the Fourthwall storefront token.', 'aoir-classic' ); ?></li>
			<li><?php esc_html_e( 'Members: install Paid Memberships Pro, then Settings → AoIR members.', 'aoir-classic' ); ?></li>
			<li><?php esc_html_e( 'Pages brought over from the current aoir.org arrive as a "Classic" block. Select it and choose "Convert to blocks" when you edit them. Their images still load from the current aoir.org until they are uploaded here.', 'aoir-classic' ); ?></li>
		</ul>
	</div>
	<?php
}
