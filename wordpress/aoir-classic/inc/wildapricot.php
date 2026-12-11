<?php
/**
 * Wild Apricot inside aoir.org. Wild Apricot stays the membership system (dues, renewals,
 * receipts, the directory, event registration, donations); the site shows it in its own windows.
 *
 * Drawn by the theme from Wild Apricot's API (needs an API key, Settings → Wild Apricot):
 *   [aoir_wa_levels]            membership levels and dues
 *   [aoir_wa_events limit="5"]  upcoming public events, each linking to its registration form
 *
 * Wild Apricot's own forms, embedded as its widgets (payment and personal data stay on Wild Apricot):
 *   [aoir_wa_widget name="join"]       membership application
 *   [aoir_wa_widget name="profile"]    the member's profile, renewal, receipts
 *   [aoir_wa_widget name="directory"]  member directory (members only, by Wild Apricot's privacy rules)
 *   [aoir_wa_widget name="events"]     events list, or one event's registration with ?event=ID
 *   [aoir_wa_widget name="donate"]     donation form
 *
 * The widgets take their look from Wild Apricot. assets/wildapricot-widgets.css restyles them to
 * match this theme: paste it into Wild Apricot → Website → Settings → CSS customization.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

/** API address. Wild Apricot's current spec is v2.4; v2.2 is the long-standing version. */
define( 'AOIR_WA_API', apply_filters( 'aoir_wa_api_base', 'https://api.wildapricot.org/v2.2' ) );

/** Settings with defaults (the page addresses are members.aoir.org's current ones). */
function aoir_wa_settings() {
	$saved = get_option( 'aoir_wa', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), array(
		'site'      => 'https://members.aoir.org',
		'api_key'   => '',
		'join'      => 'join',
		'profile'   => 'Sys/Profile',
		'directory' => '',
		'events'    => 'page-1446872',
		'donate'    => 'donate',
	) );
}

/** The five embeddable Wild Apricot pages: label and a starting height. */
function aoir_wa_widgets() {
	return array(
		'join'      => array( __( 'Membership application (Join)', 'aoir-classic' ), 1100 ),
		'profile'   => array( __( 'Member profile and renewal', 'aoir-classic' ), 1000 ),
		'directory' => array( __( 'Member directory', 'aoir-classic' ), 800 ),
		'events'    => array( __( 'Events and registration', 'aoir-classic' ), 1000 ),
		'donate'    => array( __( 'Donation form', 'aoir-classic' ), 900 ),
	);
}

/**
 * Address of a Wild Apricot page and of its widget version.
 * A page "page-1446872" on members.aoir.org is https://members.aoir.org/page-1446872, and its widget
 * https://members.aoir.org/widget/page-1446872. A full address pasted into the setting also works.
 *
 * @return array{page:string,widget:string}|null
 */
function aoir_wa_address( $name, $event = 0 ) {
	$s    = aoir_wa_settings();
	$site = untrailingslashit( $s['site'] );
	$path = 'events' === $name && $event ? 'event-' . (int) $event : ( isset( $s[ $name ] ) ? trim( (string) $s[ $name ] ) : '' );
	if ( '' === $path || '' === $site ) {
		return null;
	}
	if ( preg_match( '#^https?://#i', $path ) ) {
		$parts = wp_parse_url( $path );
		$site  = $parts['scheme'] . '://' . $parts['host'];
		$path  = isset( $parts['path'] ) ? $parts['path'] : '';
		$path .= isset( $parts['query'] ) ? '?' . $parts['query'] : '';
	}
	$path = ltrim( preg_replace( '#^/?widget/#i', '', ltrim( $path, '/' ) ), '/' );
	return array(
		'page'   => $site . '/' . $path,
		'widget' => $site . '/widget/' . $path,
	);
}

/* --------------------------------------------------- API (server to server, with the API key) */

/** An access token and the account ID, cached until shortly before the token expires. */
function aoir_wa_auth() {
	$key = aoir_wa_settings()['api_key'];
	if ( ! $key ) {
		return new WP_Error( 'aoir_wa_no_key', __( 'No Wild Apricot API key is set.', 'aoir-classic' ) );
	}
	$cache = get_transient( 'aoir_wa_auth' );
	if ( is_array( $cache ) && ! empty( $cache['token'] ) && ! empty( $cache['account'] ) ) {
		return $cache;
	}
	$res = wp_remote_post( 'https://oauth.wildapricot.org/auth/token', array(
		'timeout' => 15,
		'headers' => array(
			'Authorization' => 'Basic ' . base64_encode( 'APIKEY:' . $key ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			'Content-Type'  => 'application/x-www-form-urlencoded',
		),
		'body'    => 'grant_type=client_credentials&scope=auto',
	) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $res ) || empty( $body['access_token'] ) ) {
		return new WP_Error( 'aoir_wa_auth', __( 'Wild Apricot refused the API key.', 'aoir-classic' ) );
	}
	$account = isset( $body['Permissions'][0]['AccountId'] ) ? (int) $body['Permissions'][0]['AccountId'] : 0;
	if ( ! $account ) {
		$list    = wp_remote_get( AOIR_WA_API . '/accounts', array( 'timeout' => 15, 'headers' => array( 'Authorization' => 'Bearer ' . $body['access_token'], 'Accept' => 'application/json' ) ) );
		$list    = is_wp_error( $list ) ? array() : json_decode( wp_remote_retrieve_body( $list ), true );
		$account = isset( $list[0]['Id'] ) ? (int) $list[0]['Id'] : 0;
	}
	if ( ! $account ) {
		return new WP_Error( 'aoir_wa_account', __( 'Couldn\'t find the Wild Apricot account for this key.', 'aoir-classic' ) );
	}
	$auth = array( 'token' => $body['access_token'], 'account' => $account );
	$life = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 1800;
	set_transient( 'aoir_wa_auth', $auth, max( 60, $life - 120 ) );
	return $auth;
}

/** GET an account resource, e.g. aoir_wa_get( '/events', array( '$filter' => 'IsUpcoming eq true' ) ). */
function aoir_wa_get( $path, $query = array() ) {
	$auth = aoir_wa_auth();
	if ( is_wp_error( $auth ) ) {
		return $auth;
	}
	$url = AOIR_WA_API . '/accounts/' . $auth['account'] . $path . ( $query ? '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) : '' );
	$res = wp_remote_get( $url, array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $auth['token'], 'Accept' => 'application/json' ) ) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	if ( 401 === wp_remote_retrieve_response_code( $res ) ) {
		delete_transient( 'aoir_wa_auth' ); // token expired early; the next request gets a new one
	}
	if ( 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return new WP_Error( 'aoir_wa_http', sprintf( 'Wild Apricot answered %d', wp_remote_retrieve_response_code( $res ) ) );
	}
	return json_decode( wp_remote_retrieve_body( $res ), true );
}

/** Cached wrapper: good answers are kept for $ttl, failures for 5 minutes so the site doesn't keep asking. */
function aoir_wa_cached( $key, $ttl, $fetch ) {
	$key  = 'aoir_wa_' . $key . '_' . (int) get_option( 'aoir_wa_gen', 0 );
	$hit  = get_transient( $key );
	if ( false !== $hit ) {
		return $hit;
	}
	$data = call_user_func( $fetch );
	if ( is_wp_error( $data ) || null === $data ) {
		set_transient( $key, array(), 5 * MINUTE_IN_SECONDS );
		return array();
	}
	set_transient( $key, $data, $ttl );
	return $data;
}

/** Membership levels that the public can apply for, cheapest last (Wild Apricot's order otherwise). */
function aoir_wa_levels() {
	return aoir_wa_cached( 'levels', 6 * HOUR_IN_SECONDS, function () {
		$levels = aoir_wa_get( '/membershiplevels', array( '$top' => 100 ) );
		if ( is_wp_error( $levels ) || ! is_array( $levels ) ) {
			return $levels;
		}
		return array_values( array_filter( $levels, function ( $l ) { return ! empty( $l['PublicCanApply'] ); } ) );
	} );
}

/**
 * Upcoming public events, soonest first. Each: Id, Name, StartDate, Location, RegistrationEnabled, Summary.
 * With an API key they come from the API; without one, from the events page's public RSS feed.
 */
function aoir_wa_events() {
	if ( aoir_wa_settings()['api_key'] ) {
		return aoir_wa_cached( 'events', HOUR_IN_SECONDS, function () {
			$res = aoir_wa_get( '/events', array( '$filter' => 'IsUpcoming eq true', '$sort' => 'ByStartDate asc', '$top' => 100 ) );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$events = isset( $res['Events'] ) ? (array) $res['Events'] : array();
			return array_values( array_filter( $events, function ( $e ) { return isset( $e['AccessLevel'] ) && 'Public' === $e['AccessLevel']; } ) );
		} );
	}
	return aoir_wa_cached( 'events_feed', HOUR_IN_SECONDS, function () {
		$addr = aoir_wa_address( 'events' );
		if ( ! $addr ) {
			return array();
		}
		include_once ABSPATH . WPINC . '/feed.php';
		$feed = fetch_feed( strtok( $addr['page'], '?' ) . '/RSS' );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		$events = array();
		foreach ( $feed->get_items( 0, 100 ) as $item ) {
			if ( ! preg_match( '#event-(\d+)#', (string) $item->get_permalink(), $m ) ) {
				continue;
			}
			$summary  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $item->get_description() ) ) );
			$events[] = array(
				'Id'                  => (int) $m[1],
				'Name'                => wp_strip_all_tags( (string) $item->get_title() ),
				'StartDate'           => '',
				'Location'            => '',
				'RegistrationEnabled' => true,
				'Summary'             => wp_html_excerpt( $summary, 160, '…' ),
			);
		}
		return $events;
	} );
}

/**
 * The most recent public events, newest first (shown when nothing is coming up).
 * With an API key they come from the API; without one, from the "Past events" list on the public events page.
 */
function aoir_wa_past_events() {
	if ( aoir_wa_settings()['api_key'] ) {
		return aoir_wa_cached( 'past_events', 6 * HOUR_IN_SECONDS, function () {
			$res = aoir_wa_get( '/events', array( '$filter' => 'IsUpcoming eq false', '$sort' => 'ByStartDate desc', '$top' => 20 ) );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$events = isset( $res['Events'] ) ? (array) $res['Events'] : array();
			return array_values( array_filter( $events, function ( $e ) { return isset( $e['AccessLevel'] ) && 'Public' === $e['AccessLevel']; } ) );
		} );
	}
	return aoir_wa_cached( 'past_events_page', 6 * HOUR_IN_SECONDS, function () {
		$addr = aoir_wa_address( 'events' );
		if ( ! $addr ) {
			return array();
		}
		$res = wp_remote_get( $addr['widget'], array( 'timeout' => 15 ) );
		if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
			return is_wp_error( $res ) ? $res : new WP_Error( 'aoir_wa_page', 'Events page didn\'t answer' );
		}
		// <tr id="idPastEvent_6631861"><td class="left"> 14 Oct 2026 </td><td><a … class="pastEventLink" …>#AoIR2026 Regenerations</a>
		preg_match_all( '#idPastEvent_(\d+)".*?<td[^>]*>\s*([^<]+?)\s*</td>.*?pastEventLink[^>]*>(.*?)</a>#s', wp_remote_retrieve_body( $res ), $rows, PREG_SET_ORDER );
		$events = array();
		foreach ( $rows as $r ) {
			$events[] = array(
				'Id'        => (int) $r[1],
				'Name'      => html_entity_decode( wp_strip_all_tags( $r[3] ), ENT_QUOTES, 'UTF-8' ),
				'StartDate' => trim( $r[2] ),
				'Location'  => '',
			);
		}
		return $events;
	} );
}

/** Where a registration form for an event opens on aoir.org: the Events page with ?event=ID. */
function aoir_wa_event_link( $id ) {
	$page = get_page_by_path( 'events' );
	return add_query_arg( 'event', (int) $id, $page ? get_permalink( $page ) : home_url( '/events/' ) ) . '#register';
}

/* --------------------------------------------------- shortcodes */

add_shortcode( 'aoir_wa_widget', function ( $atts ) {
	$atts    = shortcode_atts( array( 'name' => 'join', 'height' => 0, 'list' => '' ), $atts, 'aoir_wa_widget' );
	$widgets = aoir_wa_widgets();
	$name    = sanitize_key( $atts['name'] );
	if ( ! isset( $widgets[ $name ] ) ) {
		return '';
	}
	$event = 'events' === $name && isset( $_GET['event'] ) ? absint( $_GET['event'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'events' === $name && ! $event && empty( $atts['list'] ) ) {
		// The Events page draws the list itself; this window only opens for one event's form.
		return '<span class="aoir-wa-hide-window" hidden></span>';
	}
	$addr  = aoir_wa_address( $name, $event );
	if ( ! $addr ) {
		return current_user_can( 'manage_options' )
			? '<p class="aoir-wa-missing">' . sprintf( /* translators: %s: settings link */ esc_html__( 'Add this Wild Apricot page under %s.', 'aoir-classic' ), '<a href="' . esc_url( admin_url( 'options-general.php?page=aoir-wildapricot' ) ) . '">' . esc_html__( 'Settings → Wild Apricot', 'aoir-classic' ) . '</a>' ) . '</p>'
			: '';
	}
	$height = (int) $atts['height'] ? (int) $atts['height'] : $widgets[ $name ][1];
	/* translators: %s: what the form is, e.g. "Membership application (Join)" */
	$title = sprintf( __( 'Wild Apricot: %s', 'aoir-classic' ), $widgets[ $name ][0] );
	$back = '';
	if ( $event ) {
		$page = get_page_by_path( 'events' );
		$back = '<p class="aoir-wa-note"><a href="' . esc_url( $page ? get_permalink( $page ) : home_url( '/events/' ) ) . '">' . esc_html__( '← All events', 'aoir-classic' ) . '</a></p>';
	}
	return '<div class="aoir-wa" data-wa="' . esc_attr( $name ) . '">' . $back
		. '<iframe class="aoir-wa-frame" src="' . esc_url( $addr['widget'] ) . '" title="' . esc_attr( $title ) . '" style="height:' . $height . 'px" loading="lazy" allow="payment" referrerpolicy="strict-origin-when-cross-origin"></iframe>'
		. '<p class="aoir-wa-fallback">' . esc_html__( 'Form not showing? Your browser may be blocking it.', 'aoir-classic' ) . ' <a href="' . esc_url( $addr['page'] ) . '">' . esc_html__( 'Open it on members.aoir.org', 'aoir-classic' ) . '</a></p>'
		. '</div>';
} );

add_shortcode( 'aoir_wa_levels', function () {
	$levels = aoir_wa_levels();
	$rows   = array();
	foreach ( $levels as $l ) {
		$fee    = isset( $l['MembershipFee'] ) ? (float) $l['MembershipFee'] : 0;
		$rows[] = array( $l['Name'], $fee > 0 ? '$' . number_format_i18n( $fee, floor( $fee ) == $fee ? 0 : 2 ) : __( 'Free', 'aoir-classic' ) ); // phpcs:ignore Universal.Operators.StrictComparisons
	}
	if ( ! $rows ) {
		// No API key yet, or Wild Apricot didn't answer: the dues as published.
		$rows = array(
			array( __( 'Standard individual', 'aoir-classic' ), '$65' ),
			array( __( 'Student, incl. PhD', 'aoir-classic' ), '$45' ),
			array( __( 'Individuals in non-OECD countries', 'aoir-classic' ), '$15' ),
			array( __( 'Lifetime (protected from future increases)', 'aoir-classic' ), '$1,500' ),
		);
	}
	$out = '<ul class="wp-block-list is-style-ruled aoir-wa-levels">';
	foreach ( $rows as $r ) {
		$out .= '<li><span>' . esc_html( $r[0] ) . '</span> <strong>' . esc_html( $r[1] ) . '</strong></li>';
	}
	return $out . '</ul>';
} );

add_shortcode( 'aoir_wa_events', function ( $atts ) {
	$atts     = shortcode_atts( array( 'limit' => 5 ), $atts, 'aoir_wa_events' );
	$limit    = max( 1, (int) $atts['limit'] );
	$events   = array_slice( aoir_wa_events(), 0, $limit );
	$page     = get_page_by_path( 'events' );
	$all      = $page ? get_permalink( $page ) : home_url( '/events/' );
	$on_page  = $page && is_page( $page->ID );
	$note     = '';
	$upcoming = (bool) $events;
	if ( ! $upcoming ) {
		// Nothing coming up: say so, and show the most recent events instead of an empty window.
		$events = array_slice( aoir_wa_past_events(), 0, min( $limit, 5 ) );
		$note   = '<p class="aoir-wa-note"><strong>' . esc_html__( 'No upcoming events yet.', 'aoir-classic' ) . '</strong> '
			. ( $events ? esc_html__( 'The most recent ones:', 'aoir-classic' ) : '' )
			. ( $on_page ? '' : ' <a href="' . esc_url( $all ) . '">' . esc_html__( 'All events', 'aoir-classic' ) . '</a>' ) . '</p>';
		if ( ! $events ) {
			if ( ! aoir_wa_address( 'events' ) && current_user_can( 'manage_options' ) ) {
				$note .= '<p class="aoir-wa-note aoir-wa-missing">' . sprintf( /* translators: %s: settings link */ esc_html__( 'Add the Wild Apricot events page under %s.', 'aoir-classic' ), '<a href="' . esc_url( admin_url( 'options-general.php?page=aoir-wildapricot' ) ) . '">' . esc_html__( 'Settings → Wild Apricot', 'aoir-classic' ) . '</a>' ) . '</p>';
			}
			return $note;
		}
	}
	$rows = '';
	foreach ( $events as $e ) {
		$start = ! empty( $e['StartDate'] ) ? strtotime( $e['StartDate'] ) : 0;
		$when  = $start ? wp_date( get_option( 'date_format' ), $start ) : '';
		$link  = aoir_wa_event_link( $e['Id'] );
		$about = ! empty( $e['Summary'] ) ? '<br><span class="aoir-wa-summary">' . esc_html( $e['Summary'] ) . '</span>' : '';
		if ( ! $upcoming ) {
			$state = '<a href="' . esc_url( $link ) . '">' . esc_html__( 'Details', 'aoir-classic' ) . '</a>';
		} elseif ( ! empty( $e['RegistrationEnabled'] ) ) {
			$state = '<a href="' . esc_url( $link ) . '">' . esc_html__( 'Register', 'aoir-classic' ) . '</a>';
		} else {
			$state = esc_html__( 'Not open yet', 'aoir-classic' );
		}
		$rows .= '<tr><td><a href="' . esc_url( $link ) . '">' . esc_html( $e['Name'] ) . '</a>' . $about . '</td>'
			. '<td>' . esc_html( $when ) . '</td>'
			. '<td>' . $state . '</td></tr>';
	}
	return $note . '<figure class="wp-block-table is-style-finder aoir-wa-events"><table><thead><tr><th>' . esc_html__( 'Event', 'aoir-classic' ) . '</th><th>' . esc_html__( 'Date', 'aoir-classic' ) . '</th><th>' . esc_html( $upcoming ? __( 'Registration', 'aoir-classic' ) : __( 'Event page', 'aoir-classic' ) ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></figure>';
} );

/* --------------------------------------------------- settings: Settings → Wild Apricot */

add_action( 'admin_init', function () {
	register_setting( 'aoir_wa', 'aoir_wa', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $in ) {
			$in  = is_array( $in ) ? $in : array();
			$out = array(
				'site'    => esc_url_raw( untrailingslashit( isset( $in['site'] ) ? trim( $in['site'] ) : '' ) ),
				'api_key' => sanitize_text_field( isset( $in['api_key'] ) ? $in['api_key'] : '' ),
			);
			foreach ( array_keys( aoir_wa_widgets() ) as $k ) {
				$out[ $k ] = sanitize_text_field( isset( $in[ $k ] ) ? trim( $in[ $k ] ) : '' );
			}
			delete_transient( 'aoir_wa_auth' );
			update_option( 'aoir_wa_gen', (int) get_option( 'aoir_wa_gen', 0 ) + 1 ); // clears cached levels and events
			return $out;
		},
	) );
} );

add_action( 'admin_menu', function () {
	add_options_page( __( 'Wild Apricot', 'aoir-classic' ), __( 'Wild Apricot', 'aoir-classic' ), 'manage_options', 'aoir-wildapricot', 'aoir_wa_settings_page' );
} );

function aoir_wa_settings_page() {
	$s   = aoir_wa_settings();
	$css = get_theme_file_path( 'assets/wildapricot-widgets.css' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Wild Apricot', 'aoir-classic' ); ?></h1>
		<p><?php esc_html_e( 'Wild Apricot stays AoIR\'s membership system. These settings show its forms and data inside aoir.org\'s windows.', 'aoir-classic' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'aoir_wa' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="aoir-wa-site"><?php esc_html_e( 'Wild Apricot site', 'aoir-classic' ); ?></label></th>
					<td><input name="aoir_wa[site]" id="aoir-wa-site" type="url" class="regular-text" value="<?php echo esc_attr( $s['site'] ); ?>"></td></tr>
				<tr><th scope="row"><label for="aoir-wa-key"><?php esc_html_e( 'API key', 'aoir-classic' ); ?></label></th>
					<td><input name="aoir_wa[api_key]" id="aoir-wa-key" type="password" class="regular-text" autocomplete="off" value="<?php echo esc_attr( $s['api_key'] ); ?>">
					<p class="description"><?php esc_html_e( 'For the membership levels and events lists. Wild Apricot → Settings → Security → Authorized applications → Authorize application → Server application, with read-only access. Leave empty to show the published dues and only link to events.', 'aoir-classic' ); ?></p></td></tr>
				<?php foreach ( aoir_wa_widgets() as $k => $w ) : ?>
				<tr><th scope="row"><label for="aoir-wa-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $w[0] ); ?></label></th>
					<td><input name="aoir_wa[<?php echo esc_attr( $k ); ?>]" id="aoir-wa-<?php echo esc_attr( $k ); ?>" type="text" class="regular-text" value="<?php echo esc_attr( $s[ $k ] ); ?>">
					<?php $a = aoir_wa_address( $k ); ?>
					<p class="description"><?php echo $a ? esc_html( sprintf( /* translators: %s: widget address */ __( 'Embeds %s', 'aoir-classic' ), $a['widget'] ) ) : esc_html__( 'Not set: the page shows nothing here.', 'aoir-classic' ); ?></p></td></tr>
				<?php endforeach; ?>
			</table>
			<p class="description"><?php esc_html_e( 'Each page is its address on the Wild Apricot site (e.g. join or page-1446872, or the full https:// address). The widget version is the same address with /widget/ before the page, as in Website → Settings → Widgets code.', 'aoir-classic' ); ?></p>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Make the widgets match the site', 'aoir-classic' ); ?></h2>
		<p><?php esc_html_e( 'Wild Apricot draws its own forms. Paste this into Wild Apricot → Website → Settings → CSS customization, so they appear in black and white with Atkinson Hyperlegible, like the rest of aoir.org. It also changes members.aoir.org itself.', 'aoir-classic' ); ?></p>
		<textarea readonly rows="14" class="large-text code" onclick="this.select()"><?php echo esc_textarea( is_readable( $css ) ? file_get_contents( $css ) : '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions ?></textarea>
	</div>
	<?php
}
