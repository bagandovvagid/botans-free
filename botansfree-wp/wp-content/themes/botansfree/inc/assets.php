<?php
/**
 * Styles, scripts, fonts and the no-flash theme switcher.
 */

defined( 'ABSPATH' ) || exit;

function bf_asset_version( string $relative ): string {
	$file = BF_THEME_DIR . '/' . $relative;
	return ( defined( 'WP_DEBUG' ) && WP_DEBUG && file_exists( $file ) ) ? (string) filemtime( $file ) : BF_THEME_VERSION;
}

/**
 * Sets data-theme before first paint so there is no light/dark flash.
 * Stored choice: localStorage "bf-theme" = light | dark; none = follow the system.
 */
add_action(
	'wp_head',
	static function () {
		?>
<script>(function(){var d=document.documentElement,s=null;try{s=localStorage.getItem("bf-theme")}catch(e){}var m=window.matchMedia("(prefers-color-scheme: light)");d.dataset.theme=s==="light"||s==="dark"?s:(m.matches?"light":"dark");d.dataset.themePref=s||"system";d.classList.add("js")})();</script>
		<?php
		if ( bf_intro_enabled() ) :
			?>
<script>(function(){var d=document.documentElement;try{var force=/[?&]bf_intro=1/.test(location.search);if(window.matchMedia("(prefers-reduced-motion: reduce)").matches||(!force&&sessionStorage.getItem("bf-intro-seen")))return;sessionStorage.setItem("bf-intro-seen","1");d.classList.add("bf-intro","bf-intro-logo");var l=document.createElement("link");l.rel="preload";l.as="script";l.href=<?php echo wp_json_encode( BF_GSAP_SRC ); ?>;document.head.appendChild(l);setTimeout(function(){if(!document.querySelector(".intro.is-running"))d.classList.remove("bf-intro","bf-intro-logo")},9500)}catch(e){}})();</script>
			<?php
		endif;
	},
	0
);

/** GSAP for the intro (loaded only when the intro actually plays). */
const BF_GSAP_SRC = 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js';

function bf_intro_enabled(): bool {
	return (bool) bf_get( 'intro_enabled', 1 ) && ! is_admin() && ! is_customize_preview();
}

add_action(
	'wp_body_open',
	static function () {
		if ( bf_intro_enabled() ) {
			get_template_part( 'template-parts/intro' );
		}
	},
	2
);

add_action(
	'wp_head',
	static function () {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
		echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	},
	1
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'botansfree-fonts',
			'https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600&family=Manrope:wght@600;700&family=Source+Serif+4:ital,opsz,wght@1,8..60,400&display=swap&subset=cyrillic',
			array(),
			null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		);
		wp_enqueue_style( 'botansfree', BF_THEME_URI . '/assets/css/main.css', array(), bf_asset_version( 'assets/css/main.css' ) );

		wp_enqueue_script(
			'botansfree',
			BF_THEME_URI . '/assets/js/main.js',
			array(),
			bf_asset_version( 'assets/js/main.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		if ( is_page_template( 'page-templates/account.php' ) && is_user_logged_in() ) {
			wp_enqueue_script( 'botansfree-account', BF_THEME_URI . '/assets/js/account.js', array( 'botansfree' ), bf_asset_version( 'assets/js/account.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		if ( is_page_template( 'page-templates/calculator.php' ) ) {
			wp_enqueue_script( 'botansfree-calculator', BF_THEME_URI . '/assets/js/calculator.js', array( 'botansfree' ), bf_asset_version( 'assets/js/calculator.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		if ( is_front_page() ) {
			wp_enqueue_script( 'botansfree-hero', BF_THEME_URI . '/assets/js/hero3d.js', array(), bf_asset_version( 'assets/js/hero3d.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		if ( bf_intro_enabled() ) {
			wp_enqueue_script( 'botansfree-intro', BF_THEME_URI . '/assets/js/intro.js', array(), bf_asset_version( 'assets/js/intro.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		wp_localize_script(
			'botansfree',
			'BF',
			array(
				'gsap'  => BF_GSAP_SRC,
				// Logged-in pages are never cached, so a REST nonce is safe to print there.
				'nonce' => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'api'   => esc_url_raw( rest_url( 'botansfree/v1/' ) ),
				'i18n'  => array(
					'sending' => 'Отправляем…',
					'error'   => 'Не получилось отправить. Проверьте соединение или напишите нам в Telegram.',
					'paying'  => 'Переходим к оплате…',
				),
			)
		);
	}
);

/** Fonts stylesheet should not block rendering. */
add_filter(
	'style_loader_tag',
	static function ( string $tag, string $handle ) {
		if ( 'botansfree-fonts' === $handle ) {
			return str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $tag ) . '<noscript>' . $tag . '</noscript>';
		}
		return $tag;
	},
	10,
	2
);
