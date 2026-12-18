<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled backups from inside WordPress: a gzipped SQL dump of the site
 * tables and, optionally, a zip of uploads. Works on any hosting.
 *
 * On the Docker server a second, independent layer runs too
 * (scripts/backup.sh in the `backup` container: mysqldump + uploads,
 * kept outside the web root). Keep copies off the server as well.
 */
final class Backups extends Module {

	private const HOOK = 'bf_backup_cron';

	public static function key(): string {
		return 'backups';
	}

	public static function label(): string {
		return 'Резервные копии';
	}

	public static function description(): string {
		return 'Копии базы данных и загрузок по расписанию, скачивание из админки.';
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_action( 'botansfree/settings_saved', array( $this, 'reschedule' ), 10, 1 );
		add_action( self::HOOK, array( self::class, 'run' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_post_bf_backup', array( $this, 'handle' ) );
		add_filter( 'cron_schedules', array( $this, 'schedules' ) );
		add_action( 'init', array( $this, 'ensure_schedule' ) );
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	public function schedules( array $schedules ): array {
		$schedules['bf_weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => 'Раз в неделю',
		);
		return $schedules;
	}

	public function tab( array $tabs ): array {
		$tabs['backups'] = array(
			'title'  => 'Резервные копии',
			'intro'  => 'Список копий и кнопка «Создать сейчас» — в меню «BotansFree → Резервные копии».',
			'fields' => array(
				'backup_schedule' => array(
					'label'   => 'Расписание',
					'type'    => 'select',
					'default' => 'daily',
					'options' => array(
						'off'       => 'Выключено',
						'daily'     => 'Каждый день',
						'bf_weekly' => 'Раз в неделю',
					),
				),
				'backup_files'    => array( 'label' => 'Загрузки', 'type' => 'checkbox', 'default' => 1, 'text' => 'Сохранять также папку uploads (картинки, файлы)' ),
				'backup_keep'     => array( 'label' => 'Хранить последних копий', 'type' => 'number', 'default' => 7 ),
			),
		);
		return $tabs;
	}

	public function ensure_schedule(): void {
		$schedule = (string) Settings::get( 'backup_schedule', 'daily' );
		if ( 'off' !== $schedule && ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( strtotime( 'tomorrow 03:30' ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ), $schedule, self::HOOK );
		}
	}

	public function reschedule( string $tab ): void {
		if ( 'backups' === $tab ) {
			wp_clear_scheduled_hook( self::HOOK );
			// ensure_schedule() re-creates it with the new interval on the next request.
		}
	}

	public static function dir(): string {
		$dir = defined( 'BF_BACKUP_DIR' ) ? BF_BACKUP_DIR : WP_CONTENT_DIR . '/bf-backups';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		// Deny web access on Apache; nginx config in this project denies it too.
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return rtrim( $dir, '/' );
	}

	/** Create a backup now. Returns the created file names. */
	public static function run(): array {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$stamp = gmdate( 'Y-m-d_His' );
		$token = substr( wp_hash( $stamp . wp_rand() ), 0, 8 ); // Unguessable names.
		$files = array();

		$sql = self::dir() . "/db_{$stamp}_{$token}.sql.gz";
		if ( self::dump_database( $sql ) ) {
			$files[] = basename( $sql );
		}
		if ( Settings::get( 'backup_files', 1 ) && class_exists( 'ZipArchive' ) ) {
			$zip = self::dir() . "/uploads_{$stamp}_{$token}.zip";
			if ( self::zip_uploads( $zip ) ) {
				$files[] = basename( $zip );
			}
		}
		self::prune();
		update_option( 'bf_last_backup', array( 'time' => time(), 'files' => $files ), false );
		do_action( 'botansfree/backup_created', $files, self::dir() );
		return $files;
	}

	private static function dump_database( string $path ): bool {
		global $wpdb;
		$gz = gzopen( $path, 'wb6' );
		if ( ! $gz ) {
			return false;
		}
		$dbh = $wpdb->dbh;
		gzwrite( $gz, "-- BotansFree backup\n-- Site: " . home_url() . "\n-- Date: " . gmdate( 'c' ) . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n" );

		$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
		foreach ( $tables as $table ) {
			$create = $wpdb->get_row( "SHOW CREATE TABLE `{$table}`", ARRAY_N ); // phpcs:ignore WordPress.DB
			gzwrite( $gz, "DROP TABLE IF EXISTS `{$table}`;\n{$create[1]};\n\n" );

			$offset = 0;
			$chunk  = 500;
			do {
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` LIMIT %d OFFSET %d", $chunk, $offset ), ARRAY_N ); // phpcs:ignore WordPress.DB
				foreach ( $rows as $row ) {
					$values = array_map(
						static fn( $v ) => null === $v ? 'NULL' : "'" . mysqli_real_escape_string( $dbh, (string) $v ) . "'",
						$row
					);
					gzwrite( $gz, "INSERT INTO `{$table}` VALUES (" . implode( ',', $values ) . ");\n" );
				}
				$offset += $chunk;
			} while ( count( $rows ) === $chunk );
			gzwrite( $gz, "\n" );
		}
		gzwrite( $gz, "SET FOREIGN_KEY_CHECKS=1;\n" );
		gzclose( $gz );
		return true;
	}

	private static function zip_uploads( string $path ): bool {
		$uploads = wp_get_upload_dir()['basedir'];
		if ( ! is_dir( $uploads ) ) {
			return false;
		}
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			return false;
		}
		$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $uploads, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			if ( $file->isFile() ) {
				$zip->addFile( $file->getPathname(), 'uploads/' . substr( $file->getPathname(), strlen( $uploads ) + 1 ) );
			}
		}
		return $zip->close();
	}

	public static function list(): array {
		$files = glob( self::dir() . '/{db,uploads}_*.{gz,zip}', GLOB_BRACE ) ?: array();
		usort( $files, static fn( $a, $b ) => filemtime( $b ) <=> filemtime( $a ) );
		return $files;
	}

	private static function prune(): void {
		$keep = max( 1, (int) Settings::get( 'backup_keep', 7 ) );
		foreach ( array( 'db', 'uploads' ) as $kind ) {
			$files = array_values( array_filter( self::list(), static fn( $f ) => str_starts_with( basename( $f ), $kind . '_' ) ) );
			foreach ( array_slice( $files, $keep ) as $old ) {
				wp_delete_file( $old );
			}
		}
	}

	private static function safe_file( string $name ): ?string {
		if ( ! preg_match( '/^(db|uploads)_[0-9_-]+_[a-f0-9]{8}\.(sql\.gz|zip)$/', $name ) ) {
			return null;
		}
		$path = self::dir() . '/' . $name;
		return is_file( $path ) ? $path : null;
	}

	/* ---- admin page --------------------------------------------------- */

	public function menu(): void {
		add_submenu_page( 'botansfree', 'Резервные копии', 'Резервные копии', 'manage_options', 'botansfree-backups', array( $this, 'page' ) );
	}

	public function page(): void {
		$last = get_option( 'bf_last_backup' );
		$next = wp_next_scheduled( self::HOOK );
		?>
		<div class="wrap bf-admin">
			<h1>Резервные копии</h1>
			<?php if ( isset( $_GET['bf_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p>Готово.</p></div>
			<?php endif; ?>
			<p>
				Последняя копия: <strong><?php echo $last ? esc_html( wp_date( 'j F Y, H:i', $last['time'] ) ) : 'ещё не создавалась'; ?></strong>.
				Следующая по расписанию: <strong><?php echo $next ? esc_html( wp_date( 'j F Y, H:i', $next ) ) : 'выключено'; ?></strong>.
				Папка: <code><?php echo esc_html( self::dir() ); ?></code>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'bf_backup' ); ?>
				<input type="hidden" name="action" value="bf_backup">
				<button class="button button-primary" name="do" value="create">Создать копию сейчас</button>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=botansfree&tab=backups' ) ); ?>">Настройки расписания</a>
			</form>

			<table class="widefat striped bf-backups">
				<thead><tr><th>Файл</th><th>Размер</th><th>Создан</th><th></th></tr></thead>
				<tbody>
				<?php
				$files = self::list();
				if ( ! $files ) {
					echo '<tr><td colspan="4">Копий пока нет.</td></tr>';
				}
				foreach ( $files as $file ) :
					$name = basename( $file );
					$url  = wp_nonce_url( admin_url( 'admin-post.php?action=bf_backup&do=download&file=' . rawurlencode( $name ) ), 'bf_backup' );
					$del  = wp_nonce_url( admin_url( 'admin-post.php?action=bf_backup&do=delete&file=' . rawurlencode( $name ) ), 'bf_backup' );
					?>
					<tr>
						<td><code><?php echo esc_html( $name ); ?></code></td>
						<td><?php echo esc_html( size_format( filesize( $file ), 1 ) ); ?></td>
						<td><?php echo esc_html( wp_date( 'j M Y, H:i', filemtime( $file ) ) ); ?></td>
						<td><a href="<?php echo esc_url( $url ); ?>">Скачать</a> · <a href="<?php echo esc_url( $del ); ?>" class="bf-danger" onclick="return confirm('Удалить копию без возможности восстановления?')">Удалить</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">Восстановление: <code>scripts/restore.sh</code> на сервере (см. README) или импорт .sql.gz через phpMyAdmin / <code>wp db import</code>.</p>
		</div>
		<?php
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( 'bf_backup' );
		// phpcs:disable WordPress.Security.NonceVerification
		$do   = sanitize_key( wp_unslash( $_REQUEST['do'] ?? '' ) );
		$name = preg_replace( '/[^a-z0-9._-]/i', '', (string) wp_unslash( $_REQUEST['file'] ?? '' ) );
		// phpcs:enable

		if ( 'create' === $do ) {
			self::run();
		} elseif ( 'download' === $do && ( $path = self::safe_file( $name ) ) ) {
			nocache_headers();
			header( 'Content-Type: application/octet-stream' );
			header( 'Content-Disposition: attachment; filename="' . $name . '"' );
			header( 'Content-Length: ' . filesize( $path ) );
			readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			exit;
		} elseif ( 'delete' === $do && ( $path = self::safe_file( $name ) ) ) {
			wp_delete_file( $path );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=botansfree-backups&bf_done=1' ) );
		exit;
	}
}
