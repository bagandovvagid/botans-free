<?php
/**
 * Content changes that come with version 1.2.0. Safe to run again: only our own
 * old texts are replaced, anything edited by hand in the admin stays.
 *
 *   wp eval-file scripts/updates/1.2.0.php
 */

defined( 'ABSPATH' ) || exit;

// How long it takes to build a bot.
$time_old = 'Простой бот — от двух дней. Средний по сложности — около недели.';
$time_new = 'Простой бот — около суток. Средний по сложности — 2–3 дня.';
$time_q   = get_posts( array( 'post_type' => 'bf_faq', 'title' => 'Сколько времени занимает создание бота?', 'numberposts' => 1 ) );
if ( $time_q && str_contains( $time_q[0]->post_content, $time_old ) ) {
	wp_update_post(
		array(
			'ID'           => $time_q[0]->ID,
			'post_content' => str_replace( $time_old, $time_new, $time_q[0]->post_content ),
		)
	);
}

// Home page texts saved with the old defaults get the new defaults.
$settings = get_option( 'botansfree_settings', array() );
$texts    = array(
	'telegram_username' => array( 'botans_free', 'botansfree_person' ),
	'intro_tagline'     => array( 'Telegram-боты *под ключ*', 'Telegram-боты под ключ' ),
	'cta_title'         => array( 'Обсудим *вашего бота*?', 'Обсудим вашего бота?' ),
	'advantages'        => array(
		"Своя логика | Сложные сценарии, очереди и нестандартные решения — всё, что не умеют конструкторы.\nКод остаётся у вас | Полный контроль и любые интеграции: CRM, платёжки, API, базы данных.\nПоддержка после запуска | Дорабатываем и развиваем бота, когда растёт ваш бизнес.\nСроки и смета заранее | Фиксируем функционал, сроки и стоимость до старта — без сюрпризов.",
		"Своя логика | Сложные сценарии, очереди, нестандартные решения: всё, что не умеют конструкторы.\nКод остаётся у вас | Дорабатывайте его с нами или с другим разработчиком. Подключаем CRM, платёжки, API и базы данных.\nПоддержка после запуска | Остаёмся на связи и дорабатываем бота, когда появляются новые задачи.\nСроки и смета заранее | Функционал, срок и стоимость фиксируем до начала работ.",
	),
	'process'           => array(
		"Знакомство | Рассказываете о задаче — подбираем сценарий или предлагаем свой. | 15 минут\nСмета и сроки | Фиксируем функционал, цену и дату запуска до начала работ. | 1 день\nРазработка | Пишем бота и показываем промежуточные версии — вы видите прогресс. | от 2 дней\nЗапуск и поддержка | Размещаем на сервере, обучаем и остаёмся на связи. | всегда",
		"Знакомство | Рассказываете о задаче, мы подбираем сценарий или предлагаем свой. | 15 минут\nСмета и сроки | Фиксируем функционал, цену и дату запуска до начала работ. | 1 день\nРазработка | Пишем бота и показываем промежуточные версии, чтобы вы видели, как идёт работа. | от 1 дня\nЗапуск и поддержка | Размещаем на сервере, обучаем и остаёмся на связи. | всегда",
	),
);
$changed  = false;
foreach ( $texts as $key => [ $before, $after ] ) {
	if ( isset( $settings[ $key ] ) && str_replace( "\r\n", "\n", trim( (string) $settings[ $key ] ) ) === $before ) {
		$settings[ $key ] = $after;
		$changed          = true;
	}
}
if ( $changed ) {
	update_option( 'botansfree_settings', $settings );
}

// A real screenshot for the first card on the home page.
$archiver = get_page_by_path( 'bot-archiver', OBJECT, 'bf_bot' );
$shot     = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_bf_source_file', 'meta_value' => 'archiver-edited.png', 'numberposts' => 1, 'fields' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
if ( $archiver && $shot && ! has_post_thumbnail( $archiver ) ) {
	set_post_thumbnail( $archiver, (int) $shot[0] );
}
