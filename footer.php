<?php defined( 'ABSPATH' ) || exit; ?>
</main>

<footer class="site-footer">
	<div class="wrap site-footer__top">
		<div class="site-footer__visit">
			<h2 class="site-footer__heading"><?php kavi_e( 'Come in' ); ?></h2>
			<address>
				<?php echo esc_html( kavi_opt( 'street' ) ); ?><br>
				<?php echo esc_html( kavi_opt( 'city' ) ); ?>
			</address>
			<p><a href="<?php echo esc_url( kavi_directions_url() ); ?>" target="_blank" rel="noopener"><?php kavi_e( 'Get directions' ); ?></a></p>
		</div>
		<div>
			<h2 class="site-footer__heading"><?php kavi_e( 'Call' ); ?></h2>
			<p><a href="<?php echo esc_url( kavi_phone_href() ); ?>"><?php echo esc_html( kavi_opt( 'phone' ) ); ?></a></p>
			<?php if ( is_email( kavi_opt( 'email' ) ) ) : ?>
				<p><a href="mailto:<?php echo esc_attr( kavi_opt( 'email' ) ); ?>"><?php echo esc_html( kavi_opt( 'email' ) ); ?></a></p>
			<?php endif; ?>
			<p><?php echo esc_html( kavi_hours_summary() ); ?></p>
		</div>
		<nav aria-label="<?php kavi_e( 'Footer' ); ?>">
			<h2 class="site-footer__heading"><?php kavi_e( 'Look around' ); ?></h2>
			<ul class="site-footer__links">
				<?php foreach ( kavi_nav_items() as list( $label, $url, $current ) ) : ?>
					<li><a href="<?php echo esc_url( $url ); ?>"<?php echo $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
				<li><a href="<?php echo esc_url( kavi_page_url( 'testimonials' ) ); ?>"<?php echo is_page( 'testimonials' ) ? ' aria-current="page"' : ''; ?>><?php kavi_e( 'Testimonials' ); ?></a></li>
				<?php if ( kavi_opt( 'instagram' ) ) : ?>
					<li><a href="<?php echo esc_url( kavi_opt( 'instagram' ) ); ?>" target="_blank" rel="noopener">Instagram</a></li>
				<?php endif; ?>
			</ul>
		</nav>
		<p class="site-footer__book"><a class="button button--light" href="<?php echo esc_url( kavi_page_url( 'booking' ) ); ?>"><?php kavi_e( 'Book your chair' ); ?></a></p>
	</div>
	<p class="site-footer__wordmark" data-wordmark aria-hidden="true"><span>Kavi</span> <span>Kavi</span></p>
	<div class="wrap site-footer__small">
		<p><?php kavi_e( '%s Kavi Kavi barber shop, Lisbon', '© ' . current_datetime()->format( 'Y' ) ); ?></p>
		<?php if ( get_privacy_policy_url() ) : ?>
			<p><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php kavi_e( 'Privacy' ); ?></a></p>
		<?php endif; ?>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
