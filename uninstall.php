<?php
/**
 * Uninstall script for AI Featured Image Generator.
 *
 * Runs when the plugin is deleted via the WordPress admin.
 * Cleans up all plugin data so nothing is left behind.
 *
 * @package FIAI
 * @license GPL-2.0-or-later
 */

// If uninstall is not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete plugin options.
delete_option( 'fiai_settings' );
delete_option( 'fiai_api_key' );
delete_option( 'fiai_api_key_ideogram' );
delete_option( 'fiai_api_key_openai' );

// Delete post meta stored on AI-generated attachments.
delete_post_meta_by_key( '_fiai_generated' );
delete_post_meta_by_key( '_fiai_provider' );
delete_post_meta_by_key( '_fiai_prompt' );
delete_post_meta_by_key( '_fiai_generated_date' );

// For multisite installations, clean up across all sites.
if ( is_multisite() ) {
	$fiai_sites = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $fiai_sites as $fiai_site_id ) {
		switch_to_blog( $fiai_site_id );
		delete_option( 'fiai_settings' );
		delete_option( 'fiai_api_key' );
		delete_option( 'fiai_api_key_ideogram' );
		delete_option( 'fiai_api_key_openai' );
		restore_current_blog();
	}
}
