<?php
/**
 * Catalog card. Args: bot (array from bf_bot()), class (string).
 */

defined( 'ABSPATH' ) || exit;

$bot   = $args['bot'] ?? bf_bot();
$class = $args['class'] ?? '';
$cats  = implode( ' ', array_map( static fn( $c ) => $c['slug'], $bot['categories'] ) );
?>
<article class="card bot-card reveal <?php echo esc_attr( $class ); ?>" data-spotlight data-cats="<?php echo esc_attr( $cats ); ?>">
	<div class="bot-card__top">
		<span class="icon-tile"><?php echo bf_icon( $bot['icon'] ); // phpcs:ignore ?></span>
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
</article>
