<?php
/**
 * Template Name: Калькулятор стоимости
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	bf_page_hero(
		get_the_title() ?: 'Калькулятор *стоимости*',
		has_excerpt() ? get_the_excerpt() : 'Соберите бота из нужных функций и сразу увидите цену и срок. Расчётом можно поделиться или отправить его нам в один клик.',
		array( get_the_title() ),
		'Калькулятор'
	);
	?>
	<div class="section section--flush">
		<div class="container">
			<?php get_template_part( 'template-parts/calculator' ); ?>
			<?php if ( trim( get_the_content() ) ) : ?>
				<div class="prose container--narrow reveal"><?php the_content(); ?></div>
			<?php endif; ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
