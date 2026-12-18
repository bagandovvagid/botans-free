<?php
/**
 * One bot from the catalog.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bot     = bf_bot();
	$can_pay = bf_can_pay( $bot['id'] );
	$offer   = (string) bf_get( 'offer_page' );
	?>
	<article class="bot-page">
		<header class="page-hero page-hero--bot">
			<div class="page-hero__glow" aria-hidden="true"></div>
			<div class="container bot-page__layout">
				<div class="bot-page__main">
					<?php bf_breadcrumbs( array( array( 'Каталог', get_post_type_archive_link( 'bf_bot' ) ), $bot['title'] ) ); ?>
					<div class="bot-page__title-row reveal">
						<span class="icon-tile icon-tile--xl"><?php echo bf_icon( $bot['icon'] ); // phpcs:ignore ?></span>
						<div>
							<?php if ( $bot['categories'] ) : ?>
								<p class="eyebrow"><?php echo esc_html( implode( ' · ', wp_list_pluck( $bot['categories'], 'name' ) ) ); ?></p>
							<?php endif; ?>
							<h1 class="page-hero__title"><?php echo esc_html( $bot['title'] ); ?></h1>
						</div>
					</div>
					<?php if ( $bot['excerpt'] ) : ?>
						<p class="page-hero__text reveal"><?php echo esc_html( $bot['excerpt'] ); ?></p>
					<?php endif; ?>

					<?php if ( $bot['features'] ) : ?>
						<h2 class="bot-page__subtitle reveal">Что умеет бот</h2>
						<ul class="checklist reveal">
							<?php foreach ( $bot['features'] as $feature ) : ?>
								<li><?php echo bf_icon( 'check' ); // phpcs:ignore ?><span><?php echo esc_html( $feature ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( trim( get_the_content() ) ) : ?>
						<div class="prose reveal"><?php the_content(); ?></div>
					<?php endif; ?>
				</div>

				<aside class="bot-page__aside">
					<div class="card order-card reveal" data-spotlight>
						<p class="order-card__label">Стоимость</p>
						<p class="order-card__price"><?php echo esc_html( bf_price( $bot['price'] ) ); ?></p>
						<dl class="order-card__facts">
							<?php if ( $bot['timeline'] ) : ?>
								<div><dt><?php echo bf_icon( 'clock' ); // phpcs:ignore ?>Срок</dt><dd><?php echo esc_html( $bot['timeline'] ); ?></dd></div>
							<?php endif; ?>
							<div><dt><?php echo bf_icon( 'code' ); // phpcs:ignore ?>Код</dt><dd>передаём вам</dd></div>
							<div><dt><?php echo bf_icon( 'headset' ); // phpcs:ignore ?>Поддержка</dt><dd>после запуска</dd></div>
						</dl>
						<div class="order-card__actions">
							<?php echo bf_button( 'Заказать бота', '#order', 'primary', 'arrow-right', array( 'data-magnetic' => '' ) ); // phpcs:ignore ?>
							<?php $calc = get_page_by_path( 'calculator' ); ?>
							<?php if ( $calc ) { echo bf_button( 'Рассчитать стоимость', add_query_arg( 'bot', get_post_field( 'post_name', $bot['id'] ), get_permalink( $calc ) ), 'ghost', 'chart' ); } // phpcs:ignore ?>
							<?php if ( $bot['demo_url'] ) : ?>
								<?php echo bf_button( 'Посмотреть демо', $bot['demo_url'], 'ghost', 'external', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore ?>
							<?php endif; ?>
						</div>

						<?php if ( $can_pay ) : ?>
							<details class="pay" data-pay>
								<summary class="pay__toggle"><?php echo bf_icon( 'credit-card' ); // phpcs:ignore ?> Внести предоплату онлайн — <?php echo esc_html( bf_price( $bot['prepayment'], false ) ); ?></summary>
								<form class="pay__form" data-pay-form novalidate>
									<input type="hidden" name="bot_id" value="<?php echo (int) $bot['id']; ?>">
									<div class="field">
										<label class="field__label" for="pay-email">E-mail для чека</label>
										<input class="field__input" id="pay-email" type="email" name="email" autocomplete="email" required>
										<p class="field__error" data-error-for="email"></p>
									</div>
									<div class="field">
										<label class="field__label" for="pay-contact">Telegram или телефон</label>
										<input class="field__input" id="pay-contact" type="text" name="contact" autocomplete="tel">
									</div>
									<label class="check">
										<input type="checkbox" name="consent" value="1" required>
										<span class="check__box" aria-hidden="true"><?php echo bf_icon( 'check' ); // phpcs:ignore ?></span>
										<span class="check__text">Принимаю <?php echo $offer ? '<a href="' . esc_url( $offer ) . '" target="_blank">условия оферты</a> и ' : ''; ?>согласен на обработку данных</span>
									</label>
									<p class="field__error" data-error-for="consent"></p>
									<button class="btn btn--primary btn--block" type="submit"><span>Перейти к оплате</span><?php echo bf_icon( 'lock', 'btn__icon' ); // phpcs:ignore ?><?php echo bf_icon( 'loader', 'btn__spinner' ); // phpcs:ignore ?></button>
									<p class="form-card__status" data-form-status role="alert"></p>
								</form>
							</details>
						<?php endif; ?>
					</div>
				</aside>
			</div>
		</header>

		<?php
		$cat_ids = wp_list_pluck( (array) get_the_terms( $bot['id'], 'bf_bot_cat' ), 'term_id' );
		$related = get_posts(
			array(
				'post_type'      => 'bf_bot',
				'posts_per_page' => 3,
				'post__not_in'   => array( $bot['id'] ),
				'tax_query'      => $cat_ids ? array( array( 'taxonomy' => 'bf_bot_cat', 'terms' => array_filter( $cat_ids ) ) ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'rand',
			)
		);
		if ( count( $related ) < 3 ) {
			$related = array_merge(
				$related,
				get_posts(
					array(
						'post_type'      => 'bf_bot',
						'posts_per_page' => 3 - count( $related ),
						'post__not_in'   => array_merge( array( $bot['id'] ), wp_list_pluck( $related, 'ID' ) ),
						'orderby'        => 'menu_order',
						'order'          => 'ASC',
					)
				)
			);
		}
		?>

		<section class="section lead" id="order" aria-labelledby="order-title">
			<div class="container lead__inner">
				<div class="lead__copy">
					<p class="eyebrow reveal">Заказ</p>
					<h2 class="section__title reveal" id="order-title">Заказать «<?php echo esc_html( $bot['title'] ); ?>»</h2>
					<p class="section__lead reveal"><?php echo bf_forms_enabled() ? 'Оставьте контакт' : 'Напишите в Telegram'; ?> — уточним детали, зафиксируем смету и срок. Консультация бесплатная.</p>
					<ul class="checklist checklist--compact reveal">
						<li><?php echo bf_icon( 'check' ); // phpcs:ignore ?><span>Ответим в течение суток</span></li>
						<li><?php echo bf_icon( 'check' ); // phpcs:ignore ?><span>Доработаем под ваши процессы</span></li>
						<li><?php echo bf_icon( 'check' ); // phpcs:ignore ?><span>Цена фиксируется до старта</span></li>
					</ul>
				</div>
				<div class="reveal">
					<?php get_template_part( 'template-parts/lead-form', null, array( 'bot_id' => $bot['id'], 'id' => 'order-form' ) ); ?>
				</div>
			</div>
		</section>

		<?php if ( $related ) : ?>
			<section class="section section--tinted" aria-labelledby="related-title">
				<div class="container">
					<div class="section__head section__head--split">
						<h2 class="section__title reveal" id="related-title">Похожие боты</h2>
						<?php echo bf_button( 'Весь каталог', get_post_type_archive_link( 'bf_bot' ), 'ghost', 'arrow-right', array( 'class' => 'reveal' ) ); // phpcs:ignore ?>
					</div>
					<div class="grid-cards">
						<?php
						foreach ( $related as $post_item ) {
							get_template_part( 'template-parts/bot-card', null, array( 'bot' => bf_bot( $post_item ) ) );
						}
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
