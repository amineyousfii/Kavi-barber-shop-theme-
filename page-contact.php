<?php
/**
 * Contact.
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/page-banner' );

$lat = (float) kavi_opt( 'lat' );
$lng = (float) kavi_opt( 'lng' );
$map = sprintf(
	'https://www.openstreetmap.org/export/embed.html?bbox=%1$F,%2$F,%3$F,%4$F&layer=mapnik&marker=%5$F,%6$F',
	$lng - 0.0052,
	$lat - 0.0021,
	$lng + 0.0052,
	$lat + 0.0021,
	$lat,
	$lng
);
?>

<section class="section contact">
	<div class="wrap contact__grid">
		<div class="contact__ways">
			<h2 class="sr-only"><?php kavi_e( 'Address, phone and hours' ); ?></h2>
			<p class="contact__phone"><a href="<?php echo esc_url( kavi_phone_href() ); ?>"><?php echo esc_html( kavi_opt( 'phone' ) ); ?></a></p>
			<address>
				<?php echo esc_html( kavi_opt( 'street' ) ); ?><br>
				<?php echo esc_html( kavi_opt( 'city' ) ); ?>
			</address>
			<?php if ( is_email( kavi_opt( 'email' ) ) ) : ?>
				<p><a href="mailto:<?php echo esc_attr( kavi_opt( 'email' ) ); ?>"><?php echo esc_html( kavi_opt( 'email' ) ); ?></a></p>
			<?php endif; ?>
			<p><a class="button" href="<?php echo esc_url( kavi_page_url( 'booking' ) ); ?>"><?php kavi_e( 'Book your chair' ); ?></a></p>
			<div class="contact__hours">
				<?php kavi_open_line(); ?>
				<?php kavi_hours_table(); ?>
			</div>
		</div>

		<form class="card-form" novalidate data-form="messages" data-success="<?php kavi_e( 'Message sent. We will get back to you.' ); ?>">
			<h2 class="card-form__title"><?php kavi_e( 'Write to us' ); ?></h2>
			<p class="field">
				<label for="message-name"><?php kavi_e( 'Name' ); ?></label>
				<input id="message-name" name="name" type="text" autocomplete="name" maxlength="80" required>
			</p>
			<p class="field">
				<label for="message-contact"><?php kavi_e( 'Email or phone' ); ?></label>
				<input id="message-contact" name="contact" type="text" autocomplete="email" maxlength="120" required>
			</p>
			<p class="field">
				<label for="message-text"><?php kavi_e( 'Message' ); ?></label>
				<textarea id="message-text" name="message" rows="5" maxlength="2000" required></textarea>
			</p>
			<p class="field field--trap" aria-hidden="true">
				<label for="message-website"><?php kavi_e( 'Website' ); ?></label>
				<input id="message-website" name="website" type="text" tabindex="-1" autocomplete="off">
			</p>
			<p class="form-error" role="alert" data-form-error hidden></p>
			<p><button class="button" type="submit"><?php kavi_e( 'Send message' ); ?></button></p>
		</form>
	</div>
</section>

<section class="map" aria-label="<?php kavi_e( 'Map' ); ?>">
	<iframe src="<?php echo esc_url( $map ); ?>" title="<?php kavi_e( 'Map showing Kavi Kavi on Rua de Alcântara' ); ?>" loading="lazy" referrerpolicy="no-referrer"></iframe>
	<p class="map__link"><a class="button" href="<?php echo esc_url( kavi_directions_url() ); ?>" target="_blank" rel="noopener"><?php kavi_e( 'Get directions' ); ?></a></p>
</section>

<?php
get_footer();
