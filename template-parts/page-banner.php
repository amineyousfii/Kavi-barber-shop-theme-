<?php
/**
 * Banner at the top of every inner page.
 *
 * @var array $args 'title', 'text', 'image' (attachment id) and 'visual' (html that replaces the photo) are optional.
 */

defined( 'ABSPATH' ) || exit;

$page_id = get_queried_object_id();
$title   = $args['title'] ?? ( kavi_field( 'banner_title', $page_id ) ?: kavi_title( $page_id ) );
$text    = $args['text'] ?? kavi_field( 'banner_text', $page_id );
$image   = $args['image'] ?? kavi_banner_image_id( $page_id );
$focus   = get_field( 'banner_focus', $page_id ) ?: 'center';
$visual  = $args['visual'] ?? '';
?>
<section class="banner<?php echo $visual ? ' banner--visual' : ''; ?>" data-banner>
	<div class="banner__photo" data-banner-photo>
		<?php
		if ( $image ) {
			echo kavi_image( $image, '(min-width: 900px) 62vw, 100vw', array( 'eager' => true, 'focus' => $focus, 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
	</div>
	<?php echo $visual; // phpcs:ignore WordPress.Security.EscapeOutput -- Built by the template that calls this part. ?>
	<div class="wrap banner__text">
		<h1 class="banner__title<?php echo mb_strlen( $title ) > 26 ? ' is-long' : ''; ?>" data-banner-title><?php echo esc_html( $title ); ?></h1>
		<?php if ( $text ) : ?>
			<p class="banner__lead" data-banner-lead><?php echo esc_html( $text ); ?></p>
		<?php endif; ?>
	</div>
</section>
