<?php
/**
 * Enqueues the Block Editor sidebar plugin.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

namespace FIAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the compiled sidebar script into the Block Editor.
 */
class Block_Editor_Integration {

	/**
	 * Wire up WordPress hooks.
	 */
	public function init() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue the compiled sidebar script in the Block Editor.
	 */
	public function enqueue_assets() {
		$asset_file = FIAI_PLUGIN_DIR . 'assets/js/sidebar.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script(
			'fiai-sidebar',
			FIAI_PLUGIN_URL . 'assets/js/sidebar.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations( 'fiai-sidebar', 'jharm-ai-featured-image', FIAI_PLUGIN_DIR . 'languages' );

		$settings      = get_option( Settings::OPTION_SETTINGS, array() );
		$default_style = isset( $settings['default_style'] ) ? $settings['default_style'] : 'realistic';

		wp_localize_script(
			'fiai-sidebar',
			'fiaiData',
			array(
				'defaultStyle' => $default_style,
			)
		);
	}
}
