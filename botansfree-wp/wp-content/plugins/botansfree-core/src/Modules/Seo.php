<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Built-in SEO: meta description, canonical, Open Graph / Twitter cards,
 * Schema.org JSON-LD (Organization, WebSite, Product+Offer for bots,
 * FAQPage, BreadcrumbList), per-page title/description fields and a
 * sitemap cleaned of private types. Switches itself off when Yoast SEO
 * or Rank Math is active, so they never fight.
 */
final class Seo extends Module {

	public static function key(): string {
		return 'seo';
	}

	public static function label(): string {
		return 'SEO';
	}

	public static function description(): string {
		return 'Мета-теги, Open Graph, микроразметка Schema.org, карта сайта.';
	}

	private static function external_seo_active(): bool {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_filter( 'wp_sitemaps_post_types', array( $this, 'sitemap_types' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( $this, 'sitemap_taxonomies' ) );
		add_filter( 'wp_sitemaps_add_provider', array( $this, 'sitemap_providers' ), 10, 2 );
		add_action( 'add_meta_boxes', array( $this, 'meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_action( 'template_redirect', array( $this, 'legacy_redirects' ), 0 );

		if ( self::external_seo_active() ) {
			return;
		}
		add_filter( 'pre_get_document_title', array( $this, 'title' ) );
		add_filter( 'document_title_separator', static fn() => '—' );
		add_action( 'wp_head', array( $this, 'head' ), 2 );
		add_filter( 'robots_txt', array( $this, 'robots' ), 10, 2 );
	}

	public function tab( array $tabs ): array {
		$tabs['seo'] = array(
			'title'  => 'SEO',
			'intro'  => self::external_seo_active() ? '<strong>Обнаружен Yoast SEO или Rank Math — встроенные мета-теги отключены, работает только карта сайта.</strong>' : 'Заголовок и описание отдельных страниц задаются в блоке «SEO» при редактировании.',
			'fields' => array(
				'seo_home_title'       => array( 'label' => 'Заголовок главной (title)', 'type' => 'text', 'default' => 'BotansFree — разработка Telegram-ботов под ключ' ),
				'seo_home_description' => array( 'label' => 'Описание главной', 'type' => 'textarea', 'rows' => 3, 'default' => 'Пишем Telegram-ботов под ключ: магазины, запись клиентов, ИИ-ассистенты, Mini Apps и интеграции с CRM. Код остаётся у вас, сроки и смета — до старта.' ),
				'seo_og_image'         => array( 'label' => 'Картинка для соцсетей', 'type' => 'image', 'help' => '1200×630. По умолчанию — логотип.' ),
				'seo_city'             => array( 'label' => 'Город (для микроразметки)', 'type' => 'text' ),
				'seo_verify_yandex'    => array( 'label' => 'Код подтверждения Яндекс.Вебмастера', 'type' => 'text', 'help' => 'Только значение content из мета-тега.' ),
				'seo_verify_google'    => array( 'label' => 'Код подтверждения Google Search Console', 'type' => 'text' ),
			),
		);
		return $tabs;
	}

	/* ---- per-page fields --------------------------------------------- */

	public function meta_box(): void {
		foreach ( array( 'page', 'post', 'bf_bot' ) as $type ) {
			add_meta_box( 'bf_seo', 'SEO', array( $this, 'render_box' ), $type, 'normal', 'low' );
		}
	}

	public function render_box( \WP_Post $post ): void {
		wp_nonce_field( 'bf_seo', 'bf_seo_nonce' );
		$title = get_post_meta( $post->ID, '_bf_seo_title', true );
		$desc  = get_post_meta( $post->ID, '_bf_seo_description', true );
		?>
		<p><label for="bf_seo_title"><strong>Заголовок для поисковиков</strong></label>
		<input type="text" class="large-text" id="bf_seo_title" name="bf_seo_title" value="<?php echo esc_attr( $title ); ?>" maxlength="90" placeholder="<?php echo esc_attr( get_the_title( $post ) ); ?>"></p>
		<p><label for="bf_seo_description"><strong>Описание</strong> <span class="description">(до 160 символов)</span></label>
		<textarea class="large-text" rows="2" id="bf_seo_description" name="bf_seo_description" maxlength="300"><?php echo esc_textarea( $desc ); ?></textarea></p>
		<p><label><input type="checkbox" name="bf_seo_noindex" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_bf_seo_noindex', true ) ); ?>> Скрыть страницу от поисковиков</label></p>
		<?php
	}

	public function save( int $post_id ): void {
		if ( ! isset( $_POST['bf_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bf_seo_nonce'] ) ), 'bf_seo' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_bf_seo_title', sanitize_text_field( wp_unslash( $_POST['bf_seo_title'] ?? '' ) ) );
		update_post_meta( $post_id, '_bf_seo_description', sanitize_textarea_field( wp_unslash( $_POST['bf_seo_description'] ?? '' ) ) );
		update_post_meta( $post_id, '_bf_seo_noindex', ! empty( $_POST['bf_seo_noindex'] ) ? 1 : 0 );
	}

	/* ---- output -------------------------------------------------------- */

	public function title( string $title ): string {
		if ( is_front_page() ) {
			return (string) Settings::get( 'seo_home_title' );
		}
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), '_bf_seo_title', true );
			if ( $custom ) {
				return $custom;
			}
		}
		if ( is_post_type_archive( 'bf_bot' ) ) {
			return 'Каталог Telegram-ботов — ' . Settings::get( 'brand_name' );
		}
		if ( is_post_type_archive( 'bf_faq' ) ) {
			return 'Частые вопросы — ' . Settings::get( 'brand_name' );
		}
		return $title;
	}

	public static function meta_description(): string {
		if ( is_front_page() ) {
			return (string) Settings::get( 'seo_home_description' );
		}
		if ( is_singular() ) {
			$id     = get_queried_object_id();
			$custom = get_post_meta( $id, '_bf_seo_description', true );
			if ( $custom ) {
				return $custom;
			}
			$post = get_post( $id );
			$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			return wp_trim_words( $text, 28, '…' );
		}
		if ( is_post_type_archive( 'bf_bot' ) || is_tax( 'bf_bot_cat' ) ) {
			return 'Готовые сценарии Telegram-ботов с ценами: магазины, запись, рассылки, ИИ-ассистенты, Mini Apps. Доработаем под вашу задачу.';
		}
		if ( is_post_type_archive( 'bf_faq' ) ) {
			return 'Ответы на частые вопросы о разработке Telegram-ботов: сроки, цены, оплата, поддержка и безопасность.';
		}
		return (string) get_bloginfo( 'description' );
	}

	private static function canonical(): string {
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		if ( is_singular() ) {
			return (string) wp_get_canonical_url();
		}
		if ( is_post_type_archive() ) {
			return (string) get_post_type_archive_link( get_query_var( 'post_type' ) ?: get_queried_object()->name );
		}
		if ( is_tax() || is_category() || is_tag() ) {
			return (string) get_term_link( get_queried_object() );
		}
		return '';
	}

	private static function image(): string {
		if ( is_singular() && has_post_thumbnail() ) {
			return (string) get_the_post_thumbnail_url( null, 'large' );
		}
		$id = (int) Settings::get( 'seo_og_image' );
		if ( $id ) {
			return (string) wp_get_attachment_image_url( $id, 'large' );
		}
		return (string) apply_filters( 'botansfree/default_og_image', '' );
	}

	public function head(): void {
		$desc      = self::meta_description();
		$canonical = self::canonical();
		$image     = self::image();
		$title     = wp_get_document_title();

		if ( is_singular() && get_post_meta( get_queried_object_id(), '_bf_seo_noindex', true ) ) {
			echo '<meta name="robots" content="noindex, follow">' . "\n";
		}
		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		// Singular canonicals are printed by WordPress core (rel_canonical).
		if ( $canonical && ! is_singular() ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canonical ) );
		}
		$og = array(
			'og:type'        => is_singular( array( 'post' ) ) ? 'article' : 'website',
			'og:site_name'   => Settings::get( 'brand_name' ),
			'og:locale'      => str_replace( '-', '_', get_bloginfo( 'language' ) ),
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $canonical,
			'og:image'       => $image,
			'twitter:card'   => $image ? 'summary_large_image' : 'summary',
		);
		foreach ( $og as $property => $content ) {
			if ( $content ) {
				$attr = str_starts_with( $property, 'twitter:' ) ? 'name' : 'property';
				printf( '<meta %s="%s" content="%s">' . "\n", $attr, esc_attr( $property ), esc_attr( $content ) );
			}
		}
		if ( $v = Settings::get( 'seo_verify_yandex' ) ) {
			printf( '<meta name="yandex-verification" content="%s">' . "\n", esc_attr( $v ) );
		}
		if ( $v = Settings::get( 'seo_verify_google' ) ) {
			printf( '<meta name="google-site-verification" content="%s">' . "\n", esc_attr( $v ) );
		}

		foreach ( $this->schema() as $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		}
	}

	private function schema(): array {
		$brand = (string) Settings::get( 'brand_name' );
		$same  = array_filter(
			array(
				Settings::get( 'telegram_username' ) ? 'https://t.me/' . Settings::get( 'telegram_username' ) : '',
				Settings::get( 'channel' ) ? 'https://t.me/' . Settings::get( 'channel' ) : '',
			)
		);
		$org = array_filter(
			array(
				'@type'     => 'Organization',
				'@id'       => home_url( '/#organization' ),
				'name'      => $brand,
				'url'       => home_url( '/' ),
				'logo'      => apply_filters( 'botansfree/logo_url', '' ),
				'email'     => Settings::get( 'email' ),
				'telephone' => Settings::get( 'phone' ),
				'sameAs'    => array_values( $same ),
				'address'   => Settings::get( 'seo_city' ) ? array( '@type' => 'PostalAddress', 'addressLocality' => Settings::get( 'seo_city' ) ) : null,
			)
		);
		$graphs = array();

		if ( is_front_page() ) {
			$graphs[] = array(
				'@context' => 'https://schema.org',
				'@graph'   => array(
					$org,
					array(
						'@type'     => 'WebSite',
						'@id'       => home_url( '/#website' ),
						'url'       => home_url( '/' ),
						'name'      => $brand,
						'publisher' => array( '@id' => home_url( '/#organization' ) ),
						'inLanguage' => get_bloginfo( 'language' ),
					),
				),
			);
		}

		if ( is_singular( 'bf_bot' ) ) {
			$bot      = ContentTypes::bot();
			$product  = array(
				'@context'    => 'https://schema.org',
				'@type'       => 'Product',
				'name'        => $bot['title'],
				'description' => self::meta_description(),
				'brand'       => array( '@type' => 'Brand', 'name' => $brand ),
				'url'         => $bot['url'],
			);
			if ( has_post_thumbnail() ) {
				$product['image'] = get_the_post_thumbnail_url( null, 'large' );
			}
			if ( $bot['price'] > 0 ) {
				$product['offers'] = array(
					'@type'         => 'Offer',
					'price'         => $bot['price'],
					'priceCurrency' => 'RUB',
					'availability'  => 'https://schema.org/InStock',
					'url'           => $bot['url'],
					'seller'        => array( '@id' => home_url( '/#organization' ) ),
				);
			}
			$graphs[] = $product;
			$graphs[] = self::breadcrumbs(
				array(
					array( 'Каталог', (string) get_post_type_archive_link( 'bf_bot' ) ),
					array( $bot['title'], $bot['url'] ),
				)
			);
		}

		if ( is_post_type_archive( 'bf_faq' ) || is_front_page() ) {
			$args = array(
				'post_type'      => 'bf_faq',
				'posts_per_page' => is_front_page() ? 6 : 100,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
			);
			if ( is_front_page() ) {
				$args['meta_key']   = '_bf_featured'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery
			}
			$faq = get_posts( $args );
			if ( $faq ) {
				$graphs[] = array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'mainEntity' => array_map(
						static fn( $q ) => array(
							'@type'          => 'Question',
							'name'           => $q->post_title,
							'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $q->post_content ) ),
						),
						$faq
					),
				);
			}
		}

		return apply_filters( 'botansfree/schema', $graphs );
	}

	private static function breadcrumbs( array $items ): array {
		$list = array(
			array( 'Главная', home_url( '/' ) ),
		);
		$list = array_merge( $list, $items );
		return array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array_map(
				static fn( $i, $item ) => array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => $item[0],
					'item'     => $item[1],
				),
				array_keys( $list ),
				$list
			),
		);
	}

	/* ---- addresses of the old static site ------------------------------- */

	/**
	 * The previous botansfree.ru was a static site (index.html, catalog.html,
	 * bot.html?bot=… and so on). Its addresses lead permanently (301) to the
	 * matching new pages, so bookmarks, links in Telegram and search rankings
	 * keep working.
	 */
	public function legacy_redirects(): void {
		if ( ! is_404() && ! is_front_page() ) {
			return;
		}
		$path = strtolower( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$page = trim( (string) $path, '/' );
		if ( ! str_ends_with( $page, '.html' ) ) {
			return;
		}

		$target = '';
		switch ( $page ) {
			case 'index.html':
				$target = home_url( '/' );
				break;
			case 'catalog.html':
				$target = (string) get_post_type_archive_link( 'bf_bot' );
				break;
			case 'faq.html':
				$target = (string) get_post_type_archive_link( 'bf_faq' );
				break;
			case 'contacts.html':
				$contacts = get_page_by_path( 'contacts' );
				$target   = $contacts ? (string) get_permalink( $contacts ) : home_url( '/' );
				break;
			case 'vpn.html':
				$target = home_url( '/' ); // The VPN offer is no longer on the site.
				break;
			case 'bot.html':
				// Old ?bot= keys → catalog slugs.
				$map = array(
					'archiver'   => 'bot-archiver',
					'ai'         => 'ai-bot',
					'shop'       => 'shop-bot',
					'support'    => 'support-bot',
					'booking'    => 'booking-bot',
					'broadcast'  => 'mailing-bot',
					'paywall'    => 'channel-access',
					'moderator'  => 'moderator',
					'community'  => 'gamification',
					'monitoring' => 'monitoring',
					'docs'       => 'doc-ai',
					'miniapp'    => 'mini-app',
				);
				$key    = isset( $_GET['bot'] ) ? sanitize_key( wp_unslash( $_GET['bot'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$bot    = isset( $map[ $key ] ) ? get_page_by_path( $map[ $key ], OBJECT, 'bf_bot' ) : null;
				$target = $bot ? (string) get_permalink( $bot ) : (string) get_post_type_archive_link( 'bf_bot' );
				break;
		}

		if ( $target ) {
			wp_safe_redirect( $target, 301, 'BotansFree' );
			exit;
		}
	}

	/* ---- sitemap & robots -------------------------------------------- */

	public function sitemap_types( array $types ): array {
		unset( $types['bf_faq'], $types['attachment'] );
		return $types;
	}

	public function sitemap_taxonomies( array $taxonomies ): array {
		return array_intersect_key( $taxonomies, array_flip( array( 'bf_bot_cat', 'category' ) ) );
	}

	public function sitemap_providers( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	}

	public function robots( string $output, $public ): string {
		if ( ! $public ) {
			return $output;
		}
		$output  = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /wp-json/\nDisallow: /?s=\nDisallow: /search/\n";
		$output .= "\nSitemap: " . home_url( '/wp-sitemap.xml' ) . "\n";
		return $output;
	}
}
