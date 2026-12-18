<?php
// Thin wp-config for the Docker image: the real configuration lives in
// /var/www/config/wp-config.php (mounted from ./config) and reads env vars.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require '/var/www/config/wp-config.php';
require_once ABSPATH . 'wp-settings.php';
