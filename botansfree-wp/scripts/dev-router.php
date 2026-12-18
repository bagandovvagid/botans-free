<?php
/**
 * Router for PHP's built-in server (local development only):
 *   php -S localhost:8090 -t .local/wordpress scripts/dev-router.php
 *
 * The theme and plugin are symlinked into .local/wordpress; the built-in
 * server refuses to serve static files through symlinks, so we do it here.
 */

$root = $_SERVER['DOCUMENT_ROOT'];
$path = urldecode( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
$file = $root . $path;

if ( is_file( $file ) && ! str_ends_with( $file, '.php' ) ) {
	$types = array(
		'css'   => 'text/css; charset=utf-8',
		'js'    => 'application/javascript; charset=utf-8',
		'json'  => 'application/json',
		'svg'   => 'image/svg+xml',
		'png'   => 'image/png',
		'jpg'   => 'image/jpeg',
		'jpeg'  => 'image/jpeg',
		'webp'  => 'image/webp',
		'avif'  => 'image/avif',
		'gif'   => 'image/gif',
		'ico'   => 'image/x-icon',
		'woff2' => 'font/woff2',
		'woff'  => 'font/woff',
		'txt'   => 'text/plain; charset=utf-8',
		'xml'   => 'application/xml',
		'map'   => 'application/json',
	);
	$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
	header( 'Content-Type: ' . ( $types[ $ext ] ?? 'application/octet-stream' ) );
	header( 'Content-Length: ' . filesize( $file ) );
	header( 'Cache-Control: no-cache' );
	readfile( $file );
	return true;
}

if ( is_file( $file ) || ( is_dir( $file ) && is_file( rtrim( $file, '/' ) . '/index.php' ) ) ) {
	return false; // Real PHP file inside WordPress: let the server run it.
}

// Everything else goes through WordPress (pretty permalinks, REST API).
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
chdir( $root );
require $root . '/index.php';
