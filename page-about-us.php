<?php
/**
 * Template Name: About us
 *
 * The story text is the page content in the editor. The photos and the Portuguese text are fields below it.
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/page-banner' );

$mirror = (int) ( get_field( 'story_photo' ) ?: get_post_thumbnail_id() );
$bridge = (int) get_field( 'place_photo' );
?>

<section class="section story">
	<div class="wrap story__grid">
		<div class="mirror" data-mirror><?php echo kavi_image( $mirror, '(min-width: 900px) 34vw, 80vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="prose prose--large">
			<?php
			while ( have_posts() ) {
				the_post();
				kavi_content();
			}
			?>
		</div>
	</div>
</section>

<section class="visit" aria-labelledby="visit-title">
	<div class="wrap">
		<h2 class="display" id="visit-title" data-lines><?php kavi_e( 'How a visit goes' ); ?></h2>
		<ol class="visit__steps">
			<li>
				<h3><?php kavi_e( 'Pick a time' ); ?></h3>
				<p><?php kavi_e( 'Choose a service, a day and a time online. You get a confirmation by email.' ); ?></p>
			</li>
			<li>
				<h3><?php kavi_e( 'Sit down and talk' ); ?></h3>
				<p><?php kavi_e( 'Show a photo or describe what you want. We agree on it before the first cut.' ); ?></p>
			</li>
			<li>
				<h3><?php kavi_e( 'Check the mirror' ); ?></h3>
				<p><?php kavi_e( 'Look from every side. If something needs another pass, say so and we do it there and then.' ); ?></p>
			</li>
		</ol>
	</div>
</section>

<section class="place" aria-labelledby="place-title">
	<div class="wrap place__grid">
		<?php if ( $bridge ) : ?>
			<div class="place__photo" data-parallax><?php echo kavi_image( $bridge, '(min-width: 832px) 54vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php endif; ?>
		<div class="place__text">
			<h2 class="display" id="place-title" data-lines><?php kavi_e( 'Red bridge, red shopfront' ); ?></h2>
			<p><?php kavi_e( 'Alcântara sits under the 25 de Abril bridge. Come up from the river and look for the red front with cream letters.' ); ?></p>
			<dl class="place__facts">
				<div><dt><?php kavi_e( 'Address' ); ?></dt><dd><?php echo esc_html( kavi_opt( 'street' ) ); ?>, <span class="nowrap"><?php echo esc_html( kavi_opt( 'city' ) ); ?></span></dd></div>
				<div><dt><?php kavi_e( 'By train' ); ?></dt><dd><?php kavi_e( 'Alcântara-Terra, a few steps away' ); ?></dd></div>
				<div><dt><?php kavi_e( 'Nearby' ); ?></dt><dd><?php kavi_e( 'LX Factory, a short walk' ); ?></dd></div>
			</dl>
			<p class="place__actions">
				<a class="button" href="<?php echo esc_url( kavi_page_url( 'contact' ) ); ?>"><?php kavi_e( 'How to find us' ); ?></a>
				<a class="text-link" href="<?php echo esc_url( kavi_directions_url() ); ?>" target="_blank" rel="noopener"><?php kavi_e( 'Get directions' ); ?></a>
			</p>
		</div>
	</div>
</section>

<?php
get_template_part( 'template-parts/book-band' );
get_footer();
