<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Яндекс Метрика, Google Analytics 4 and custom code snippets.
 * Sent leads become goals automatically: the theme dispatches a
 * `bf:lead` DOM event and this module forwards it to the counters.
 */
final class Analytics extends Module {

	public static function key(): string {
		return 'analytics';
	}

	public static function label(): string {
		return 'Аналитика';
	}

	public static function description(): string {
		return 'Яндекс Метрика, Google Analytics, цели на отправку заявки.';
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_action( 'wp_head', array( $this, 'head' ), 20 );
		add_action( 'wp_footer', array( $this, 'footer' ), 50 );
	}

	public function tab( array $tabs ): array {
		$tabs['analytics'] = array(
			'title'  => 'Аналитика',
			'intro'  => 'Отправка формы засчитывается как цель <code>lead</code> (Метрика) и событие <code>generate_lead</code> (GA4). Счётчики не загружаются для администраторов.',
			'fields' => array(
				'metrika_id'  => array( 'label' => 'Яндекс Метрика — номер счётчика', 'type' => 'text' ),
				'ga4_id'      => array( 'label' => 'Google Analytics 4 — Measurement ID', 'type' => 'text', 'help' => 'Вида G-XXXXXXX.' ),
				'head_code'   => array( 'label' => 'Свой код в <head>', 'type' => 'code', 'help' => 'Пиксели и проверочные скрипты. Сохраняется как есть — только для администраторов.' ),
			),
		);
		return $tabs;
	}

	private static function skip(): bool {
		return is_admin() || current_user_can( 'manage_options' ) || is_preview();
	}

	public function head(): void {
		$raw = (string) Settings::get( 'head_code' );
		if ( ! self::skip() && '' !== trim( $raw ) ) {
			echo "\n" . $raw . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-only raw code.
		}
	}

	public function footer(): void {
		if ( self::skip() ) {
			return;
		}
		$ym = preg_replace( '/\D+/', '', (string) Settings::get( 'metrika_id' ) );
		$ga = preg_replace( '/[^A-Z0-9-]/', '', strtoupper( (string) Settings::get( 'ga4_id' ) ) );

		if ( $ym ) {
			?>
<script>
(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,"script","https://mc.yandex.ru/metrika/tag.js","ym");
ym(<?php echo (int) $ym; ?>,"init",{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:true});
document.addEventListener("bf:lead",function(){ym(<?php echo (int) $ym; ?>,"reachGoal","lead");});
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/<?php echo (int) $ym; ?>" style="position:absolute;left:-9999px" alt=""></div></noscript>
			<?php
		}
		if ( $ga ) {
			?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $ga ); ?>"></script>
<script>
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","<?php echo esc_js( $ga ); ?>");
document.addEventListener("bf:lead",function(){gtag("event","generate_lead");});
</script>
			<?php
		}
	}
}
