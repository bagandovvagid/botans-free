<?php
/**
 * Site header.
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<div class="scroll-progress" aria-hidden="true"></div>

<header class="site-header" data-header>
	<div class="container site-header__inner">
		<?php bf_logo( 'site-header__logo' ); ?>

		<nav class="nav" aria-label="Главное меню">
			<?php bf_menu( 'primary', 'nav__list' ); ?>
		</nav>

		<div class="site-header__actions">
			<?php $account = bf_accounts_enabled() ? get_page_by_path( 'account' ) : null; ?>
			<?php if ( $account ) : ?>
				<a class="theme-toggle account-link" href="<?php echo esc_url( get_permalink( $account ) ); ?>" aria-label="<?php echo is_user_logged_in() ? 'Личный кабинет' : 'Войти в личный кабинет'; ?>" title="<?php echo is_user_logged_in() ? 'Личный кабинет' : 'Войти'; ?>">
					<?php echo bf_icon( 'user' ); // phpcs:ignore ?>
					<?php if ( is_user_logged_in() ) : ?><span class="account-link__dot" aria-hidden="true"></span><?php endif; ?>
				</a>
			<?php endif; ?>
			<button class="theme-toggle" type="button" data-theme-toggle aria-label="Тема оформления: как в системе">
				<?php echo bf_icon( 'monitor', 'theme-toggle__icon theme-toggle__icon--system' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo bf_icon( 'sun', 'theme-toggle__icon theme-toggle__icon--light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo bf_icon( 'moon', 'theme-toggle__icon theme-toggle__icon--dark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</button>
			<?php echo bf_button( 'Обсудить проект', home_url( '/#lead' ), 'primary', 'arrow-right', array( 'data-magnetic' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<button class="burger" type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="Открыть меню">
				<span></span><span></span>
			</button>
		</div>
	</div>
</header>

<div class="mobile-menu" id="mobile-menu" data-mobile-menu hidden>
	<nav aria-label="Мобильное меню">
		<?php bf_menu( 'primary', 'mobile-menu__list' ); ?>
	</nav>
	<div class="mobile-menu__footer">
		<?php echo bf_button( 'Обсудить проект', home_url( '/#lead' ), 'primary' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo bf_button( 'Написать в Telegram', bf_bot_chat_url( 'menu' ), 'ghost', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
</div>

<main id="main" class="site-main" tabindex="-1">
