<?php
/**
 * Fallback list (blog, archives).
 */

defined( 'ABSPATH' ) || exit;

get_header();

$title = is_home() ? ( get_option( 'page_for_posts' ) ? get_the_title( (int) get_option( 'page_for_posts' ) ) : 'Блог' ) : wp_strip_all_tags( get_the_archive_title() );
bf_page_hero( $title, is_archive() ? wp_strip_all_tags( get_the_archive_description() ) : '', array( $title ) );
?>
<section class="section section--flush">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="grid-cards">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article class="card post-card reveal" data-spotlight>
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="post-card__media"><?php the_post_thumbnail( 'bf-card', array( 'loading' => 'lazy' ) ); ?></div>
						<?php endif; ?>
						<p class="eyebrow"><?php echo esc_html( get_the_date() ); ?></p>
						<h2 class="bot-card__title"><a class="stretched" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p class="bot-card__text"><?php echo esc_html( get_the_excerpt() ); ?></p>
					</article>
				<?php endwhile; ?>
			</div>
			<div class="pagination"><?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?></div>
		<?php else : ?>
			<p class="empty">Здесь пока ничего нет.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
