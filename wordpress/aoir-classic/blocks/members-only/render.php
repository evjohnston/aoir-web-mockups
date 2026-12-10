<?php
/**
 * Members-only block: render contents for members, a log-in window for everyone else.
 *
 * @var array  $attributes
 * @var string $content
 */

defined( 'ABSPATH' ) || exit;

$access = aoir_member_access( isset( $attributes['roles'] ) ? $attributes['roles'] : '' );

if ( 'yes' === $access ) {
	echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- already-rendered block content.
	return;
}

if ( empty( $attributes['showGate'] ) ) {
	return;
}

$settings = aoir_members_settings();
$custom   = isset( $attributes['message'] ) ? trim( $attributes['message'] ) : '';

if ( 'lapsed' === $access ) {
	$heading = __( 'Your membership needs renewing', 'aoir-classic' );
	$message = $custom ? $custom : __( 'You are logged in, but this part of the site is for current AoIR members. Renewing takes a minute and starts at $15 a year.', 'aoir-classic' );
	$actions = '<a href="' . esc_url( $settings['renew_url'] ) . '" class="is-default">' . esc_html__( 'Renew Membership', 'aoir-classic' ) . '</a>';
} else {
	$heading = __( 'This is for AoIR members', 'aoir-classic' );
	$message = $custom ? $custom : __( 'Log in with your AoIR membership account to see it. Not a member yet? Membership starts at $15 a year.', 'aoir-classic' );
	$actions = '<a href="' . esc_url( $settings['join_url'] ) . '">' . esc_html__( 'Join AoIR', 'aoir-classic' ) . '</a>' . aoir_member_login_html( __( 'Log In', 'aoir-classic' ) );
}

// Built as a Note window so it picks up the same title bar as everything else.
$inner = '<h2 class="wp-block-heading" style="font-size:19px">' . esc_html( $heading ) . '</h2>'
	. '<p>' . esc_html( $message ) . '</p>'
	. '<div class="aoir-gate-actions">' . $actions . '</div>';

$block = array(
	'blockName'    => 'core/group',
	'attrs'        => array(
		'tagName'   => 'section',
		'className' => 'is-style-note aoir-gate',
		'metadata'  => array( 'name' => __( 'Members only', 'aoir-classic' ) ),
	),
	'innerBlocks'  => array(),
	'innerHTML'    => '<section class="wp-block-group is-style-note aoir-gate">' . $inner . '</section>',
	'innerContent' => array( '<section class="wp-block-group is-style-note aoir-gate">' . $inner . '</section>' ),
);

echo render_block( $block ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
