<?php
/**
 * Accordion of questions. Args: posts (WP_Post[]), open_first (bool).
 */

defined( 'ABSPATH' ) || exit;

$posts = $args['posts'] ?? array();
if ( ! $posts ) {
	return;
}
?>
<div class="faq">
	<?php foreach ( $posts as $i => $q ) :
		$cats = get_the_terms( $q, 'bf_faq_cat' );
		$slug = is_array( $cats ) ? $cats[0]->slug : '';
		?>
		<details class="faq__item reveal" id="q-<?php echo (int) $q->ID; ?>" data-cats="<?php echo esc_attr( $slug ); ?>" <?php echo ( ! empty( $args['open_first'] ) && 0 === $i ) ? 'open' : ''; ?>>
			<summary class="faq__q">
				<span><?php echo esc_html( get_the_title( $q ) ); ?></span>
				<span class="faq__toggle" aria-hidden="true"><?php echo bf_icon( 'plus' ); // phpcs:ignore ?></span>
			</summary>
			<div class="faq__a"><?php echo wp_kses_post( wpautop( $q->post_content ) ); ?></div>
		</details>
	<?php endforeach; ?>
</div>
