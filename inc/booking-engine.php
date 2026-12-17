<?php
/**
 * Booking engine: which times are free, and storing appointments.
 *
 * Times are handled as minutes since midnight in the site time zone.
 * A booking keeps its details in SCF fields, which staff can edit. On every
 * save those are copied to plain "_kavi_*" meta, which the calendar queries.
 */

defined( 'ABSPATH' ) || exit;

/** Statuses that keep a chair busy. */
const KAVI_BUSY_STATUSES = array( 'pending', 'confirmed', 'done' );

/** Size of one cell in the day grid, in minutes. Lengths and start times are multiples of this. */
const KAVI_CELL = 5;

/* ---------------------------------------------------------------- Services */

/** All published services, in menu order. */
function kavi_services( $bookable_only = false ) {
	$posts = get_posts(
		array(
			'post_type'      => 'kavi_service',
			'posts_per_page' => 50,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
	$out = array();
	foreach ( $posts as $post ) {
		$service = kavi_service( $post );
		if ( ! $bookable_only || $service['bookable'] ) {
			$out[] = $service;
		}
	}
	return $out;
}

/** One service as a plain array, or null when it is not published. */
function kavi_service( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'kavi_service' !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}
	$price    = get_field( 'field_kavi_service_price', $post->ID );
	$bookable = get_field( 'field_kavi_service_bookable', $post->ID );
	return array(
		'id'       => $post->ID,
		'name'     => kavi_title( $post ),
		'duration' => kavi_clean_duration( get_field( 'field_kavi_service_duration', $post->ID ) ),
		'price'    => is_numeric( $price ) ? (float) $price : null,
		'summary'  => (string) kavi_field( 'summary', $post->ID ),
		'bookable' => (bool) $bookable,
		'image'    => (int) get_post_thumbnail_id( $post ),
	);
}

function kavi_clean_duration( $minutes ) {
	$minutes = (int) $minutes;
	if ( $minutes <= 0 ) {
		$minutes = 30;
	}
	return min( 240, (int) ceil( $minutes / KAVI_CELL ) * KAVI_CELL );
}

/* ------------------------------------------------------------ Opening hours */

function kavi_is_date( $date ) {
	return is_string( $date )
		&& preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m )
		&& checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
}

function kavi_day( $date ) {
	return new DateTimeImmutable( $date . ' 00:00:00', wp_timezone() );
}

function kavi_is_holiday( $date ) {
	foreach ( (array) ( kavi_opt( 'closed_dates' ) ?: array() ) as $row ) {
		$from = $row['from'] ?? '';
		$to   = ! empty( $row['to'] ) ? $row['to'] : $from;
		if ( $from && $date >= $from && $date <= $to ) {
			return true;
		}
	}
	return false;
}

/**
 * Open stretches of a day with breaks taken out.
 *
 * @return array List of array( start, end ) in minutes. Empty when closed.
 */
function kavi_open_windows( $date ) {
	$key   = strtolower( kavi_day( $date )->format( 'D' ) );
	$hours = kavi_week_hours()[ $key ] ?? null;
	if ( ! $hours || kavi_is_holiday( $date ) ) {
		return array();
	}
	$windows = array( $hours );
	foreach ( (array) ( kavi_opt( 'breaks' ) ?: array() ) as $break ) {
		$from = kavi_to_minutes( $break['from'] ?? '' );
		$to   = kavi_to_minutes( $break['to'] ?? '' );
		$days = (array) ( $break['days'] ?? array() );
		if ( null === $from || null === $to || $to <= $from || ! in_array( $key, $days, true ) ) {
			continue;
		}
		$next = array();
		foreach ( $windows as list( $start, $end ) ) {
			if ( $to <= $start || $from >= $end ) {
				$next[] = array( $start, $end );
				continue;
			}
			if ( $from > $start ) {
				$next[] = array( $start, $from );
			}
			if ( $to < $end ) {
				$next[] = array( $to, $end );
			}
		}
		$windows = $next;
	}
	return $windows;
}

/* ------------------------------------------------------------ Availability */

/**
 * Busy chairs per cell for each day in a range.
 *
 * @return array Date => array( cell index => number of chairs in use ).
 */
function kavi_busy_cells( $from, $to, $exclude = 0 ) {
	global $wpdb;
	$marks = implode( ',', array_fill( 0, count( KAVI_BUSY_STATUSES ), '%s' ) );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT d.meta_value AS day, s.meta_value AS start, l.meta_value AS length
			 FROM {$wpdb->posts} p
			 JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '_kavi_date'
			 JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_kavi_start'
			 JOIN {$wpdb->postmeta} l ON l.post_id = p.ID AND l.meta_key = '_kavi_length'
			 JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_kavi_status'
			 WHERE p.post_type = 'kavi_booking' AND p.post_status = 'publish' AND p.ID <> %d
			   AND d.meta_value BETWEEN %s AND %s AND t.meta_value IN ($marks)",
			array_merge( array( $exclude, $from, $to ), KAVI_BUSY_STATUSES )
		)
	);
	$busy = array();
	foreach ( $rows as $row ) {
		$first = intdiv( (int) $row->start, KAVI_CELL );
		$last  = (int) ceil( ( (int) $row->start + (int) $row->length ) / KAVI_CELL );
		for ( $cell = $first; $cell < $last; $cell++ ) {
			$busy[ $row->day ][ $cell ] = ( $busy[ $row->day ][ $cell ] ?? 0 ) + 1;
		}
	}
	return $busy;
}

/** First and last day that can be booked. */
function kavi_booking_range() {
	$now = current_datetime();
	return array(
		$now->format( 'Y-m-d' ),
		$now->modify( '+' . max( 1, (int) kavi_opt( 'days_ahead' ) ) . ' days' )->format( 'Y-m-d' ),
	);
}

/**
 * Start times for one day.
 *
 * @return array List of array( 'time' => '08:00', 'free' => bool ). Times that
 *               have passed are marked as not free.
 */
function kavi_slots( $date, $duration, $busy = null ) {
	if ( null === $busy ) {
		$busy = kavi_busy_cells( $date, $date )[ $date ] ?? array();
	}
	$step     = max( KAVI_CELL, (int) kavi_opt( 'interval' ) );
	$chairs   = max( 1, (int) kavi_opt( 'chairs' ) );
	$earliest = current_datetime()->modify( '+' . max( 0, (int) kavi_opt( 'lead_minutes' ) ) . ' minutes' );
	$soonest  = $earliest->format( 'Y-m-d' );
	$minimum  = (int) $earliest->format( 'G' ) * 60 + (int) $earliest->format( 'i' );

	$slots = array();
	foreach ( kavi_open_windows( $date ) as list( $start, $end ) ) {
		for ( $at = $start; $at + $duration <= $end; $at += $step ) {
			$free = $date > $soonest || ( $date === $soonest && $at >= $minimum );
			for ( $cell = intdiv( $at, KAVI_CELL ); $free && $cell < ( $at + $duration ) / KAVI_CELL; $cell++ ) {
				$free = ( $busy[ $cell ] ?? 0 ) < $chairs;
			}
			$slots[] = array(
				'time' => kavi_to_time( $at ),
				'free' => $free,
			);
		}
	}
	return $slots;
}

/** State of each day in a month: open, full or closed, with the number of free start times. */
function kavi_month( $month, $duration ) {
	$first             = kavi_day( "$month-01" );
	$last              = $first->modify( 'last day of this month' );
	list( $min, $max ) = kavi_booking_range();
	$busy              = kavi_busy_cells( $first->format( 'Y-m-d' ), $last->format( 'Y-m-d' ) );
	$days              = array();
	for ( $day = $first; $day <= $last; $day = $day->modify( '+1 day' ) ) {
		$date = $day->format( 'Y-m-d' );
		$free = 0;
		if ( $date < $min || $date > $max ) {
			$state = 'out';
		} elseif ( ! kavi_open_windows( $date ) ) {
			$state = 'closed';
		} else {
			$free  = count( array_filter( array_column( kavi_slots( $date, $duration, $busy[ $date ] ?? array() ), 'free' ) ) );
			$state = $free ? 'open' : 'full';
		}
		$days[ $date ] = array(
			'state' => $state,
			'free'  => $free,
		);
	}
	return $days;
}

/** The next free start times, at most one per hour so the list stays varied. */
function kavi_next_slots( $duration, $limit = 4 ) {
	list( $date, $max ) = kavi_booking_range();
	$horizon            = min( $max, kavi_day( $date )->modify( '+21 days' )->format( 'Y-m-d' ) );
	$busy               = kavi_busy_cells( $date, $horizon );
	$found              = array();
	while ( $date <= $horizon && count( $found ) < $limit ) {
		$hours = array();
		foreach ( kavi_slots( $date, $duration, $busy[ $date ] ?? array() ) as $slot ) {
			$hour = substr( $slot['time'], 0, 2 );
			if ( $slot['free'] && ! isset( $hours[ $hour ] ) ) {
				$hours[ $hour ] = true;
				$found[]        = array(
					'date' => $date,
					'time' => $slot['time'],
				);
				if ( count( $found ) >= $limit ) {
					break;
				}
			}
		}
		$date = kavi_day( $date )->modify( '+1 day' )->format( 'Y-m-d' );
	}
	return $found;
}

/* ---------------------------------------------------------------- Bookings */

/**
 * Store a booking if the time is still free.
 *
 * A database lock per day means two people who press "Confirm" together
 * cannot both get the same chair.
 *
 * @return array|WP_Error Booking summary, with the private 'token'.
 */
function kavi_create_booking( $input ) {
	global $wpdb;
	$service = kavi_service( $input['service'] );
	if ( ! $service || ! $service['bookable'] ) {
		return new WP_Error( 'kavi_service', kavi_t( 'Choose a service from the list.' ), array( 'status' => 422, 'field' => 'service' ) );
	}
	list( $min, $max ) = kavi_booking_range();
	if ( ! kavi_is_date( $input['date'] ) || $input['date'] < $min || $input['date'] > $max ) {
		return new WP_Error( 'kavi_date', kavi_t( 'Choose a day in the calendar.' ), array( 'status' => 422, 'field' => 'date' ) );
	}

	if ( ! kavi_open_windows( $input['date'] ) ) {
		return new WP_Error( 'kavi_date', kavi_t( 'We are closed that day. Choose another one.' ), array( 'status' => 422, 'field' => 'date' ) );
	}

	$lock = $wpdb->prefix . 'kavi_' . $input['date'];
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 8)', $lock ) ) ) {
		return new WP_Error( 'kavi_busy', kavi_t( 'The booking system is busy. Try again in a moment.' ), array( 'status' => 503 ) );
	}

	try {
		$free = array_column( array_filter( kavi_slots( $input['date'], $service['duration'] ), fn( $slot ) => $slot['free'] ), 'time' );
		if ( ! in_array( $input['time'], $free, true ) ) {
			return new WP_Error( 'kavi_taken', kavi_t( 'That time has just been taken. Choose another one.' ), array( 'status' => 409, 'field' => 'time' ) );
		}

		$token  = wp_generate_password( 32, false );
		$status = kavi_opt( 'auto_confirm' ) ? 'confirmed' : 'pending';
		$id     = wp_insert_post(
			array(
				'post_type'   => 'kavi_booking',
				'post_status' => 'publish',
				'post_title'  => wp_slash( $input['name'] ),
				'meta_input'  => array(
					'_kavi_ref'   => kavi_new_reference(),
					'_kavi_token' => hash( 'sha256', $token ),
					'_kavi_lang'  => kavi_lang(),
				),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'kavi_save', kavi_t( 'The booking could not be saved. Call us and we will book you in.' ), array( 'status' => 500 ) );
		}

		update_field( 'field_kavi_booking_date', str_replace( '-', '', $input['date'] ), $id );
		update_field( 'field_kavi_booking_time', $input['time'] . ':00', $id );
		update_field( 'field_kavi_booking_status', $status, $id );
		update_field( 'field_kavi_booking_service', $service['id'], $id );
		update_field( 'field_kavi_booking_duration', $service['duration'], $id );
		update_field( 'field_kavi_booking_name', $input['name'], $id );
		update_field( 'field_kavi_booking_phone', $input['phone'], $id );
		update_field( 'field_kavi_booking_email', $input['email'], $id );
		update_field( 'field_kavi_booking_note', $input['note'], $id );
		kavi_index_booking( $id );
	} finally {
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}

	$booking          = kavi_booking( $id );
	$booking['token'] = $token;
	kavi_mail_booking( $booking, 'created' );
	return $booking;
}

/** Short reference people can read out on the phone. Leaves out 0, O, 1, I and L. */
function kavi_new_reference() {
	$alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
	$ref      = 'KK-';
	for ( $i = 0; $i < 5; $i++ ) {
		$ref .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
	}
	return $ref;
}

/** Copy the editable fields to the meta the calendar uses. Returns the previous status. */
function kavi_index_booking( $id ) {
	$previous = get_post_meta( $id, '_kavi_status', true );
	$service  = (int) get_field( 'field_kavi_booking_service', $id );
	$duration = (int) get_field( 'field_kavi_booking_duration', $id );
	if ( $duration <= 0 ) {
		$known    = kavi_service( $service );
		$duration = $known ? $known['duration'] : 30;
		update_field( 'field_kavi_booking_duration', $duration, $id );
	}
	update_post_meta( $id, '_kavi_date', (string) get_field( 'field_kavi_booking_date', $id ) );
	update_post_meta( $id, '_kavi_start', (int) kavi_to_minutes( get_field( 'field_kavi_booking_time', $id ) ) );
	update_post_meta( $id, '_kavi_length', kavi_clean_duration( $duration ) );
	update_post_meta( $id, '_kavi_status', (string) get_field( 'field_kavi_booking_status', $id ) );
	if ( ! get_post_meta( $id, '_kavi_ref', true ) ) {
		update_post_meta( $id, '_kavi_ref', kavi_new_reference() );
	}
	return $previous;
}

/** One booking as a plain array. */
function kavi_booking( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'kavi_booking' !== $post->post_type ) {
		return null;
	}
	$date    = get_post_meta( $id, '_kavi_date', true );
	$start   = (int) get_post_meta( $id, '_kavi_start', true );
	$length  = (int) get_post_meta( $id, '_kavi_length', true );
	$service = get_post( (int) get_field( 'field_kavi_booking_service', $id ) );
	if ( ! kavi_is_date( $date ) ) {
		return null;
	}
	$begin = kavi_day( $date )->setTime( intdiv( $start, 60 ), $start % 60 );
	return array(
		'id'         => (int) $id,
		'lang'       => get_post_meta( $id, '_kavi_lang', true ) ?: 'en',
		'ref'        => get_post_meta( $id, '_kavi_ref', true ),
		'status'     => get_post_meta( $id, '_kavi_status', true ),
		'date'       => $date,
		'time'       => kavi_to_time( $start ),
		'duration'   => $length,
		'service'    => $service ? kavi_title( $service ) : kavi_t( 'Appointment' ),
		'service_id' => $service ? $service->ID : 0,
		'name'       => (string) get_field( 'field_kavi_booking_name', $id ),
		'phone'      => (string) get_field( 'field_kavi_booking_phone', $id ),
		'email'      => (string) get_field( 'field_kavi_booking_email', $id ),
		'note'       => (string) get_field( 'field_kavi_booking_note', $id ),
		'begin'      => $begin,
		'end'        => $begin->modify( "+$length minutes" ),
	);
}

/** Find a booking by the private link from the confirmation. */
function kavi_booking_by_token( $token ) {
	if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ) {
		return null;
	}
	$found = get_posts(
		array(
			'post_type'      => 'kavi_booking',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_kavi_token', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => hash( 'sha256', $token ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $found ? kavi_booking( $found[0] ) : null;
}

/** Whether the customer can still cancel online. */
function kavi_can_cancel( $booking ) {
	$limit = $booking['begin']->modify( '-' . max( 0, (int) kavi_opt( 'cancel_minutes' ) ) . ' minutes' );
	return in_array( $booking['status'], array( 'pending', 'confirmed' ), true ) && current_datetime() < $limit;
}

function kavi_cancel_booking( $booking ) {
	update_field( 'field_kavi_booking_status', 'cancelled', $booking['id'] );
	kavi_index_booking( $booking['id'] );
	$booking['status'] = 'cancelled';
	kavi_mail_booking( $booking, 'cancelled_by_customer' );
	return $booking;
}

/** "Wednesday 16 December", or "quarta-feira, 16 de dezembro" in Portuguese. */
function kavi_format_day( DateTimeInterface $day ) {
	list( $weekday, $number, $month ) = explode( ' ', $day->format( 'l j F' ) );
	return kavi_is_pt()
		? lcfirst( kavi_t( $weekday ) ) . ", $number de " . kavi_t( $month )
		: "$weekday $number $month";
}
