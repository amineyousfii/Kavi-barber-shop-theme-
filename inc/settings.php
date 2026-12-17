<?php
/**
 * Shop settings page and the helpers that read it.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'acf/init',
	function () {
		if ( function_exists( 'acf_add_options_page' ) ) {
			acf_add_options_page(
				array(
					'page_title'      => 'Shop settings',
					'menu_title'      => 'Shop settings',
					'menu_slug'       => 'kavi-settings',
					'capability'      => 'edit_pages',
					'icon_url'        => 'dashicons-store',
					'position'        => 4,
					'updated_message' => 'Shop settings saved.',
				)
			);
		}
	}
);

/**
 * Field keys for the settings. Reading by key means the default value in the
 * field definition is used until the settings page is saved for the first time.
 */
function kavi_opt_key( $name ) {
	$short = array(
		'closed_dates'   => 'closed',
		'lead_minutes'   => 'lead',
		'days_ahead'     => 'ahead',
		'cancel_minutes' => 'cancel',
		'auto_confirm'   => 'auto',
		'notify_email'   => 'notify',
	);
	return 'field_kavi_opt_' . ( $short[ $name ] ?? $name );
}

/** Read one shop setting. */
function kavi_opt( $name ) {
	static $cache = array();
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	if ( ! array_key_exists( $name, $cache ) ) {
		$cache[ $name ] = get_field( kavi_opt_key( $name ), 'option' );
	}
	return $cache[ $name ];
}

/** "08:30" to 510. */
function kavi_to_minutes( $time ) {
	if ( ! preg_match( '/^(\d{1,2}):(\d{2})/', (string) $time, $m ) ) {
		return null;
	}
	return (int) $m[1] * 60 + (int) $m[2];
}

/** 510 to "08:30". */
function kavi_to_time( $minutes ) {
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
}

function kavi_weekdays() {
	return array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);
}

/**
 * Weekly hours.
 *
 * @return array Day key => array( from, to ) in minutes, or null when closed.
 */
function kavi_week_hours() {
	static $week = null;
	if ( null !== $week ) {
		return $week;
	}
	$week = array();
	foreach ( array_keys( kavi_weekdays() ) as $day ) {
		$row  = function_exists( 'get_field' ) ? get_field( "field_kavi_hours_$day", 'option' ) : null;
		$from = kavi_to_minutes( $row['from'] ?? '' );
		$to   = kavi_to_minutes( $row['to'] ?? '' );
		// An "until" of 00:00 means midnight at the end of the day.
		if ( 0 === $to ) {
			$to = 1440;
		}
		$week[ $day ] = ( ! empty( $row['open'] ) && null !== $from && null !== $to && $to > $from ) ? array( $from, $to ) : null;
	}
	return $week;
}

/** One row per weekday, in the language of the page: array( 'day' => 'Monday', 'hours' => '08:00 to 20:00' ). */
function kavi_hours_rows() {
	$rows = array();
	foreach ( kavi_weekdays() as $key => $name ) {
		$hours  = kavi_week_hours()[ $key ];
		$rows[] = array(
			'key'   => $key,
			'name'  => $name,
			'day'   => kavi_t( $name ),
			'hours' => $hours ? kavi_t( '%1$s to %2$s', kavi_to_time( $hours[0] ), kavi_to_time( $hours[1] % 1440 ) ) : kavi_t( 'Closed' ),
			'open'  => (bool) $hours,
		);
	}
	return $rows;
}

/** One sentence for the whole week, for example "Open 08:00 to 20:00. Closed on Tuesdays." */
function kavi_hours_summary() {
	$open   = array();
	$closed = array();
	foreach ( kavi_hours_rows() as $row ) {
		if ( $row['open'] ) {
			$open[ $row['hours'] ][] = $row['day'];
		} else {
			$closed[] = kavi_t( 'on ' . $row['name'] . 's' );
		}
	}
	if ( ! $open ) {
		return kavi_t( 'Closed for now.' );
	}
	$text = 1 === count( $open )
		? kavi_t( 'Open %s.', array_key_first( $open ) )
		: kavi_t( 'Open %s days a week.', 7 - count( $closed ) );
	if ( $closed ) {
		$text .= ' ' . kavi_t( 'Closed %s.', kavi_join( $closed ) );
	}
	return $text;
}

/** Link to a page by slug, in the language of the page, so the hardcoded navigation never breaks. */
function kavi_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : kavi_home_url();
}

function kavi_phone_href() {
	$digits = preg_replace( '/\D/', '', (string) kavi_opt( 'phone' ) );
	if ( 9 === strlen( $digits ) ) {
		$digits = '351' . $digits;
	}
	return 'tel:+' . $digits;
}

/** The phone number as a link, ready to print. */
function kavi_phone_link() {
	return sprintf( '<a href="%s">%s</a>', esc_url( kavi_phone_href() ), esc_html( kavi_opt( 'phone' ) ) );
}

function kavi_directions_url() {
	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( kavi_opt( 'street' ) . ', ' . kavi_opt( 'city' ) );
}

function kavi_notify_email() {
	$email = kavi_opt( 'notify_email' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}
