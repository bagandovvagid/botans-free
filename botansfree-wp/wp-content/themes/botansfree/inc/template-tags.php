<?php
/**
 * Reusable bits of markup.
 */

defined( 'ABSPATH' ) || exit;

/** Brand logo: the gradient mark + wordmark. */
function bf_logo( string $class = '' ): void {
	$mark = has_custom_logo()
		? wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'thumbnail', false, array( 'class' => 'logo__mark', 'alt' => '' ) )
		: sprintf( '<img class="logo__mark" src="%s" width="40" height="40" alt="">', esc_url( bf_img( 'logo-mark-96.png' ) ) );

	$brand = bf_brand();
	// "BotansFree" → "Botans" + gradient "Free".
	$word = preg_match( '/^(.+?)(Free)$/u', $brand, $m )
		? esc_html( $m[1] ) . '<span class="logo__accent">' . esc_html( $m[2] ) . '</span>'
		: esc_html( $brand );

	printf(
		'<a class="logo %s" href="%s" aria-label="%s — на главную">%s<span class="logo__word">%s</span></a>',
		esc_attr( $class ),
		esc_url( home_url( '/' ) ),
		esc_attr( $brand ),
		$mark, // phpcs:ignore WordPress.Security.EscapeOutput
		$word // phpcs:ignore WordPress.Security.EscapeOutput
	);
}

/** Breadcrumbs: Главная / … / current. */
function bf_breadcrumbs( array $trail ): void {
	echo '<nav class="crumbs" aria-label="Хлебные крошки"><ol>';
	printf( '<li><a href="%s">Главная</a></li>', esc_url( home_url( '/' ) ) );
	$last = count( $trail ) - 1;
	foreach ( $trail as $i => $item ) {
		[ $label, $url ] = array_pad( (array) $item, 2, '' );
		if ( $i === $last || ! $url ) {
			printf( '<li aria-current="page">%s</li>', esc_html( $label ) );
		} else {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) );
		}
	}
	echo '</ol></nav>';
}

/** Hero block for inner pages. */
function bf_page_hero( string $title, string $text = '', array $trail = array(), string $eyebrow = '' ): void {
	?>
	<header class="page-hero">
		<div class="page-hero__glow" aria-hidden="true"></div>
		<div class="container">
			<?php if ( $trail ) { bf_breadcrumbs( $trail ); } ?>
			<?php if ( $eyebrow ) : ?>
				<p class="eyebrow reveal"><?php echo esc_html( $eyebrow ); ?></p>
			<?php endif; ?>
			<h1 class="page-hero__title reveal"><?php echo bf_accent( $title ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( $text ) : ?>
				<p class="page-hero__text reveal"><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

/** Primary/secondary button markup. */
function bf_button( string $label, string $url, string $variant = 'primary', string $icon = 'arrow-right', array $attrs = array() ): string {
	$class = 'btn btn--' . $variant . ( isset( $attrs['class'] ) ? ' ' . $attrs['class'] : '' );
	unset( $attrs['class'] );
	$extra = '';
	foreach ( $attrs as $k => $v ) {
		$extra .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( $v ) );
	}
	return sprintf(
		'<a class="%s" href="%s"%s><span>%s</span>%s</a>',
		esc_attr( $class ),
		esc_url( $url ),
		$extra,
		esc_html( $label ),
		$icon ? bf_icon( $icon, 'btn__icon' ) : ''
	);
}
