<?php
/**
 * Lead form. Args: bot_id (int), title (string), id (string).
 */

defined( 'ABSPATH' ) || exit;

$bot_id  = (int) ( $args['bot_id'] ?? 0 );
$form_id = $args['id'] ?? 'lead-form';
$privacy = bf_privacy_url();

// The form is switched off: the visitor writes to us in Telegram instead.
if ( ! bf_forms_enabled() ) :
	$expert    = ltrim( (string) bf_get( 'telegram_username', 'botansfree_person' ), '@' );
	$assistant = ltrim( (string) bf_get( 'support_bot', 'botansfree_bot' ), '@' );
	$new_tab   = array( 'target' => '_blank', 'rel' => 'noopener' );
	if ( ! empty( $args['with_calc'] ) ) :
		?>
		<div class="form-card--telegram">
			<p>Откроется чат с @<?php echo esc_html( $expert ); ?>, расчёт уже будет в поле сообщения. Останется нажать «Отправить».</p>
			<?php echo bf_button( 'Открыть Telegram', bf_tg_url(), 'primary', 'send', $new_tab + array( 'data-calc-telegram' => '' ) ); // phpcs:ignore ?>
		</div>
		<?php
	else :
		$start = $bot_id ? 'bot_' . get_post_field( 'post_name', $bot_id ) : 'site';
		?>
		<div class="card form-card form-card--telegram" id="<?php echo esc_attr( $form_id ); ?>">
			<?php printf( '<%1$s class="form-card__title">Напишите нам в Telegram</%1$s>', is_page_template( 'page-templates/contacts.php' ) ? 'h2' : 'h3' ); ?>
			<p>Бот @<?php echo esc_html( $assistant ); ?> сразу ответит на частые вопросы и подскажет цены. Нужен живой человек — пишите @<?php echo esc_html( $expert ); ?>.</p>
			<?php echo bf_button( 'Открыть бота', bf_bot_chat_url( $start ), 'primary', 'bot', $new_tab ); // phpcs:ignore ?>
			<?php echo bf_button( 'Написать человеку', bf_tg_url(), 'ghost', 'send', $new_tab ); // phpcs:ignore ?>
		</div>
		<?php
	endif;
	return;
endif;
?>
<form class="card form-card" id="<?php echo esc_attr( $form_id ); ?>" data-lead-form <?php echo ! empty( $args['with_calc'] ) ? 'data-with-calc' : ''; ?> novalidate>
	<?php if ( ! empty( $args['title'] ) ) : ?>
		<h3 class="form-card__title"><?php echo esc_html( $args['title'] ); ?></h3>
	<?php endif; ?>

	<div class="form-grid">
		<div class="field">
			<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-name">Как к вам обращаться</label>
			<input class="field__input" id="<?php echo esc_attr( $form_id ); ?>-name" name="name" type="text" autocomplete="name" required maxlength="100" placeholder="Иван">
			<p class="field__error" data-error-for="name"></p>
		</div>
		<div class="field">
			<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-contact">Telegram, телефон или e-mail</label>
			<input class="field__input" id="<?php echo esc_attr( $form_id ); ?>-contact" name="contact" type="text" autocomplete="tel" required maxlength="150" placeholder="@username" aria-describedby="<?php echo esc_attr( $form_id ); ?>-contact-help">
			<p class="field__help" id="<?php echo esc_attr( $form_id ); ?>-contact-help">Ответим туда, где вам удобно.</p>
			<p class="field__error" data-error-for="contact"></p>
		</div>
	</div>

	<?php if ( ! empty( $args['with_calc'] ) ) : ?>
		<?php // Bot, topic and price come from the calculator. ?>
	<?php elseif ( $bot_id ) : ?>
		<input type="hidden" name="bot_id" value="<?php echo (int) $bot_id; ?>">
		<input type="hidden" name="topic" value="Заказать бота">
	<?php else : ?>
		<fieldset class="field">
			<legend class="field__label">Что нужно</legend>
			<div class="pills">
				<?php foreach ( bf_lead_topics() as $i => $topic ) : ?>
					<label class="pill">
						<input type="radio" name="topic" value="<?php echo esc_attr( $topic ); ?>" <?php checked( 0, $i ); ?>>
						<span><?php echo esc_html( $topic ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
	<?php endif; ?>

	<div class="field">
		<label class="field__label" for="<?php echo esc_attr( $form_id ); ?>-message">Расскажите о задаче <span class="field__optional">— необязательно</span></label>
		<textarea class="field__input" id="<?php echo esc_attr( $form_id ); ?>-message" name="message" rows="4" maxlength="3000" placeholder="Например: нужен бот для записи клиентов в салон с напоминаниями"></textarea>
	</div>

	<div class="hp" aria-hidden="true">
		<label>Сайт <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
	</div>
	<input type="hidden" name="ts" value="" data-ts>

	<label class="check">
		<input type="checkbox" name="consent" value="1" required>
		<span class="check__box" aria-hidden="true"><?php echo bf_icon( 'check' ); // phpcs:ignore ?></span>
		<span class="check__text">Согласен на обработку персональных данных<?php if ( $privacy ) : ?> по <a href="<?php echo esc_url( $privacy ); ?>" target="_blank">политике конфиденциальности</a><?php endif; ?></span>
	</label>
	<p class="field__error" data-error-for="consent"></p>

	<div class="form-card__foot">
		<button class="btn btn--primary btn--block" type="submit">
			<span>Отправить заявку</span><?php echo bf_icon( 'arrow-right', 'btn__icon' ); // phpcs:ignore ?><?php echo bf_icon( 'loader', 'btn__spinner' ); // phpcs:ignore ?>
		</button>
		<p class="form-card__note"><?php echo bf_icon( 'lock' ); // phpcs:ignore ?> Без спама. Ответим в течение суток.</p>
	</div>
	<p class="form-card__status" data-form-status role="alert"></p>

	<div class="form-success" data-form-success hidden tabindex="-1">
		<span class="form-success__icon"><?php echo bf_icon( 'check' ); // phpcs:ignore ?></span>
		<h3>Заявка отправлена</h3>
		<p data-success-text>Спасибо! Ответим в течение суток.</p>
		<?php echo bf_button( 'Написать в Telegram сейчас', bf_tg_url(), 'ghost', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore ?>
	</div>
</form>
