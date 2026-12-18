<?php
/**
 * Small helpers used by templates. Every one of them degrades gracefully
 * when the BotansFree Core plugin is switched off.
 */

defined( 'ABSPATH' ) || exit;

/** Read a site setting (from the plugin) with a fallback. */
function bf_get( string $key, $fallback = '' ) {
	if ( function_exists( 'bf_option' ) ) {
		$value = bf_option( $key, $fallback );
		return ( '' === $value || null === $value ) ? $fallback : $value;
	}
	return $fallback;
}

/** "value | label" rows from a multi-line setting. */
function bf_rows( string $key, string $fallback = '' ): array {
	$raw  = (string) bf_get( $key, $fallback );
	$rows = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ) );
	return array_values( array_map( static fn( $r ) => array_map( 'trim', explode( '|', $r ) ), $rows ) );
}

function bf_brand(): string {
	return (string) bf_get( 'brand_name', 'BotansFree' );
}

/** https://t.me/<username> for a username setting. */
function bf_tg_url( string $setting = 'telegram_username', string $fallback = 'botansfree_person' ): string {
	$user = ltrim( (string) bf_get( $setting, $fallback ), '@' );
	return $user ? 'https://t.me/' . rawurlencode( $user ) : '';
}

/** Link to the assistant bot; $start tells the bot where the visitor came from. */
function bf_bot_chat_url( string $start = 'site' ): string {
	$url   = bf_tg_url( 'support_bot', 'botansfree_bot' );
	$start = substr( preg_replace( '/[^A-Za-z0-9_-]/', '', $start ), 0, 64 );
	return $start ? add_query_arg( 'start', $start, $url ) : $url;
}

function bf_price( float $price, bool $from = true ): string {
	if ( $price <= 0 ) {
		return __( 'по запросу', 'botansfree' );
	}
	$formatted = number_format( $price, 0, ',', "\u{00A0}" ) . "\u{00A0}₽";
	return $from ? 'от' . "\u{00A0}" . $formatted : $formatted;
}

/** Bot data array (works without the plugin, with fewer fields). */
function bf_bot( $post = null ): array {
	if ( class_exists( '\BotansFree\Core\Modules\ContentTypes' ) ) {
		return \BotansFree\Core\Modules\ContentTypes::bot( $post );
	}
	$post = get_post( $post );
	return array(
		'id'         => $post->ID,
		'title'      => get_the_title( $post ),
		'excerpt'    => get_the_excerpt( $post ),
		'url'        => get_permalink( $post ),
		'price'      => 0,
		'prepayment' => 0,
		'timeline'   => '',
		'badge'      => '',
		'icon'       => 'bot',
		'features'   => array(),
		'demo_url'   => '',
		'featured'   => false,
		'categories' => array(),
	);
}

function bf_can_pay( int $bot_id ): bool {
	return class_exists( '\BotansFree\Core\Modules\Payments' )
		&& \BotansFree\Core\Plugin::is_enabled( \BotansFree\Core\Modules\Payments::class )
		&& \BotansFree\Core\Modules\Payments::available_for( $bot_id );
}

function bf_privacy_url(): string {
	if ( class_exists( '\BotansFree\Core\Modules\Leads' ) ) {
		return \BotansFree\Core\Modules\Leads::privacy_url();
	}
	return (string) get_privacy_policy_url();
}

function bf_lead_topics(): array {
	if ( class_exists( '\BotansFree\Core\Modules\Leads' ) ) {
		return \BotansFree\Core\Modules\Leads::topics();
	}
	return array( 'Заказать бота', 'Консультация', 'Другое' );
}

/** Are client accounts switched on? */
function bf_accounts_enabled(): bool {
	return class_exists( '\BotansFree\Core\Modules\Cabinet' ) && \BotansFree\Core\Plugin::is_enabled( \BotansFree\Core\Modules\Cabinet::class );
}

/** Is the lead form backend available? */
function bf_forms_enabled(): bool {
	return class_exists( '\BotansFree\Core\Modules\Leads' ) && \BotansFree\Core\Plugin::is_enabled( \BotansFree\Core\Modules\Leads::class );
}

function bf_img( string $file ): string {
	return BF_THEME_URI . '/assets/img/' . $file;
}

/** Headings from the settings. *Asterisks* used to mark an italic accent; old texts may still have them. */
function bf_accent( string $text ): string {
	return esc_html( preg_replace( '/\*(.+?)\*/u', '$1', $text ) );
}

/** Russian plural: bf_plural( 5, 'день', 'дня', 'дней' ) → «дней». */
function bf_plural( int $n, string $one, string $few, string $many ): string {
	$n10  = $n % 10;
	$n100 = $n % 100;
	if ( 1 === $n10 && 11 !== $n100 ) {
		return $one;
	}
	if ( $n10 >= 2 && $n10 <= 4 && ( $n100 < 12 || $n100 > 14 ) ) {
		return $few;
	}
	return $many;
}
