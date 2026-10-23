<?php
/**
 * Uninstall cleanup. Runs when the user deletes the plugin from the Plugins
 * screen. Removes the options rows the plugin creates — its settings and the
 * saved settings of its sidebar widget — and nothing else is persisted (no
 * custom tables, no post meta, no tracking).
 *
 * @package ThreadBridge\Comments
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete every option the plugin owns on the current site.
 *
 * @return void
 */
function echothread_comments_uninstall_site() {
	delete_option( 'echothread_comments_settings' );
	delete_option( 'widget_echothread_sidebar' );
}

echothread_comments_uninstall_site();

// Multisite: clear the options on every site too.
if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $echothread_comments_site_id ) {
		switch_to_blog( $echothread_comments_site_id );
		echothread_comments_uninstall_site();
		restore_current_blog();
	}
}
