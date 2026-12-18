<?php
/**
 * Content changes that come with version 1.4.0: ten more bots in the catalog.
 * Runs once (option bf_update_1_4_0), so bots deleted later do not come back.
 *
 *   wp eval-file scripts/updates/1.4.0.php
 */

defined( 'ABSPATH' ) || exit;

if ( ! get_option( 'bf_update_1_4_0' ) && is_readable( __DIR__ . '/../content/bots-2026-12.json' ) ) {
	$new_bots = json_decode( (string) file_get_contents( __DIR__ . '/../content/bots-2026-12.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$order    = 20;
	foreach ( (array) $new_bots as $b ) {
		$order++;
		if ( get_page_by_path( $b['slug'], OBJECT, 'bf_bot' ) ) {
			continue;
		}
		$people = implode( '', array_map( static fn( $w ) => '<!-- wp:list-item --><li>' . esc_html( $w ) . '</li><!-- /wp:list-item -->', $b['for'] ) );
		$id     = wp_insert_post(
			array(
				'post_type'    => 'bf_bot',
				'post_status'  => 'publish',
				'post_title'   => $b['title'],
				'post_name'    => $b['slug'],
				'post_excerpt' => $b['excerpt'],
				'post_content' => '<!-- wp:heading --><h2 class="wp-block-heading">Для кого</h2><!-- /wp:heading -->' . "\n\n" . '<!-- wp:list {"className":"bot-audience"} --><ul class="wp-block-list bot-audience">' . $people . '</ul><!-- /wp:list -->',
				'menu_order'   => $order,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		wp_set_object_terms( $id, $b['category'], 'bf_bot_cat' );
		preg_match_all( '/\|\s*(\d+)\s*\|\s*(\d+)\s*\|/', $b['tiers'], $m );
		$days = min( array_map( 'intval', $m[2] ) );
		update_post_meta( $id, '_bf_icon', $b['icon'] );
		update_post_meta( $id, '_bf_features', implode( "\n", $b['features'] ) );
		update_post_meta( $id, '_bf_tiers', $b['tiers'] );
		update_post_meta( $id, '_bf_addons', $b['addons'] );
		update_post_meta( $id, '_bf_price', min( array_map( 'intval', $m[1] ) ) );
		update_post_meta( $id, '_bf_timeline', 'от ' . $days . ' ' . ( 1 === $days ? 'дня' : 'дней' ) );
		if ( $b['badge'] ) {
			update_post_meta( $id, '_bf_badge', $b['badge'] );
		}
		if ( $b['featured'] ) {
			update_post_meta( $id, '_bf_featured', true );
		}
	}

	// The gamification bot is not the newest any more.
	$game = get_page_by_path( 'gamification', OBJECT, 'bf_bot' );
	if ( $game && 'Новинка' === get_post_meta( $game->ID, '_bf_badge', true ) ) {
		delete_post_meta( $game->ID, '_bf_badge' );
	}
	// Models the AI bot can work with, as shown on its card.
	$ai = get_page_by_path( 'ai-bot', OBJECT, 'bf_bot' );
	if ( $ai ) {
		$features = (string) get_post_meta( $ai->ID, '_bf_features', true );
		if ( ! str_contains( $features, 'Qwen' ) ) {
			update_post_meta( $ai->ID, '_bf_features', trim( $features ) . "\nМодель на выбор: ChatGPT, Claude, Gemini, Qwen или YandexGPT" );
		}
	}
	// «Срок» next to «от … ₽»: both now belong to the cheapest tier. Only values
	// that were counted from the last tier are changed, not the owner's own words.
	foreach ( get_posts( array( 'post_type' => 'bf_bot', 'numberposts' => -1 ) ) as $bot ) {
		if ( ! preg_match_all( '/\|\s*\d+\s*\|\s*(\d+)\s*\|/', (string) get_post_meta( $bot->ID, '_bf_tiers', true ), $m ) ) {
			continue;
		}
		$word = static fn( int $n ): string => 'от ' . $n . ' ' . ( 1 === $n % 10 && 11 !== $n % 100 ? 'дня' : 'дней' );
		if ( get_post_meta( $bot->ID, '_bf_timeline', true ) === $word( (int) end( $m[1] ) ) ) {
			update_post_meta( $bot->ID, '_bf_timeline', $word( min( array_map( 'intval', $m[1] ) ) ) );
		}
	}
	update_option( 'bf_update_1_4_0', 1, false );
}
