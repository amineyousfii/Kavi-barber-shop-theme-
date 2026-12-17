<?php
/**
 * Theme setup and assets.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'responsive-embeds' );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}
);

/** Version an asset by its modified time, so browsers pick up edits. */
function kavi_asset_version( $path ) {
	$file = get_theme_file_path( $path );
	return file_exists( $file ) ? (string) filemtime( $file ) : KAVI_VERSION;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		$uri   = get_theme_file_uri();
		$defer = array(
			'strategy'  => 'defer',
			'in_footer' => true,
		);

		wp_enqueue_style( 'kavi', "$uri/assets/css/main.css", array(), kavi_asset_version( 'assets/css/main.css' ) );

		wp_register_script( 'gsap', "$uri/assets/vendor/gsap.min.js", array(), '3.15.1', $defer );
		wp_register_script( 'gsap-scrolltrigger', "$uri/assets/vendor/ScrollTrigger.min.js", array( 'gsap' ), '3.15.1', $defer );
		wp_register_script( 'gsap-splittext', "$uri/assets/vendor/SplitText.min.js", array( 'gsap' ), '3.15.1', $defer );
		wp_register_script( 'gsap-flip', "$uri/assets/vendor/Flip.min.js", array( 'gsap' ), '3.15.1', $defer );
		wp_register_script( 'lenis', "$uri/assets/vendor/lenis.min.js", array(), '1.3.30', $defer );

		wp_enqueue_script(
			'kavi',
			"$uri/assets/js/main.js",
			array( 'gsap', 'gsap-scrolltrigger', 'gsap-splittext', 'lenis' ),
			kavi_asset_version( 'assets/js/main.js' ),
			$defer
		);
		wp_add_inline_script(
			'kavi',
			'window.KAVI=' . wp_json_encode(
				array(
					'rest'       => esc_url_raw( rest_url( 'kavi/v1/' ) ),
					'lang'       => kavi_lang(),
					'words'      => kavi_is_pt() ? kavi_words( 'script' ) : (object) array(),
					'address'    => kavi_opt( 'street' ) . ', ' . kavi_opt( 'city' ),
					'shears'     => "$uri/assets/js/shears.js?ver=" . kavi_asset_version( 'assets/js/shears.js' ),
					'drum'       => "$uri/assets/js/drum.js?ver=" . kavi_asset_version( 'assets/js/drum.js' ),
				)
			) . ';',
			'before'
		);

		if ( is_page( 'booking' ) ) {
			wp_enqueue_script( 'kavi-booking', "$uri/assets/js/booking.js", array( 'kavi' ), kavi_asset_version( 'assets/js/booking.js' ), $defer );
		}
		if ( is_page( 'gallery' ) ) {
			wp_enqueue_script( 'kavi-gallery', "$uri/assets/js/gallery.js", array( 'kavi', 'gsap-flip' ), kavi_asset_version( 'assets/js/gallery.js' ), $defer );
		}
		if ( is_page( array( 'contact', 'testimonials' ) ) ) {
			wp_enqueue_script( 'kavi-forms', "$uri/assets/js/forms.js", array( 'kavi' ), kavi_asset_version( 'assets/js/forms.js' ), $defer );
		}
	}
);

/** Load the two fonts used above the fold early. */
add_action(
	'wp_head',
	function () {
		foreach ( array( 'rozha-one-latin-400-normal', 'hind-latin-400-normal' ) as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( "assets/fonts/$font.woff2" ) )
			);
		}
		// The gallery opens with its 3D drum, so fetch that straight away.
		if ( is_page( 'gallery' ) ) {
			$uri = get_theme_file_uri();
			printf( '<link rel="modulepreload" href="%s">' . "\n", esc_url( "$uri/assets/js/drum.js?ver=" . kavi_asset_version( 'assets/js/drum.js' ) ) );
			printf( '<link rel="modulepreload" href="%s">' . "\n", esc_url( "$uri/assets/vendor/three.bundle.min.js?v=2" ) );
		}
		echo '<meta name="theme-color" content="#510b1a">' . "\n";
		// "js": scripts run. "motion": animations play, for every visitor and on every device.
		echo "<script>document.documentElement.classList.add('js','motion')</script>\n";
	},
	1
);

/** The favicon is drawn in the theme until a site icon is set in Settings. */
add_action(
	'wp_head',
	function () {
		if ( ! has_site_icon() ) {
			printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/img/favicon.svg' ) ) );
		}
	}
);
