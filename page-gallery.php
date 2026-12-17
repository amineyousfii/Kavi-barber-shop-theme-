<?php
/**
 * Gallery. Photos come from "Gallery" in the admin. The banner shows them on a 3D drum.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$photos = get_posts(
	array(
		'post_type'      => 'kavi_photo',
		'posts_per_page' => 60,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);

$drum = array();
foreach ( array_slice( $photos, 0, 15 ) as $photo ) {
	$drum[] = wp_get_attachment_image_url( get_post_thumbnail_id( $photo ), 'medium_large' );
}

$visual = $drum ? sprintf( '<div class="scene drum" data-drum="%s" role="img" aria-label="%s"></div>', esc_attr( wp_json_encode( $drum ) ), esc_attr( kavi_t( 'Gallery photos turning on a drum' ) ) ) : '';
get_template_part( 'template-parts/page-banner', null, array( 'visual' => $visual ) );

$types = get_terms( array( 'taxonomy' => 'kavi_photo_type', 'hide_empty' => true ) );
$types = is_wp_error( $types ) ? array() : $types;
?>

<section class="section gallery" aria-label="<?php kavi_e( 'Photos' ); ?>">
	<div class="wrap">
		<?php if ( count( $types ) > 1 ) : ?>
			<div class="filters" role="group" aria-label="<?php kavi_e( 'Filter photos' ); ?>" data-filters hidden>
				<button class="filter" type="button" aria-pressed="true" data-filter=""><?php kavi_e( 'All' ); ?></button>
				<?php foreach ( $types as $type ) : ?>
					<button class="filter" type="button" aria-pressed="false" data-filter="<?php echo esc_attr( $type->slug ); ?>"><?php echo esc_html( kavi_field( 'name', $type ) ?: $type->name ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $photos ) : ?>
			<ul class="gallery__grid" data-gallery>
				<?php
				$wide_ones = kavi_wide_photos( $photos );
				foreach ( $photos as $photo ) :
					$image = get_post_thumbnail_id( $photo );
					$terms = wp_get_post_terms( $photo->ID, 'kavi_photo_type', array( 'fields' => 'slugs' ) );
					$wide  = $wide_ones[ $photo->ID ];
					?>
					<li class="gallery__item<?php echo $wide ? ' is-wide' : ''; ?>" data-types="<?php echo esc_attr( implode( ' ', is_wp_error( $terms ) ? array() : $terms ) ); ?>"<?php echo kavi_is_landscape( $image ) ? ' data-wide="1"' : ''; ?>>
						<a href="<?php echo esc_url( wp_get_attachment_image_url( $image, 'full' ) ); ?>" data-photo data-caption="<?php echo esc_attr( kavi_title( $photo ) ); ?>">
							<?php echo kavi_image( $image, '(min-width: 900px) 50vw, 100vw', array( 'alt' => kavi_title( $photo ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span class="gallery__caption"><?php echo esc_html( kavi_title( $photo ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="prose"><?php kavi_e( 'The first photos are on their way.' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<dialog class="lightbox" data-lightbox aria-label="<?php kavi_e( 'Photo' ); ?>">
	<figure>
		<img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" data-lightbox-image>
		<figcaption data-lightbox-caption></figcaption>
	</figure>
	<button class="round-button lightbox__close" type="button" data-lightbox-close aria-label="<?php kavi_e( 'Close' ); ?>"><?php echo kavi_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<button class="round-button lightbox__prev" type="button" data-lightbox-prev aria-label="<?php kavi_e( 'Previous photo' ); ?>"><?php echo kavi_icon( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<button class="round-button lightbox__next" type="button" data-lightbox-next aria-label="<?php kavi_e( 'Next photo' ); ?>"><?php echo kavi_icon( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
</dialog>

<?php
get_template_part( 'template-parts/book-band' );
get_footer();
