<?php
/**
 * Template Name: Личный кабинет
 *
 * /account/                 overview
 * /account/projects/        all projects
 * /account/project/{id}/    one project: stages, updates, bot, requests
 * /account/payments/        payment history
 * /account/support/         support plans and renewal
 * /account/profile/         contact details
 */

defined( 'ABSPATH' ) || exit;

use BotansFree\Core\Modules\Cabinet;
use BotansFree\Core\Modules\Payments;

if ( ! class_exists( Cabinet::class ) || ! \BotansFree\Core\Plugin::is_enabled( Cabinet::class ) ) {
	get_template_part( 'page' );
	return;
}

$money  = static fn( $n ) => number_format( (float) $n, 0, ',', "\u{00A0}" ) . "\u{00A0}₽";
$date   = static fn( $d, $f = 'j F Y' ) => $d ? wp_date( $f, strtotime( $d ) ) : '—';
$status = array(
	'paid'     => array( 'Оплачен', 'is-ok' ),
	'pending'  => array( 'Ожидает оплаты', 'is-wait' ),
	'canceled' => array( 'Отменён', 'is-bad' ),
);

get_header();

/* ---- Not signed in: login ------------------------------------------------ */
if ( ! is_user_logged_in() ) :
	bf_page_hero( 'Личный *кабинет*', 'Статус разработки, платежи, управление ботами и продление поддержки — в одном месте.', array( 'Личный кабинет' ), 'Для клиентов' );
	?>
	<section class="section section--flush">
		<div class="container account-login">
			<div class="card form-card reveal">
				<h2 class="form-card__title">Вход</h2>
				<?php
				// phpcs:ignore WordPress.Security.NonceVerification
				if ( isset( $_GET['login'] ) && 'failed' === $_GET['login'] ) {
					echo '<p class="form-card__status">Неверный e-mail или пароль.</p>';
				}
				wp_login_form(
					array(
						'redirect'       => Cabinet::url(),
						'label_username' => 'E-mail или логин',
						'label_password' => 'Пароль',
						'label_remember' => 'Запомнить меня',
						'label_log_in'   => 'Войти',
						'remember'       => true,
					)
				);
				?>
				<p class="account-login__links"><a href="<?php echo esc_url( wp_lostpassword_url( Cabinet::url() ) ); ?>">Забыли пароль или входите впервые?</a></p>
			</div>
			<div class="account-login__aside reveal">
				<h2 class="section__title">Как получить <em class="serif">доступ</em></h2>
				<p class="section__lead">Кабинет открывается, когда стартует ваш проект: ссылку для входа присылаем на e-mail. Ещё не работаете с нами?</p>
				<div class="hero__actions">
					<?php echo bf_button( 'Рассчитать стоимость', home_url( '/calculator/' ), 'primary', 'chart' ); // phpcs:ignore ?>
					<?php echo bf_button( 'Написать в Telegram', bf_tg_url(), 'ghost', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore ?>
				</div>
			</div>
		</div>
	</section>
	<?php
	get_footer();
	return;
endif;

/* ---- Signed in ----------------------------------------------------------- */
$user       = wp_get_current_user();
$project_id = (int) get_query_var( 'bf_project' );
$tab        = $project_id ? 'project' : ( get_query_var( 'bf_tab' ) ?: 'overview' );
$projects   = Cabinet::projects_of( $user->ID );
$payments   = Cabinet::payments_of( $user->ID );
$paid_total = array_sum( array_map( static fn( $p ) => 'paid' === $p['status'] ? $p['amount'] : 0, $payments ) );
$can_pay    = class_exists( Payments::class ) && \BotansFree\Core\Plugin::is_enabled( Payments::class ) && null !== Payments::active_gateway();
$project    = $project_id ? Cabinet::own_project( $project_id ) : null;
$initials   = mb_strtoupper( mb_substr( $user->display_name, 0, 1 ) );
$nav        = array(
	'overview' => array( 'Обзор', '', 'layers' ),
	'projects' => array( 'Проекты', 'projects', 'bot' ),
	'payments' => array( 'Платежи', 'payments', 'credit-card' ),
	'support'  => array( 'Поддержка', 'support', 'headset' ),
	'profile'  => array( 'Профиль', 'profile', 'user' ),
);
$stage_keys = array_keys( array_diff_key( Cabinet::STAGES, array( 'paused' => 1 ) ) );

$project_card = static function ( array $p ) use ( $date ) {
	?>
	<a class="card project-card reveal" href="<?php echo esc_url( Cabinet::url( 'project/' . $p['id'] ) ); ?>" data-spotlight>
		<div class="project-card__top">
			<span class="icon-tile"><?php echo bf_icon( 'bot' ); // phpcs:ignore ?></span>
			<span class="stage-chip stage-chip--<?php echo esc_attr( $p['stage'] ); ?>"><?php echo esc_html( $p['stage_label'] ); ?></span>
		</div>
		<h3 class="project-card__title"><?php echo esc_html( $p['title'] ); ?></h3>
		<div class="progress" role="progressbar" aria-valuenow="<?php echo (int) $p['progress']; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Готовность проекта">
			<span style="--p: <?php echo (int) $p['progress']; ?>%"></span>
		</div>
		<dl class="project-card__meta">
			<div><dt>Готовность</dt><dd><?php echo (int) $p['progress']; ?>%</dd></div>
			<div><dt>Срок</dt><dd><?php echo esc_html( $date( $p['deadline'], 'j M Y' ) ); ?></dd></div>
			<?php if ( $p['support_until'] ) : ?>
				<div><dt>Поддержка до</dt><dd><?php echo esc_html( $date( $p['support_until'], 'j M Y' ) ); ?></dd></div>
			<?php endif; ?>
		</dl>
	</a>
	<?php
};
?>
<section class="account">
	<div class="container account__layout">
		<aside class="account__nav">
			<div class="account__user">
				<span class="account__avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
				<span><strong><?php echo esc_html( $user->display_name ); ?></strong><small><?php echo esc_html( $user->user_email ); ?></small></span>
			</div>
			<nav aria-label="Разделы кабинета">
				<ul>
					<?php foreach ( $nav as $key => [ $label, $path, $icon ] ) : ?>
						<li><a href="<?php echo esc_url( Cabinet::url( $path ) ); ?>" <?php echo ( $tab === $key || ( 'project' === $tab && 'projects' === $key ) ) ? 'aria-current="page"' : ''; ?>><?php echo bf_icon( $icon ); // phpcs:ignore ?><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<a class="account__logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php echo bf_icon( 'log-out' ); // phpcs:ignore ?>Выйти</a>
		</aside>

		<div class="account__main">
		<?php if ( 'project' === $tab ) : ?>
			<?php if ( ! $project ) : ?>
				<div class="card empty-state"><h1 class="account__title">Проект не найден</h1><p>Возможно, ссылка устарела. <a href="<?php echo esc_url( Cabinet::url( 'projects' ) ); ?>">Все проекты</a></p></div>
			<?php else :
				$current = array_search( $project['stage'], $stage_keys, true );
				?>
				<a class="account__back" href="<?php echo esc_url( Cabinet::url( 'projects' ) ); ?>">← Все проекты</a>
				<header class="account__head">
					<div>
						<p class="eyebrow"><?php echo esc_html( $project['bot_type_name'] ?: 'Проект' ); ?></p>
						<h1 class="account__title"><?php echo esc_html( $project['title'] ); ?></h1>
					</div>
					<span class="stage-chip stage-chip--<?php echo esc_attr( $project['stage'] ); ?>"><?php echo esc_html( $project['stage_label'] ); ?></span>
				</header>

				<div class="card account-block reveal">
					<div class="account-progress">
						<div class="progress progress--lg" role="progressbar" aria-valuenow="<?php echo (int) $project['progress']; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Готовность проекта"><span style="--p: <?php echo (int) $project['progress']; ?>%"></span></div>
						<strong><?php echo (int) $project['progress']; ?>%</strong>
					</div>
					<ol class="stages">
						<?php foreach ( $stage_keys as $i => $key ) :
							$state = false === $current ? '' : ( $i < $current ? 'is-done' : ( $i === $current ? 'is-current' : '' ) );
							?>
							<li class="stages__item <?php echo esc_attr( $state ); ?>" <?php echo 'is-current' === $state ? 'aria-current="step"' : ''; ?>>
								<span class="stages__dot"><?php echo 'is-done' === $state ? bf_icon( 'check' ) : ''; // phpcs:ignore ?></span>
								<span class="stages__label"><?php echo esc_html( Cabinet::STAGES[ $key ][0] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
					<dl class="account-facts">
						<div><dt>Срок сдачи</dt><dd><?php echo esc_html( $date( $project['deadline'] ) ); ?></dd></div>
						<div><dt>Стоимость</dt><dd><?php echo $project['cost'] ? esc_html( $money( $project['cost'] ) ) : '—'; ?></dd></div>
						<div><dt>Поддержка</dt><dd><?php echo $project['plan'] ? esc_html( $project['plan']['label'] . ( $project['support_until'] ? ' до ' . $date( $project['support_until'], 'j M Y' ) : '' ) ) : 'не подключена'; ?></dd></div>
					</dl>
				</div>

				<div class="account-grid">
					<div class="card account-block reveal">
						<h2 class="account-block__title">Ход работы</h2>
						<?php if ( $project['updates'] ) : ?>
							<ol class="feed">
								<?php foreach ( $project['updates'] as $u ) : ?>
									<li><time datetime="<?php echo esc_attr( $u['date'] ); ?>"><?php echo esc_html( $date( $u['date'], 'j M, H:i' ) ); ?></time><p><?php echo esc_html( $u['text'] ); ?></p></li>
								<?php endforeach; ?>
							</ol>
						<?php else : ?>
							<p class="muted">Здесь будут новости о проекте.</p>
						<?php endif; ?>
					</div>

					<div class="account-side">
						<div class="card account-block reveal" data-bot-panel data-project="<?php echo (int) $project['id']; ?>">
							<h2 class="account-block__title">Ваш бот</h2>
							<?php if ( $project['bot_username'] ) : ?>
								<p class="bot-handle"><a href="<?php echo esc_url( 'https://t.me/' . rawurlencode( $project['bot_username'] ) ); ?>" target="_blank" rel="noopener">@<?php echo esc_html( $project['bot_username'] ); ?></a></p>
							<?php else : ?>
								<p class="muted">Ссылка на бота появится после запуска.</p>
							<?php endif; ?>
							<p class="bot-status bot-status--<?php echo esc_attr( $project['bot_status'] ); ?>" data-bot-status>
								<span class="bot-status__dot"></span><span data-bot-status-label><?php echo esc_html( Cabinet::BOT_STATUSES[ $project['bot_status'] ] ?? '' ); ?></span>
								<small data-bot-checked><?php echo $project['bot_checked'] ? esc_html( 'проверено ' . $date( $project['bot_checked'], 'j M, H:i' ) ) : ''; ?></small>
							</p>
							<?php if ( $project['health_url'] ) : ?>
								<button type="button" class="btn btn--ghost btn--sm" data-bot-check><span>Проверить сейчас</span><?php echo bf_icon( 'radar', 'btn__icon' ); // phpcs:ignore ?></button>
							<?php endif; ?>
						</div>

						<div class="card account-block reveal">
							<h2 class="account-block__title">Запрос команде</h2>
							<form class="account-request" data-account-request novalidate>
								<input type="hidden" name="project" value="<?php echo (int) $project['id']; ?>">
								<div class="pills">
									<label class="pill"><input type="radio" name="kind" value="change" checked><span>Доработка</span></label>
									<label class="pill"><input type="radio" name="kind" value="problem"><span>Проблема</span></label>
								</div>
								<div class="field">
									<label class="field__label" for="req-<?php echo (int) $project['id']; ?>">Что нужно сделать</label>
									<textarea class="field__input" id="req-<?php echo (int) $project['id']; ?>" name="message" rows="4" maxlength="3000" required placeholder="Например: добавить кнопку «Отзывы» в главное меню"></textarea>
									<p class="field__error" data-error-for="message"></p>
								</div>
								<button class="btn btn--primary btn--block" type="submit"><span>Отправить</span><?php echo bf_icon( 'send', 'btn__icon' ); // phpcs:ignore ?><?php echo bf_icon( 'loader', 'btn__spinner' ); // phpcs:ignore ?></button>
								<p class="form-card__status" data-form-status role="status"></p>
							</form>
						</div>

						<a class="card account-block account-renew-link reveal" href="<?php echo esc_url( add_query_arg( 'project', $project['id'], Cabinet::url( 'support' ) ) ); ?>" data-spotlight>
							<span class="icon-tile"><?php echo bf_icon( 'headset' ); // phpcs:ignore ?></span>
							<span><strong>Продлить поддержку</strong><small><?php echo null !== $project['support_days'] && $project['support_days'] >= 0 ? esc_html( 'осталось ' . $project['support_days'] . ' ' . bf_plural( $project['support_days'], 'день', 'дня', 'дней' ) ) : 'выбрать тариф и срок'; ?></small></span>
							<?php echo bf_icon( 'arrow-right' ); // phpcs:ignore ?>
						</a>
					</div>
				</div>
			<?php endif; ?>

		<?php elseif ( 'overview' === $tab || 'projects' === $tab ) : ?>
			<header class="account__head">
				<div>
					<p class="eyebrow"><?php echo 'overview' === $tab ? 'Личный кабинет' : 'Проекты'; ?></p>
					<h1 class="account__title"><?php echo 'overview' === $tab ? 'Здравствуйте, <em class="serif">' . esc_html( strtok( $user->display_name, ' ' ) ) . '</em>' : 'Ваши проекты'; // phpcs:ignore ?></h1>
				</div>
			</header>
			<?php if ( 'overview' === $tab ) :
				$active  = count( array_filter( $projects, static fn( $p ) => ! in_array( $p['stage'], array( 'support', 'paused' ), true ) ) );
				$nearest = array_filter( array_column( $projects, 'support_until' ) );
				sort( $nearest );
				?>
				<div class="account-stats">
					<div class="card reveal"><small>В работе</small><strong><?php echo (int) $active; ?></strong><span><?php echo esc_html( bf_plural( $active, 'проект', 'проекта', 'проектов' ) ); ?></span></div>
					<div class="card reveal"><small>Оплачено</small><strong><?php echo esc_html( $money( $paid_total ) ); ?></strong><span>за всё время</span></div>
					<div class="card reveal"><small>Поддержка</small><strong><?php echo $nearest ? esc_html( $date( $nearest[0], 'j M' ) ) : '—'; ?></strong><span><?php echo $nearest ? 'оплачена до' : 'не подключена'; ?></span></div>
				</div>
			<?php endif; ?>

			<?php if ( $projects ) : ?>
				<div class="grid-cards account-projects">
					<?php foreach ( $projects as $p ) { $project_card( $p ); } ?>
				</div>
			<?php else : ?>
				<div class="card empty-state reveal">
					<span class="icon-tile icon-tile--lg"><?php echo bf_icon( 'sparkles' ); // phpcs:ignore ?></span>
					<h2>Проектов пока нет</h2>
					<p>Как только мы начнём работу, здесь появится статус разработки и все новости.</p>
					<?php echo bf_button( 'Рассчитать стоимость бота', home_url( '/calculator/' ), 'primary', 'chart' ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>

			<?php if ( 'overview' === $tab && $payments ) : ?>
				<div class="card account-block reveal">
					<div class="account-block__head"><h2 class="account-block__title">Последние платежи</h2><a href="<?php echo esc_url( Cabinet::url( 'payments' ) ); ?>">Все платежи →</a></div>
					<ul class="pay-list">
						<?php foreach ( array_slice( $payments, 0, 3 ) as $pay ) : ?>
							<li><span><?php echo esc_html( $pay['description'] ); ?><small><?php echo esc_html( $date( $pay['date'], 'j M Y' ) ); ?></small></span><strong><?php echo esc_html( $money( $pay['amount'] ) ); ?></strong></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

		<?php elseif ( 'payments' === $tab ) : ?>
			<header class="account__head"><div><p class="eyebrow">Платежи</p><h1 class="account__title">История <em class="serif">платежей</em></h1></div></header>
			<?php if ( $payments ) : ?>
				<div class="card account-block reveal">
					<div class="table-wrap">
						<table class="pay-table">
							<thead><tr><th scope="col">Дата</th><th scope="col">Назначение</th><th scope="col">Способ</th><th scope="col">Статус</th><th scope="col" class="num">Сумма</th></tr></thead>
							<tbody>
								<?php foreach ( $payments as $pay ) : ?>
									<tr>
										<td><?php echo esc_html( $date( $pay['date'], 'j M Y' ) ); ?></td>
										<td><?php echo esc_html( $pay['description'] ); ?></td>
										<td><?php echo esc_html( $pay['method'] ); ?></td>
										<td><span class="pay-status <?php echo esc_attr( $status[ $pay['status'] ][1] ?? '' ); ?>"><?php echo esc_html( $status[ $pay['status'] ][0] ?? $pay['status'] ); ?></span></td>
										<td class="num"><?php echo esc_html( $money( $pay['amount'] ) ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot><tr><th scope="row" colspan="4">Оплачено всего</th><td class="num"><strong><?php echo esc_html( $money( $paid_total ) ); ?></strong></td></tr></tfoot>
						</table>
					</div>
				</div>
			<?php else : ?>
				<div class="card empty-state reveal"><h2>Платежей пока нет</h2><p>Здесь появятся все оплаты: онлайн и по реквизитам.</p></div>
			<?php endif; ?>

		<?php elseif ( 'support' === $tab ) :
			$plans    = array_filter( \BotansFree\Core\Modules\Pricing::support_plans(), static fn( $pl ) => $pl['price'] > 0 );
			$selected = isset( $_GET['project'] ) ? absint( $_GET['project'] ) : ( $projects[0]['id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
			?>
			<header class="account__head"><div><p class="eyebrow">Поддержка</p><h1 class="account__title">Продление <em class="serif">обслуживания</em></h1></div></header>
			<?php if ( ! $projects ) : ?>
				<div class="card empty-state reveal"><h2>Нет проектов для поддержки</h2><p>Поддержка подключается к запущенному боту.</p></div>
			<?php elseif ( ! $plans ) : ?>
				<div class="card empty-state reveal"><h2>Тарифы скоро появятся</h2><p>Напишите нам — подберём формат поддержки.</p></div>
			<?php else : ?>
				<div class="account-grid account-grid--support">
					<form class="card account-block renew reveal" <?php echo $can_pay ? 'data-pay-form' : 'data-renew-invoice'; ?> data-renew novalidate>
						<div class="field">
							<label class="field__label" for="renew-project">Проект</label>
							<select class="field__input" id="renew-project" name="project">
								<?php foreach ( $projects as $p ) : ?>
									<option value="<?php echo (int) $p['id']; ?>" <?php selected( $selected, $p['id'] ); ?> data-until="<?php echo esc_attr( $p['support_until'] ? $date( $p['support_until'], 'j M Y' ) : '' ); ?>"><?php echo esc_html( $p['title'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<fieldset class="field">
							<legend class="field__label">Тариф</legend>
							<div class="calc-plans">
								<?php foreach ( $plans as $i => $pl ) : ?>
									<label class="calc-plan">
										<input type="radio" name="plan" value="<?php echo (int) $i; ?>" data-price="<?php echo esc_attr( (string) $pl['price'] ); ?>" data-label="<?php echo esc_attr( $pl['label'] ); ?>" <?php checked( array_key_first( $plans ), $i ); ?>>
										<span class="calc-plan__card"><strong><?php echo esc_html( $pl['label'] ); ?></strong><span class="calc-plan__price"><?php echo esc_html( $money( $pl['price'] ) . ' / мес' ); ?></span><small><?php echo esc_html( $pl['text'] ); ?></small></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<fieldset class="field">
							<legend class="field__label">Срок</legend>
							<div class="calc-seg">
								<?php foreach ( Cabinet::PERIODS as $months => $pct ) : ?>
									<label class="calc-seg__item">
										<input type="radio" name="months" value="<?php echo (int) $months; ?>" data-pct="<?php echo (int) $pct; ?>" <?php checked( 3, $months ); ?>>
										<span><strong><?php echo (int) $months . ' ' . esc_html( bf_plural( $months, 'месяц', 'месяца', 'месяцев' ) ); ?></strong><small><?php echo $pct ? '−' . (int) $pct . '%' : 'без скидки'; ?></small></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<div class="renew__total">
							<span>К оплате</span>
							<strong data-renew-total>—</strong>
							<s data-renew-full></s>
						</div>
						<p class="muted" data-renew-until></p>
						<button class="btn btn--primary btn--block" type="submit"><span><?php echo $can_pay ? 'Оплатить онлайн' : 'Запросить счёт'; ?></span><?php echo bf_icon( $can_pay ? 'lock' : 'send', 'btn__icon' ); // phpcs:ignore ?><?php echo bf_icon( 'loader', 'btn__spinner' ); // phpcs:ignore ?></button>
						<p class="form-card__status" data-form-status role="status"></p>
					</form>
					<div class="account-side">
						<?php foreach ( $projects as $p ) : ?>
							<div class="card account-block reveal">
								<h2 class="account-block__title"><?php echo esc_html( $p['title'] ); ?></h2>
								<p><?php echo $p['plan'] ? esc_html( 'Тариф «' . $p['plan']['label'] . '»' ) : 'Поддержка не подключена'; ?></p>
								<p class="muted"><?php echo $p['support_until'] ? esc_html( 'Оплачено до ' . $date( $p['support_until'] ) . ( null !== $p['support_days'] && $p['support_days'] >= 0 ? ' · осталось ' . $p['support_days'] . ' ' . bf_plural( $p['support_days'], 'день', 'дня', 'дней' ) : ' · срок истёк' ) ) : ''; ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

		<?php elseif ( 'profile' === $tab ) : ?>
			<header class="account__head"><div><p class="eyebrow">Профиль</p><h1 class="account__title">Контактные <em class="serif">данные</em></h1></div></header>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<p class="notice-ok">Сохранено.</p>
			<?php endif; ?>
			<form class="card account-block profile-form reveal" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'bf_profile' ); ?>
				<input type="hidden" name="action" value="bf_profile">
				<div class="form-grid">
					<div class="field"><label class="field__label" for="pf-name">Имя</label><input class="field__input" id="pf-name" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="name"></div>
					<div class="field"><label class="field__label" for="pf-email">E-mail</label><input class="field__input" id="pf-email" type="email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email"></div>
					<div class="field"><label class="field__label" for="pf-tg">Telegram</label><input class="field__input" id="pf-tg" name="contact" value="<?php echo esc_attr( (string) get_user_meta( $user->ID, 'bf_contact', true ) ); ?>" placeholder="@username"></div>
					<div class="field"><label class="field__label" for="pf-phone">Телефон</label><input class="field__input" id="pf-phone" type="tel" name="phone" value="<?php echo esc_attr( (string) get_user_meta( $user->ID, 'bf_phone', true ) ); ?>" autocomplete="tel"></div>
				</div>
				<div class="profile-form__foot">
					<button class="btn btn--primary" type="submit"><span>Сохранить</span></button>
					<a href="<?php echo esc_url( wp_lostpassword_url( Cabinet::url() ) ); ?>">Сменить пароль</a>
				</div>
			</form>
		<?php endif; ?>
		</div>
	</div>
</section>
<?php
get_footer();
