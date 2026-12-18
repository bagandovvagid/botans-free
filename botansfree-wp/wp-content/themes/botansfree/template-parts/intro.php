<?php
/**
 * Brand intro: the ribbon folds into the «B», the wordmark appears, and the
 * mark flies into its place in the header. Shown once per browser session,
 * never with prefers-reduced-motion. Driven by assets/js/intro.js (GSAP).
 */

defined( 'ABSPATH' ) || exit;

// The visible faces of the folded ribbon in the logo's 512×512 space, in folding
// order: [ outline of the face, line along which it unrolls, its length ].
// Each face is uncovered by a straight wipe inside its own outline, so at every
// moment the visitor sees whole pieces of ribbon with clean edges.
$faces = array(
	array( 'M70 160 Q82 106 142 107 L172 115 L172 256 L70 310Z', 'M120 318 L120 100', 200 ),
	array( 'M70 162 L70 70 Q84 0 150 0 L212 0 L390 106 Q412 128 396 150 L318 190 L168 113 Q96 96 70 162Z', 'M56 70 L420 160', 360 ),
	array( 'M388 104 Q452 138 450 196 Q446 238 408 262 L168 383 Q64 414 58 468 L44 430 L44 356 Q50 306 112 282 L318 183 Q412 146 384 102Z', 'M462 110 L36 450', 480 ),
	array( 'M168 381 L168 430 Q170 452 202 454 L122 494 Q62 494 56 455 Q66 412 168 381Z', 'M200 380 L70 480', 100 ),
	array( 'M44 420 L57 452 Q64 492 122 493 L202 453 L300 411 L368 380 Q440 408 432 446 Q400 488 330 502 L250 512 L100 512 Q44 500 44 420Z', 'M40 470 L446 430', 400 ),
	array( 'M270 330 L386 271 Q470 310 466 382 Q462 424 431 450 Q440 410 368 381Z', 'M470 470 L320 270', 200 ),
);
$brand = bf_brand();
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
		<div class="intro__mark" data-intro-mark>
			<svg class="intro__svg" viewBox="0 0 512 512" focusable="false">
				<defs>
					<?php foreach ( $faces as $i => $face ) : ?>
						<clipPath id="bfi-face-<?php echo (int) $i; ?>"><path d="<?php echo esc_attr( $face[0] ); ?>"/></clipPath>
					<?php endforeach; ?>
					<mask id="bfi-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="512" height="512">
						<?php foreach ( $faces as $i => $face ) : ?>
							<g clip-path="url(#bfi-face-<?php echo (int) $i; ?>)"><path data-intro-face="<?php echo (int) $face[2]; ?>" d="<?php echo esc_attr( $face[1] ); ?>" pathLength="1" fill="none" stroke="#fff" stroke-width="900" stroke-dasharray="1 2" stroke-dashoffset="1"/></g>
						<?php endforeach; ?>
						<rect data-intro-fill width="512" height="512" fill="#fff" opacity="0"/>
					</mask>
				</defs>
				<image href="<?php echo esc_url( bf_img( 'logo-mark-512.png' ) ); ?>" width="512" height="512" mask="url(#bfi-mask)"/>
			</svg>
		</div>
		<p class="intro__word" data-intro-word>
			<span class="intro__line"><?php echo $split( $brand ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		</p>
		<p class="intro__tagline" data-intro-tagline><?php echo bf_accent( (string) bf_get( 'intro_tagline', 'Telegram-боты под ключ' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	</div>
	<button class="intro__skip" type="button" data-intro-skip>Пропустить заставку</button>
</div>
