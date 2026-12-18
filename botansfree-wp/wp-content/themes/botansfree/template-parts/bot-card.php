<?php
/**
 * Catalog card. Args: bot (array from bf_bot()), class (string).
 */

defined( 'ABSPATH' ) || exit;

$bot   = $args['bot'] ?? bf_bot();
$class = $args['class'] ?? '';
$is_ai = 'ai-bot' === get_post_field( 'post_name', $bot['id'] );
$cats  = implode( ' ', array_map( static fn( $c ) => $c['slug'], $bot['categories'] ) );
?>
<article class="card bot-card <?php echo esc_attr( $class . ( $is_ai ? ' bot-card--ai' : '' ) ); ?>" data-tilt-card data-cats="<?php echo esc_attr( $cats ); ?>">
	<div class="bot-card__top">
		<?php echo bf_icon( $bot['icon'] ); // phpcs:ignore ?>
		<?php if ( $is_ai ) : ?>
			<?php get_template_part( 'template-parts/ai-models' ); ?>
		<?php elseif ( $bot['badge'] ) : ?>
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
