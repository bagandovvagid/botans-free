<?php
/**
 * Blog post (for future news / cases).
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$blog = (int) get_option( 'page_for_posts' );
	bf_page_hero( get_the_title(), '', array( array( $blog ? get_the_title( $blog ) : 'Блог', $blog ? get_permalink( $blog ) : home_url( '/' ) ), get_the_title() ), get_the_date() );
	?>
	<article class="section section--flush">
		<div class="container container--narrow">
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="post-cover reveal"><?php the_post_thumbnail( 'bf-wide' ); ?></figure>
			<?php endif; ?>
			<div class="prose reveal"><?php the_content(); ?></div>
			<nav class="post-nav">
				<?php previous_post_link( '<span>%link</span>', '← %title' ); ?>
				<?php next_post_link( '<span>%link</span>', '%title →' ); ?>
			</nav>
		</div>
	</article>
	<?php
endwhile;
get_footer();
