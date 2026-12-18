<?php
/**
 * Theme supports, menus, image sizes and small integrations with the plugin.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'botansfree', BF_THEME_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 96,
				'width'       => 96,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
		add_editor_style( 'assets/css/editor.css' );

		register_nav_menus(
			array(
				'primary' => __( 'Главное меню', 'botansfree' ),
				'footer'  => __( 'Меню в подвале', 'botansfree' ),
			)
		);

		add_image_size( 'bf-card', 720, 450, true );
		add_image_size( 'bf-wide', 1440, 720, true );
	}
);

$GLOBALS['content_width'] = 760;

/** Logo for Schema.org and the default social image. */
add_filter( 'botansfree/logo_url', static fn() => bf_img( 'logo-mark-512.png' ) );
add_filter( 'botansfree/default_og_image', static fn() => bf_img( 'og-image.jpg' ) );

/** Favicons when no Site Icon is set in the Customizer. */
add_action(
	'wp_head',
	static function () {
		if ( has_site_icon() ) {
			return;
		}
		printf( '<link rel="icon" type="image/png" sizes="32x32" href="%s">' . "\n", esc_url( bf_img( 'favicon-32.png' ) ) );
		printf( '<link rel="icon" type="image/png" sizes="192x192" href="%s">' . "\n", esc_url( bf_img( 'logo-mark-192.png' ) ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( bf_img( 'apple-touch-icon.png' ) ) );
	},
	3
);

/** Theme colour for mobile browser chrome, per scheme. */
add_action(
	'wp_head',
	static function () {
		echo '<meta name="theme-color" content="#151514" media="(prefers-color-scheme: dark)">' . "\n";
		echo '<meta name="theme-color" content="#f7f7f5" media="(prefers-color-scheme: light)">' . "\n";
	},
	1
);

add_filter( 'excerpt_length', static fn() => 24 );
add_filter( 'excerpt_more', static fn() => '…' );

add_filter(
	'body_class',
	static function ( array $classes ) {
		if ( is_front_page() ) {
			$classes[] = 'is-home';
		}
		return $classes;
	}
);

/** Menu links get the same classes as our fallback. */
add_filter(
	'nav_menu_link_attributes',
	static function ( $atts, $item ) {
		$atts['class'] = trim( ( $atts['class'] ?? '' ) . ' nav__link' );
		// Links to a section of a page (/#process) are never "the current page".
		if ( str_contains( (string) ( $atts['href'] ?? '' ), '#' ) ) {
			unset( $atts['aria-current'] );
			return $atts;
		}
		if ( in_array( 'current-menu-item', (array) $item->classes, true ) || in_array( 'current-menu-ancestor', (array) $item->classes, true ) ) {
			$atts['aria-current'] = 'page';
		}
		return $atts;
	},
	10,
	2
);

/**
 * Menu used until one is assigned in «Внешний вид → Меню».
 */
function bf_default_menu_items(): array {
	$items   = array();
	$catalog = post_type_exists( 'bf_bot' ) ? get_post_type_archive_link( 'bf_bot' ) : '';
	if ( $catalog ) {
		$items[] = array( 'Каталог', $catalog, is_post_type_archive( 'bf_bot' ) || is_singular( 'bf_bot' ) || is_tax( 'bf_bot_cat' ) );
	}
	$calc = get_page_by_path( 'calculator' );
	if ( $calc ) {
		$items[] = array( 'Калькулятор', get_permalink( $calc ), is_page( $calc->ID ) );
	}
	$items[] = array( 'Как работаем', home_url( '/#process' ), false );
	if ( post_type_exists( 'bf_faq' ) ) {
		$items[] = array( 'FAQ', get_post_type_archive_link( 'bf_faq' ), is_post_type_archive( 'bf_faq' ) );
	}
	$contacts = get_page_by_path( 'contacts' );
	if ( $contacts ) {
		$items[] = array( 'Контакты', get_permalink( $contacts ), is_page( $contacts->ID ) );
	}
	return $items;
}

function bf_menu( string $location, string $class ): void {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( bf_default_menu_items() as [ $label, $url, $current ] ) {
		printf(
			'<li><a class="nav__link" href="%s"%s>%s</a></li>',
			esc_url( $url ),
			$current ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	echo '</ul>';
}
