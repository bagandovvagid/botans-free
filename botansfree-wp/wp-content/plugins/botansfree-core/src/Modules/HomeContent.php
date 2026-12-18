<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Texts of the home page sections, editable in «BotansFree → Настройки → Главная».
 * Bots, FAQ and reviews on the home page come from their own content types.
 */
final class HomeContent extends Module {

	public static function key(): string {
		return 'home';
	}

	public static function label(): string {
		return 'Тексты главной страницы';
	}

	public static function description(): string {
		return 'Заголовки, цифры, преимущества и этапы работы на главной.';
	}

	public static function required(): bool {
		return true;
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
	}

	public function tab( array $tabs ): array {
		$tabs['home'] = array(
			'title'  => 'Главная',
			'intro'  => 'Тексты блоков главной страницы. Боты, вопросы и отзывы редактируются в своих разделах меню «BotansFree».',
			'fields' => array(
				'intro_enabled'  => array( 'label' => 'Заставка при входе', 'type' => 'checkbox', 'default' => 1, 'text' => 'Показывать анимированный логотип при первом заходе (раз за сеанс)' ),
				'intro_tagline'  => array( 'label' => 'Подпись под логотипом в заставке', 'type' => 'text', 'default' => 'Telegram-боты под ключ' ),
				'hero_title'     => array( 'label' => 'Заголовок', 'type' => 'text', 'default' => 'Telegram-боты,' ),
				'hero_accent'    => array( 'label' => 'Заголовок — часть курсивом', 'type' => 'text', 'default' => 'которые работают за вас' ),
				'hero_text'      => array( 'label' => 'Подзаголовок', 'type' => 'textarea', 'rows' => 3, 'default' => 'Продают, записывают, отвечают и считают — круглосуточно. Пишем ботов под ключ: с вашей логикой, интеграциями и кодом, который остаётся у вас.' ),
				'hero_cta'       => array( 'label' => 'Главная кнопка', 'type' => 'text', 'default' => 'Обсудить проект' ),
				'hero_cta_2'     => array( 'label' => 'Вторая кнопка', 'type' => 'text', 'default' => 'Каталог ботов' ),
				'stats'          => array(
					'label'   => 'Цифры под заголовком',
					'type'    => 'lines',
					'rows'    => 4,
					'default' => "{bots} | {bots_word}\nот 1 300 ₽ | бот под ключ\nот 1 дня | до запуска",
					'help'    => 'Каждая строка: <code>значение | подпись</code>. <code>{bots}</code> и <code>{bots_word}</code> — число ботов в каталоге и слова «готовых ботов», считаются сами.',
				),
				'chat_demo'      => array(
					'label'   => 'Демо-диалог в первом экране',
					'type'    => 'lines',
					'rows'    => 6,
					'default' => "user: Здравствуйте! Хочу записаться на стрижку в субботу\nbot: Конечно! Свободно в 11:00, 14:30 и 17:00. Какое время удобно?\nuser: 14:30\nbot: Готово ✅ Записал вас на субботу, 14:30. Напомню за 2 часа до визита.",
					'help'    => 'Каждая строка начинается с <code>user:</code> или <code>bot:</code>.',
				),
				'integrations'   => array(
					'label'   => 'Строка интеграций',
					'type'    => 'lines',
					'rows'    => 4,
					'default' => "ЮKassa\namoCRM\nБитрикс24\nGoogle Таблицы\nOpenAI\nYandexGPT\n1С\nPostgreSQL\nTelegram Mini Apps\nTelegram Payments",
					'help'    => 'Одна интеграция — одна строка.',
				),
				'advantages'     => array(
					'label'   => 'Преимущества',
					'type'    => 'lines',
					'rows'    => 6,
					'default' => "Своя логика | Сложные сценарии, очереди, нестандартные решения: всё, что не умеют конструкторы.\nКод остаётся у вас | Дорабатывайте его с нами или с другим разработчиком. Подключаем CRM, платёжки, API и базы данных.\nПоддержка после запуска | Остаёмся на связи и дорабатываем бота, когда появляются новые задачи.\nСроки и смета заранее | Функционал, срок и стоимость фиксируем до начала работ.",
					'help'    => 'Каждая строка: <code>заголовок | описание</code>.',
				),
				'process'        => array(
					'label'   => 'Этапы работы',
					'type'    => 'lines',
					'rows'    => 6,
					'default' => "Знакомство | Рассказываете о задаче, мы подбираем сценарий или предлагаем свой. | 15 минут\nСмета и сроки | Фиксируем функционал, цену и дату запуска до начала работ. | 1 день\nРазработка | Пишем бота и показываем промежуточные версии, чтобы вы видели, как идёт работа. | от 1 дня\nЗапуск и поддержка | Размещаем на сервере, обучаем и остаёмся на связи. | всегда",
					'help'    => 'Каждая строка: <code>заголовок | описание | срок</code>.',
				),
				'cta_title'      => array( 'label' => 'Финальный блок — заголовок', 'type' => 'text', 'default' => 'Обсудим вашего бота?' ),
				'cta_text'       => array( 'label' => 'Финальный блок — текст', 'type' => 'textarea', 'rows' => 2, 'default' => 'Бесплатная консультация. Расскажите о задаче — ответим в течение суток и предложим решение.' ),
				'show_reviews'   => array( 'label' => 'Блок отзывов', 'type' => 'checkbox', 'default' => 1, 'text' => 'Показывать, если есть опубликованные отзывы' ),
			),
		);
		return $tabs;
	}
}
