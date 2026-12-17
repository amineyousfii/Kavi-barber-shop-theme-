<?php
/**
 * Search and sharing information.
 */

defined( 'ABSPATH' ) || exit;

function kavi_meta_description() {
	if ( is_front_page() ) {
		return kavi_t( 'Kavi Kavi is a barber shop on Rua de Alcântara in Lisbon. Haircuts, beard trims and razor shaves. Book your chair online.' );
	}
	if ( is_page() ) {
		return wp_strip_all_tags( (string) kavi_field( 'banner_text', get_queried_object_id() ) );
	}
	return '';
}

add_action(
	'wp_head',
	function () {
		if ( is_404() ) {
			return;
		}
		$description = kavi_meta_description();
		$image       = is_page() ? wp_get_attachment_image_url( kavi_banner_image_id(), 'large' ) : '';
		if ( $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
		}
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( wp_get_document_title() ) );
		echo '<meta property="og:type" content="website">' . "\n";
		if ( $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		}
	},
	5
);

/** Private booking links must not be indexed. */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( isset( $_GET['manage'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

add_action(
	'wp_head',
	function () {
		if ( ! is_front_page() && ! is_page( 'contact' ) ) {
			return;
		}
		$hours = array();
		foreach ( kavi_weekdays() as $key => $name ) {
			$row = kavi_week_hours()[ $key ];
			if ( $row ) {
				$hours[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => $name,
					'opens'     => kavi_to_time( $row[0] ),
					'closes'    => kavi_to_time( min( $row[1], 1439 ) ),
				);
			}
		}
		$city = explode( ' ', (string) kavi_opt( 'city' ), 2 );
		$data = array(
			'@context'                  => 'https://schema.org',
			'@type'                     => 'HairSalon',
			'name'                      => 'Kavi Kavi',
			'url'                       => kavi_home_url(),
			'telephone'                 => str_replace( 'tel:', '', kavi_phone_href() ),
			'image'                     => get_theme_file_uri( 'screenshot.jpg' ),
			'address'                   => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => kavi_opt( 'street' ),
				'postalCode'      => $city[0],
				'addressLocality' => $city[1] ?? 'Lisboa',
				'addressCountry'  => 'PT',
			),
			'geo'                       => array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => kavi_opt( 'lat' ),
				'longitude' => kavi_opt( 'lng' ),
			),
			'openingHoursSpecification' => $hours,
			'potentialAction'           => array(
				'@type'  => 'ReserveAction',
				'target' => kavi_page_url( 'booking' ),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
	}
);
