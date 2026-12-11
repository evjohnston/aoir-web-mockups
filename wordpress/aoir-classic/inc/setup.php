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
	return str_replace(
		array( '{{home}}', '{{theme}}' ),
		array( trailingslashit( home_url() ), trailingslashit( get_theme_file_uri() ) ),
		$content
	);
}

/** Put a starter page's content in place and remember what the theme wrote, so later updates can tell if anyone edited it. */
function aoir_write_starter( $post_id, $page ) {
	$content = aoir_starter_content( $page );
	wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_content' => $content ) ) );
	update_post_meta( $post_id, '_wp_page_template', $page['template'] );
	update_post_meta( $post_id, '_aoir_starter_hash', md5( get_post_field( 'post_content', $post_id, 'raw' ) ) );
}

/** True if the page still holds exactly what the theme last wrote (nobody has edited it). */
function aoir_starter_unedited( $post ) {
	$hash = get_post_meta( $post->ID, '_aoir_starter_hash', true );
	return $hash && md5( $post->post_content ) === $hash;
}

/** Is this an old page imported from the Divi site, still in its Divi layout? */
function aoir_is_divi_page( $post ) {
	return $post && false !== strpos( $post->post_content, '[et_pb_' );
}

/**
 * Create every starter page that doesn't exist yet. With $replace_divi, starter pages
 * that exist only as an old Divi import get the new version; the old text is kept as a
 * revision and in the "_aoir_original_content" field. Pages anyone has rebuilt are left alone.
 *
 * @return array Titles of pages created or replaced.
 */
function aoir_build_starter_pages( $replace_divi = false ) {
	$made = array();
	foreach ( aoir_starter_pages() as $page ) {
		$existing = get_page_by_path( aoir_starter_path( $page ) );
		if ( $existing ) {
			if ( $replace_divi && aoir_is_divi_page( $existing ) ) {
				update_post_meta( $existing->ID, '_aoir_original_content', wp_slash( $existing->post_content ) );
				aoir_write_starter( $existing->ID, $page );
				/* translators: %s: page title */
				$made[] = sprintf( __( '%s (old Divi version replaced)', 'aoir-classic' ), $page['title'] );
			} elseif ( aoir_starter_unedited( $existing ) && md5( aoir_starter_content( $page ) ) !== get_post_meta( $existing->ID, '_aoir_starter_hash', true ) ) {
				aoir_write_starter( $existing->ID, $page ); // unedited, and the theme has a newer version
				/* translators: %s: page title */
				$made[] = sprintf( __( '%s (updated to the theme\'s newer version)', 'aoir-classic' ), $page['title'] );
			}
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
		update_post_meta( $id, '_aoir_starter_hash', md5( get_post_field( 'post_content', $id, 'raw' ) ) );
		$made[] = $page['title'];
	}

	// The site's name, if it still has WordPress's placeholder.
	if ( in_array( get_option( 'blogname' ), array( 'My WordPress Site', 'My Blog', 'My Site', '' ), true ) ) {
		update_option( 'blogname', 'Association of Internet Researchers' );
		$made[] = __( 'Site title set to "Association of Internet Researchers"', 'aoir-classic' );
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

/**
 * Theme 0.2.0–0.2.2 put the "next conference" page at /aoir2026/, which replaced the
 * imported AoIR 2026 page. That page now lives at /conference/; put the original back.
 */
function aoir_restore_conference_page() {
	$page = get_page_by_path( 'aoir2026' );
	if ( ! $page ) {
		return;
	}
	$original = get_post_meta( $page->ID, '_aoir_original_content', true );
	if ( $original && false !== strpos( $page->post_content, 'AoIR2027 Rimini' ) ) {
		wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $original ) ) );
		delete_post_meta( $page->ID, '_wp_page_template' );
	}
}

/*
 * Build on activation, and again whenever a new version of the theme is uploaded,
 * so pages added in an update appear without anyone pressing a button.
 */
function aoir_run_setup() {
	if ( ! current_user_can( 'publish_pages' ) ) {
		return;
	}
	aoir_restore_conference_page();
	set_transient( 'aoir_setup_built', aoir_build_starter_pages( true ), 10 * MINUTE_IN_SECONDS );
	update_option( 'aoir_classic_built_version', AOIR_CLASSIC_VERSION );
}
add_action( 'after_switch_theme', 'aoir_run_setup' );
add_action( 'admin_init', function () {
	if ( get_option( 'aoir_classic_built_version' ) !== AOIR_CLASSIC_VERSION && ! wp_doing_ajax() ) {
		aoir_run_setup();
	}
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

/** Replace one starter page's content with the theme's current version (old text kept as a revision). */
add_action( 'admin_post_aoir_reset_page', function () {
	$slug = isset( $_GET['page_path'] ) ? sanitize_text_field( wp_unslash( $_GET['page_path'] ) ) : '';
	check_admin_referer( 'aoir_reset_page_' . $slug );
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'aoir-classic' ) );
	}
	foreach ( aoir_starter_pages() as $page ) {
		if ( aoir_starter_path( $page ) !== $slug ) {
			continue;
		}
		$found = get_page_by_path( $slug );
		if ( $found ) {
			aoir_write_starter( $found->ID, $page );
		}
	}
	wp_safe_redirect( add_query_arg( 'reset', rawurlencode( $slug ), admin_url( 'themes.php?page=aoir-setup' ) ) );
	exit;
} );

/** Reset every starter page to the theme's version (previous text kept in each page's revisions). */
add_action( 'admin_post_aoir_reset_all', function () {
	check_admin_referer( 'aoir_reset_all' );
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'aoir-classic' ) );
	}
	$n = 0;
	foreach ( aoir_starter_pages() as $page ) {
		$found = get_page_by_path( aoir_starter_path( $page ) );
		if ( $found ) {
			aoir_write_starter( $found->ID, $page );
			$n++;
		}
	}
	wp_safe_redirect( add_query_arg( 'built', $n, admin_url( 'themes.php?page=aoir-setup' ) ) );
	exit;
} );

add_action( 'admin_post_aoir_build_pages', function () {
	check_admin_referer( 'aoir_build_pages' );
	if ( ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'aoir-classic' ) );
	}
	$made = aoir_build_starter_pages( ! empty( $_POST['replace_divi'] ) );
	wp_safe_redirect( add_query_arg( 'built', count( $made ), admin_url( 'themes.php?page=aoir-setup' ) ) );
	exit;
} );

function aoir_setup_page() {
	$pages = aoir_starter_pages();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AoIR setup', 'aoir-classic' ); ?></h1>
		<?php if ( isset( $_GET['built'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( __( '%d pages created or replaced.', 'aoir-classic' ), (int) $_GET['built'] ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( __( '/%s/ now has the theme\'s current version. The previous text is in the page\'s revisions.', 'aoir-classic' ), sanitize_text_field( wp_unslash( $_GET['reset'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['cleaned'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( __( '%d posts moved to the Trash.', 'aoir-classic' ), (int) $_GET['cleaned'] ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'These pages come with the theme, filled with text from the mockup and the current aoir.org. Edit them like any page. Building only adds pages that are missing; it never changes pages that already exist.', 'aoir-classic' ); ?></p>
		<table class="widefat striped" style="max-width:900px">
			<thead><tr><th><?php esc_html_e( 'Page', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'Address', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'Status', 'aoir-classic' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $pages as $page ) : $found = get_page_by_path( aoir_starter_path( $page ) ); ?>
				<tr>
					<td><?php echo esc_html( ( $page['parent'] ? '— ' : '' ) . $page['title'] ); ?></td>
					<td><code>/<?php echo esc_html( aoir_starter_path( $page ) ); ?>/</code></td>
					<td><?php echo $found ? ( aoir_is_divi_page( $found ) ? '<strong>' . esc_html__( 'Old Divi version', 'aoir-classic' ) . '</strong> · ' : '' ) . '<a href="' . esc_url( get_edit_post_link( $found->ID ) ) . '">' . esc_html__( 'Edit', 'aoir-classic' ) . '</a> · <a href="' . esc_url( get_permalink( $found ) ) . '">' . esc_html__( 'View', 'aoir-classic' ) . '</a> · <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aoir_reset_page&page_path=' . rawurlencode( aoir_starter_path( $page ) ) ), 'aoir_reset_page_' . aoir_starter_path( $page ) ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Replace this page with the theme\'s current version? Your edits stay in the page\'s revisions.', 'aoir-classic' ) ) . '\')">' . esc_html__( 'Reset to theme version', 'aoir-classic' ) . '</a>' : esc_html__( 'Missing', 'aoir-classic' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px">
			<input type="hidden" name="action" value="aoir_build_pages">
			<?php wp_nonce_field( 'aoir_build_pages' ); ?>
			<p><label><input type="checkbox" name="replace_divi" value="1" checked> <?php esc_html_e( 'Also replace pages marked "Old Divi version" with the new version (the old text is kept as a revision).', 'aoir-classic' ); ?></label></p>
			<?php submit_button( __( 'Build Missing Pages', 'aoir-classic' ), 'primary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px" onsubmit="return confirm('<?php echo esc_js( __( 'Replace every page in this list with the theme\'s current version? Any edits stay in each page\'s revisions.', 'aoir-classic' ) ); ?>')">
			<input type="hidden" name="action" value="aoir_reset_all">
			<?php wp_nonce_field( 'aoir_reset_all' ); ?>
			<?php submit_button( __( 'Reset All Starter Pages', 'aoir-classic' ), 'secondary', 'submit', false ); ?>
			<span class="description"><?php esc_html_e( 'Pages you haven\'t edited are updated automatically when the theme updates; use this to refresh pages built by older versions.', 'aoir-classic' ); ?></span>
		</form>
		<?php $dupes = array_merge( aoir_duplicate_posts(), array_keys( aoir_duplicate_pages() ) ); ?>
		<h2><?php esc_html_e( 'Imported posts and pages', 'aoir-classic' ); ?></h2>
		<?php if ( $dupes ) : ?>
			<p><?php echo esc_html( sprintf( _n( '%d post or page is a duplicate (same title and date as another) or WordPress\'s sample "Hello world!" post.', '%d posts and pages are duplicates (same title and date as another) or WordPress\'s sample "Hello world!" post.', count( $dupes ), 'aoir-classic' ), count( $dupes ) ) ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="aoir_clean_posts">
				<?php wp_nonce_field( 'aoir_clean_posts' ); ?>
				<?php submit_button( __( 'Move Them to the Trash', 'aoir-classic' ), 'secondary', 'submit', false ); ?>
				<span class="description"><?php esc_html_e( 'The oldest copy of each stays, and child pages under a duplicate move to the original. Anything moved can be restored from the Trash for 30 days.', 'aoir-classic' ); ?></span>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'No duplicate posts found.', 'aoir-classic' ); ?></p>
		<?php endif; ?>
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
