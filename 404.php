<?php
/**
 * Page not found.
 */

defined( 'ABSPATH' ) || exit;

get_header();
$booking_page = get_page_by_path( 'booking' );
get_template_part(
	'template-parts/page-banner',
	null,
	array(
		'title' => kavi_t( 'This chair is empty' ),
		'text'  => kavi_t( 'The page you were looking for is not here.' ),
		'image' => $booking_page ? kavi_banner_image_id( $booking_page->ID ) : 0,
	)
);
?>
<div class="wrap empty-chair">
	<p><a class="button" href="<?php echo esc_url( kavi_home_url() ); ?>"><?php kavi_e( 'Back to the home page' ); ?></a></p>
</div>
<?php
get_template_part( 'template-parts/book-band' );
get_footer();
