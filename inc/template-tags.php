<?php
/**
 * Small helpers used by the templates.
 */

defined( 'ABSPATH' ) || exit;

/** A responsive image. $focus is one of the values of the "keep in view" fields. */
function kavi_image( $id, $sizes = '100vw', $args = array() ) {
	if ( ! $id ) {
		return '';
	}
	$args = wp_parse_args(
		$args,
		array(
			'class' => '',
			'focus' => 'center',
			'alt'   => null,
			'eager' => false,
			'size'  => 'full',
		)
	);
	$attr = array(
		'class'   => $args['class'],
		'sizes'   => $sizes,
		'loading' => $args['eager'] ? 'eager' : 'lazy',
	);
	if ( $args['eager'] ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( null === $args['alt'] && kavi_is_pt() ) {
		$args['alt'] = get_field( 'alt_pt', $id ) ?: null;
	}
	if ( null !== $args['alt'] ) {
		$attr['alt'] = $args['alt'];
	}
	if ( 'center' !== $args['focus'] && in_array( $args['focus'], array( 'top', 'bottom', 'left', 'right' ), true ) ) {
		$attr['style'] = 'object-position:' . $args['focus'];
	}
	return wp_get_attachment_image( $id, $args['size'], false, $attr );
}

/** The photo for a page's banner: the banner field, then the featured image. */
function kavi_banner_image_id( $page_id = 0 ) {
	$page_id = $page_id ?: get_queried_object_id();
	if ( (int) get_option( 'page_on_front' ) === (int) $page_id ) {
		$slides = function_exists( 'get_field' ) ? get_field( 'hero_slides', $page_id ) : array();
		return (int) ( $slides[0]['image'] ?? 0 );
	}
	$image = function_exists( 'get_field' ) ? get_field( 'banner_image', $page_id ) : 0;
	return (int) ( $image ?: get_post_thumbnail_id( $page_id ) );
}

function kavi_format_price( $price ) {
	$price  = (float) $price;
	$amount = kavi_number( number_format( $price, floor( $price ) === $price ? 0 : 2, '.', '' ) );
	return kavi_is_pt() ? $amount . "\u{00A0}€" : '€' . $amount;
}

function kavi_icon( $name ) {
	$paths = array(
		'prev'  => '<path d="M15 5l-7 7 7 7"/>',
		'next'  => '<path d="M9 5l7 7-7 7"/>',
		'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
	);
	return '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? '' ) . '</svg>';
}

/** Five stars, filled to the rating. */
function kavi_stars( $rating ) {
	$rating = max( 0, min( 5, (float) $rating ) );
	return sprintf(
		'<span class="stars" role="img" aria-label="%s" style="--fill:%s%%"></span>',
		esc_attr( kavi_t( '%s out of 5 stars', kavi_number( $rating ) ) ),
		esc_attr( $rating * 20 )
	);
}

/** "Open until 20:00", "Opens at 08:00" or "Closed today, opens Wednesday at 08:00". */
function kavi_open_status() {
	$now     = current_datetime();
	$minutes = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
	$today   = kavi_open_windows( $now->format( 'Y-m-d' ) );
	foreach ( $today as list( $from, $to ) ) {
		if ( $minutes < $from ) {
			return array( false, kavi_t( 'Opens today at %s', kavi_to_time( $from ) ) );
		}
		if ( $minutes < $to ) {
			return array( true, kavi_t( 'Open until %s', kavi_to_time( $to % 1440 ) ) );
		}
	}
	for ( $i = 1; $i <= 14; $i++ ) {
		$day     = $now->modify( "+$i days" );
		$windows = kavi_open_windows( $day->format( 'Y-m-d' ) );
		if ( $windows ) {
			$name = 1 === $i ? 'tomorrow' : $day->format( 'l' );
			return array( false, kavi_t( 'Closed now, %s', kavi_t( "opens $name at %s", kavi_to_time( $windows[0][0] ) ) ) );
		}
	}
	return array( false, kavi_t( 'Closed for now' ) );
}

/** The same as a line with a dot that is filled while the shop is open. */
function kavi_open_line() {
	list( $open, $text ) = kavi_open_status();
	printf( '<p class="open-status%s">%s</p>', $open ? ' is-open' : '', esc_html( $text ) );
}

/** The hardcoded main navigation. */
function kavi_nav_items() {
	return array(
		'home'     => array( kavi_t( 'Home' ), kavi_home_url(), is_front_page() ),
		'about-us' => array( kavi_t( 'About us' ), kavi_page_url( 'about-us' ), is_page( 'about-us' ) ),
		'gallery'  => array( kavi_t( 'Gallery' ), kavi_page_url( 'gallery' ), is_page( 'gallery' ) ),
		'booking'  => array( kavi_t( 'Booking' ), kavi_page_url( 'booking' ), is_page( 'booking' ) ),
		'contact'  => array( kavi_t( 'Contact' ), kavi_page_url( 'contact' ), is_page( 'contact' ) ),
	);
}

function kavi_testimonials( $limit = 50 ) {
	$out = array();
	foreach (
		get_posts(
			array(
				'post_type'      => 'kavi_testimonial',
				'posts_per_page' => $limit,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
			)
		) as $post
	) {
		$source = get_field( 'source', $post->ID );
		$source = is_array( $source ) ? $source['value'] : '';
		$where  = array(
			'google'  => '%s, on Google',
			'website' => '%s, on this website',
			'shop'    => '%s, in the shop',
		);
		$quote  = (string) kavi_field( 'quote', $post->ID );
		$by     = isset( $where[ $source ] ) ? kavi_t( $where[ $source ], $post->post_title ) : $post->post_title;
		$out[]  = array(
			'quote'  => $quote,
			'rating' => (int) get_field( 'rating', $post->ID ),
			// A translated quote says so: these are not the customer's exact words.
			'by'     => $by . ( get_field( 'quote', $post->ID ) !== $quote ? ' (' . kavi_t( 'translated' ) . ')' : '' ),
		);
	}
	return $out;
}

function kavi_is_landscape( $image ) {
	$meta = wp_get_attachment_metadata( $image );
	return ! empty( $meta['width'] ) && $meta['width'] > $meta['height'];
}

/**
 * Which gallery photos span two columns: the landscape ones, adjusted by as few
 * as possible so the photos always fill whole rows of four. assets/js/gallery.js
 * does the same after filtering.
 *
 * @return array Photo id => bool.
 */
function kavi_wide_photos( $photos ) {
	$wide = array();
	foreach ( $photos as $photo ) {
		$wide[ $photo->ID ] = kavi_is_landscape( get_post_thumbnail_id( $photo ) );
	}
	$over = ( count( $wide ) + count( array_filter( $wide ) ) ) % 4;
	// Take columns away from landscape photos, or give them to upright ones, starting from the end.
	$narrow = $over <= count( array_filter( $wide ) ) && $over < 3;
	$change = $narrow ? $over : ( 4 - $over ) % 4;
	foreach ( array_reverse( array_keys( $wide ) ) as $id ) {
		if ( $change && $wide[ $id ] === $narrow ) {
			$wide[ $id ] = ! $narrow;
			--$change;
		}
	}
	return $wide;
}

/** Weekly hours as a table, with today marked. */
function kavi_hours_table() {
	$today = strtolower( current_datetime()->format( 'D' ) );
	echo '<table class="hours"><caption class="sr-only">' . esc_html( kavi_t( 'Opening hours' ) ) . '</caption><tbody>';
	foreach ( kavi_hours_rows() as $row ) {
		printf(
			'<tr%s><th scope="row">%s</th><td>%s</td></tr>',
			$today === $row['key'] ? ' class="is-today"' : '',
			esc_html( $row['day'] . ( $today === $row['key'] ? ' ' . kavi_t( '(today)' ) : '' ) ),
			esc_html( $row['hours'] )
		);
	}
	echo '</tbody></table>';
}

/** The line under a 3D scene. */
function kavi_scene_note() {
	printf( '<p class="scene-note">%s</p>', esc_html( kavi_t( 'Drag to turn' ) ) );
}
