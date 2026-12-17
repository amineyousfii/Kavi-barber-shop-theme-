<?php
/**
 * Content types: services, gallery photos, testimonials, bookings, messages.
 *
 * None of them has its own public page. Services, photos and testimonials are
 * shown by the theme. Bookings and messages hold customer details, so they are
 * kept out of the REST API and only editors and administrators can open them.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$shown = array(
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
		);

		$private = array(
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => true,
			// Uses the "page" permissions: editors and administrators only.
			'capability_type'     => 'page',
			'map_meta_cap'        => true,
		);

		register_post_type(
			'kavi_booking',
			array_merge(
				$private,
				array(
					'labels'        => array(
						'name'               => 'Bookings',
						'singular_name'      => 'Booking',
						'add_new'            => 'Add booking',
						'add_new_item'       => 'Add booking',
						'edit_item'          => 'Booking',
						'search_items'       => 'Search bookings',
						'not_found'          => 'No bookings here.',
						'not_found_in_trash' => 'No bookings in the bin.',
					),
					'menu_icon'     => 'dashicons-calendar-alt',
					'menu_position' => 3,
					'supports'      => array( 'title' ),
				)
			)
		);

		register_post_type(
			'kavi_service',
			array_merge(
				$shown,
				array(
					'labels'        => array(
						'name'          => 'Services',
						'singular_name' => 'Service',
						'add_new'       => 'Add service',
						'add_new_item'  => 'Add service',
						'edit_item'     => 'Edit service',
					),
					'menu_icon'     => 'dashicons-admin-customizer',
					'menu_position' => 21,
					'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
				)
			)
		);

		register_post_type(
			'kavi_photo',
			array_merge(
				$shown,
				array(
					'labels'        => array(
						'name'          => 'Gallery',
						'singular_name' => 'Photo',
						'add_new'       => 'Add photo',
						'add_new_item'  => 'Add photo',
						'edit_item'     => 'Edit photo',
					),
					'menu_icon'     => 'dashicons-format-gallery',
					'menu_position' => 22,
					'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
				)
			)
		);

		register_taxonomy(
			'kavi_photo_type',
			'kavi_photo',
			array(
				'labels'            => array(
					'name'          => 'Photo types',
					'singular_name' => 'Photo type',
					'add_new_item'  => 'Add photo type',
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);

		register_post_type(
			'kavi_testimonial',
			array_merge(
				$shown,
				array(
					'labels'        => array(
						'name'          => 'Testimonials',
						'singular_name' => 'Testimonial',
						'add_new'       => 'Add testimonial',
						'add_new_item'  => 'Add testimonial',
						'edit_item'     => 'Edit testimonial',
					),
					'menu_icon'     => 'dashicons-format-quote',
					'menu_position' => 23,
					'supports'      => array( 'title', 'page-attributes' ),
				)
			)
		);

		register_post_type(
			'kavi_message',
			array_merge(
				$private,
				array(
					'labels'        => array(
						'name'          => 'Messages',
						'singular_name' => 'Message',
						'edit_item'     => 'Message',
						'not_found'     => 'No messages yet.',
					),
					'menu_icon'     => 'dashicons-email',
					'menu_position' => 24,
					'supports'      => array( 'title', 'editor' ),
					'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
				)
			)
		);
	}
);

add_filter(
	'enter_title_here',
	function ( $text, $post ) {
		$labels = array(
			'kavi_service'     => 'Name of the service',
			'kavi_photo'       => 'Short caption, for example "Low fade"',
			'kavi_testimonial' => 'Name of the customer',
			'kavi_booking'     => 'Leave empty, it is filled in when you save',
		);
		return $labels[ $post->post_type ] ?? $text;
	},
	10,
	2
);
