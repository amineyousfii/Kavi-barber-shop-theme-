<?php
/**
 * Admin screens for staff: the bookings list, quick filters and emails on status changes.
 */

defined( 'ABSPATH' ) || exit;

/** After a booking is saved in the admin: update the calendar data and email the customer if needed. */
add_action(
	'acf/save_post',
	function ( $post_id ) {
		if ( ! is_numeric( $post_id ) || 'kavi_booking' !== get_post_type( $post_id ) ) {
			return;
		}
		$previous = kavi_index_booking( $post_id );
		$booking  = kavi_booking( $post_id );
		if ( ! $booking ) {
			return;
		}
		if ( $booking['name'] && get_the_title( $post_id ) !== $booking['name'] ) {
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => wp_slash( $booking['name'] ),
				)
			);
		}
		if ( 'confirmed' === $booking['status'] && 'pending' === $previous ) {
			kavi_mail_booking( $booking, 'confirmed' );
		}
		if ( 'cancelled' === $booking['status'] && in_array( $previous, array( 'pending', 'confirmed' ), true ) ) {
			kavi_mail_booking( $booking, 'cancelled_by_shop' );
		}
	},
	20
);

/** Tell staff when a booking they typed in overlaps more bookings than there are barbers. */
add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || 'kavi_booking' !== $screen->post_type || empty( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$booking = kavi_booking( absint( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $booking || ! in_array( $booking['status'], KAVI_BUSY_STATUSES, true ) ) {
			return;
		}
		$busy  = kavi_busy_cells( $booking['date'], $booking['date'], $booking['id'] )[ $booking['date'] ] ?? array();
		$start = kavi_to_minutes( $booking['time'] );
		for ( $cell = intdiv( $start, KAVI_CELL ); $cell < ( $start + $booking['duration'] ) / KAVI_CELL; $cell++ ) {
			if ( ( $busy[ $cell ] ?? 0 ) >= max( 1, (int) kavi_opt( 'chairs' ) ) ) {
				echo '<div class="notice notice-warning"><p>This booking overlaps another one. There are more customers than barbers at this time.</p></div>';
				return;
			}
		}
	}
);

/* ------------------------------------------------------------ Bookings list */

add_filter(
	'manage_kavi_booking_posts_columns',
	fn() => array(
		'cb'           => '<input type="checkbox">',
		'kavi_when'    => 'When',
		'title'        => 'Customer',
		'kavi_service' => 'Service',
		'kavi_contact' => 'Contact',
		'kavi_status'  => 'Status',
		'kavi_ref'     => 'Reference',
	)
);

add_filter( 'manage_edit-kavi_booking_sortable_columns', fn( $columns ) => array( 'kavi_when' => 'kavi_when' ) + $columns );

add_action(
	'manage_kavi_booking_posts_custom_column',
	function ( $column, $post_id ) {
		static $booking = null;
		if ( ! $booking || $booking['id'] !== $post_id ) {
			$booking = kavi_booking( $post_id );
		}
		if ( ! $booking ) {
			echo '&ndash;';
			return;
		}
		switch ( $column ) {
			case 'kavi_when':
				printf( '<strong>%s</strong><br>%s to %s', esc_html( wp_date( 'D j M Y', $booking['begin']->getTimestamp() ) ), esc_html( $booking['time'] ), esc_html( $booking['end']->format( 'H:i' ) ) );
				break;
			case 'kavi_service':
				echo esc_html( $booking['service'] );
				break;
			case 'kavi_contact':
				printf( '<a href="tel:%s">%s</a><br><a href="mailto:%s">%s</a>', esc_attr( preg_replace( '/[^\d+]/', '', $booking['phone'] ) ), esc_html( $booking['phone'] ), esc_attr( $booking['email'] ), esc_html( $booking['email'] ) );
				break;
			case 'kavi_status':
				$labels = acf_get_field( 'field_kavi_booking_status' )['choices'] ?? array();
				printf( '<span class="kavi-status kavi-status--%s">%s</span>', esc_attr( $booking['status'] ), esc_html( $labels[ $booking['status'] ] ?? $booking['status'] ) );
				break;
			case 'kavi_ref':
				echo '<code>' . esc_html( $booking['ref'] ) . '</code>';
				break;
		}
	},
	10,
	2
);

/** Links above the list: upcoming (the default), today, past and all. */
add_filter(
	'views_edit-kavi_booking',
	function ( $views ) {
		$now   = kavi_booking_view();
		$base  = admin_url( 'edit.php?post_type=kavi_booking' );
		$links = array();
		foreach ( array( 'upcoming' => 'Upcoming', 'today' => 'Today', 'past' => 'Past', 'all' => 'All' ) as $key => $label ) {
			$links[ "kavi_$key" ] = sprintf( '<a href="%s"%s>%s</a>', esc_url( add_query_arg( 'kavi_view', $key, $base ) ), $now === $key ? ' class="current" aria-current="page"' : '', esc_html( $label ) );
		}
		return $links + array_intersect_key( $views, array( 'trash' => 1 ) );
	}
);

function kavi_booking_view() {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['kavi_view'] ) ) {
		return sanitize_key( $_GET['kavi_view'] );
	}
	return isset( $_GET['post_status'] ) || ! empty( $_GET['s'] ) ? 'all' : 'upcoming';
	// phpcs:enable
}

add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'kavi_booking' !== $query->get( 'post_type' ) ) {
			return;
		}
		$view    = kavi_booking_view();
		$today   = current_datetime()->format( 'Y-m-d' );
		$compare = array( 'upcoming' => '>=', 'today' => '=', 'past' => '<' )[ $view ] ?? null;
		$clause  = array(
			'day'   => $compare
				? array( 'key' => '_kavi_date', 'value' => $today, 'compare' => $compare )
				: array( 'key' => '_kavi_date', 'compare' => 'EXISTS' ),
			'start' => array( 'key' => '_kavi_start', 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
		);
		// In the bin every booking is listed, also ones that were never complete.
		if ( 'trash' !== $query->get( 'post_status' ) ) {
			$order = strtoupper( (string) $query->get( 'order' ) );
			if ( 'kavi_when' !== $query->get( 'orderby' ) ) {
				$order = in_array( $view, array( 'past', 'all' ), true ) ? 'DESC' : 'ASC';
			}
			$query->set( 'meta_query', $clause );
			$query->set( 'orderby', array( 'day' => $order, 'start' => $order ) );
		}
	}
);

/* -------------------------------------------------------------- Other lists */

add_filter( 'manage_kavi_service_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'kavi_thumb' => 'Photo', 'title' => 'Service', 'kavi_length' => 'Length', 'kavi_price' => 'Price' ) );
add_filter( 'manage_kavi_photo_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'kavi_thumb' => 'Photo' ) + $c );
add_filter( 'manage_kavi_testimonial_posts_columns', fn( $c ) => array( 'cb' => $c['cb'], 'title' => 'Customer', 'kavi_quote' => 'Testimonial', 'date' => $c['date'] ) );

$kavi_column = function ( $column, $post_id ) {
	switch ( $column ) {
		case 'kavi_thumb':
			echo get_the_post_thumbnail( $post_id, array( 60, 60 ), array( 'style' => 'width:60px;height:60px;object-fit:cover' ) );
			break;
		case 'kavi_length':
			echo esc_html( (int) get_field( 'field_kavi_service_duration', $post_id ) . ' min' );
			break;
		case 'kavi_price':
			$price = get_field( 'field_kavi_service_price', $post_id );
			echo is_numeric( $price ) ? esc_html( kavi_format_price( $price ) ) : 'Not shown';
			break;
		case 'kavi_quote':
			echo esc_html( get_field( 'field_kavi_testimonial_rating', $post_id ) . '/5: ' . wp_trim_words( get_field( 'field_kavi_testimonial_quote', $post_id ), 18 ) );
			break;
	}
};
add_action( 'manage_kavi_service_posts_custom_column', $kavi_column, 10, 2 );
add_action( 'manage_kavi_photo_posts_custom_column', $kavi_column, 10, 2 );
add_action( 'manage_kavi_testimonial_posts_custom_column', $kavi_column, 10, 2 );

/** Show services and photos in the order used on the website. */
add_action(
	'pre_get_posts',
	function ( WP_Query $query ) {
		if ( is_admin() && $query->is_main_query() && ! $query->get( 'orderby' ) && in_array( $query->get( 'post_type' ), array( 'kavi_service', 'kavi_photo' ), true ) ) {
			$query->set( 'orderby', 'menu_order title' );
			$query->set( 'order', 'ASC' );
		}
	}
);

add_action(
	'admin_head',
	function () {
		echo '<style>
		.column-kavi_thumb{width:76px}.column-kavi_when{width:150px}.column-kavi_length,.column-kavi_price{width:100px}
		.kavi-status{display:inline-block;padding:2px 10px;border-radius:3px;background:#dcdcde;color:#1d2327}
		.kavi-status--confirmed{background:#d5e2ec;color:#163a6c}.kavi-status--pending{background:#fcf0c8;color:#614a00}
		.kavi-status--cancelled,.kavi-status--no_show{background:#f4dcdf;color:#6b0f1a}
		</style>';
	}
);
