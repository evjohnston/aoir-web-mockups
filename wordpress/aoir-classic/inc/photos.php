<?php
/**
 * Community photos: members upload, an editor approves, and approved photos appear
 * in the Photo Archive and the Scrapbook windows.
 *
 * [aoir_scrapbook start="0"]  a window's worth of photos, one at a time (assets/windows.js moves it on)
 * [aoir_photo_archive]        every approved photo, newest year first
 * [aoir_photo_upload]         the upload form (members only)
 *
 * Each approved photo is drawn in 1-bit black and white (Atkinson dither, as the conference
 * pictures are) with a colour copy shown on hover, saved under uploads/community/.
 * Until any photo is approved, the bundled stand-ins in assets/images/community/ are shown.
 *
 * @package aoir-classic
 */

defined( 'ABSPATH' ) || exit;

define( 'AOIR_PHOTO_META', '_aoir_community' ); // 'pending' or 'approved'
define( 'AOIR_PHOTO_MAX_BYTES', 10 * MB_IN_BYTES );

/** Where the rendered copies live: uploads/community/ (the name the hover script looks for). */
function aoir_photo_dir() {
	$up = wp_upload_dir();
	return array(
		'path' => trailingslashit( $up['basedir'] ) . 'community/',
		'url'  => trailingslashit( $up['baseurl'] ) . 'community/',
	);
}

/** The Photo Archive page's address. */
function aoir_photo_archive_url() {
	$page = get_page_by_path( 'photos' );
	return $page ? get_permalink( $page ) : home_url( '/photos/' );
}

/* --------------------------------------------------- drawing the 1-bit copies */

/** Crop an image to w×h from the centre and scale it. Returns a GD truecolour image. */
function aoir_photo_crop( $src, $w, $h ) {
	$sw = imagesx( $src );
	$sh = imagesy( $src );
	if ( $sw / $sh > $w / $h ) {
		$ch = $sh;
		$cw = (int) round( $sh * $w / $h );
	} else {
		$cw = $sw;
		$ch = (int) round( $sw * $h / $w );
	}
	$out = imagecreatetruecolor( $w, $h );
	imagecopyresampled( $out, $src, 0, 0, (int) ( ( $sw - $cw ) / 2 ), (int) ( ( $sh - $ch ) / 2 ), $w, $h, $cw, $ch );
	return $out;
}

/** Atkinson-dither a GD image to a two-colour palette image, brightness evened out first. */
function aoir_photo_dither( $im ) {
	$w    = imagesx( $im );
	$h    = imagesy( $im );
	$g    = array();
	$sum  = 0;
	$min  = 255;
	$max  = 0;
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x++ ) {
			$c   = imagecolorat( $im, $x, $y );
			$v   = 0.299 * ( ( $c >> 16 ) & 255 ) + 0.587 * ( ( $c >> 8 ) & 255 ) + 0.114 * ( $c & 255 );
			$g[] = $v;
			$sum += $v;
			$min  = min( $min, $v );
			$max  = max( $max, $v );
		}
	}
	$range = max( 1, $max - $min );
	$mean  = min( 0.95, max( 0.05, ( $sum / count( $g ) - $min ) / $range ) );
	$gamma = log( 0.6 ) / log( $mean ); // bring the average to 60% grey, as the build script does
	foreach ( $g as $i => $v ) {
		$g[ $i ] = 255 * pow( ( $v - $min ) / $range, $gamma );
	}
	$out   = imagecreate( $w, $h );
	$black = imagecolorallocate( $out, 0, 0, 0 );
	$white = imagecolorallocate( $out, 255, 255, 255 );
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x++ ) {
			$i   = $y * $w + $x;
			$old = $g[ $i ];
			$new = $old >= 128 ? 255 : 0;
			imagesetpixel( $out, $x, $y, $new ? $white : $black );
			$e = ( $old - $new ) / 8;
			if ( $x + 1 < $w ) { $g[ $i + 1 ] += $e; }
			if ( $x + 2 < $w ) { $g[ $i + 2 ] += $e; }
			if ( $y + 1 < $h ) {
				if ( $x > 0 ) { $g[ $i + $w - 1 ] += $e; }
				$g[ $i + $w ] += $e;
				if ( $x + 1 < $w ) { $g[ $i + $w + 1 ] += $e; }
			}
			if ( $y + 2 < $h ) { $g[ $i + 2 * $w ] += $e; }
		}
	}
	return $out;
}

/** Write the Scrapbook and archive-tile copies (1-bit PNG plus colour JPEG) for one attachment. */
function aoir_photo_render( $id ) {
	if ( ! function_exists( 'imagecreatefromstring' ) ) {
		return false;
	}
	$file = get_attached_file( $id );
	if ( ! $file || ! is_readable( $file ) ) {
		return false;
	}
	$src = @imagecreatefromstring( file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	if ( ! $src ) {
		return false;
	}
	$dir = aoir_photo_dir();
	wp_mkdir_p( $dir['path'] . 'color' );
	foreach ( array( 'p' . $id => array( 332, 222 ), 'tile-p' . $id => array( 204, 136 ) ) as $name => $size ) {
		$small = aoir_photo_crop( $src, $size[0], $size[1] );
		$bw    = aoir_photo_dither( $small );
		imagepng( $bw, $dir['path'] . $name . '.png', 9 );
		$big = aoir_photo_crop( $src, $size[0] * 2, $size[1] * 2 );
		imagejpeg( $big, $dir['path'] . 'color/' . $name . '.jpg', 78 );
		imagedestroy( $small );
		imagedestroy( $bw );
		imagedestroy( $big );
	}
	imagedestroy( $src );
	return true;
}

/** Remove an attachment's rendered copies. */
function aoir_photo_unrender( $id ) {
	$dir = aoir_photo_dir();
	foreach ( array( 'p' . $id, 'tile-p' . $id ) as $name ) {
		wp_delete_file( $dir['path'] . $name . '.png' );
		wp_delete_file( $dir['path'] . 'color/' . $name . '.jpg' );
	}
}
add_action( 'delete_attachment', 'aoir_photo_unrender' );

/* --------------------------------------------------- reading the photos */

/**
 * Photos to show: approved uploads, or the bundled stand-ins while there are none.
 *
 * @param int    $limit   How many (0 for all).
 * @param string $orderby 'date' (newest first) or 'rand'.
 * @return array[] Each: big, tile (1-bit URLs), colour (full-colour URL), caption, credit, year, link, standin.
 */
function aoir_community_photos( $limit = 0, $orderby = 'date' ) {
	$ids = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => $limit ? $limit : 200,
		'orderby'        => 'rand' === $orderby ? 'rand' : 'date',
		'meta_key'       => AOIR_PHOTO_META, // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => 'approved', // phpcs:ignore WordPress.DB.SlowDBQuery
		'fields'         => 'ids',
	) );
	$dir    = aoir_photo_dir();
	$photos = array();
	foreach ( $ids as $id ) {
		if ( ! file_exists( $dir['path'] . 'p' . $id . '.png' ) && ! aoir_photo_render( $id ) ) {
			continue;
		}
		$year     = (int) get_post_meta( $id, '_aoir_photo_year', true );
		$photos[] = array(
			'big'     => $dir['url'] . 'p' . $id . '.png',
			'tile'    => $dir['url'] . 'tile-p' . $id . '.png',
			'colour'  => wp_get_attachment_url( $id ),
			'caption' => get_the_title( $id ),
			'credit'  => (string) get_post_meta( $id, '_aoir_photo_credit', true ),
			'year'    => $year ? $year : (int) get_the_date( 'Y', $id ),
			'standin' => false,
			'source'  => '',
		);
	}
	if ( $photos ) {
		if ( 'date' === $orderby ) {
			usort( $photos, function ( $a, $b ) { return $b['year'] - $a['year']; } );
		}
		return $photos;
	}

	$json = get_theme_file_path( 'assets/images/community/standins.json' );
	$list = is_readable( $json ) ? json_decode( file_get_contents( $json ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
	foreach ( (array) $list as $p ) {
		$base     = get_theme_file_uri( 'assets/images/community/' );
		$photos[] = array(
			'big'         => $base . $p['slug'] . '.png',
			'tile'        => $base . 'tile-' . $p['slug'] . '.png',
			'colour'      => $base . 'color/' . $p['slug'] . '.jpg',
			'caption'     => $p['caption'],
			'credit'      => $p['author'],
			'year'        => (int) $p['year'],
			'standin'     => true,
			'source'      => $p['source'],
			'licence'     => $p['licence'],
			'licence_url' => $p['licence_url'],
		);
	}
	if ( 'rand' === $orderby ) {
		shuffle( $photos );
	} else {
		usort( $photos, function ( $a, $b ) { return $b['year'] - $a['year']; } );
	}
	return $limit ? array_slice( $photos, 0, $limit ) : $photos;
}

/* --------------------------------------------------- shortcodes */

add_shortcode( 'aoir_scrapbook', function ( $atts ) {
	$atts   = shortcode_atts( array( 'start' => 0, 'count' => 8 ), $atts, 'aoir_scrapbook' );
	$photos = aoir_community_photos( max( 2, (int) $atts['count'] ), 'rand' );
	if ( ! $photos ) {
		return '';
	}
	$link   = aoir_photo_archive_url();
	$label  = $photos[0]['standin'] ? __( 'AoIR community · stand-in photos', 'aoir-classic' ) : __( 'AoIR community', 'aoir-classic' );
	$slides = '';
	foreach ( $photos as $p ) {
		$slides .= '<li><a href="' . esc_url( $link ) . '"><img src="' . esc_url( $p['big'] ) . '" alt="" width="332" height="222" loading="lazy">'
			. '<span class="sb-cap">' . esc_html( $p['caption'] ) . '<span class="screen-reader-text"> ' . esc_html__( '(open the Photo Archive)', 'aoir-classic' ) . '</span></span></a></li>';
	}
	return '<div class="scrapbook" data-start="' . (int) $atts['start'] . '" data-interval="6000">'
		/* translators: 1: number of the photo shown, 2: number of photos */
		. '<div class="sb-bar"><span class="sb-count">' . esc_html( sprintf( __( '%1$d of %2$d', 'aoir-classic' ), 1, count( $photos ) ) ) . '</span><span>' . esc_html( $label ) . '</span></div>'
		. '<ul class="sb-slides">' . $slides . '</ul>'
		. '<div class="sb-controls"><button type="button" class="sb-prev"><span class="screen-reader-text">' . esc_html__( 'Previous photo', 'aoir-classic' ) . '</span></button>'
		. '<button type="button" class="sb-pause" aria-pressed="false">' . esc_html__( 'Pause', 'aoir-classic' ) . '</button>'
		. '<button type="button" class="sb-next"><span class="screen-reader-text">' . esc_html__( 'Next photo', 'aoir-classic' ) . '</span></button>'
		. '<a class="sb-add" href="' . esc_url( $link . '#add' ) . '">' . esc_html__( 'Add Yours…', 'aoir-classic' ) . '</a></div></div>';
} );

add_shortcode( 'aoir_photo_archive', function () {
	$photos = aoir_community_photos();
	if ( ! $photos ) {
		return '<p>' . esc_html__( 'No photos yet. Be the first to add one.', 'aoir-classic' ) . '</p>';
	}
	$out  = '';
	$year = null;
	foreach ( $photos as $p ) {
		if ( $p['year'] !== $year ) {
			$out .= ( null === $year ? '' : '</ul>' ) . '<h3 class="photo-year">' . (int) $p['year'] . '</h3><ul class="postcards photo-grid">';
			$year = $p['year'];
		}
		$out .= '<li><a href="' . esc_url( $p['colour'] ) . '"><img src="' . esc_url( $p['tile'] ) . '" alt="" width="204" height="136" loading="lazy"><span class="pc-name">' . esc_html( $p['caption'] ) . '</span></a>'
			. ( $p['credit'] ? '<span class="pc-meta">' . esc_html( sprintf( /* translators: %s: photographer */ __( 'Photo: %s', 'aoir-classic' ), $p['credit'] ) ) . '</span>' : '' ) . '</li>';
	}
	$out .= '</ul>';
	if ( $photos[0]['standin'] ) {
		$credits = array();
		foreach ( $photos as $p ) {
			$lic       = $p['licence_url'] ? '<a href="' . esc_url( $p['licence_url'] ) . '">' . esc_html( $p['licence'] ) . '</a>' : esc_html( $p['licence'] );
			$credits[] = esc_html( $p['caption'] ) . ': <a href="' . esc_url( $p['source'] ) . '">' . esc_html( $p['credit'] ) . '</a>, ' . $lic;
		}
		$out .= '<details class="credits aoir-credits"><summary>' . esc_html__( 'Photo credits', 'aoir-classic' ) . '</summary><p class="has-small-font-size">'
			. esc_html__( 'These are stand-ins from Wikimedia Commons until members add their own; they keep their licences.', 'aoir-classic' ) . ' ' . implode( '; ', $credits ) . '.</p></details>';
	}
	return $out;
} );

add_shortcode( 'aoir_photo_upload', function () {
	$notice = '';
	if ( isset( $_GET['aoir_photo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$state  = sanitize_key( wp_unslash( $_GET['aoir_photo'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$notes  = array(
			'sent'  => __( 'Thanks! An editor will look at your photo soon.', 'aoir-classic' ),
			'type'  => __( 'That file isn\'t a JPEG, PNG or WebP picture.', 'aoir-classic' ),
			'big'   => __( 'That file is over 10 MB. Please send a smaller copy.', 'aoir-classic' ),
			'error' => __( 'Something went wrong with the upload. Please try again.', 'aoir-classic' ),
		);
		$notice = isset( $notes[ $state ] ) ? '<p class="aoir-photo-notice" role="status"><strong>' . esc_html( $notes[ $state ] ) . '</strong></p>' : '';
	}
	$access = aoir_member_access();
	if ( 'yes' !== $access ) {
		$s    = aoir_members_settings();
		$join = $s['join_url'] ? $s['join_url'] : home_url( '/membership/' );
		return $notice . '<p>' . esc_html__( 'Members can add photos to the archive. Log in to upload yours.', 'aoir-classic' ) . '</p>'
			. '<div class="aoir-gate-actions">' . aoir_member_login_html() . ' <a href="' . esc_url( 'lapsed' === $access && $s['renew_url'] ? $s['renew_url'] : $join ) . '">'
			. esc_html( 'lapsed' === $access ? __( 'Renew', 'aoir-classic' ) : __( 'Join AoIR', 'aoir-classic' ) ) . '</a></div>';
	}
	$user  = wp_get_current_user();
	$years = '';
	for ( $y = (int) gmdate( 'Y' ); $y >= 2000; $y-- ) {
		$years .= '<option value="' . $y . '">' . $y . '</option>';
	}
	return $notice . '<form class="aoir-photo-form" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
		. '<input type="hidden" name="action" value="aoir_photo_upload">'
		. wp_nonce_field( 'aoir_photo_upload', '_aoir_photo_nonce', true, false )
		. '<label>' . esc_html__( 'Photo (JPEG, PNG or WebP, up to 10 MB)', 'aoir-classic' ) . '<input type="file" name="aoir_photo" accept="image/jpeg,image/png,image/webp" required></label>'
		. '<label>' . esc_html__( 'What\'s happening?', 'aoir-classic' ) . '<input type="text" name="caption" maxlength="140" required placeholder="' . esc_attr__( 'Poster session, AoIR2025', 'aoir-classic' ) . '"></label>'
		. '<label>' . esc_html__( 'Year', 'aoir-classic' ) . '<select name="year">' . $years . '</select></label>'
		. '<label>' . esc_html__( 'Credit the photo to', 'aoir-classic' ) . '<input type="text" name="credit" maxlength="80" value="' . esc_attr( $user->display_name ) . '"></label>'
		. '<label class="aoir-check"><input type="checkbox" name="consent" value="1" required> ' . esc_html__( 'I took this photo or have permission to share it, and the people in it are happy for it to be online.', 'aoir-classic' ) . '</label>'
		. '<button type="submit" class="wp-element-button">' . esc_html__( 'Upload', 'aoir-classic' ) . '</button></form>';
} );

/* --------------------------------------------------- receiving an upload */

/** Back to the page the form was on, with a status for the notice. */
function aoir_photo_back( $state ) {
	$back = wp_get_referer();
	$back = $back ? $back : aoir_photo_archive_url();
	wp_safe_redirect( add_query_arg( 'aoir_photo', $state, remove_query_arg( 'aoir_photo', $back ) ) . '#add' );
	exit;
}

add_action( 'admin_post_nopriv_aoir_photo_upload', function () {
	wp_safe_redirect( wp_login_url( aoir_photo_archive_url() ) );
	exit;
} );

add_action( 'admin_post_aoir_photo_upload', function () {
	if ( ! isset( $_POST['_aoir_photo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_aoir_photo_nonce'] ) ), 'aoir_photo_upload' ) ) {
		aoir_photo_back( 'error' );
	}
	if ( 'yes' !== aoir_member_access() || empty( $_POST['consent'] ) ) {
		aoir_photo_back( 'error' );
	}
	if ( empty( $_FILES['aoir_photo'] ) || ! isset( $_FILES['aoir_photo']['error'], $_FILES['aoir_photo']['size'], $_FILES['aoir_photo']['tmp_name'], $_FILES['aoir_photo']['name'] ) || UPLOAD_ERR_OK !== $_FILES['aoir_photo']['error'] ) {
		aoir_photo_back( isset( $_FILES['aoir_photo']['error'] ) && in_array( $_FILES['aoir_photo']['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ? 'big' : 'error' );
	}
	if ( (int) $_FILES['aoir_photo']['size'] > AOIR_PHOTO_MAX_BYTES ) {
		aoir_photo_back( 'big' );
	}
	$allowed = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
	$check   = wp_check_filetype_and_ext( $_FILES['aoir_photo']['tmp_name'], sanitize_file_name( wp_unslash( $_FILES['aoir_photo']['name'] ) ), $allowed ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( empty( $check['type'] ) || ! @getimagesize( $_FILES['aoir_photo']['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		aoir_photo_back( 'type' );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$caption = isset( $_POST['caption'] ) ? sanitize_text_field( wp_unslash( $_POST['caption'] ) ) : '';
	$credit  = isset( $_POST['credit'] ) ? sanitize_text_field( wp_unslash( $_POST['credit'] ) ) : '';
	$year    = isset( $_POST['year'] ) ? (int) $_POST['year'] : 0;
	$year    = ( $year >= 2000 && $year <= (int) gmdate( 'Y' ) ) ? $year : (int) gmdate( 'Y' );

	$id = media_handle_upload( 'aoir_photo', 0, array( 'post_title' => $caption ? $caption : __( 'AoIR photo', 'aoir-classic' ), 'post_excerpt' => $caption ), array( 'test_form' => false, 'mimes' => $allowed ) );
	if ( is_wp_error( $id ) ) {
		aoir_photo_back( 'error' );
	}
	update_post_meta( $id, AOIR_PHOTO_META, 'pending' );
	update_post_meta( $id, '_aoir_photo_year', $year );
	update_post_meta( $id, '_aoir_photo_credit', $credit );
	update_post_meta( $id, '_aoir_photo_consent', gmdate( 'c' ) );

	wp_mail(
		get_option( 'admin_email' ),
		/* translators: %s: site name */
		sprintf( __( '[%s] A photo is waiting for the Photo Archive', 'aoir-classic' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		/* translators: 1: member's name, 2: caption, 3: admin link */
		sprintf( __( "%1\$s sent a photo: \"%2\$s\"\n\nApprove or reject it here:\n%3\$s", 'aoir-classic' ), wp_get_current_user()->display_name, $caption, admin_url( 'upload.php?page=aoir-photos' ) )
	);
	aoir_photo_back( 'sent' );
} );

/* --------------------------------------------------- photo style: black and white or colour */

/** 'bw' (1-bit pictures that turn to colour on hover, the default) or 'colour' (plain colour photos). */
function aoir_photo_style() {
	return 'colour' === get_option( 'aoir_photo_style', 'bw' ) ? 'colour' : 'bw';
}

add_action( 'admin_init', function () {
	register_setting( 'aoir_photos', 'aoir_photo_style', array(
		'type'              => 'string',
		'default'           => 'bw',
		'sanitize_callback' => function ( $v ) { return 'colour' === $v ? 'colour' : 'bw'; },
	) );
} );

/**
 * In colour mode, every conference and community picture is swapped for its colour copy
 * (…/conferences/x.png → …/conferences/color/x.jpg), in page content, patterns and shortcodes alike.
 */
// Editors who approve photos can also set the style (options.php needs manage_options otherwise).
add_filter( 'option_page_capability_aoir_photos', function () { return 'edit_others_posts'; } );

add_filter( 'render_block', function ( $html ) {
	if ( 'colour' !== aoir_photo_style() || false === strpos( $html, '.png' ) ) {
		return $html;
	}
	return preg_replace( '#(/(?:conferences|community)/)(?!online\.png)([\w-]+)\.png#', '$1color/$2.jpg', $html );
} );

add_filter( 'body_class', function ( $classes ) {
	if ( 'colour' === aoir_photo_style() ) {
		$classes[] = 'aoir-photos-colour';
	}
	return $classes;
} );

/* --------------------------------------------------- approving (Media → Community photos) */

add_action( 'admin_menu', function () {
	$pending = count( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 50, 'meta_key' => AOIR_PHOTO_META, 'meta_value' => 'pending', 'fields' => 'ids' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$label   = __( 'Community photos', 'aoir-classic' ) . ( $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '' );
	add_media_page( __( 'Community photos', 'aoir-classic' ), $label, 'edit_others_posts', 'aoir-photos', 'aoir_photos_admin_page' );
} );

add_action( 'admin_post_aoir_photo_status', function () {
	$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
	$to = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : '';
	check_admin_referer( 'aoir_photo_status_' . $id );
	if ( ! current_user_can( 'edit_others_posts' ) || ! $id || ! get_post_meta( $id, AOIR_PHOTO_META, true ) ) {
		wp_die( esc_html__( 'You can\'t change this photo.', 'aoir-classic' ) );
	}
	if ( 'approved' === $to ) {
		update_post_meta( $id, AOIR_PHOTO_META, 'approved' );
		aoir_photo_render( $id );
	} elseif ( 'pending' === $to ) {
		update_post_meta( $id, AOIR_PHOTO_META, 'pending' );
		aoir_photo_unrender( $id );
	} elseif ( 'delete' === $to ) {
		wp_delete_attachment( $id, true );
	}
	wp_safe_redirect( admin_url( 'upload.php?page=aoir-photos&done=' . rawurlencode( $to ) ) );
	exit;
} );

/** Media → Community photos: everything members have sent, waiting ones first. */
function aoir_photos_admin_page() {
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 200, 'meta_key' => AOIR_PHOTO_META, 'orderby' => 'date', 'fields' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	usort( $ids, function ( $a, $b ) {
		return ( 'pending' === get_post_meta( $b, AOIR_PHOTO_META, true ) ) - ( 'pending' === get_post_meta( $a, AOIR_PHOTO_META, true ) );
	} );
	$link = function ( $id, $to ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=aoir_photo_status&id=' . $id . '&to=' . $to ), 'aoir_photo_status_' . $id );
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Community photos', 'aoir-classic' ); ?></h1>
		<p><?php esc_html_e( 'Photos members have sent for the Photo Archive. Approved photos appear on the Photo Archive page and in the Scrapbook windows.', 'aoir-classic' ); ?></p>
		<form method="post" action="options.php" class="card" style="max-width:640px">
			<?php settings_fields( 'aoir_photos' ); ?>
			<h2><?php esc_html_e( 'Photo style', 'aoir-classic' ); ?></h2>
			<p><?php esc_html_e( 'For every picture on the site: conference cities, the Rimini header, the Scrapbook windows and the Photo Archive.', 'aoir-classic' ); ?></p>
			<p><label><input type="radio" name="aoir_photo_style" value="bw" <?php checked( aoir_photo_style(), 'bw' ); ?>> <strong><?php esc_html_e( 'Black and white', 'aoir-classic' ); ?></strong>: <?php esc_html_e( '1-bit pictures that match the windows, turning to colour on hover', 'aoir-classic' ); ?></label></p>
			<p><label><input type="radio" name="aoir_photo_style" value="colour" <?php checked( aoir_photo_style(), 'colour' ); ?>> <strong><?php esc_html_e( 'Colour', 'aoir-classic' ); ?></strong>: <?php esc_html_e( 'ordinary colour photos', 'aoir-classic' ); ?></label></p>
			<?php submit_button( __( 'Save Photo Style', 'aoir-classic' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php if ( ! function_exists( 'imagecreatefromstring' ) ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'This server has no GD image library, so approved photos can\'t be drawn in black and white.', 'aoir-classic' ); ?></p></div>
		<?php endif; ?>
		<?php if ( ! $ids ) : ?>
			<p><em><?php esc_html_e( 'Nothing yet. The Photo Archive shows stand-in photos until the first one is approved.', 'aoir-classic' ); ?></em></p>
		<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Photo', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'Caption', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'From', 'aoir-classic' ); ?></th><th><?php esc_html_e( 'Status', 'aoir-classic' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ( $ids as $id ) : $status = get_post_meta( $id, AOIR_PHOTO_META, true ); $author = get_userdata( get_post_field( 'post_author', $id ) ); ?>
				<tr>
					<td><a href="<?php echo esc_url( wp_get_attachment_url( $id ) ); ?>"><?php echo wp_get_attachment_image( $id, array( 160, 120 ) ); ?></a></td>
					<td><strong><?php echo esc_html( get_the_title( $id ) ); ?></strong><br><?php echo esc_html( (string) get_post_meta( $id, '_aoir_photo_year', true ) ); ?> · <?php echo esc_html( sprintf( /* translators: %s: name */ __( 'credit: %s', 'aoir-classic' ), get_post_meta( $id, '_aoir_photo_credit', true ) ) ); ?></td>
					<td><?php echo esc_html( $author ? $author->display_name . ' <' . $author->user_email . '>' : '' ); ?><br><?php echo esc_html( get_the_date( '', $id ) ); ?></td>
					<td><?php echo 'approved' === $status ? esc_html__( 'In the archive', 'aoir-classic' ) : '<strong>' . esc_html__( 'Waiting', 'aoir-classic' ) . '</strong>'; ?></td>
					<td>
						<?php if ( 'approved' === $status ) : ?>
							<a class="button" href="<?php echo esc_url( $link( $id, 'pending' ) ); ?>"><?php esc_html_e( 'Take out of archive', 'aoir-classic' ); ?></a>
						<?php else : ?>
							<a class="button button-primary" href="<?php echo esc_url( $link( $id, 'approved' ) ); ?>"><?php esc_html_e( 'Approve', 'aoir-classic' ); ?></a>
						<?php endif; ?>
						<a class="button" href="<?php echo esc_url( $link( $id, 'delete' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this photo for good?', 'aoir-classic' ) ); ?>')"><?php esc_html_e( 'Delete', 'aoir-classic' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
	<?php
}
