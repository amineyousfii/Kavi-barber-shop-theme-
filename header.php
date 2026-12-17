<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php kavi_e( 'Skip to content' ); ?></a>

<header class="site-header" data-header>
	<div class="site-header__bar">
		<a class="brand" href="<?php echo esc_url( kavi_home_url() ); ?>" aria-label="<?php kavi_e( 'Kavi Kavi, home' ); ?>">
			<span class="brand__name">Kavi Kavi</span>
		</a>

		<nav class="site-nav" id="site-nav" aria-label="<?php kavi_e( 'Main' ); ?>" data-nav>
			<ul class="site-nav__list">
				<?php foreach ( kavi_nav_items() as $slug => list( $label, $url, $current ) ) : ?>
					<li>
						<a class="site-nav__link<?php echo 'booking' === $slug ? ' site-nav__link--book' : ''; ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="site-nav__extra">
				<?php echo esc_html( kavi_opt( 'street' ) ); ?><br>
				<a href="<?php echo esc_url( kavi_phone_href() ); ?>"><?php echo esc_html( kavi_opt( 'phone' ) ); ?></a>
			</p>
		</nav>

		<?php kavi_lang_switch(); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
			<span class="nav-toggle__label"><?php kavi_e( 'Menu' ); ?></span>
			<span class="nav-toggle__bars" aria-hidden="true"></span>
		</button>
	</div>
</header>

<main id="main" tabindex="-1">
