<?php
/**
 * Catalog card. Args: bot (array from bf_bot()), class (string),
 * shot (bool): show the bot's image next to the text.
 */

defined( 'ABSPATH' ) || exit;

$bot   = $args['bot'] ?? bf_bot();
$class = $args['class'] ?? '';
$shot  = ! empty( $args['shot'] ) && has_post_thumbnail( $bot['id'] )
	? get_the_post_thumbnail( $bot['id'], 'large', array( 'class' => 'bot-card__shot', 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 90vw, 380px' ) )
	: '';
$cats  = implode( ' ', array_map( static fn( $c ) => $c['slug'], $bot['categories'] ) );
?>
<article class="card bot-card <?php echo esc_attr( $class . ( $shot ? ' bot-card--shot' : '' ) ); ?>" data-cats="<?php echo esc_attr( $cats ); ?>">
	<div class="bot-card__top">
		<?php echo bf_icon( $bot['icon'] ); // phpcs:ignore ?>
		<?php if ( $bot['badge'] ) : ?>
			<span class="badge"><?php echo esc_html( $bot['badge'] ); ?></span>
		<?php endif; ?>
	</div>
	<h3 class="bot-card__title"><a class="stretched" href="<?php echo esc_url( $bot['url'] ); ?>"><?php echo esc_html( $bot['title'] ); ?></a></h3>
	<p class="bot-card__text"><?php echo esc_html( $bot['excerpt'] ); ?></p>
	<div class="bot-card__foot">
		<span class="bot-card__price"><?php echo esc_html( bf_price( $bot['price'] ) ); ?></span>
		<span class="bot-card__go" aria-hidden="true"><?php echo bf_icon( 'arrow-up-right' ); // phpcs:ignore ?></span>
	</div>
	<?php echo $shot; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</article>
