<?php
/**
 * Template Name: Testimonials
 *
 * New ones sent here stay hidden until someone publishes them in the admin.
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/page-banner' );
$testimonials = kavi_testimonials();
?>

<section class="section voices" aria-labelledby="voices-title">
	<div class="wrap voices__grid">
		<div class="voices__score">
			<h2 class="sr-only" id="voices-title"><?php kavi_e( 'What customers say' ); ?></h2>
			<p class="voices__number"><?php echo esc_html( kavi_number( kavi_opt( 'rating' ) ) ); ?></p>
			<?php echo kavi_stars( kavi_opt( 'rating' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><?php kavi_e( 'from %s Google reviews', kavi_opt( 'reviews' ) ); ?></p>
			<p><a class="button" href="<?php echo esc_url( kavi_opt( 'google_url' ) ); ?>" target="_blank" rel="noopener"><?php kavi_e( 'Read them on Google' ); ?></a></p>
		</div>
		<div class="voices__list">
			<?php foreach ( $testimonials as $item ) : ?>
				<figure class="voice">
					<blockquote><?php echo esc_html( $item['quote'] ); ?></blockquote>
					<figcaption>
						<?php echo kavi_stars( $item['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php echo esc_html( $item['by'] ); ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
			<div class="themes">
				<h3><?php kavi_e( 'What people mention' ); ?></h3>
				<ul>
					<li><?php kavi_e( 'Attention to detail' ); ?></li>
					<li><?php kavi_e( 'Close, careful shaves' ); ?></li>
					<li><?php kavi_e( 'A friendly welcome' ); ?></li>
					<li><?php kavi_e( 'Fair prices' ); ?></li>
					<li><?php kavi_e( 'Good with children' ); ?></li>
				</ul>
			</div>
		</div>
	</div>
</section>

<section class="leave" aria-labelledby="leave-title">
	<div class="wrap leave__grid">
		<div class="leave__text">
			<h2 class="display" id="leave-title" data-lines><?php kavi_e( 'Been in the chair?' ); ?></h2>
			<p><?php kavi_e( 'Tell us how it went. We read every one before it goes on this page.' ); ?></p>
			<?php if ( get_field( 'leave_photo' ) ) : ?>
				<div class="leave__photo" data-parallax><?php echo kavi_image( get_field( 'leave_photo' ), '(min-width: 960px) 45vw, 100vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>
		</div>
		<form class="card-form" novalidate data-form="testimonials" data-success="<?php kavi_e( 'Thank you. It will appear here once we have read it.' ); ?>">
			<fieldset class="field star-field" data-field="rating">
				<legend><?php kavi_e( 'Stars' ); ?></legend>
				<div class="star-field__row">
					<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
						<input type="radio" name="rating" id="rating-<?php echo (int) $i; ?>" value="<?php echo (int) $i; ?>">
						<label for="rating-<?php echo (int) $i; ?>"><span class="sr-only"><?php kavi_e( 1 === $i ? '%s star' : '%s stars', $i ); ?></span></label>
					<?php endfor; ?>
				</div>
			</fieldset>
			<p class="field">
				<label for="voice-quote"><?php kavi_e( 'Your visit' ); ?></label>
				<textarea id="voice-quote" name="quote" rows="4" maxlength="400" required></textarea>
			</p>
			<p class="field">
				<label for="voice-name"><?php kavi_e( 'Name to show' ); ?></label>
				<input id="voice-name" name="name" type="text" autocomplete="given-name" maxlength="60" required>
			</p>
			<p class="field field--trap" aria-hidden="true">
				<label for="voice-website"><?php kavi_e( 'Website' ); ?></label>
				<input id="voice-website" name="website" type="text" tabindex="-1" autocomplete="off">
			</p>
			<p class="form-error" role="alert" data-form-error hidden></p>
			<p><button class="button" type="submit"><?php kavi_e( 'Send testimonial' ); ?></button></p>
		</form>
	</div>
</section>

<?php
get_template_part( 'template-parts/book-band' );
get_footer();
