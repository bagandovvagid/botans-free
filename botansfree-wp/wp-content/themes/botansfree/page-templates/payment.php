<?php
/**
 * Template Name: Результат оплаты
 *
 * Payment providers return the customer here: /payment/?bf_order=ID&bf_key=KEY
 */

defined( 'ABSPATH' ) || exit;

$order = class_exists( '\BotansFree\Core\Modules\Payments' ) ? \BotansFree\Core\Modules\Payments::order_from_request() : null;

get_header();

$states = array(
	'paid'     => array( 'check', 'Оплата прошла', 'Спасибо! Мы получили предоплату и свяжемся с вами в ближайшее время.', 'is-success' ),
	'pending'  => array( 'clock', 'Ждём подтверждения', 'Платёж обрабатывается. Обновите страницу через минуту — статус изменится автоматически.', 'is-pending' ),
	'canceled' => array( 'alert', 'Оплата не прошла', 'Платёж отменён. Попробуйте ещё раз или напишите нам — поможем.', 'is-error' ),
);
$state = $order ? ( $states[ $order['status'] ] ?? $states['pending'] ) : array( 'help', 'Заказ не найден', 'Ссылка устарела или неполная. Если вы оплатили заказ, напишите нам — проверим.', 'is-error' );
?>
<section class="not-found">
	<div class="page-hero__glow" aria-hidden="true"></div>
	<div class="container not-found__inner">
		<span class="status-icon <?php echo esc_attr( $state[3] ); ?>"><?php echo bf_icon( $state[0] ); // phpcs:ignore ?></span>
		<h1 class="page-hero__title"><?php echo esc_html( $state[1] ); ?></h1>
		<p class="page-hero__text"><?php echo esc_html( $state[2] ); ?></p>
		<?php if ( $order ) : ?>
			<p class="payment-meta">Заказ №<?php echo (int) $order['id']; ?> · <?php echo esc_html( $order['description'] ); ?> · <?php echo esc_html( bf_price( $order['amount'], false ) ); ?></p>
		<?php endif; ?>
		<div class="hero__actions">
			<?php echo bf_button( 'На главную', home_url( '/' ), 'primary' ); // phpcs:ignore ?>
			<?php echo bf_button( 'Написать в Telegram', bf_tg_url(), 'ghost', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore ?>
		</div>
	</div>
</section>
<?php
get_footer();
