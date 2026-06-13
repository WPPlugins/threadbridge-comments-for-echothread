<?php
/**
 * Comments template override used when placement is "replace".
 *
 * WordPress loads this in place of the theme's comments.php. We print the
 * EchoThread widget container and nothing else — no native comment list or
 * form — so the hosted widget fully owns the comments area.
 *
 * @package ThreadBridge\Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// echothread_comments_container_html() escapes every attribute value; the
// returned string is intentional, pre-escaped HTML for the mount point.
echo echothread_comments_container_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
