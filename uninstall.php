<?php
/**
 * Uninstall cleanup. Runs when the user deletes the plugin from the Plugins
 * screen. Removes the single options row the plugin creates — nothing else is
 * persisted (no custom tables, no post meta, no tracking).
 *
 * @package ThreadBridge\Comments
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'echothread_comments_settings' );

// Multisite: clear the option on every site too.
if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		delete_option( 'echothread_comments_settings' );
		restore_current_blog();
	}
}
