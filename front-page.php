<?php
/**
 * Home page. The slideshow and the "About us" text are edited on the Home page in the admin.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$slides   = get_field( 'hero_slides' ) ?: array();
$services = kavi_services();
$photos   = get_posts(
	array(
		'post_type'      => 'kavi_photo',
		'posts_per_page' => 15,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);
$ring     = array_map( fn( $photo ) => wp_get_attachment_image_url( get_post_thumbnail_id( $photo ), 'medium_large' ), $photos );
$quote    = kavi_testimonials( 1 )[0] ?? null;
?>

<section class="hero" data-hero data-seconds="<?php echo esc_attr( get_field( 'hero_seconds' ) ?: 7 ); ?>" aria-roledescription="<?php kavi_e( 'carousel' ); ?>" aria-label="<?php kavi_e( 'Highlights' ); ?>">
	<h1 class="sr-only"><?php kavi_e( 'Kavi Kavi, barber shop in Alcântara, Lisbon' ); ?></h1>
	<div class="hero__photos">
		<?php foreach ( $slides as $i => $slide ) : ?>
			<div class="hero__photo<?php echo 0 === $i ? ' is-active' : ''; ?>" data-hero-photo>
				<?php echo kavi_image( $slide['image'], '100vw', array( 'eager' => 0 === $i, 'focus' => $slide['focus'] ?: 'center', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="hero__shade" aria-hidden="true"></div>

	<div class="wrap hero__inner">
		<div class="hero__texts">
			<?php
			foreach ( $slides as $i => $slide ) :
				$link = $slide['link_page'] ? get_permalink( $slide['link_page'] ) : '';
				?>
				<div class="hero__text<?php echo 0 === $i ? ' is-active' : ''; ?>" role="group" aria-roledescription="<?php kavi_e( 'slide' ); ?>" aria-label="<?php echo esc_attr( kavi_t( '%1$s of %2$s', $i + 1, count( $slides ) ) ); ?>" data-hero-text<?php echo 0 === $i ? '' : ' inert'; ?>>
					<h2 class="hero__headline" data-hero-headline><?php echo esc_html( kavi_row( $slide, 'headline' ) ); ?></h2>
					<?php if ( $slide['text'] ) : ?>
						<p class="hero__lead" data-hero-lead><?php echo esc_html( kavi_row( $slide, 'text' ) ); ?></p>
					<?php endif; ?>
					<?php if ( $link ) : ?>
						<p data-hero-action><a class="button button--light" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( kavi_row( $slide, 'button_label' ) ?: kavi_title( $slide['link_page'] ) ); ?></a></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( count( $slides ) > 1 ) : ?>
			<div class="hero__controls">
				<div class="hero__bars">
					<?php foreach ( $slides as $i => $slide ) : ?>
						<button class="hero__bar" type="button" data-hero-bar aria-label="<?php echo esc_attr( kavi_t( 'Show slide %1$s: %2$s', $i + 1, kavi_row( $slide, 'headline' ) ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>><span></span></button>
					<?php endforeach; ?>
				</div>
				<div class="hero__buttons">
					<button class="round-button" type="button" data-hero-prev aria-label="<?php kavi_e( 'Previous slide' ); ?>"><?php echo kavi_icon( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<button class="round-button" type="button" data-hero-next aria-label="<?php kavi_e( 'Next slide' ); ?>"><?php echo kavi_icon( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="about" id="about" aria-labelledby="about-title">
	<div class="wrap about__grid">
		<div class="about__copy">
			<h2 class="display about__title" id="about-title" data-read><?php echo esc_html( kavi_field( 'about_heading' ) ); ?></h2>
			<div class="about__columns">
				<div class="prose"><?php echo wp_kses_post( kavi_field( 'about_text' ) ); ?>
					<p><a class="button" href="<?php echo esc_url( kavi_page_url( 'about-us' ) ); ?>"><?php kavi_e( 'More about us' ); ?></a></p>
				</div>
				<dl class="facts">
					<div>
						<dt><?php kavi_e( 'On Google' ); ?></dt>
						<dd>
							<?php echo kavi_stars( kavi_opt( 'rating' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<a href="<?php echo esc_url( kavi_opt( 'google_url' ) ); ?>" target="_blank" rel="noopener"><?php kavi_e( '%1$s from %2$s reviews', kavi_number( kavi_opt( 'rating' ) ), kavi_opt( 'reviews' ) ); ?></a>
						</dd>
					</div>
					<div>
						<dt><?php kavi_e( 'Hours' ); ?></dt>
						<dd><?php echo esc_html( kavi_hours_summary() ); ?></dd>
					</div>
					<div>
						<dt><?php kavi_e( 'Address' ); ?></dt>
						<dd><a href="<?php echo esc_url( kavi_directions_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( kavi_opt( 'street' ) ); ?></a></dd>
					</div>
				</dl>
			</div>
		</div>
		<div class="about__scene">
			<div class="scene shears" data-shears role="img" aria-label="<?php kavi_e( 'Brass barber scissors and a burgundy comb, in 3D' ); ?>"></div>
			<?php kavi_scene_note(); ?>
		</div>
	</div>
</section>

<?php if ( $services ) : ?>
<section class="services" aria-labelledby="services-title" data-services>
	<div class="wrap">
		<h2 class="services__title" id="services-title"><?php kavi_e( 'What are you in for?' ); ?></h2>
		<ul class="services__list">
			<?php foreach ( $services as $service ) : ?>
				<li>
					<?php $tag = $service['bookable'] ? 'a' : 'div'; ?>
					<<?php echo $tag; ?> class="service"<?php echo $service['bookable'] ? ' href="' . esc_url( add_query_arg( 'service', $service['id'], kavi_page_url( 'booking' ) ) ) . '"' : ''; ?> data-service>
						<span class="service__photo"><?php echo kavi_image( $service['image'], '(min-width: 900px) 320px, 96px', array( 'alt' => '', 'size' => 'large' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="service__name"><?php echo esc_html( $service['name'] ); ?></span>
						<span class="service__summary"><?php echo esc_html( $service['summary'] ); ?></span>
						<span class="service__facts">
							<?php echo esc_html( $service['duration'] ); ?> min<?php echo null !== $service['price'] ? '<br><strong>' . esc_html( kavi_format_price( $service['price'] ) ) . '</strong>' : ''; ?>
						</span>
					</<?php echo $tag; ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<?php if ( $photos ) : ?>
<section class="work" aria-labelledby="work-title">
	<div class="wrap">
		<div class="work__head">
			<h2 class="display" id="work-title" data-lines><?php kavi_e( 'Fades, beards and clean lines' ); ?></h2>
			<a class="button" href="<?php echo esc_url( kavi_page_url( 'gallery' ) ); ?>"><?php kavi_e( 'See the gallery' ); ?></a>
		</div>
		<div class="work__grid">
			<?php foreach ( array_slice( $photos, 0, 5 ) as $photo ) : // Shown when the browser cannot draw 3D. ?>
				<figure class="work__item" data-parallax>
					<?php echo kavi_image( get_post_thumbnail_id( $photo ), '(min-width: 900px) 40vw, 50vw', array( 'alt' => kavi_title( $photo ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="scene ring" data-drum="<?php echo esc_attr( wp_json_encode( $ring ) ); ?>" data-shape="ring" role="img" aria-label="<?php kavi_e( 'Photos of haircuts and beards on a turning ring' ); ?>"></div>
	<?php kavi_scene_note(); ?>
</section>
<?php endif; ?>

<?php if ( $quote ) : ?>
<section class="word" aria-labelledby="word-title">
	<h2 class="sr-only" id="word-title"><?php kavi_e( 'What customers say' ); ?></h2>
	<div class="wrap">
		<figure class="word__figure">
			<blockquote class="word__quote" data-read><?php echo esc_html( $quote['quote'] ); ?></blockquote>
			<figcaption><?php echo esc_html( $quote['by'] ); ?></figcaption>
		</figure>
		<div class="word__score">
			<?php echo kavi_stars( kavi_opt( 'rating' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><?php kavi_e( '%1$s out of 5, from %2$s Google reviews', kavi_number( kavi_opt( 'rating' ) ), kavi_opt( 'reviews' ) ); ?></p>
			<a class="text-link" href="<?php echo esc_url( kavi_page_url( 'testimonials' ) ); ?>"><?php kavi_e( 'Read what people say' ); ?></a>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
get_template_part( 'template-parts/book-band' );
get_footer();
