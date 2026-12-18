<?php
/**
 * Starter content: catalog, FAQ, pages, menus and site options.
 * Safe to run again — existing items (matched by slug) are left alone.
 *
 *     wp eval-file scripts/seed.php
 */

defined( 'ABSPATH' ) || exit;

// ---- Site options -------------------------------------------------------
update_option( 'blogname', 'BotansFree' );
update_option( 'blogdescription', 'Разработка Telegram-ботов под ключ' );
update_option( 'timezone_string', 'Europe/Moscow' );
update_option( 'date_format', 'j F Y' );
update_option( 'time_format', 'H:i' );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );
update_option( 'blog_public', 1 );

global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );

// ---- Taxonomy terms -----------------------------------------------------
function bf_seed_term( string $name, string $slug, string $tax, int $order = 0 ): int {
	$term = get_term_by( 'slug', $slug, $tax );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$created = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
	return is_wp_error( $created ) ? 0 : (int) $created['term_id'];
}

$bot_cats = array(
	'business'  => 'Бизнес',
	'sales'     => 'Продажи',
	'support'   => 'Поддержка',
	'marketing' => 'Маркетинг',
	'utils'     => 'Утилиты',
);
foreach ( $bot_cats as $slug => $name ) {
	bf_seed_term( $name, $slug, 'bf_bot_cat' );
}

$faq_cats = array(
	'general' => 'Общие вопросы',
	'build'   => 'Создание бота',
	'price'   => 'Оплата и цены',
	'help'    => 'Техподдержка',
	'integr'  => 'Интеграции',
	'sec'     => 'Безопасность',
);
foreach ( $faq_cats as $slug => $name ) {
	bf_seed_term( $name, $slug, 'bf_faq_cat' );
}

// ---- Bots ---------------------------------------------------------------
$bots = array(
	array( 'bot-archiver', 'Бот-архиватор', 'utils', 4500, 'archive', 'Хит', true, 'от 3 дней',
		'Восстановление удалённых сообщений, архив медиа и история диалогов.',
		"Сохраняет сообщения, которые собеседник удалил или изменил\nАрхивирует фото, видео и голосовые из переписки\nСохраняет самоуничтожающиеся медиа\nПоиск по истории диалогов\nРаботает через официальный Telegram Business API" ),
	array( 'ai-bot', 'ИИ-бот', 'support', 5500, 'sparkles', 'ИИ', true, 'от 5 дней',
		'Отвечает клиентам на базе нейросети круглосуточно и учится на ваших материалах.',
		"Отвечает на вопросы клиентов 24/7\nОбучается на вашем прайсе, FAQ и документах\nПередаёт сложные диалоги менеджеру\nПоддержка ChatGPT, YandexGPT и других моделей\nИстория диалогов и аналитика вопросов" ),
	array( 'mini-app', 'Mini App', 'business', 15000, 'smartphone', '', true, 'от 2 недель',
		'Полноценное приложение внутри Telegram: кнопки, карточки, каталоги.',
		"Интерфейс приложения прямо в Telegram — без установки\nКаталог, карточки товаров, фильтры и корзина\nАвторизация через Telegram в один тап\nОплата через Telegram Payments или ЮKassa\nАдминка для управления контентом" ),
	array( 'shop-bot', 'Бот-магазин', 'sales', 7500, 'shopping-bag', '', true, 'от 1 недели',
		'Витрина, корзина и оплата прямо в чате — без сайта и приложения.',
		"Каталог товаров с фото, ценами и категориями\nКорзина и оформление заказа в чате\nОнлайн-оплата и уведомления о заказах\nУправление товарами без программиста\nВыгрузка заказов в таблицу или CRM" ),
	array( 'support-bot', 'Бот поддержки', 'support', 2500, 'headset', '', true, 'от 2 дней',
		'Первая линия поддержки, которая отвечает мгновенно и ничего не теряет.',
		"Мгновенные ответы на частые вопросы\nПриём обращений и передача оператору\nНумерация и статусы обращений\nУведомления команде в рабочий чат" ),
	array( 'booking-bot', 'Бот записи', 'sales', 4500, 'calendar', '', true, 'от 3 дней',
		'Клиенты записываются сами — без звонков, ожиданий и «перезвоните позже».',
		"Онлайн-запись на свободные слоты\nНапоминания клиентам перед визитом\nПеренос и отмена записи в пару нажатий\nРасписание нескольких мастеров или кабинетов\nСинхронизация с Google Календарём" ),
	array( 'mailing-bot', 'Бот рассылок', 'marketing', 3500, 'megaphone', '', false, 'от 3 дней',
		'Доносит нужное сообщение до нужных людей — вовремя и без ручной работы.',
		"Рассылки по всей базе или по сегментам\nОтложенная отправка по расписанию\nКнопки, фото и видео в сообщениях\nСтатистика доставки и переходов" ),
	array( 'channel-access', 'Продажа доступа к каналу', 'sales', 5000, 'key', '', false, 'от 4 дней',
		'Продаёт подписку на закрытый канал и сам следит за сроками доступа.',
		"Оплата подписки прямо в боте\nАвтоматическая выдача ссылки-приглашения\nНапоминания о продлении и удаление после окончания срока\nНесколько тарифов и промокоды" ),
	array( 'moderator', 'Модератор чата', 'utils', 2500, 'shield', '', false, 'от 2 дней',
		'Держит порядок круглосуточно: спам исчезает, нарушители получают своё.',
		"Удаление спама, ссылок и запрещённых слов\nКапча для новых участников\nПредупреждения, мут и бан по правилам\nЖурнал действий модерации" ),
	array( 'gamification', 'Геймификация сообщества', 'marketing', 5500, 'trophy', 'Новинка', false, 'от 1 недели',
		'Превращает чат в игру: баллы, уровни и награды за активность.',
		"Баллы за сообщения, реакции и приглашения\nУровни, звания и рейтинг участников\nНаграды и розыгрыши для активных\nЕженедельные итоги в чате" ),
	array( 'monitoring', 'Мониторинг и сбор данных', 'business', 7500, 'radar', '', false, 'от 1 недели',
		'Следит за нужными сайтами вместо вас и присылает только подходящее.',
		"Отслеживание цен, объявлений и новостей\nГибкие фильтры — только нужное\nМгновенные уведомления в Telegram\nВыгрузка собранных данных в таблицу" ),
	array( 'doc-ai', 'ИИ-обработка документов', 'business', 10000, 'file-scan', 'ИИ', false, 'от 2 недель',
		'Фото документа — бот распознаёт данные и заполняет шаблон сам.',
		"Распознавание текста с фото и сканов\nИзвлечение нужных полей в структуру\nЗаполнение шаблонов документов\nПроверка данных и отправка результата" ),
);

foreach ( $bots as $order => [ $slug, $title, $cat, $price, $icon, $badge, $featured, $timeline, $excerpt, $features ] ) {
	if ( get_page_by_path( $slug, OBJECT, 'bf_bot' ) ) {
		continue;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'bf_bot',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_excerpt' => $excerpt,
			'menu_order'   => $order,
		)
	);
	if ( is_wp_error( $id ) ) {
		continue;
	}
	wp_set_object_terms( $id, $cat, 'bf_bot_cat' );
	update_post_meta( $id, '_bf_price', $price );
	update_post_meta( $id, '_bf_icon', $icon );
	update_post_meta( $id, '_bf_timeline', $timeline );
	update_post_meta( $id, '_bf_features', $features );
	if ( $badge ) {
		update_post_meta( $id, '_bf_badge', $badge );
	}
	if ( $featured ) {
		update_post_meta( $id, '_bf_featured', true );
	}
}

// ---- FAQ ----------------------------------------------------------------
$faq = array(
	array( 'general', true, 'Что такое Telegram-бот?', 'Программа внутри Telegram, которая общается с людьми вместо вас: отвечает на вопросы, принимает заказы, записывает на приём, ведёт рассылки. Клиенту не нужно ничего устанавливать — он просто пишет в чат.' ),
	array( 'general', false, 'Чем бот под ключ лучше конструктора?', 'Конструктор ограничен готовыми блоками: нестандартную логику, сложные интеграции и собственную базу в него не заложить. Бот под ключ пишется под вашу задачу, а код остаётся у вас — его можно дорабатывать, не спрашивая разрешения у платформы.' ),
	array( 'general', false, 'Мне нужен бот, но я не знаю какой. Поможете?', 'Да, это обычная ситуация. Опишите задачу простыми словами — что отнимает время или теряется. Подберём подходящий сценарий из каталога либо предложим собрать свой. Консультация бесплатная.' ),
	array( 'build', true, 'Сколько времени занимает создание бота?', 'Простой бот — около суток. Средний по сложности — 2–3 дня. Проекты с интеграциями и своей базой обсуждаем отдельно: срок называем до старта работ, вместе со сметой.' ),
	array( 'build', true, 'Можно ли внести изменения в готовый бот?', 'Да, в любой момент. Код остаётся у вас, поэтому дорабатывать бота можно и с нами, и силами другого разработчика.' ),
	array( 'build', false, 'Что нужно от меня для старта?', 'Описание задачи и материалы, с которыми бот будет работать: прайс, список услуг, частые вопросы. Всё остальное — регистрацию бота, сервер, настройку — берём на себя.' ),
	array( 'price', false, 'Сколько стоит бот?', 'Мелкие задачи — от 500 ₽, готовые сценарии из каталога — от 2 500 ₽. Цена зависит от сложности логики и количества интеграций; точная сумма фиксируется до начала работ.' ),
	array( 'price', true, 'Какие способы оплаты вы принимаете?', 'Переводом по реквизитам — присылаем их в Telegram после согласования сметы. Если для бота включена онлайн-оплата, предоплату можно внести картой прямо на его странице.' ),
	array( 'price', false, 'Есть ли ежемесячная плата?', 'За самого бота — нет, разработка оплачивается один раз. Отдельно оплачивается только сервер, если бот должен работать круглосуточно и хранить данные.' ),
	array( 'help', true, 'Предоставляете ли вы техподдержку?', 'Да. После запуска остаёмся на связи: помогаем с настройкой, отвечаем на вопросы и дорабатываем бота по мере роста задач.' ),
	array( 'help', false, 'Что делать, если бот перестал работать?', 'Напишите в Telegram — разберёмся. Чаще всего дело в сервере или изменениях на стороне внешнего сервиса, и чинится это быстро.' ),
	array( 'integr', false, 'Можно ли интегрировать бота с другими сервисами?', 'Да: CRM, платёжные системы, Google-таблицы, базы данных, сторонние API. Если у сервиса есть открытый интерфейс — бота с ним свяжем.' ),
	array( 'sec', false, 'Как обеспечивается безопасность данных?', 'Данные хранятся на сервере, который принадлежит вам, — доступ только у вас. Ключи и токены не зашиваются в код, а лежат в защищённых настройках сервера.' ),
	array( 'sec', false, 'Бот-архиватор — это законно?', 'Бот работает через официальный Telegram Business API и получает доступ к переписке только после того, как владелец аккаунта сам подключил его в настройках Telegram. Это штатный механизм, а не обход ограничений. При работе с чувствительными данными стоит свериться с юристом под вашу юрисдикцию.' ),
);
foreach ( $faq as $order => [ $cat, $featured, $question, $answer ] ) {
	$exists = get_posts( array( 'post_type' => 'bf_faq', 'title' => $question, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $exists ) {
		continue;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'bf_faq',
			'post_status'  => 'publish',
			'post_title'   => $question,
			'post_content' => $answer,
			'menu_order'   => $order,
		)
	);
	if ( ! is_wp_error( $id ) ) {
		wp_set_object_terms( $id, $cat, 'bf_faq_cat' );
		if ( $featured ) {
			update_post_meta( $id, '_bf_featured', true );
		}
	}
}

// ---- Pages --------------------------------------------------------------
function bf_seed_page( string $slug, string $title, string $content = '', string $template = '', bool $noindex = false ): int {
	$page = get_page_by_path( $slug );
	if ( $page && 'publish' === $page->post_status ) {
		return (int) $page->ID;
	}
	if ( $page ) {
		// WordPress creates an unpublished «privacy-policy» draft on install: reuse and publish it.
		wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content ?: $page->post_content ) );
		return (int) $page->ID;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		)
	);
	if ( $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	if ( $noindex ) {
		update_post_meta( $id, '_bf_seo_noindex', 1 );
	}
	return (int) $id;
}

$contacts = bf_seed_page( 'contacts', 'Контакты', '', 'page-templates/contacts.php' );
bf_seed_page( 'payment', 'Оплата', '', 'page-templates/payment.php', true );

$privacy_text = <<<'HTML'
<!-- wp:paragraph -->
<p><strong>Внимание владельцу сайта:</strong> это шаблон. Перед запуском замените текст в [квадратных скобках] своими данными и при необходимости покажите политику юристу.</p>
<!-- /wp:paragraph -->
<!-- wp:heading --><h2>1. Кто обрабатывает данные</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Оператор персональных данных — [ФИО или наименование, ИНН], e-mail для связи: [e-mail]. Политика действует в отношении всей информации, которую оператор может получить о посетителях сайта [домен].</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>2. Какие данные мы получаем</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Имя, контакт для связи (Telegram, телефон или e-mail) и текст сообщения, которые вы указываете в форме заявки; e-mail для отправки чека при онлайн-оплате; обезличенные данные о посещениях сайта (cookies, сервисы веб-аналитики).</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>3. Зачем</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Чтобы ответить на заявку, подготовить смету, заключить и исполнить договор, принять оплату и отправить чек, а также улучшать работу сайта.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>4. Основания и сроки</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Данные обрабатываются с вашего согласия, которое вы даёте, отправляя форму, и для исполнения договора. Данные заявок хранятся не дольше [срок] или до отзыва согласия.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>5. Передача третьим лицам</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Данные не продаются и не передаются третьим лицам, кроме сервисов, без которых работа невозможна: хостинг [провайдер], платёжный сервис ЮKassa (при оплате), сервисы аналитики.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>6. Ваши права</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Вы можете запросить сведения о своих данных, их уточнение или удаление и отозвать согласие, написав на [e-mail]. Ответим в течение 10 рабочих дней.</p><!-- /wp:paragraph -->
HTML;
$privacy = bf_seed_page( 'privacy-policy', 'Политика конфиденциальности', $privacy_text );
update_option( 'wp_page_for_privacy_policy', $privacy );

// The default "Sample Page" and "Hello world" are not needed.
foreach ( array( get_page_by_path( 'sample-page' ), get_page_by_path( 'hello-world', OBJECT, 'post' ) ) as $sample ) {
	if ( $sample ) {
		wp_delete_post( $sample->ID, true );
	}
}

// ---- Menus --------------------------------------------------------------
function bf_seed_menu( string $name, string $location, array $items ): void {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		$menu_id = (int) $menu->term_id;
	} else {
		$menu_id = (int) wp_create_nav_menu( $name );
		foreach ( $items as $i => $item ) {
			wp_update_nav_menu_item( $menu_id, 0, $item + array( 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1 ) );
		}
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

$catalog_item = array( 'menu-item-title' => 'Каталог', 'menu-item-type' => 'post_type_archive', 'menu-item-object' => 'bf_bot' );
$faq_item     = array( 'menu-item-title' => 'FAQ', 'menu-item-type' => 'post_type_archive', 'menu-item-object' => 'bf_faq' );
$contact_item = array( 'menu-item-title' => 'Контакты', 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $contacts );

bf_seed_menu(
	'Главное меню',
	'primary',
	array(
		$catalog_item,
		array( 'menu-item-title' => 'Как работаем', 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/#process' ) ),
		$faq_item,
		$contact_item,
	)
);
bf_seed_menu(
	'Подвал',
	'footer',
	array(
		$catalog_item,
		array( 'menu-item-title' => 'Почему мы', 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/#why' ) ),
		$faq_item,
		$contact_item,
	)
);

// ---- Pricing (tiers and add-ons, ~15% below the internal price list) ----
// «название | цена | дней | что входит» and «название | цена | дней».
$pricing = array(
	'support-bot'    => array( "Эконом | 1300 | 1 | Ответы на частые вопросы, без приёма заявок\nСтандарт | 2100 | 2 | FAQ, приём заявок и передача менеджеру", "Несколько менеджеров с разделением по темам | 900 | 1\nСтатистика обращений | 700 | 1\nОценка ответов клиентами | 500 | 1" ),
	'moderator'      => array( "Эконом | 1300 | 1 | Стандартные правила: спам, мат, ссылки\nСтандарт | 2100 | 2 | Правила под ваш чат и градация наказаний", "Капча для новых участников | 600 | 1\nБелые списки | 400 | 0\nОтчёты админам о нарушениях | 700 | 1" ),
	'mailing-bot'    => array( "Эконом | 1700 | 1 | Рассылки по всей базе\nСтандарт | 2900 | 3 | Сегменты, отложенная отправка, кнопки и медиа", "Автоворонки | 1500 | 2\nДва варианта текста для сравнения | 600 | 1\nПодробная статистика по кампаниям | 800 | 1" ),
	'bot-archiver'   => array( "Эконом | 2500 | 2 | Текстовые сообщения, один чат\nСтандарт | 3800 | 3 | Удалённые и изменённые сообщения, история диалогов", "Архив медиа: фото, видео, голосовые | 1300 | 1\nНесколько чатов сразу | 800 | 1\nВыгрузка в удобных форматах | 600 | 1\nПоиск по ключевым словам | 700 | 1" ),
	'booking-bot'    => array( "Эконом | 2500 | 2 | Один специалист, одна услуга\nСтандарт | 3800 | 3 | Свободные окна, напоминания, перенос и отмена", "Несколько мастеров и услуг | 1500 | 2\nПредоплата при записи | 1200 | 1\nНесколько филиалов | 1300 | 1\nСинхронизация с Google Календарём | 1000 | 1" ),
	'channel-access' => array( "Эконом | 2900 | 2 | Один тариф, подтверждение оплаты вручную\nСтандарт | 4200 | 3 | Автоматическая оплата, выдача и отзыв доступа", "Несколько тарифов | 900 | 1\nПробный период | 600 | 1\nАвтопродление | 1000 | 1\nПромокоды и скидки | 700 | 1\nСтатистика подписок | 600 | 1" ),
	'ai-bot'         => array( "Эконом | 3400 | 3 | Ответы по списку вопросов, вежливый тон\nСтандарт | 4700 | 5 | Обучение на ваших материалах, передача менеджеру", "Большая база знаний: прайсы, регламенты, статьи | 1700 | 2\nПамять о каждом клиенте | 1200 | 1\nПонимание голосовых сообщений | 1000 | 1\nСбор контактов и заявок | 800 | 1" ),
	'gamification'   => array( "Эконом | 2900 | 3 | Баллы за сообщения и общий топ\nСтандарт | 4700 | 5 | Уровни, звания, рейтинг и награды", "Магазин наград за баллы | 1300 | 2\nСезоны с обнулением | 800 | 1\nКонкурсы и розыгрыши | 900 | 1\nЗащита от накрутки | 900 | 1" ),
	'shop-bot'       => array( "Эконом | 4200 | 4 | Небольшой каталог, заказ уходит менеджеру\nСтандарт | 6300 | 7 | Каталог, корзина, заказы и статусы", "Онлайн-оплата в боте | 1700 | 1\nПромокоды и скидки | 900 | 1\nУчёт остатков | 1000 | 1\nЗагрузка товаров из таблицы | 1000 | 1\nИстория заказов клиента | 700 | 1" ),
	'monitoring'     => array( "Эконом | 4200 | 4 | Одна площадка, один набор фильтров\nСтандарт | 6300 | 6 | Фильтры, отсев дублей, мгновенные уведомления", "Несколько площадок сразу | 2100 | 2\nИстория изменения цен | 1000 | 1\nОтчёты таблицей | 800 | 1\nНесколько наборов фильтров | 800 | 1" ),
	'doc-ai'         => array( "Эконом | 5900 | 7 | Один тип документа, один шаблон\nСтандарт | 8500 | 10 | Распознавание, извлечение полей и заполнение шаблонов", "Несколько типов документов | 2500 | 3\nСложные шаблоны с условиями | 1700 | 2\nПроверка данных на ошибки | 1300 | 2\nПакет документов одним архивом | 900 | 1" ),
	'mini-app'       => array( "Эконом | 8500 | 7 | Пара экранов: витрина и форма заявки\nСтандарт | 12900 | 12 | Каталог, карточки, корзина, адаптивный интерфейс", "Онлайн-оплата | 2500 | 2\nЛичный кабинет пользователя | 3400 | 3\nДополнительные экраны | 2500 | 3\nДизайн в фирменном стиле | 3400 | 3\nПрограмма лояльности | 2900 | 3" ),
);
foreach ( $pricing as $slug => [ $tiers, $addons ] ) {
	$bot = get_page_by_path( $slug, OBJECT, 'bf_bot' );
	if ( ! $bot || get_post_meta( $bot->ID, '_bf_tiers', true ) ) {
		continue;
	}
	update_post_meta( $bot->ID, '_bf_tiers', $tiers );
	update_post_meta( $bot->ID, '_bf_addons', $addons );
	preg_match_all( '/\|\s*(\d+)\s*\|/', $tiers, $m );
	update_post_meta( $bot->ID, '_bf_price', min( array_map( 'intval', $m[1] ) ) );
	$std_days = (int) ( preg_match( '/Стандарт \| \d+ \| (\d+)/u', $tiers, $d ) ? $d[1] : 0 );
	if ( $std_days ) {
		update_post_meta( $bot->ID, '_bf_timeline', 'от ' . $std_days . ' ' . ( 1 === $std_days % 10 && 11 !== $std_days % 100 ? 'дня' : 'дней' ) );
	}
}

// ---- Bot descriptions carried over from the old static site --------------
// scripts/content/bots.json + screenshots; runs once (option bf_old_content_v1).
if ( ! get_option( 'bf_old_content_v1' ) && is_readable( __DIR__ . '/content/bots.json' ) ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$old = json_decode( (string) file_get_contents( __DIR__ . '/content/bots.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions

	$import_image = static function ( string $file, string $alt, int $parent ): int {
		$found = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_bf_source_file', 'meta_value' => $file, 'numberposts' => 1, 'fields' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $found ) {
			return (int) $found[0];
		}
		$path = __DIR__ . '/content/' . $file;
		if ( ! is_readable( $path ) ) {
			return 0;
		}
		$upload = wp_upload_bits( $file, null, (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$type = wp_check_filetype( $upload['file'] );
		$id   = wp_insert_attachment( array( 'post_mime_type' => $type['type'], 'post_title' => $alt, 'post_status' => 'inherit' ), $upload['file'], $parent );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		update_post_meta( $id, '_bf_source_file', $file );
		return (int) $id;
	};

	foreach ( (array) $old as $slug => $data ) {
		$bot = get_page_by_path( $slug, OBJECT, 'bf_bot' );
		if ( ! $bot ) {
			continue;
		}
		$blocks = array();
		if ( ! empty( $data['about'] ) ) {
			$blocks[] = '<!-- wp:paragraph {"className":"bot-about"} --><p class="bot-about">' . esc_html( $data['about'] ) . '</p><!-- /wp:paragraph -->';
		}
		if ( ! empty( $data['forWhom'] ) ) {
			$blocks[] = '<!-- wp:heading --><h2 class="wp-block-heading">Для кого</h2><!-- /wp:heading -->';
			$items    = implode( '', array_map( static fn( $w ) => '<!-- wp:list-item --><li>' . esc_html( $w ) . '</li><!-- /wp:list-item -->', $data['forWhom'] ) );
			$blocks[] = '<!-- wp:list {"className":"bot-audience"} --><ul class="wp-block-list bot-audience">' . $items . '</ul><!-- /wp:list -->';
		}
		if ( ! empty( $data['examples']['items'] ) ) {
			$blocks[] = '<!-- wp:heading --><h2 class="wp-block-heading">Как это выглядит</h2><!-- /wp:heading -->';
			$blocks[] = '<!-- wp:paragraph --><p>' . esc_html( $data['examples']['intro'] ) . '</p><!-- /wp:paragraph -->';
			$figures  = '';
			foreach ( $data['examples']['items'] as $shot ) {
				$id = $import_image( $shot['file'], $shot['alt'], $bot->ID );
				if ( ! $id ) {
					continue;
				}
				$src      = wp_get_attachment_image_url( $id, 'large' );
				$figures .= '<!-- wp:image {"id":' . $id . ',"sizeSlug":"large"} --><figure class="wp-block-image size-large"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $shot['alt'] ) . '" class="wp-image-' . $id . '"/><figcaption class="wp-element-caption">' . esc_html( $shot['caption'] ) . '</figcaption></figure><!-- /wp:image -->';
			}
			$blocks[] = '<!-- wp:group {"className":"bot-shots"} --><div class="wp-block-group bot-shots">' . $figures . '</div><!-- /wp:group -->';
		}
		if ( ! empty( $data['demoText'] ) ) {
			$blocks[] = '<!-- wp:paragraph --><p>' . esc_html( $data['demoText'] ) . '</p><!-- /wp:paragraph -->';
		}
		if ( ! empty( $data['news'] ) ) {
			$blocks[] = '<!-- wp:paragraph --><p>' . wp_kses( $data['news'], array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ) . '</p><!-- /wp:paragraph -->';
		}
		$update = array( 'ID' => $bot->ID );
		if ( '' === trim( $bot->post_content ) && $blocks ) {
			$update['post_content'] = implode( "\n\n", $blocks );
		}
		if ( ! empty( $data['about'] ) ) {
			$update['post_excerpt'] = get_post_field( 'post_excerpt', $bot->ID ) ?: $data['about'];
		}
		wp_update_post( $update );
		// The owner's own wording of features replaces the starter text.
		if ( ! empty( $data['features'] ) ) {
			update_post_meta( $bot->ID, '_bf_features', implode( "\n", $data['features'] ) );
		}
		if ( ! empty( $data['demo'] ) ) {
			update_post_meta( $bot->ID, '_bf_demo_url', esc_url_raw( $data['demo'] ) );
		}
	}
	update_option( 'bf_old_content_v1', 1, false );
}

$calculator = bf_seed_page( 'calculator', 'Калькулятор стоимости', '', 'page-templates/calculator.php' );
bf_seed_page( 'account', 'Личный кабинет', '', 'page-templates/account.php', true );

// New lowest price in texts that still mention the old one.
$min_price = 0;
foreach ( get_posts( array( 'post_type' => 'bf_bot', 'numberposts' => -1, 'fields' => 'ids' ) ) as $bot_id ) {
	$p         = (int) get_post_meta( $bot_id, '_bf_price', true );
	$min_price = $p && ( ! $min_price || $p < $min_price ) ? $p : $min_price;
}
$min_label = 'от ' . number_format( $min_price, 0, ',', ' ' ) . ' ₽';
$current   = get_option( 'botansfree_settings', array() );
if ( ! empty( $current['stats'] ) && str_contains( $current['stats'], 'от 2 500 ₽' ) ) {
	$current['stats'] = str_replace( 'от 2 500 ₽', $min_label, $current['stats'] );
	update_option( 'botansfree_settings', $current );
}
$price_q = get_posts( array( 'post_type' => 'bf_faq', 'title' => 'Сколько стоит бот?', 'numberposts' => 1 ) );
if ( $price_q && str_contains( $price_q[0]->post_content, '2 500 ₽' ) ) {
	wp_update_post(
		array(
			'ID'           => $price_q[0]->ID,
			'post_content' => 'Мелкие задачи — от 500 ₽, готовые сценарии из каталога — ' . $min_label . '. Цена зависит от комплектации, интеграций и сроков — посчитать её за минуту можно в калькуляторе на сайте. Точная сумма фиксируется до начала работ.',
		)
	);
}

require __DIR__ . '/updates/1.2.0.php';
require __DIR__ . '/updates/1.3.0.php';
require __DIR__ . '/updates/1.4.0.php';

// Calculator in both menus (added once, right after «Каталог»).
foreach ( array( 'Главное меню', 'Подвал' ) as $menu_name ) {
	$menu = wp_get_nav_menu_object( $menu_name );
	if ( ! $menu ) {
		continue;
	}
	$items = wp_get_nav_menu_items( $menu->term_id );
	if ( array_filter( $items, static fn( $i ) => (int) $i->object_id === $calculator && 'page' === $i->object ) ) {
		continue;
	}
	foreach ( $items as $item ) {
		if ( $item->menu_order >= 2 ) {
			wp_update_nav_menu_item( $menu->term_id, $item->ID, array( 'menu-item-title' => $item->title, 'menu-item-url' => $item->url, 'menu-item-object' => $item->object, 'menu-item-object-id' => $item->object_id, 'menu-item-type' => $item->type, 'menu-item-status' => 'publish', 'menu-item-position' => $item->menu_order + 1 ) );
		}
	}
	wp_update_nav_menu_item( $menu->term_id, 0, array( 'menu-item-title' => 'Калькулятор', 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $calculator, 'menu-item-status' => 'publish', 'menu-item-position' => 2 ) );
}

// ---- Plugin settings (only fills empty values) --------------------------
$settings = get_option( 'botansfree_settings', array() );
$settings += array(
	'privacy_page'    => (string) $privacy,
	'payment_gateway' => 'none',
	'backup_schedule' => 'daily',
);
update_option( 'botansfree_settings', $settings );

flush_rewrite_rules();

WP_CLI::success( 'Starter content is in place.' );
