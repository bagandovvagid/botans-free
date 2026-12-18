<?php
/**
 * Home: reviews. Hidden until real reviews are published in the admin.
 */

defined( 'ABSPATH' ) || exit;

if ( ! post_type_exists( 'bf_review' ) || ! bf_get( 'show_reviews', 1 ) ) {
	return;
}
$reviews = get_posts( array( 'post_type' => 'bf_review', 'posts_per_page' => 9, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ) ) );
if ( ! $reviews ) {
	return;
}
?>
<section class="section section--tinted" id="reviews" aria-labelledby="reviews-title">
	<div class="container">
		<div class="section__head">
			<p class="eyebrow reveal">Отзывы</p>
			<h2 class="section__title reveal" id="reviews-title">Что говорят <em class="serif">клиенты</em></h2>
		</div>
		<div class="reviews" data-drag-scroll tabindex="0" aria-label="Отзывы, прокручиваются по горизонтали">
			<?php foreach ( $reviews as $review ) :
				$rating = max( 0, min( 5, (int) get_post_meta( $review->ID, '_bf_rating', true ) ) );
				$role   = (string) get_post_meta( $review->ID, '_bf_role', true );
				$link   = (string) get_post_meta( $review->ID, '_bf_link', true );
				?>
				<figure class="card review reveal">
					<?php if ( $rating ) : ?>
						<div class="review__stars" role="img" aria-label="Оценка <?php echo (int) $rating; ?> из 5">
							<?php for ( $s = 0; $s < 5; $s++ ) { echo bf_icon( 'star', $s < $rating ? 'is-on' : '' ); } // phpcs:ignore ?>
						</div>
					<?php endif; ?>
					<blockquote class="review__text"><?php echo wp_kses_post( wpautop( $review->post_content ) ); ?></blockquote>
					<figcaption class="review__author">
						<?php if ( has_post_thumbnail( $review ) ) { echo get_the_post_thumbnail( $review, 'thumbnail', array( 'class' => 'review__avatar', 'alt' => '' ) ); } ?>
						<span><strong><?php echo esc_html( get_the_title( $review ) ); ?></strong>
						<?php if ( $role ) : ?><small><?php echo esc_html( $role ); ?></small><?php endif; ?></span>
						<?php if ( $link ) : ?><a class="review__source" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener nofollow">Источник</a><?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
