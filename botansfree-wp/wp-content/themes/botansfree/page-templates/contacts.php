<?php
/**
 * Template Name: Контакты
 */

defined( 'ABSPATH' ) || exit;

get_header();

$cards = array(
	array( 'send', 'Эксперт — персональные вопросы', '@' . ltrim( (string) bf_get( 'telegram_username', 'botans_free' ), '@' ), bf_tg_url() ),
	array( 'bot', 'Бот — частые вопросы и цены', '@' . ltrim( (string) bf_get( 'support_bot', 'botansfree_bot' ), '@' ), bf_tg_url( 'support_bot', 'botansfree_bot' ) ),
);
if ( bf_get( 'channel', 'botansfree' ) ) {
	$cards[] = array( 'megaphone', 'Канал с новостями', '@' . ltrim( (string) bf_get( 'channel', 'botansfree' ), '@' ), bf_tg_url( 'channel', 'botansfree' ) );
}
if ( bf_get( 'email' ) ) {
	$cards[] = array( 'mail', 'E-mail', antispambot( (string) bf_get( 'email' ) ), 'mailto:' . antispambot( (string) bf_get( 'email' ) ) );
}
if ( bf_get( 'phone' ) ) {
	$cards[] = array( 'phone', 'Телефон', (string) bf_get( 'phone' ), 'tel:' . preg_replace( '/[^\d+]/', '', (string) bf_get( 'phone' ) ) );
}

while ( have_posts() ) :
	the_post();
	bf_page_hero( get_the_title() ?: 'Контакты', has_excerpt() ? get_the_excerpt() : 'Поможем с вашим проектом. ' . bf_get( 'response_time', 'Обычно отвечаем меньше чем за сутки' ) . '.', array( get_the_title() ), 'Контакты' );
	?>
	<section class="section section--flush">
		<div class="container lead__inner">
			<div>
				<div class="contact-cards">
					<?php foreach ( $cards as [ $icon, $label, $value, $url ] ) : ?>
						<a class="card contact-card reveal" href="<?php echo esc_url( $url ); ?>" <?php echo str_starts_with( $url, 'http' ) ? 'target="_blank" rel="noopener"' : ''; ?> data-spotlight>
							<span class="icon-tile"><?php echo bf_icon( $icon ); // phpcs:ignore ?></span>
							<span><small><?php echo esc_html( $label ); ?></small><strong><?php echo esc_html( $value ); ?></strong></span>
							<?php echo bf_icon( 'arrow-up-right', 'contact-card__go' ); // phpcs:ignore ?>
						</a>
					<?php endforeach; ?>
				</div>
				<?php if ( trim( get_the_content() ) ) : ?>
					<div class="prose reveal"><?php the_content(); ?></div>
				<?php endif; ?>
			</div>
			<div class="reveal" id="lead">
				<?php get_template_part( 'template-parts/lead-form', null, array( 'id' => 'contact-form', 'title' => 'Отправить сообщение' ) ); ?>
			</div>
		</div>
	</section>
	<?php
endwhile;
get_footer();
