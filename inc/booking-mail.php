<?php
/**
 * Emails to the customer and the shop.
 */

defined( 'ABSPATH' ) || exit;

function kavi_manage_url( $token ) {
	return add_query_arg( 'manage', $token, kavi_page_url( 'booking' ) );
}

/**
 * Send the emails for something that happened to a booking: to the customer in
 * the language they booked in, to the shop in English.
 *
 * @param string $event created | confirmed | cancelled_by_shop | cancelled_by_customer
 */
function kavi_mail_booking( $booking, $event ) {
	if ( is_email( $booking['email'] ) ) {
		kavi_in_lang( $booking['lang'], fn() => kavi_mail_customer( $booking, $event ) );
	}
	if ( in_array( $event, array( 'created', 'cancelled_by_customer' ), true ) ) {
		kavi_in_lang( 'en', fn() => kavi_mail_shop( $booking, $event ) );
	}
}

/** "Wednesday 16 December at 10:30" */
function kavi_mail_when( $booking ) {
	return kavi_t( '%1$s at %2$s', kavi_format_day( $booking['begin'] ), $booking['time'] );
}

function kavi_mail_facts( $booking ) {
	return array(
		kavi_t( 'Service: %s', $booking['service_id'] ? kavi_title( $booking['service_id'] ) : kavi_t( 'Appointment' ) ),
		kavi_t( 'When: %1$s (%2$s minutes)', kavi_mail_when( $booking ), $booking['duration'] ),
		kavi_t( 'Where: %s', kavi_opt( 'street' ) . ', ' . kavi_opt( 'city' ) ),
		kavi_t( 'Reference: %s', $booking['ref'] ),
	);
}

function kavi_mail_customer( $booking, $event ) {
	$page  = kavi_page_url( 'booking' );
	$texts = array(
		'created'               => 'confirmed' === $booking['status']
			? array( 'You are booked: %s', kavi_t( 'Your chair is booked.' ) )
			: array( 'We received your booking: %s', kavi_t( 'We received your booking. We will email you as soon as it is confirmed.' ) ),
		'confirmed'             => array( 'Confirmed: %s', kavi_t( 'Your booking is confirmed.' ) ),
		'cancelled_by_shop'     => array( 'Your booking on %s is cancelled', kavi_t( 'We had to cancel this booking. Call us or choose another time: %s', $page ) ),
		'cancelled_by_customer' => array( 'Booking cancelled: %s', kavi_t( 'Your booking is cancelled. You can choose another time whenever you like: %s', $page ) ),
	);
	if ( ! isset( $texts[ $event ] ) ) {
		return;
	}
	list( $subject, $line ) = $texts[ $event ];
	$body                   = array_merge( array( kavi_t( 'Hello %s,', $booking['name'] ), '', $line, '' ), kavi_mail_facts( $booking ) );
	if ( ! empty( $booking['token'] ) ) {
		array_push( $body, '', kavi_t( 'See or cancel your booking: %s', kavi_manage_url( $booking['token'] ) ) );
	}
	array_push( $body, '', kavi_t( 'Questions? Call %s.', kavi_opt( 'phone' ) ), '', 'Kavi Kavi' );
	wp_mail( $booking['email'], kavi_t( $subject, kavi_mail_when( $booking ) ), implode( "\n", $body ), kavi_mail_headers( kavi_notify_email() ) );
}

function kavi_mail_shop( $booking, $event ) {
	$title = 'created' === $event ? 'New booking' : 'Cancelled by the customer';
	$body  = array_merge(
		array( $title, '' ),
		kavi_mail_facts( $booking ),
		array(
			'',
			'Name: ' . $booking['name'],
			'Phone: ' . $booking['phone'],
			'Email: ' . $booking['email'],
			'Language: ' . ( 'pt' === $booking['lang'] ? 'Portuguese' : 'English' ),
			'Note: ' . ( $booking['note'] ?: 'none' ),
			'',
			'Open it: ' . admin_url( 'post.php?post=' . $booking['id'] . '&action=edit' ),
		)
	);
	wp_mail( kavi_notify_email(), $title . ': ' . $booking['name'] . ', ' . kavi_mail_when( $booking ), implode( "\n", $body ), kavi_mail_headers( $booking['email'] ) );
}

function kavi_mail_headers( $reply_to = '' ) {
	return is_email( $reply_to ) ? array( 'Reply-To: ' . $reply_to ) : array();
}

/** Show the shop name as sender instead of "WordPress". */
add_filter(
	'wp_mail_from_name',
	fn( $name ) => 'WordPress' === $name ? 'Kavi Kavi' : $name
);
