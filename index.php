<?php
/**
 * Fallback template: blog posts and anything without its own template.
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'title' => is_singular() ? get_the_title() : wp_strip_all_tags( get_the_archive_title() ), 'text' => '' ) );
?>
<div class="wrap section prose">
	<?php
	while ( have_posts() ) {
		the_post();
		if ( is_singular() ) {
			the_content();
		} else {
			printf( '<h2><a href="%s">%s</a></h2>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
			the_excerpt();
		}
	}
	the_posts_pagination();
	?>
</div>
<?php
get_footer();
