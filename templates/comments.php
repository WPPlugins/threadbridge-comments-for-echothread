<?php
/**
 * Comments template override used when placement is "replace".
 *
 * WordPress loads this in place of the theme's comments.php. We print the
 * EchoThread widget container and nothing else — no native comment list or
 * form — so the hosted widget fully owns the comments area.
 *
 * The wrapper matters. A theme's own comments.php is normally what carries
 * the comment area's width constraint (Twenty Twenty-One and its descendants
 * put `comments-area default-max-width` on it), so replacing the file
 * wholesale left the widget escaping the content column and rendering
 * full-bleed — comment lines twice as wide as the post they belong to.
 * Re-declaring the two conventional class names hands that constraint back;
 * a theme that styles neither is no worse off than with a bare container.
 *
 * @package ThreadBridge\Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div id="comments" class="comments-area default-max-width">
	<?php
	// echothread_comments_container_html() escapes every attribute value; the
	// returned string is intentional, pre-escaped HTML for the mount point.
	echo echothread_comments_container_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
</div>
