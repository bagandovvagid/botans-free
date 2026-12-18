<?php
namespace BotansFree\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Admin shell: the «BotansFree» menu, admin styles and the dashboard widget.
 */
final class Admin {

	public function boot(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widget' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BF_CORE_FILE ), array( $this, 'action_links' ) );
	}

	public function menu(): void {
		add_menu_page(
			__( 'BotansFree', 'botansfree' ),
			__( 'BotansFree', 'botansfree' ),
			'edit_posts',
			Settings::PAGE,
			array( Settings::class, 'render_page' ),
			'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M5 2.5c0-.9 1-1.5 1.8-1l9 5.2c.8.5.8 1.6 0 2.1L11 11.6l4.8 2.8c.8.5.8 1.6 0 2.1l-5.6 3.2c-.4.2-.8.3-1.2.3H6.5A1.5 1.5 0 0 1 5 18.5v-16Zm2.5 3.1v5l4.3-2.5-4.3-2.5Zm0 8.5v3.2l2.8-1.6-2.8-1.6Z"/></svg>' ),
			3
		);
		add_submenu_page( Settings::PAGE, __( 'Настройки', 'botansfree' ), __( 'Настройки', 'botansfree' ), 'manage_options', Settings::PAGE, array( Settings::class, 'render_page' ) );
	}

	public function assets( string $hook ): void {
		wp_enqueue_style( 'botansfree-admin', BF_CORE_URL . 'assets/admin.css', array(), BF_CORE_VERSION );
		if ( str_contains( $hook, Settings::PAGE ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'botansfree-admin', BF_CORE_URL . 'assets/admin.js', array(), BF_CORE_VERSION, true );
		}
	}

	public function dashboard_widget(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget( 'botansfree_overview', __( 'BotansFree — обзор', 'botansfree' ), array( $this, 'render_widget' ) );
	}

	public function render_widget(): void {
		$counts = array(
			'bf_lead'  => array( 'Заявки', 'edit.php?post_type=bf_lead' ),
			'bf_order' => array( 'Заказы', 'edit.php?post_type=bf_order' ),
			'bf_bot'   => array( 'Боты в каталоге', 'edit.php?post_type=bf_bot' ),
			'bf_faq'   => array( 'Вопросы FAQ', 'edit.php?post_type=bf_faq' ),
		);
		echo '<ul class="bf-widget">';
		foreach ( $counts as $type => [ $label, $link ] ) {
			if ( ! post_type_exists( $type ) ) {
				continue;
			}
			$count = wp_count_posts( $type );
			$total = 0;
			foreach ( (array) $count as $status => $n ) {
				if ( 'trash' !== $status && 'auto-draft' !== $status ) {
					$total += (int) $n;
				}
			}
			printf( '<li><a href="%s"><strong>%d</strong> %s</a></li>', esc_url( admin_url( $link ) ), (int) $total, esc_html( $label ) );
		}
		echo '</ul>';

		$leads = get_posts(
			array(
				'post_type'      => 'bf_lead',
				'posts_per_page' => 5,
				'post_status'    => 'any',
			)
		);
		if ( $leads ) {
			echo '<h3>Последние заявки</h3><ul class="bf-widget__leads">';
			foreach ( $leads as $lead ) {
				printf(
					'<li><a href="%s">%s</a> <span>%s</span></li>',
					esc_url( get_edit_post_link( $lead ) ),
					esc_html( get_the_title( $lead ) ),
					esc_html( human_time_diff( get_post_time( 'U', true, $lead ) ) . ' назад' )
				);
			}
			echo '</ul>';
		}
	}

	public function action_links( array $links ): array {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ), __( 'Настройки', 'botansfree' ) ) );
		return $links;
	}
}
