<?php
/**
 * Cost calculator. Static groups are real inputs rendered here; the chosen
 * bot's tiers and add-ons are drawn by assets/js/calculator.js.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\BotansFree\Core\Modules\Pricing' ) || ! \BotansFree\Core\Plugin::is_enabled( \BotansFree\Core\Modules\Pricing::class ) ) {
	return;
}

$cfg     = \BotansFree\Core\Modules\Pricing::config();
$can_pay = class_exists( '\BotansFree\Core\Modules\Payments' ) && \BotansFree\Core\Plugin::is_enabled( \BotansFree\Core\Modules\Payments::class ) && null !== \BotansFree\Core\Modules\Payments::active_gateway();
$money   = static fn( $n ) => number_format( (float) $n, 0, ',', "\u{00A0}" ) . "\u{00A0}₽";
$days    = static function ( $n ) {
	$n = (int) $n;
	return $n ? '+' . $n . "\u{00A0}" . bf_plural( $n, 'день', 'дня', 'дней' ) : '';
};
$offer   = (string) bf_get( 'offer_page' );
?>
<section class="calc" data-calc aria-label="Калькулятор стоимости">
	<script type="application/json" data-calc-config><?php echo wp_json_encode( $cfg + array( 'canPay' => $can_pay ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>

	<div class="calc__layout">
		<form class="calc__steps" data-calc-form novalidate>
			<fieldset class="calc-step reveal">
				<legend class="calc-step__title"><span class="calc-step__num">1</span> Какой бот нужен</legend>
				<div class="calc-bots">
					<?php foreach ( $cfg['bots'] as $i => $bot ) : ?>
						<label class="calc-bot">
							<input type="radio" name="bot" value="<?php echo (int) $bot['id']; ?>" data-slug="<?php echo esc_attr( $bot['slug'] ); ?>" <?php checked( 0, $i ); ?>>
							<span class="calc-bot__card">
								<span class="calc-bot__icon"><?php echo bf_icon( $bot['icon'] ); // phpcs:ignore ?></span>
								<span class="calc-bot__name"><?php echo esc_html( $bot['title'] ); ?></span>
								<span class="calc-bot__from">от <?php echo esc_html( $money( min( array_column( $bot['tiers'], 'price' ) ) ) ); ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="calc-step reveal">
				<legend class="calc-step__title"><span class="calc-step__num">2</span> Комплектация</legend>
				<div class="calc-tiers" data-calc-tiers></div>
			</fieldset>

			<fieldset class="calc-step reveal" data-calc-addons-step>
				<legend class="calc-step__title"><span class="calc-step__num">3</span> Возможности бота</legend>
				<p class="calc-step__hint" data-calc-addons-hint>Отметьте, что нужно добавить к выбранной комплектации.</p>
				<div class="calc-checks" data-calc-addons></div>
			</fieldset>

			<?php if ( $cfg['integrations'] ) : ?>
				<fieldset class="calc-step reveal">
					<legend class="calc-step__title"><span class="calc-step__num">4</span> Интеграции</legend>
					<?php if ( $cfg['bundlePct'] > 0 ) : ?>
						<p class="calc-step__hint">От <?php echo (int) $cfg['bundleFrom']; ?> интеграций — скидка <?php echo esc_html( (string) $cfg['bundlePct'] ); ?>% на все.</p>
					<?php endif; ?>
					<div class="calc-checks">
						<?php foreach ( $cfg['integrations'] as $i => $item ) : ?>
							<label class="calc-check">
								<input type="checkbox" name="integrations" value="<?php echo (int) $i; ?>">
								<span class="calc-check__box" aria-hidden="true"><?php echo bf_icon( 'check' ); // phpcs:ignore ?></span>
								<span class="calc-check__label"><?php echo esc_html( $item['label'] ); ?></span>
								<span class="calc-check__meta"><?php echo esc_html( '+' . $money( $item['price'] ) ); ?> <small><?php echo esc_html( $days( $item['days'] ) ); ?></small></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<?php if ( $cfg['extras'] ) : ?>
				<fieldset class="calc-step reveal">
					<legend class="calc-step__title"><span class="calc-step__num">5</span> Дополнительно</legend>
					<div class="calc-checks">
						<?php foreach ( $cfg['extras'] as $i => $item ) : ?>
							<label class="calc-check">
								<input type="checkbox" name="extras" value="<?php echo (int) $i; ?>">
								<span class="calc-check__box" aria-hidden="true"><?php echo bf_icon( 'check' ); // phpcs:ignore ?></span>
								<span class="calc-check__label"><?php echo esc_html( $item['label'] ); ?></span>
								<span class="calc-check__meta"><?php echo esc_html( '+' . $money( $item['price'] ) ); ?> <small><?php echo esc_html( $days( $item['days'] ) ); ?></small></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<fieldset class="calc-step reveal">
				<legend class="calc-step__title"><span class="calc-step__num">6</span> Сроки</legend>
				<div class="calc-seg" role="radiogroup">
					<?php foreach ( $cfg['urgency'] as $i => $u ) : ?>
						<label class="calc-seg__item">
							<input type="radio" name="urgency" value="<?php echo (int) $i; ?>" <?php checked( 0, $i ); ?>>
							<span><strong><?php echo esc_html( $u['label'] ); ?></strong><small><?php echo $u['pct'] > 0 ? esc_html( '+' . $u['pct'] . '% к цене' ) : 'без наценки'; ?></small></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<?php if ( $cfg['support'] ) : ?>
				<fieldset class="calc-step reveal">
					<legend class="calc-step__title"><span class="calc-step__num">7</span> Поддержка после запуска</legend>
					<div class="calc-plans">
						<?php foreach ( $cfg['support'] as $i => $plan ) : ?>
							<label class="calc-plan">
								<input type="radio" name="support" value="<?php echo (int) $i; ?>" <?php checked( 0, $i ); ?>>
								<span class="calc-plan__card">
									<strong><?php echo esc_html( $plan['label'] ); ?></strong>
									<span class="calc-plan__price"><?php echo $plan['price'] > 0 ? esc_html( $money( $plan['price'] ) . ' / мес' ) : 'бесплатно'; ?></span>
									<small><?php echo esc_html( $plan['text'] ); ?></small>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>
		</form>

		<aside class="calc__aside" id="calc-summary">
			<div class="card calc-sum" data-spotlight>
				<p class="calc-sum__label">Предварительная стоимость</p>
				<p class="calc-sum__total"><span data-calc-total>—</span></p>
				<p class="calc-sum__days" data-calc-days></p>
				<ul class="calc-sum__lines" data-calc-lines></ul>
				<p class="calc-sum__monthly" data-calc-monthly hidden></p>
				<div class="calc-sum__actions">
					<button type="button" class="btn btn--primary btn--block" data-calc-open="lead" data-magnetic><span>Отправить расчёт</span><?php echo bf_icon( 'send', 'btn__icon' ); // phpcs:ignore ?></button>
					<?php if ( $can_pay ) : ?>
						<button type="button" class="btn btn--ghost btn--block" data-calc-open="pay"><span>Предоплата <?php echo (int) $cfg['prepayPct']; ?>% — <b data-calc-prepay></b></span><?php echo bf_icon( 'lock', 'btn__icon' ); // phpcs:ignore ?></button>
					<?php endif; ?>
					<button type="button" class="btn btn--link" data-calc-share><span>Скопировать ссылку на расчёт</span><?php echo bf_icon( 'external', 'btn__icon' ); // phpcs:ignore ?></button>
				</div>
				<p class="calc-sum__note"><?php echo esc_html( $cfg['note'] ); ?></p>
			</div>
		</aside>
	</div>

	<div class="calc-bar" data-calc-bar aria-hidden="true">
		<span class="calc-bar__total"><small>Итого</small><b data-calc-total-mini>—</b></span>
		<a class="btn btn--primary" href="#calc-summary" tabindex="-1"><span>К расчёту</span><?php echo bf_icon( 'arrow-right', 'btn__icon' ); // phpcs:ignore ?></a>
	</div>

	<dialog class="calc-dialog" data-calc-dialog="lead" aria-labelledby="calc-lead-title">
		<button type="button" class="calc-dialog__close" data-calc-close aria-label="Закрыть"><?php echo bf_icon( 'x' ); // phpcs:ignore ?></button>
		<h2 class="calc-dialog__title" id="calc-lead-title">Отправить расчёт</h2>
		<p class="calc-dialog__sum" data-calc-dialog-sum></p>
		<?php get_template_part( 'template-parts/lead-form', null, array( 'id' => 'calc-form', 'with_calc' => true ) ); ?>
	</dialog>

	<?php if ( $can_pay ) : ?>
		<dialog class="calc-dialog" data-calc-dialog="pay" aria-labelledby="calc-pay-title">
			<button type="button" class="calc-dialog__close" data-calc-close aria-label="Закрыть"><?php echo bf_icon( 'x' ); // phpcs:ignore ?></button>
			<h2 class="calc-dialog__title" id="calc-pay-title">Предоплата <span data-calc-prepay></span></h2>
			<p class="calc-dialog__sum" data-calc-dialog-sum></p>
			<form class="pay__form" data-pay-form data-with-calc novalidate>
				<div class="field">
					<label class="field__label" for="calc-pay-email">E-mail для чека</label>
					<input class="field__input" id="calc-pay-email" type="email" name="email" autocomplete="email" required>
					<p class="field__error" data-error-for="email"></p>
				</div>
				<div class="field">
					<label class="field__label" for="calc-pay-contact">Telegram или телефон</label>
					<input class="field__input" id="calc-pay-contact" type="text" name="contact" autocomplete="tel">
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
		</dialog>
	<?php endif; ?>
</section>
