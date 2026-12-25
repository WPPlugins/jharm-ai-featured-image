<?php
/**
 * Plugin Name:       jharm AI Featured Image
 * Plugin URI:        https://wordpress.org/plugins/jharm-ai-featured-image/
 * Description:       Generate featured images for your posts using AI. Bring your own API key. Lightweight and focused.
 * Version:           1.1.1
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            jharm
 * Author URI:        https://profiles.wordpress.org/jharm/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jharm-ai-featured-image
 * Domain Path:       /languages
 *
 * @package FIAI
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'FIAI_VERSION', '1.1.1' );
define( 'FIAI_PLUGIN_FILE', __FILE__ );
define( 'FIAI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FIAI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FIAI_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader (simple PSR-4-ish for our namespace).
spl_autoload_register(
	function ( $class_name ) {
		$prefix = 'FIAI\\';
		$len    = strlen( $prefix );

		if ( strncmp( $prefix, $class_name, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class_name, $len );
		$file           = FIAI_PLUGIN_DIR . 'includes/class-' . strtolower( str_replace( '_', '-', $relative_class ) ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

// Before WordPress 6.8, register bundled translations for local installs without a language pack.
if ( version_compare( $GLOBALS['wp_version'], '6.8', '<' ) ) {
	$GLOBALS['wp_textdomain_registry']->set_custom_path( 'jharm-ai-featured-image', FIAI_PLUGIN_DIR . 'languages' );
}

// Bootstrap.
add_action(
	'plugins_loaded',
	function () {
		// Initialize main plugin class.
		if ( class_exists( 'FIAI\\Plugin' ) ) {
			\FIAI\Plugin::instance()->init();
		}
	}
);

// Activation hook.
register_activation_hook(
	__FILE__,
	function () {
		// Set default options on activation if not already set.
		if ( false === get_option( 'fiai_settings' ) ) {
			add_option(
				'fiai_settings',
				array(
					'provider'      => 'openai',
					'default_style' => 'realistic',
					'default_size'  => '1024x1024',
				)
			);
		}
	}
);
