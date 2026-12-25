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
 * Loads the sidebar script into the Block Editor.
 */
class Block_Editor_Integration {

	/**
	 * Wire up WordPress hooks.
	 */
	public function init() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue the sidebar script in the Block Editor.
	 */
	public function enqueue_assets() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}

		// The panel moved to wp.editor in WordPress 6.6.
		$editor_handle = version_compare( $GLOBALS['wp_version'], '6.6', '>=' ) ? 'wp-editor' : 'wp-edit-post';

		wp_enqueue_script(
			'fiai-sidebar',
			FIAI_PLUGIN_URL . 'assets/js/sidebar.js',
			array(
				'wp-api-fetch',
				'wp-components',
				'wp-data',
				$editor_handle,
				'wp-element',
				'wp-i18n',
				'wp-plugins',
			),
			FIAI_VERSION,
			true
		);

		$settings = get_option( Settings::OPTION_SETTINGS, array() );
		$provider = 'ideogram' === ( $settings['provider'] ?? 'openai' ) ? 'Ideogram' : 'OpenAI';
		wp_add_inline_script( 'fiai-sidebar', 'window.fiaiProviderName = ' . wp_json_encode( $provider ) . ';', 'before' );

		wp_set_script_translations( 'fiai-sidebar', 'jharm-ai-featured-image', FIAI_PLUGIN_DIR . 'languages' );
	}
}
