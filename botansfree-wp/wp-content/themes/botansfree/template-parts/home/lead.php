<?php
/**
 * Home: final call to action with the lead form.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="section lead" id="lead" aria-labelledby="lead-title">
	<div class="container lead__inner">
		<div class="lead__copy">
			<h2 class="section__title" id="lead-title"><?php echo bf_accent( (string) bf_get( 'cta_title', 'Обсудим вашего бота?' ) ); // phpcs:ignore ?></h2>
			<p class="section__lead"><?php echo esc_html( bf_get( 'cta_text', 'Бесплатная консультация. Расскажите о задаче — ответим в течение суток и предложим решение.' ) ); ?></p>
			<?php if ( bf_forms_enabled() ) : // Without the form the card next to this text already lists the same contacts. ?>
			<ul class="contact-list">
				<li>
					<span class="icon-tile"><?php echo bf_icon( 'send' ); // phpcs:ignore ?></span>
					<span><small>Telegram</small><a href="<?php echo esc_url( bf_tg_url() ); ?>" target="_blank" rel="noopener">@<?php echo esc_html( ltrim( (string) bf_get( 'telegram_username', 'botansfree_person' ), '@' ) ); ?></a></span>
				</li>
				<li>
					<span class="icon-tile"><?php echo bf_icon( 'bot' ); // phpcs:ignore ?></span>
					<span><small>Бот-помощник: цены и ответы</small><a href="<?php echo esc_url( bf_tg_url( 'support_bot', 'botansfree_bot' ) ); ?>" target="_blank" rel="noopener">@<?php echo esc_html( ltrim( (string) bf_get( 'support_bot', 'botansfree_bot' ), '@' ) ); ?></a></span>
				</li>
				<li>
					<span class="icon-tile"><?php echo bf_icon( 'clock' ); // phpcs:ignore ?></span>
					<span><small>Время ответа</small><?php echo esc_html( bf_get( 'response_time', 'Обычно меньше суток' ) ); ?></span>
				</li>
			</ul>
			<?php endif; ?>
		</div>
		<div>
			<?php get_template_part( 'template-parts/lead-form', null, array( 'id' => 'lead-form' ) ); ?>
		</div>
	</div>
</section>
