<?php
/**
 * Standard page: banner and text.
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/page-banner' );
?>
<div class="wrap section text-page">
	<?php
	while ( have_posts() ) {
		the_post();
		kavi_content();
	}
	?>
</div>
<?php
get_footer();
