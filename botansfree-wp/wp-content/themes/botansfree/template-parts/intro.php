<?php
/**
 * Brand intro: the ribbon folds into the «B», the wordmark appears, and the
 * mark flies into its place in the header. Shown once per browser session,
 * never with prefers-reduced-motion. Driven by assets/js/intro.js (GSAP).
 */

defined( 'ABSPATH' ) || exit;

// The ribbon's centre line in the logo's 512×512 space, in folding order:
// up the stem → over the top → right fold → diagonal → left curl → bottom → lower fold.
$ribbon = 'M126 472 L126 80 C126 34 162 22 204 42 L368 146 C430 176 440 236 398 254 L112 376 C56 398 56 468 128 468 L388 462 C444 458 456 396 414 368 L286 316';
$brand  = bf_brand();
$parts  = preg_match( '/^(.+?)(Free)$/u', $brand, $m ) ? array( $m[1], $m[2] ) : array( $brand, '' );
$split  = static function ( string $text ): string {
	$out = '';
	foreach ( mb_str_split( $text ) as $char ) {
		$out .= '<span class="intro__char">' . esc_html( $char ) . '</span>';
	}
	return $out;
};
?>
<div class="intro" data-intro>
	<div class="intro__bg"></div>
	<div class="intro__stage" aria-hidden="true">
		<div class="intro__glow" data-intro-glow></div>
		<div class="intro__mark" data-intro-mark>
			<svg class="intro__svg" viewBox="0 0 512 512" focusable="false">
				<defs>
					<filter id="bfi-soft" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="5"/></filter>
					<filter id="bfi-glow" x="-100%" y="-100%" width="300%" height="300%">
						<feGaussianBlur stdDeviation="6" result="b"/>
						<feMerge><feMergeNode in="b"/><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
					</filter>
					<linearGradient id="bfi-streak" x1="0" y1="0" x2="1" y2="1">
						<stop offset="0" stop-color="#ffffff"/>
						<stop offset="1" stop-color="#7ae9ff"/>
					</linearGradient>
					<mask id="bfi-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="512" height="512">
						<path data-intro-trace d="<?php echo esc_attr( $ribbon ); ?>" pathLength="1" fill="none" stroke="#fff" stroke-width="118" stroke-linecap="round" stroke-linejoin="round" filter="url(#bfi-soft)" stroke-dasharray="1 1" stroke-dashoffset="1"/>
						<rect data-intro-fill width="512" height="512" fill="#fff" opacity="0"/>
					</mask>
				</defs>
				<image href="<?php echo esc_url( bf_img( 'logo-mark-512.png' ) ); ?>" width="512" height="512" mask="url(#bfi-mask)"/>
				<path data-intro-streak d="<?php echo esc_attr( $ribbon ); ?>" pathLength="1" fill="none" stroke="url(#bfi-streak)" stroke-width="9" stroke-linecap="round" filter="url(#bfi-glow)" stroke-dasharray="0.07 2" stroke-dashoffset="0.07"/>
				<circle data-intro-comet r="8" cx="126" cy="472" fill="#fff" filter="url(#bfi-glow)" opacity="0"/>
			</svg>
			<div class="intro__sheen" data-intro-sheen style="--logo: url('<?php echo esc_url( bf_img( 'logo-mark-512.png' ) ); ?>')"></div>
		</div>
		<p class="intro__word" data-intro-word>
			<span class="intro__line"><?php echo $split( $parts[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="intro__accent"><?php echo $split( $parts[1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></span>
		</p>
		<p class="intro__tagline" data-intro-tagline><?php echo bf_accent( (string) bf_get( 'intro_tagline', 'Telegram-боты *под ключ*' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	</div>
	<button class="intro__skip" type="button" data-intro-skip>Пропустить заставку</button>
</div>
