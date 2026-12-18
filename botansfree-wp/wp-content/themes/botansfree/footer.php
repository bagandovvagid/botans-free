<?php
/**
 * Site footer.
 */

defined( 'ABSPATH' ) || exit;

$tg      = bf_tg_url();
$bot     = bf_tg_url( 'support_bot', 'botansfree_bot' );
$channel = bf_tg_url( 'channel', 'botansfree' );
$email   = (string) bf_get( 'email' );
$phone   = (string) bf_get( 'phone' );
$legal   = (string) bf_get( 'legal_info' );
$privacy = bf_privacy_url();
?>
</main>

<footer class="site-footer">
	<div class="site-footer__glow" aria-hidden="true"></div>
	<div class="container">
		<div class="site-footer__grid">
			<div class="site-footer__brand">
				<?php bf_logo( 'logo--lg' ); ?>
				<p><?php echo esc_html( bf_get( 'tagline', 'Разработка Telegram-ботов под ключ' ) ); ?></p>
				<div class="site-footer__socials">
					<?php if ( $tg ) : ?>
						<a class="icon-btn" href="<?php echo esc_url( $tg ); ?>" target="_blank" rel="noopener" aria-label="Telegram"><?php echo bf_icon( 'send' ); // phpcs:ignore ?></a>
					<?php endif; ?>
					<?php if ( $email ) : ?>
						<a class="icon-btn" href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>" aria-label="E-mail"><?php echo bf_icon( 'mail' ); // phpcs:ignore ?></a>
					<?php endif; ?>
				</div>
			</div>

			<div class="site-footer__col">
				<h2 class="site-footer__title">Навигация</h2>
				<?php bf_menu( has_nav_menu( 'footer' ) ? 'footer' : 'primary', 'site-footer__list' ); ?>
			</div>

			<div class="site-footer__col">
				<h2 class="site-footer__title">Связаться</h2>
				<ul class="site-footer__list">
					<?php if ( $tg ) : ?>
						<li><a href="<?php echo esc_url( $tg ); ?>" target="_blank" rel="noopener">@<?php echo esc_html( ltrim( (string) bf_get( 'telegram_username', 'botans_free' ), '@' ) ); ?></a></li>
					<?php endif; ?>
					<?php if ( $bot ) : ?>
						<li><a href="<?php echo esc_url( $bot ); ?>" target="_blank" rel="noopener">Бот-помощник</a></li>
					<?php endif; ?>
					<?php if ( $channel ) : ?>
						<li><a href="<?php echo esc_url( $channel ); ?>" target="_blank" rel="noopener">Канал с новостями</a></li>
					<?php endif; ?>
					<?php if ( $email ) : ?>
						<li><a href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo esc_html( antispambot( $email ) ); ?></a></li>
					<?php endif; ?>
					<?php if ( $phone ) : ?>
						<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>

			<div class="site-footer__col site-footer__cta">
				<h2 class="site-footer__title">Есть идея бота?</h2>
				<p>Расскажите о задаче — предложим решение и оценим сроки бесплатно.</p>
				<?php echo bf_forms_enabled() ? bf_button( 'Оставить заявку', home_url( '/#lead' ), 'primary' ) : bf_button( 'Написать в Telegram', bf_bot_chat_url( 'footer' ), 'primary', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>

		<div class="site-footer__bottom">
			<p>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . bf_brand() ); ?> · Разработка Telegram-ботов</p>
			<?php if ( $legal ) : ?>
				<p class="site-footer__legal"><?php echo esc_html( $legal ); ?></p>
			<?php endif; ?>
			<?php if ( $privacy ) : ?>
				<a href="<?php echo esc_url( $privacy ); ?>">Политика конфиденциальности</a>
			<?php endif; ?>
		</div>
	</div>
</footer>

<div class="toast" role="status" aria-live="polite" data-toast hidden></div>

<?php wp_footer(); ?>
</body>
</html>
