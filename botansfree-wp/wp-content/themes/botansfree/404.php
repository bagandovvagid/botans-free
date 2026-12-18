<?php
/**
 * Not found.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="not-found">
	<div class="page-hero__glow" aria-hidden="true"></div>
	<div class="container not-found__inner">
		<img class="not-found__mark" src="<?php echo esc_url( bf_img( 'logo-mark-192.png' ) ); ?>" width="120" height="120" alt="">
		<p class="not-found__code text-gradient">404</p>
		<h1 class="page-hero__title">Такой страницы нет</h1>
		<p class="page-hero__text">Возможно, её переместили. Зато бот, который вам нужен, наверняка есть в каталоге.</p>
		<div class="hero__actions">
			<?php echo bf_button( 'На главную', home_url( '/' ), 'primary' ); // phpcs:ignore ?>
			<?php if ( post_type_exists( 'bf_bot' ) ) { echo bf_button( 'Каталог ботов', get_post_type_archive_link( 'bf_bot' ), 'ghost', 'layers' ); } // phpcs:ignore ?>
		</div>
	</div>
</section>
<?php
get_footer();
