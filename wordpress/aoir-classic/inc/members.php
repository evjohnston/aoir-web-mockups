<?php
/**
 * Members area: who counts as a member, where to log in, and the settings screen.
 *
 * How membership works (phase 1, while Wild Apricot stays the membership database):
 *   1. Install the "Wild Apricot Login" plugin and connect it to members.aoir.org
 *      (API key, Client ID, Client secret from Wild Apricot → Settings → Authorized applications).
 *   2. Members log in to WordPress with their Wild Apricot account. The plugin creates
 *      a WordPress user for them and gives them a role for their membership level.
 *   3. Settings → AoIR members: list which of those roles count as "current member".
 *   4. Anything inside a Members-only block, and any page using the "Members area"
 *      template, is shown only to those people (and to site editors).
 *
 * If AoIR later moves membership into WordPress itself (e.g. Paid Memberships Pro),
 * only the roles in step 3 change; the pages and blocks stay as they are.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

/** Saved settings with defaults. */
function aoir_members_settings() {
	$defaults = array(
		'roles'       => '',
		'join_url'    => home_url( '/membership/' ),
		'profile_url' => home_url( '/membership-account/' ), // Paid Memberships Pro's account page
		'renew_url'   => home_url( '/membership-levels/' ),
		'login_url'   => '',
	);
	$saved = get_option( 'aoir_members', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/** Parse a comma-separated role list into role slugs/names, lowercased. */
function aoir_parse_roles( $list ) {
	return array_values( array_filter( array_map( function ( $r ) {
		return strtolower( trim( $r ) );
	}, explode( ',', (string) $list ) ) ) );
}

/**
 * Can the current visitor see members-only content?
 *
 * @param string $roles Optional comma-separated roles that override the site-wide setting.
 * @return string 'yes', 'login' (not logged in) or 'lapsed' (logged in, not a current member).
 */
function aoir_member_access( $roles = '' ) {
	if ( ! is_user_logged_in() ) {
		return 'login';
	}
	if ( current_user_can( 'edit_others_posts' ) ) {
		return 'yes';
	}
	$settings = aoir_members_settings();
	$allowed  = aoir_parse_roles( '' !== trim( (string) $roles ) ? $roles : $settings['roles'] );
	if ( empty( $allowed ) ) {
		// No roles configured: anyone who can log in is treated as a member.
		$result = 'yes';
	} else {
		$user   = wp_get_current_user();
		$names  = wp_roles()->get_names();
		$mine   = array();
		foreach ( (array) $user->roles as $slug ) {
			$mine[] = strtolower( $slug );
			if ( isset( $names[ $slug ] ) ) {
				$mine[] = strtolower( translate_user_role( $names[ $slug ] ) );
				$mine[] = strtolower( $names[ $slug ] );
			}
		}
		$result = array_intersect( $allowed, $mine ) ? 'yes' : 'lapsed';
	}
	/**
	 * Filter members-only access. Return 'yes', 'login' or 'lapsed'.
	 */
	return apply_filters( 'aoir_member_access', $result, $roles );
}

/** Log-in control: the Wild Apricot button while that plugin is in use, else WordPress's own login (which PMPro uses). */
function aoir_member_login_html( $label = '' ) {
	$label = $label ? $label : __( 'Log In', 'aoir-classic' );
	if ( shortcode_exists( 'wa_login' ) ) {
		return '<div class="aoir-wa-login">' . do_shortcode( '[wa_login login_label="' . esc_attr( $label ) . '"]' ) . '</div>';
	}
	$settings = aoir_members_settings();
	$here     = ( is_ssl() ? 'https://' : 'http://' ) . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' ) . ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' );
	$url      = $settings['login_url'] ? $settings['login_url'] : wp_login_url( $here );
	return '<a class="is-default" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

/* --------------------------------------------------- settings screen */

add_action( 'admin_init', function () {
	register_setting( 'aoir_members', 'aoir_members', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$in = is_array( $in ) ? $in : array();
			return array(
				'roles'       => sanitize_text_field( isset( $in['roles'] ) ? $in['roles'] : '' ),
				'join_url'    => esc_url_raw( isset( $in['join_url'] ) ? $in['join_url'] : '' ),
				'profile_url' => esc_url_raw( isset( $in['profile_url'] ) ? $in['profile_url'] : '' ),
				'renew_url'   => esc_url_raw( isset( $in['renew_url'] ) ? $in['renew_url'] : '' ),
				'login_url'   => esc_url_raw( isset( $in['login_url'] ) ? $in['login_url'] : '' ),
			);
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_options_page( __( 'AoIR members', 'aoir-classic' ), __( 'AoIR members', 'aoir-classic' ), 'manage_options', 'aoir-members', 'aoir_members_settings_page' );
} );

function aoir_members_settings_page() {
	$s     = aoir_members_settings();
	$roles = wp_roles()->get_names();
	$wa    = shortcode_exists( 'wa_login' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AoIR members', 'aoir-classic' ); ?></h1>
		<p><?php esc_html_e( 'Controls who can see Members-only blocks and pages using the "Members area" template. Site editors and administrators can always see them.', 'aoir-classic' ); ?></p>
		<div class="notice notice-<?php echo $wa ? 'success' : 'warning'; ?> inline"><p>
			<?php
			echo $wa
				? esc_html__( 'Wild Apricot Login is active: members log in with their members.aoir.org account.', 'aoir-classic' )
				: esc_html__( 'Wild Apricot Login is not active, so members-only pages use the normal WordPress login. Install and connect the "Wild Apricot Login" plugin to let members use their members.aoir.org account.', 'aoir-classic' );
			?>
		</p></div>
		<form method="post" action="options.php">
			<?php settings_fields( 'aoir_members' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="aoir-roles"><?php esc_html_e( 'Roles that count as current members', 'aoir-classic' ); ?></label></th>
					<td>
						<input name="aoir_members[roles]" id="aoir-roles" type="text" class="large-text" value="<?php echo esc_attr( $s['roles'] ); ?>">
						<p class="description"><?php esc_html_e( 'Comma-separated. Leave empty to treat anyone who can log in as a member. Roles on this site:', 'aoir-classic' ); ?>
							<code><?php echo esc_html( implode( ', ', array_map( 'translate_user_role', $roles ) ) ); ?></code></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aoir-join"><?php esc_html_e( 'Join page', 'aoir-classic' ); ?></label></th>
					<td><input name="aoir_members[join_url]" id="aoir-join" type="url" class="large-text" value="<?php echo esc_attr( $s['join_url'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="aoir-profile"><?php esc_html_e( 'Membership profile page', 'aoir-classic' ); ?></label></th>
					<td><input name="aoir_members[profile_url]" id="aoir-profile" type="url" class="large-text" value="<?php echo esc_attr( $s['profile_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'Where members update their details. With Paid Memberships Pro this is /membership-account/.', 'aoir-classic' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="aoir-renew"><?php esc_html_e( 'Renewal page', 'aoir-classic' ); ?></label></th>
					<td><input name="aoir_members[renew_url]" id="aoir-renew" type="url" class="large-text" value="<?php echo esc_attr( $s['renew_url'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="aoir-login"><?php esc_html_e( 'Custom login page (optional)', 'aoir-classic' ); ?></label></th>
					<td><input name="aoir_members[login_url]" id="aoir-login" type="url" class="large-text" value="<?php echo esc_attr( $s['login_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'Only used when Wild Apricot Login is not active.', 'aoir-classic' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/* ----------------------------------- [aoir_member] shortcode for copy */

/**
 * [aoir_member field="name|profile|renew"] for use inside the members area,
 * e.g. "Welcome back, [aoir_member field=name]".
 */
add_shortcode( 'aoir_member', function ( $atts ) {
	$atts = shortcode_atts( array( 'field' => 'name' ), $atts );
	$s    = aoir_members_settings();
	switch ( $atts['field'] ) {
		case 'profile':
			return esc_url( $s['profile_url'] );
		case 'renew':
			return esc_url( $s['renew_url'] );
		default:
			$u = wp_get_current_user();
			return $u->exists() ? esc_html( $u->first_name ? $u->first_name : $u->display_name ) : esc_html__( 'member', 'aoir-classic' );
	}
} );

/* ------------------------------ keep members-area pages from leaking */

/** Is this post a page using the "Members area" template? */
function aoir_is_members_page( $post = null ) {
	$post = get_post( $post );
	return $post && 'members-area' === get_page_template_slug( $post );
}

/**
 * The Members area template hides the page on screen, but the same text is also
 * reachable through the REST API, feeds and excerpts. Blank it there too for
 * anyone who isn't a member. (The template shows the log-in window instead.)
 */
add_filter( 'the_content', function ( $content ) {
	return ( aoir_is_members_page() && 'yes' !== aoir_member_access() ) ? '' : $content;
}, 1 );

add_filter( 'get_the_excerpt', function ( $excerpt, $post ) {
	return ( aoir_is_members_page( $post ) && 'yes' !== aoir_member_access() ) ? '' : $excerpt;
}, 1, 2 );

/** Members-area pages stay out of site search for non-members. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() || 'yes' === aoir_member_access() ) {
		return;
	}
	$q->set( 'meta_query', array(
		'relation' => 'OR',
		array( 'key' => '_wp_page_template', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_wp_page_template', 'value' => 'members-area', 'compare' => '!=' ),
	) );
} );

/* ------------------------- Paid Memberships Pro (Wild Apricot replacement) */

/**
 * When membership moves fully into WordPress with Paid Memberships Pro, a "current
 * member" is anyone with an active PMPro level. The role list in Settings → AoIR
 * members then names PMPro levels instead (names or IDs), or stays empty for "any level".
 */
add_filter( 'aoir_member_access', function ( $result, $roles ) {
	if ( ! function_exists( 'pmpro_hasMembershipLevel' ) || ! is_user_logged_in() || current_user_can( 'edit_others_posts' ) ) {
		return $result;
	}
	$settings = aoir_members_settings();
	$levels   = aoir_parse_roles( '' !== trim( (string) $roles ) ? $roles : $settings['roles'] );
	if ( empty( $levels ) ) {
		return pmpro_hasMembershipLevel() ? 'yes' : 'lapsed';
	}
	foreach ( (array) pmpro_getMembershipLevelsForUser( get_current_user_id() ) as $level ) {
		if ( in_array( strtolower( $level->name ), $levels, true ) || in_array( (string) $level->id, $levels, true ) ) {
			return 'yes';
		}
	}
	return 'lapsed';
}, 10, 2 );
