<?php
/**
 * Public REST routes used by the website: availability, bookings, messages and testimonials.
 * Add ?lang=pt to get names and error messages in Portuguese.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		$open       = '__return_true';
		$service_id = array(
			'type'              => 'integer',
			'required'          => true,
			'sanitize_callback' => 'absint',
		);

		register_rest_route(
			'kavi/v1',
			'/month',
			array(
				'methods'             => 'GET',
				'permission_callback' => $open,
				'args'                => array(
					'service' => $service_id,
					'month'   => array(
						'type'     => 'string',
						'required' => true,
						'pattern'  => '^20\d{2}-(0[1-9]|1[0-2])$',
					),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$service = kavi_service( $request['service'] );
					if ( ! $service ) {
						return new WP_Error( 'kavi_service', kavi_t( 'That service is no longer offered.' ), array( 'status' => 404 ) );
					}
					return kavi_fresh( array( 'days' => kavi_month( $request['month'], $service['duration'] ) ) );
				},
			)
		);

		register_rest_route(
			'kavi/v1',
			'/day',
			array(
				'methods'             => 'GET',
				'permission_callback' => $open,
				'args'                => array(
					'service' => $service_id,
					'date'    => array(
						'type'              => 'string',
						'required'          => true,
						'validate_callback' => 'kavi_is_date',
					),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$service           = kavi_service( $request['service'] );
					list( $min, $max ) = kavi_booking_range();
					if ( ! $service ) {
						return new WP_Error( 'kavi_service', kavi_t( 'That service is no longer offered.' ), array( 'status' => 404 ) );
					}
					$inside = $request['date'] >= $min && $request['date'] <= $max;
					return kavi_fresh( array( 'slots' => $inside ? kavi_slots( $request['date'], $service['duration'] ) : array() ) );
				},
			)
		);

		register_rest_route(
			'kavi/v1',
			'/next',
			array(
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => function () {
					$services = kavi_services( true );
					return kavi_fresh( array( 'slots' => $services ? kavi_next_slots( $services[0]['duration'] ) : array() ) );
				},
			)
		);

		register_rest_route(
			'kavi/v1',
			'/bookings',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => 'kavi_rest_create_booking',
			)
		);

		register_rest_route(
			'kavi/v1',
			'/bookings/cancel',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => function ( WP_REST_Request $request ) {
					$booking = kavi_booking_by_token( $request['token'] );
					if ( ! $booking ) {
						return new WP_Error( 'kavi_missing', kavi_t( 'We could not find that booking.' ), array( 'status' => 404 ) );
					}
					if ( 'cancelled' === $booking['status'] ) {
						return kavi_fresh( array( 'status' => 'cancelled' ) );
					}
					if ( ! kavi_can_cancel( $booking ) ) {
						return new WP_Error( 'kavi_late', kavi_t( 'It is too late to cancel online. Call us on %s.', kavi_opt( 'phone' ) ), array( 'status' => 409 ) );
					}
					kavi_cancel_booking( $booking );
					return kavi_fresh( array( 'status' => 'cancelled' ) );
				},
			)
		);

		register_rest_route(
			'kavi/v1',
			'/messages',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => 'kavi_rest_message',
			)
		);

		register_rest_route(
			'kavi/v1',
			'/testimonials',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => 'kavi_rest_testimonial',
			)
		);
	}
);

/** Availability must never come from a cache. */
function kavi_fresh( $data, $status = 200 ) {
	$response = new WP_REST_Response( $data, $status );
	$response->header( 'Cache-Control', 'no-store, max-age=0' );
	return $response;
}

/**
 * Stops simple bots: a hidden field people never fill in, and a limit per
 * visitor and hour. The address is only kept as a hash, for one hour.
 */
function kavi_guard( WP_REST_Request $request, $form, $limit = 10 ) {
	if ( '' !== trim( (string) $request['website'] ) ) {
		return new WP_Error( 'kavi_spam', kavi_t( 'This could not be sent.' ), array( 'status' => 400 ) );
	}
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'kavi_' . $form . '_' . substr( wp_hash( $ip ), 0, 20 );
	$count = (int) get_transient( $key );
	if ( $count >= apply_filters( 'kavi_form_limit', $limit, $form ) ) {
		return new WP_Error( 'kavi_limit', kavi_t( 'Too many tries from this connection. Call us on %s instead.', kavi_opt( 'phone' ) ), array( 'status' => 429 ) );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	return null;
}

function kavi_text( $value, $max, $multiline = false ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	$value = $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	return trim( mb_substr( $value, 0, $max ) );
}

/** One error per field, so the form can show each next to its input. */
function kavi_field_errors( $errors ) {
	return new WP_Error( 'kavi_fields', kavi_t( 'Check the marked fields.' ), array( 'status' => 422, 'fields' => $errors ) );
}

function kavi_rest_create_booking( WP_REST_Request $request ) {
	$input  = array(
		'service' => absint( $request['service'] ),
		'date'    => kavi_text( $request['date'], 10 ),
		'time'    => kavi_text( $request['time'], 5 ),
		'name'    => kavi_text( $request['name'], 80 ),
		'phone'   => kavi_text( $request['phone'], 30 ),
		'email'   => sanitize_email( is_scalar( $request['email'] ) ? (string) $request['email'] : '' ),
		'note'    => kavi_text( $request['note'], 500, true ),
	);
	$errors = array();
	if ( mb_strlen( $input['name'] ) < 2 ) {
		$errors['name'] = kavi_t( 'Enter your name.' );
	}
	$digits = strlen( preg_replace( '/\D/', '', $input['phone'] ) );
	if ( $digits < 9 || $digits > 15 ) {
		$errors['phone'] = kavi_t( 'Enter a phone number with at least 9 digits.' );
	}
	if ( ! is_email( $input['email'] ) ) {
		$errors['email'] = kavi_t( 'Enter an email address like name@example.com.' );
	}
	if ( $errors ) {
		return kavi_field_errors( $errors );
	}

	$blocked = kavi_guard( $request, 'booking' );
	if ( $blocked ) {
		return $blocked;
	}

	$booking = kavi_create_booking( $input );
	if ( is_wp_error( $booking ) ) {
		return $booking;
	}
	$utc = new DateTimeZone( 'UTC' );
	return kavi_fresh(
		array(
			'ref'       => $booking['ref'],
			'status'    => $booking['status'],
			'service'   => $booking['service'],
			'date'      => $booking['date'],
			'time'      => $booking['time'],
			'duration'  => $booking['duration'],
			'start_utc' => $booking['begin']->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'end_utc'   => $booking['end']->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
			'manage'    => kavi_manage_url( $booking['token'] ),
		),
		201
	);
}

function kavi_rest_message( WP_REST_Request $request ) {
	$name    = kavi_text( $request['name'], 80 );
	$contact = kavi_text( $request['contact'], 120 );
	$message = kavi_text( $request['message'], 2000, true );
	$errors  = array();
	if ( mb_strlen( $name ) < 2 ) {
		$errors['name'] = kavi_t( 'Enter your name.' );
	}
	if ( ! is_email( $contact ) && strlen( preg_replace( '/\D/', '', $contact ) ) < 9 ) {
		$errors['contact'] = kavi_t( 'Enter an email address or a phone number, so we can answer.' );
	}
	if ( mb_strlen( $message ) < 5 ) {
		$errors['message'] = kavi_t( 'Write your message.' );
	}
	if ( $errors ) {
		return kavi_field_errors( $errors );
	}
	$blocked = kavi_guard( $request, 'message', 5 );
	if ( $blocked ) {
		return $blocked;
	}

	// Stored as well as emailed, so nothing is lost if the server cannot send mail.
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'kavi_message',
				'post_status'  => 'publish',
				'post_title'   => "$name ($contact)",
				'post_content' => $message,
			)
		)
	);
	if ( ! $id ) {
		return new WP_Error( 'kavi_save', kavi_t( 'The message could not be sent. Call us on %s.', kavi_opt( 'phone' ) ), array( 'status' => 500 ) );
	}
	wp_mail( kavi_notify_email(), "Message from $name", "$message\n\n$name\n$contact", kavi_mail_headers( $contact ) );
	return kavi_fresh( array( 'ok' => true ), 201 );
}

function kavi_rest_testimonial( WP_REST_Request $request ) {
	$name   = kavi_text( $request['name'], 60 );
	$quote  = kavi_text( $request['quote'], 400, true );
	$rating = (int) $request['rating'];
	$errors = array();
	if ( $rating < 1 || $rating > 5 ) {
		$errors['rating'] = kavi_t( 'Choose how many stars.' );
	}
	if ( mb_strlen( $quote ) < 10 ) {
		$errors['quote'] = kavi_t( 'Write a few words about your visit.' );
	}
	if ( mb_strlen( $name ) < 2 ) {
		$errors['name'] = kavi_t( 'Enter the name to show with it.' );
	}
	if ( $errors ) {
		return kavi_field_errors( $errors );
	}
	$blocked = kavi_guard( $request, 'testimonial', 3 );
	if ( $blocked ) {
		return $blocked;
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => 'kavi_testimonial',
				'post_status' => 'pending',
				'post_title'  => $name,
			)
		)
	);
	if ( ! $id ) {
		return new WP_Error( 'kavi_save', kavi_t( 'This could not be saved. Try again later.' ), array( 'status' => 500 ) );
	}
	update_field( 'field_kavi_testimonial_quote', $quote, $id );
	update_field( 'field_kavi_testimonial_rating', $rating, $id );
	update_field( 'field_kavi_testimonial_source', 'website', $id );
	wp_mail(
		kavi_notify_email(),
		"New testimonial from $name",
		"$rating out of 5\n\n$quote\n\nIt is hidden until you publish it: " . admin_url( "post.php?post=$id&action=edit" )
	);
	return kavi_fresh( array( 'ok' => true ), 201 );
}
