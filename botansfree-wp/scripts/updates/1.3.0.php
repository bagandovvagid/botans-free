<?php
/**
 * Content changes that come with version 1.3.0. Safe to run again.
 *
 *   wp eval-file scripts/updates/1.3.0.php
 */

defined( 'ABSPATH' ) || exit;

// The owner asked to remove the «Сообщение отредактировано» screenshot everywhere.
$shots = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_bf_source_file', 'meta_value' => 'archiver-edited.png', 'numberposts' => -1, 'fields' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
foreach ( $shots as $shot_id ) {
	$pages = get_posts( array( 'post_type' => array( 'bf_bot', 'page', 'post' ), 'post_status' => 'any', 's' => 'wp-image-' . $shot_id, 'numberposts' => -1 ) );
	foreach ( $pages as $page ) {
		$content = preg_replace( '/<!-- wp:image \{"id":' . (int) $shot_id . '\b.*?<!-- \/wp:image -->\s*/s', '', $page->post_content );
		if ( null !== $content && $content !== $page->post_content ) {
			wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ) );
		}
	}
	wp_delete_attachment( $shot_id, true );
}
