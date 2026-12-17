<?php
/**
 * English and European Portuguese.
 *
 * Every page has one Portuguese address, /pt/..., that runs the same template
 * as the English one, so layout and animations can never drift apart.
 *
 * - Texts written in the templates: kavi_t( 'English text' ). Translations are in inc/lang/pt.php.
 * - Texts edited in the admin: kavi_field( 'name' ). It reads the field "name_pt" on
 *   Portuguese pages and falls back to the English one while that is empty.
 */

defined( 'ABSPATH' ) || exit;

/** Portuguese addresses of the theme's own pages. Any other page keeps its slug: /pt/its-slug/. */
const KAVI_PT_SLUGS = array(
	'about-us'     => 'sobre-nos',
	'gallery'      => 'galeria',
	'booking'      => 'marcacoes',
	'contact'      => 'contacto',
	'testimonials' => 'testemunhos',
	'privacy'      => 'privacidade',
);

/** Links may carry these on to the same page in the other language. */
const KAVI_KEPT_ARGS = array( 'service', 'date', 'time', 'manage' );

/* ---------------------------------------------------------------- Language */

/** The language of this request, "en" or "pt". Pass one to change it. */
function kavi_lang( $set = null ) {
	static $lang = null;
	if ( null !== $set ) {
		$lang = 'pt' === $set ? 'pt' : 'en';
	} elseif ( null === $lang ) {
		$lang = kavi_detect_lang();
	}
	return $lang;
}

/** /pt/... is Portuguese. So is ?lang=pt, which the booking and contact forms send along. */
function kavi_detect_lang() {
	if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return 'en';
	}
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- Only compared.
	if ( isset( $_GET['lang'] ) ) {
		return 'pt' === $_GET['lang'] ? 'pt' : 'en';
	}
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
	// phpcs:enable
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	return preg_match( '#^' . preg_quote( $home, '#' ) . '/pt(/|$)#', $path ) ? 'pt' : 'en';
}

function kavi_is_pt() {
	return 'pt' === kavi_lang();
}

/** Run something in another language, for example an email to a Portuguese customer sent from the admin. */
function kavi_in_lang( $lang, callable $task ) {
	$before = kavi_lang();
	kavi_lang( $lang );
	try {
		return $task();
	} finally {
		kavi_lang( $before );
	}
}

/* ------------------------------------------------------------------- Texts */

/** Translations: 'site' for the templates and emails, 'script' for the JavaScript. */
function kavi_words( $group ) {
	static $words = null;
	if ( null === $words ) {
		$words = require get_theme_file_path( 'inc/lang/pt.php' );
	}
	return $words[ $group ];
}

/** Translate a text from the theme. Extra arguments fill %s or %1$s. */
function kavi_t( $text, ...$values ) {
	if ( kavi_is_pt() ) {
		$text = kavi_words( 'site' )[ $text ] ?? $text;
	}
	return $values ? vsprintf( $text, $values ) : $text;
}

/** Print a translated text, escaped for HTML and attributes. */
function kavi_e( $text, ...$values ) {
	echo esc_html( kavi_t( $text, ...$values ) );
}

/** A field in the language of the page. */
function kavi_field( $name, $post_id = false ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	if ( kavi_is_pt() ) {
		$translated = get_field( $name . '_pt', $post_id );
		if ( $translated ) {
			return $translated;
		}
	}
	return get_field( $name, $post_id );
}

/** The same for a row of a repeater that has been read already. */
function kavi_row( $row, $name ) {
	$translated = kavi_is_pt() ? ( $row[ $name . '_pt' ] ?? '' ) : '';
	return $translated ? $translated : ( $row[ $name ] ?? '' );
}

/** The title of a page, service or photo. */
function kavi_title( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( kavi_is_pt() ) {
		$translated = get_field( 'title_pt', $post->ID );
		return $translated ? $translated : kavi_t( $post->post_title );
	}
	return $post->post_title;
}

/** The text of a page from the editor, or from the "Page text in Portuguese" field. */
function kavi_content() {
	$translated = kavi_is_pt() ? get_field( 'content_pt' ) : '';
	if ( $translated ) {
		echo wp_kses_post( $translated );
	} else {
		the_content();
	}
}

/** "a, b and c" */
function kavi_join( $items ) {
	$last = array_pop( $items );
	return $items ? implode( ', ', $items ) . kavi_t( ' and ' ) . $last : (string) $last;
}

/** 4.6 in English, 4,6 in Portuguese. */
function kavi_number( $number ) {
	return kavi_is_pt() ? str_replace( '.', ',', (string) $number ) : (string) $number;
}

/* --------------------------------------------------------------- Addresses */

function kavi_home_url() {
	if ( ! kavi_is_pt() ) {
		return home_url( '/' );
	}
	return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( '/pt' ) ) : add_query_arg( 'lang', 'pt', home_url( '/' ) );
}

/** On Portuguese pages every link to a page goes to its Portuguese address. */
add_filter(
	'page_link',
	function ( $link, $page_id ) {
		if ( ! kavi_is_pt() ) {
			return $link;
		}
		if ( (int) get_option( 'page_on_front' ) === (int) $page_id ) {
			return kavi_home_url();
		}
		if ( ! get_option( 'permalink_structure' ) ) {
			return add_query_arg( 'lang', 'pt', $link );
		}
		$path = get_page_uri( $page_id );
		return home_url( user_trailingslashit( '/pt/' . ( KAVI_PT_SLUGS[ $path ] ?? $path ) ) );
	},
	10,
	2
);

add_action(
	'init',
	function () {
		$rules = array( '^pt/?$' => 'index.php?page_id=' . (int) get_option( 'page_on_front' ) );
		foreach ( KAVI_PT_SLUGS as $slug => $translated ) {
			$rules[ "^pt/$translated/?$" ] = "index.php?pagename=$slug";
		}
		$rules['^pt/(.+?)/?$'] = 'index.php?pagename=$matches[1]';
		foreach ( $rules as $address => $query ) {
			add_rewrite_rule( $address, $query, 'top' );
		}
		// Store the addresses once, and again whenever they change.
		$version = md5( wp_json_encode( $rules ) );
		if ( get_option( 'kavi_addresses' ) !== $version || ! isset( ( (array) get_option( 'rewrite_rules' ) )['^pt/?$'] ) ) {
			flush_rewrite_rules( false );
			update_option( 'kavi_addresses', $version );
		}
	},
	99
);

/** WordPress would otherwise send /pt/ back to the English home page. */
add_filter( 'redirect_canonical', fn( $url ) => kavi_is_pt() ? false : $url );

/** The address of the current page in a language, with the choices already made in the link. */
function kavi_lang_url( $lang ) {
	return kavi_in_lang(
		$lang,
		function () {
			if ( ! is_page() ) {
				return kavi_home_url();
			}
			$keep = array();
			foreach ( KAVI_KEPT_ARGS as $name ) {
				if ( isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
					$keep[ $name ] = rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				}
			}
			return add_query_arg( $keep, get_permalink( get_queried_object_id() ) );
		}
	);
}

/* -------------------------------------------------------------------- Head */

add_filter(
	'language_attributes',
	fn( $attributes ) => kavi_is_pt() ? preg_replace( '/lang="[^"]*"/', 'lang="pt-PT"', $attributes ) : $attributes
);

add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( ! kavi_is_pt() ) {
			return $parts;
		}
		if ( is_404() ) {
			$parts['title'] = kavi_t( 'Page not found' );
		} elseif ( is_page() && ! is_front_page() ) {
			$parts['title'] = kavi_title( get_queried_object_id() );
		}
		if ( isset( $parts['tagline'] ) ) {
			$parts['tagline'] = kavi_t( $parts['tagline'] );
		}
		return $parts;
	}
);

/** Tell search engines that both addresses are the same page in two languages. */
add_action(
	'wp_head',
	function () {
		if ( ! is_page() || isset( $_GET['manage'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$page = get_queried_object_id();
		foreach ( array( 'en' => 'en', 'pt-PT' => 'pt', 'x-default' => 'en' ) as $code => $lang ) {
			printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $code ), esc_url( kavi_in_lang( $lang, fn() => get_permalink( $page ) ) ) );
		}
		printf( '<meta property="og:locale" content="%s">' . "\n", kavi_is_pt() ? 'pt_PT' : 'en_GB' );
	},
	4
);

/* ---------------------------------------------------------- First language */

/**
 * Visitors whose browser is in Portuguese start on the Portuguese pages. A choice made with
 * the switch is remembered in the browser and wins over that.
 *
 * This runs in the browser, not here, so it also works when the host caches pages. It only acts
 * on arrival from outside the site, so moving around never changes the language. Links to one
 * booking stay in the language they were sent in.
 */
add_action(
	'wp_head',
	function () {
		$start = is_page() && ! kavi_is_pt() && ! is_preview() && ! is_customize_preview() && ! isset( $_GET['manage'] ); // phpcs:ignore WordPress.Security.NonceVerification
		?>
<script>
(() => {
	const store = (value) => { try { return value ? localStorage.setItem('kavi-lang', value) : localStorage.getItem('kavi-lang'); } catch { return null; } };
	document.addEventListener('click', (event) => {
		const side = event.target.closest('.lang__side');
		if (side) store(side.hreflang.slice(0, 2));
	});
	const portuguese = <?php echo $start ? wp_json_encode( strtok( kavi_lang_url( 'pt' ), '?' ) ) : 'null'; ?>;
	const inside = document.referrer.startsWith(location.origin + '/');
	if (portuguese && !inside && (store() || navigator.language.slice(0, 2).toLowerCase()) === 'pt') {
		location.replace(portuguese + location.search + location.hash);
	}
})();
</script>
		<?php
	},
	0
);

/* ------------------------------------------------------------------ Switch */

/** The EN / PT switch in the header. Both sides are links to this same page. */
function kavi_lang_switch() {
	$sides = array(
		'en' => array( 'EN', 'en', 'English' ),
		'pt' => array( 'PT', 'pt-PT', 'Português' ),
	);
	printf( '<div class="lang" role="group" aria-label="%s">', esc_attr( kavi_t( 'Language' ) ) );
	foreach ( $sides as $lang => list( $short, $code, $name ) ) {
		printf(
			'<a class="lang__side" href="%s" lang="%s" hreflang="%s" aria-label="%s"%s><span>%s</span></a>',
			esc_url( kavi_lang_url( $lang ) ),
			esc_attr( $code ),
			esc_attr( $code ),
			esc_attr( "$short, $name" ),
			kavi_lang() === $lang ? ' aria-current="true"' : '',
			esc_html( $short )
		);
	}
	echo '</div>';
}
