<?php
/**
 * Plugin Name:       Comments – EchoThread
 * Plugin URI:        https://echothread.io/docs#wordpress
 * Description:       Replace WordPress or Disqus comments with EchoThread: threaded replies, emoji reactions and spam filtering. No ads and no third-party trackers.
 * Version:           1.5.4
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            cigan1
 * Author URI:        https://echothread.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       threadbridge-comments-for-echothread
 *
 * Comments – EchoThread is a thin wrapper around the hosted EchoThread embed
 * widget (https://cdn.echothread.io/widget.js). All comment storage,
 * rendering, moderation, and spam filtering happen in the hosted service —
 * this plugin only outputs the widget container with the site's credentials
 * and theming, and (optionally) takes over the native comments area. It sets
 * no cookies and stores no personal data of its own.
 *
 * @package ThreadBridge\Comments
 */

// Exit if accessed directly — never expose plugin internals over the web.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ECHOTHREAD_COMMENTS_VERSION', '1.5.4' );
define( 'ECHOTHREAD_COMMENTS_OPTION', 'echothread_comments_settings' );
define( 'ECHOTHREAD_COMMENTS_WIDGET_SRC', 'https://cdn.echothread.io/widget.js' );
define( 'ECHOTHREAD_COMMENTS_COUNT_SRC', 'https://cdn.echothread.io/count.js' );
define( 'ECHOTHREAD_COMMENTS_RECENT_SRC', 'https://cdn.echothread.io/recent.js' );
define( 'ECHOTHREAD_COMMENTS_FILE', __FILE__ );

/**
 * Default settings. Mirrors the data-* attributes the embed widget reads
 * (see https://echothread.io/docs). Only `shortname` and `api_key` are
 * required for the widget to load.
 *
 * @return array<string,string> Default option values.
 */
function echothread_comments_defaults() {
	return array(
		'shortname'         => '',
		'api_key'           => '',
		'theme'             => 'auto',  // auto | light | dark | #hex.
		'accent_color'      => '',      // Optional #hex.
		'lang'              => 'auto',  // auto | en | ko | it | zh | el.
		'auth_button_style' => 'labelled', // labelled | icons.
		'placement'         => 'replace', // replace | append | manual.
		'enabled'           => '1',     // Master on/off.
		'counts'            => '1',     // Fill archive comment counts from EchoThread.
	);
}

/**
 * Read the merged settings (stored over defaults), so a missing key always
 * resolves to a safe default instead of a notice.
 *
 * @return array<string,string>
 */
function echothread_comments_get_settings() {
	$saved = get_option( ECHOTHREAD_COMMENTS_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array_merge( echothread_comments_defaults(), $saved );
}

/**
 * Whether the widget is fully configured (has the two required credentials).
 *
 * @param array<string,string>|null $settings Optional pre-fetched settings.
 * @return bool
 */
function echothread_comments_is_configured( $settings = null ) {
	$settings = null === $settings ? echothread_comments_get_settings() : $settings;
	return '' !== $settings['shortname'] && '' !== $settings['api_key'];
}

// -------------------------------------------------------------------------
// Front-end rendering.
// -------------------------------------------------------------------------

/**
 * Decide whether the widget should render on the current request.
 *
 * Singular posts/pages only, and only when the plugin is enabled and
 * configured. A post's own comments-closed setting is passed to the widget
 * (see echothread_comments_container_html) rather than hiding the archive.
 *
 * @return bool
 */
function echothread_comments_should_render() {
	if ( is_admin() ) {
		return false;
	}
	$settings = echothread_comments_get_settings();
	if ( '1' !== $settings['enabled'] || ! echothread_comments_is_configured( $settings ) ) {
		return false;
	}
	if ( ! is_singular() ) {
		return false;
	}
	// Respect the post's own "comments closed" state, but only for NEW
	// comments. Hiding the widget outright also hid every already-imported
	// comment on an old post — the archive looked empty exactly where a reader
	// most expects to browse it. Render the widget and pass the host's state
	// through (data-comments-open); the widget shows the discussion read-only
	// with its "comments are closed" notice and no composer.
	return true;
}

/**
 * Build the EchoThread widget container markup for the current post.
 *
 * Every dynamic value is escaped for an HTML attribute context. The
 * identifier is keyed to the post ID so the thread survives slug/URL changes.
 *
 * @return string Safe HTML for the widget mount point.
 */
function echothread_comments_container_html() {
	$settings = echothread_comments_get_settings();
	$post_id  = get_queried_object_id();

	$attrs = array(
		'id'              => 'echothread',
		'data-shortname'  => $settings['shortname'],
		'data-api-key'    => $settings['api_key'],
		'data-identifier' => 'wp-' . $post_id,
		'data-page-url'   => get_permalink( $post_id ),
		'data-page-title' => get_the_title( $post_id ),
	);

	// A closed post stops new comments but keeps its archive. The widget
	// renders the discussion read-only and replaces the composer with its
	// "comments are closed" notice; without this attribute it would offer a
	// composer WordPress has already closed.
	if ( ! comments_open( $post_id ) ) {
		$attrs['data-comments-open'] = 'false';
	}

	if ( 'auto' !== $settings['theme'] && '' !== $settings['theme'] ) {
		$attrs['data-theme'] = $settings['theme'];
	}
	if ( '' !== $settings['accent_color'] ) {
		$attrs['data-accent-color'] = $settings['accent_color'];
	}
	if ( 'auto' !== $settings['lang'] && '' !== $settings['lang'] ) {
		$attrs['data-lang'] = $settings['lang'];
	}
	if ( 'icons' === $settings['auth_button_style'] ) {
		$attrs['data-auth-button-style'] = 'icons';
	}

	$html = '<div';
	foreach ( $attrs as $name => $value ) {
		$html .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
	}
	$html .= '></div>';

	return $html;
}

/**
 * Enqueue the hosted widget script on pages where it will render. Loaded
 * async so it never blocks rendering (matches the documented snippet).
 *
 * @return void
 */
function echothread_comments_enqueue() {
	if ( ! echothread_comments_should_render() ) {
		return;
	}
	wp_enqueue_script(
		'echothread-widget',
		ECHOTHREAD_COMMENTS_WIDGET_SRC,
		array(),
		ECHOTHREAD_COMMENTS_VERSION,
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'echothread_comments_enqueue' );

/**
 * Mark our script tags with `data-echothread`.
 *
 * The marker is what the WP Rocket delay-JS exclusion below matches (and what
 * any future optimizer can key on): it is host-independent, so it protects
 * both the shared CDN and a customer's custom widget domain.
 *
 * @param string $tag The full script tag.
 * @return string
 */
function echothread_comments_mark_tag( $tag ) {
	if ( false !== strpos( $tag, 'data-echothread=' ) ) {
		return $tag;
	}
	return str_replace( ' src=', ' data-echothread="1" src=', $tag );
}

/**
 * Add `async` for WordPress versions older than 6.3, where the enqueue
 * `strategy` arg is ignored. Newer cores handle it natively.
 *
 * @param string $tag    The full script tag.
 * @param string $handle The script handle.
 * @return string
 */
function echothread_comments_async_tag( $tag, $handle ) {
	if ( 'echothread-widget' !== $handle ) {
		return $tag;
	}
	$tag = echothread_comments_mark_tag( $tag );
	if ( false !== strpos( $tag, ' async' ) ) {
		return $tag;
	}
	return str_replace( ' src=', ' async src=', $tag );
}
add_filter( 'script_loader_tag', 'echothread_comments_async_tag', 10, 2 );

/**
 * Keep the widget and count scripts out of WP Rocket's "Delay JavaScript
 * Execution" (and the equivalent setting in WP Rocket 3.x).
 *
 * With Delay JS on, WP Rocket rewrites every non-excluded `<script>` to
 * `type="rocketlazyloadscript"` and only restores it after a user
 * interaction. A delayed EchoThread script means no thread, no comment
 * counts, and no DiscussionForumPosting structured data on a page that
 * otherwise looks fine — the failure a customer reported, worked around by
 * adding cdn.echothread.io to WP Rocket's exclusion list by hand.
 *
 * WP Rocket matches each exclusion as a case-insensitive regex against the
 * whole `<script>` tag, so the `data-echothread` marker is enough and
 * survives both asset hosts and WP's own `?ver=` cache-buster. The filter is
 * inert when WP Rocket is not installed.
 *
 * @param mixed $exclusions Patterns to exclude from delay JS.
 * @return array<int,string>
 */
function echothread_comments_rocket_delay_exclusions( $exclusions ) {
	$exclusions   = is_array( $exclusions ) ? $exclusions : array();
	$exclusions[] = 'data-echothread';
	return $exclusions;
}
add_filter( 'rocket_delay_js_exclusions', 'echothread_comments_rocket_delay_exclusions' );

/**
 * Keep the widget and count scripts out of WP Rocket's JavaScript
 * minification (and combination) without the owner adding the host by hand.
 *
 * WP Rocket's JavaScript optimizer hosts the bundle it can see. Minifying a
 * third-party script it did not write is a coin flip, and when it loses one
 * the failure is invisible in the page: the widget never mounts, and because
 * it also never runs, the DiscussionForumPosting JSON-LD is absent from the
 * page. That is the customer report this filter answers.
 *
 * Unlike the delay-JS exclusion above, there is no `data-echothread` marker to
 * match here. WP Rocket's minify/combine processors check an external script's
 * URL against this list, so the exclusion has to be the asset host itself.
 * `cdn.echothread.io` is derived from the enqueued source rather than typed
 * twice, and the loaders pull their hashed bundles from the same host, so one
 * entry covers `widget.js`, `count.js`, and every versioned file behind them.
 *
 * The filter is applied when WP Rocket builds its external-JS exclusion list
 * (`rocket_minify_excluded_external_js`) and is inert without WP Rocket.
 *
 * @param mixed $excluded Patterns to exclude from minify/combine.
 * @return array<int,string>
 */
function echothread_comments_rocket_minify_exclusions( $excluded ) {
	$excluded   = is_array( $excluded ) ? $excluded : array();
	$asset_host = wp_parse_url( ECHOTHREAD_COMMENTS_WIDGET_SRC, PHP_URL_HOST );
	if ( ! empty( $asset_host ) ) {
		$excluded[] = $asset_host;
	}
	return $excluded;
}
add_filter( 'rocket_minify_excluded_external_js', 'echothread_comments_rocket_minify_exclusions' );

/**
 * Replace the theme's comments template when placement is "replace". This is
 * the path most Disqus/native switchers want: the widget appears exactly
 * where comments used to.
 *
 * @param string $template Path to the theme comment template.
 * @return string
 */
function echothread_comments_template( $template ) {
	$settings = echothread_comments_get_settings();
	if ( 'replace' !== $settings['placement'] || ! echothread_comments_should_render() ) {
		return $template;
	}
	// Point WP at our bundled template, which prints the container.
	return __DIR__ . '/templates/comments.php';
}
add_filter( 'comments_template', 'echothread_comments_template' );

/**
 * Replace the `core/comments` block when placement is "replace".
 *
 * The `comments_template` filter above only fires for themes that call
 * comments_template(). Block themes do not — Twenty Twenty-Two through
 * Twenty Twenty-Five render a `core/comments` block instead — so on every
 * default theme WordPress has shipped since 2022 the recommended placement
 * silently did nothing and the site kept its native comments. This filter is
 * the block-theme half of the same behaviour.
 *
 * render_block runs for every block on every page, so the block-name check
 * comes first and everything else is short-circuited behind it.
 *
 * @param string              $block_content Rendered block HTML.
 * @param array<string,mixed> $block         Parsed block.
 * @return string
 */
function echothread_comments_render_block( $block_content, $block ) {
	if ( ! isset( $block['blockName'] ) || 'core/comments' !== $block['blockName'] ) {
		return $block_content;
	}
	$settings = echothread_comments_get_settings();
	if ( 'replace' !== $settings['placement'] || ! echothread_comments_should_render() ) {
		return $block_content;
	}
	return '<div id="comments" class="comments-area wp-block-comments">'
		. echothread_comments_container_html()
		. '</div>';
}
add_filter( 'render_block', 'echothread_comments_render_block', 10, 2 );

/**
 * Append the widget after the content when placement is "append". Useful for
 * themes that don't call comments_template() on the singular view.
 *
 * @param string $content The post content.
 * @return string
 */
function echothread_comments_append_content( $content ) {
	$settings = echothread_comments_get_settings();
	if ( 'append' !== $settings['placement'] || ! echothread_comments_should_render() ) {
		return $content;
	}
	if ( ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	return $content . "\n" . echothread_comments_container_html();
}
add_filter( 'the_content', 'echothread_comments_append_content' );

/**
 * Shortcode for "manual" placement: drop [echothread] anywhere.
 *
 * @return string
 */
function echothread_comments_shortcode() {
	if ( ! echothread_comments_is_configured() ) {
		return '';
	}
	// Only render on singular views to keep one container per page.
	if ( ! is_singular() ) {
		return '';
	}
	return echothread_comments_container_html();
}
add_shortcode( 'echothread', 'echothread_comments_shortcode' );

// -------------------------------------------------------------------------
// Archive comment counts.
//
// WordPress keeps its own comment count on wp_posts, and once a site moves to
// EchoThread nothing updates it any more: a site that switched from Disqus
// carries a number frozen on the day it left, and a site that never used
// native comments shows 0 under every teaser. The widget cannot fix this — it
// renders one thread, and a twenty-teaser archive would need twenty widgets.
//
// So the count is rendered as a placeholder and filled in by count.js, which
// resolves a whole page of them in one request. See embed/src/count.js.
// -------------------------------------------------------------------------

/**
 * Keep archive counts opt-in for sites that predate them.
 *
 * `counts` defaults to on, which is right for a fresh install — it is the
 * headline feature and a new site has no archive markup to disturb. But the
 * settings are read through array_merge( defaults, saved ), so a 1.2.0 install
 * whose stored option has no `counts` key would silently adopt that default
 * and start rewriting its archive markup during an automatic update. An update
 * must not change what a live site renders without its owner asking, and the
 * readme has always described this as a box you tick. So an install that
 * already has settings but has never seen this key is recorded as off, once,
 * and the owner turns it on when they want it.
 *
 * @return void
 */
function echothread_comments_maybe_upgrade() {
	$saved = get_option( ECHOTHREAD_COMMENTS_OPTION, false );
	if ( ! is_array( $saved ) || array_key_exists( 'counts', $saved ) ) {
		// No settings at all is a fresh install (defaults apply); a key that is
		// already there has been decided, either by this function or by the
		// owner saving the settings form.
		return;
	}
	$saved['counts'] = '0';
	update_option( ECHOTHREAD_COMMENTS_OPTION, $saved );
}
add_action( 'plugins_loaded', 'echothread_comments_maybe_upgrade' );

/**
 * Whether archive comment counts should be filled from EchoThread.
 *
 * @return bool
 */
function echothread_comments_counts_enabled() {
	$settings = echothread_comments_get_settings();
	return '1' === $settings['enabled']
		&& '1' === $settings['counts']
		&& echothread_comments_is_configured( $settings );
}

/**
 * The placeholder markup for one post's comment count.
 *
 * The text passed in stays as the element's content, so a page whose count
 * request fails, or a reader whose browser blocks the script, keeps exactly
 * what the theme would have shown. Filling it in is an enhancement, never a
 * prerequisite.
 *
 * @param int    $post_id          Post to count.
 * @param string $fallback         Text to show until (or unless) the count arrives.
 * @param bool   $fallback_is_html Whether $fallback is theme-generated markup that
 *                                 must survive intact rather than plain text.
 * @return string Safe HTML.
 */
function echothread_comments_count_html( $post_id, $fallback, $fallback_is_html = false ) {
	return sprintf(
		'<span class="echothread-comment-count" data-et-count="%1$s">%2$s</span>',
		esc_attr( 'wp-' . (int) $post_id ),
		$fallback_is_html ? wp_kses_post( $fallback ) : esc_html( $fallback )
	);
}

/**
 * Replace the theme's comment-count text with an EchoThread placeholder.
 *
 * Hooked on both the modern and legacy filters because themes call whichever
 * their vintage knows about, and a site running a ten-year-old theme is
 * exactly the site whose native count has been wrong the longest.
 *
 * @param string $output The comment count text the theme is about to print.
 * @return string
 */
function echothread_comments_count_text( $output ) {
	if ( ! echothread_comments_counts_enabled() ) {
		return $output;
	}
	$post_id = get_the_ID();
	if ( ! $post_id ) {
		return $output;
	}
	// Never wrap twice — both filters can fire for one call site.
	if ( false !== strpos( (string) $output, 'data-et-count=' ) ) {
		return $output;
	}
	// Keep the theme's own markup rather than flattening it. Core themes put
	// the post title inside <span class="screen-reader-text"> in this string;
	// stripping the tags turned that hidden text visible on every archive —
	// permanently so on a page whose count request never arrives. The promise
	// this feature makes is that a failed count leaves the page exactly as the
	// theme drew it, and that has to include how it looks, not just what it says.
	return echothread_comments_count_html( $post_id, (string) $output, true );
}
add_filter( 'get_comments_number_text', 'echothread_comments_count_text', 10, 1 );
add_filter( 'comments_number', 'echothread_comments_count_text', 10, 1 );

/**
 * Shortcode for a count anywhere: [echothread-count] inside the loop, or
 * [echothread-count id="123"] for a specific post.
 *
 * @param array<string,string>|string $atts Shortcode attributes.
 * @return string
 */
function echothread_comments_count_shortcode( $atts ) {
	if ( ! echothread_comments_counts_enabled() ) {
		return '';
	}
	$atts    = shortcode_atts(
		array(
			'id'   => '',
			'text' => '',
		),
		$atts,
		'echothread-count'
	);
	$post_id = '' !== $atts['id'] ? (int) $atts['id'] : get_the_ID();
	if ( ! $post_id ) {
		return '';
	}
	return echothread_comments_count_html( $post_id, $atts['text'] );
}
add_shortcode( 'echothread-count', 'echothread_comments_count_shortcode' );

/**
 * Enqueue count.js wherever a count placeholder might be printed.
 *
 * Loaded on every front-end view rather than only on archives: a single post
 * page usually prints the count in its header too, and the script is about a
 * kilobyte and does nothing at all on a page with no placeholders in it.
 *
 * @return void
 */
function echothread_comments_enqueue_counts() {
	if ( is_admin() || ! echothread_comments_counts_enabled() ) {
		return;
	}
	wp_enqueue_script(
		'echothread-count',
		ECHOTHREAD_COMMENTS_COUNT_SRC,
		array(),
		ECHOTHREAD_COMMENTS_VERSION,
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'echothread_comments_enqueue_counts' );

/**
 * The count script reads the site API key and language off its own script tag,
 * so the enqueued tag needs them (and `async` on cores older than 6.3, same as
 * the widget).
 *
 * The language rides along for the same reason it does on the widget: the
 * count label ("4 Comments") is text on the publisher's page and must follow
 * the Language setting, not default to English on a Greek site. count.js
 * resolves it from this attribute; "auto" is left off so it follows the
 * visitor's browser, exactly like the widget.
 *
 * @param string $tag    The full script tag.
 * @param string $handle The script handle.
 * @return string
 */
function echothread_comments_count_tag( $tag, $handle ) {
	if ( 'echothread-count' !== $handle ) {
		return $tag;
	}
	$tag      = echothread_comments_mark_tag( $tag );
	$settings = echothread_comments_get_settings();
	$attrs    = ' data-api-key="' . esc_attr( $settings['api_key'] ) . '"';
	if ( 'auto' !== $settings['lang'] && '' !== $settings['lang'] ) {
		$attrs .= ' data-lang="' . esc_attr( $settings['lang'] ) . '"';
	}
	if ( false === strpos( $tag, ' async' ) ) {
		$attrs .= ' async';
	}
	return str_replace( ' src=', $attrs . ' src=', $tag );
}
add_filter( 'script_loader_tag', 'echothread_comments_count_tag', 10, 2 );

// -------------------------------------------------------------------------
// Sidebar lists: recent comments and popular threads.
//
// The lists recent.js draws anywhere on a site — Disqus's retired "Recent
// Comments" and "Popular Threads" widgets, hosted. This plugin only prints the
// placeholder and loads the script; the list itself, its data and its plan
// check (Starter and above) are EchoThread's. A placeholder the script cannot
// fill keeps its fallback text, so a site without the feature never shows a
// broken box. See embed/src/recent.js.
// -------------------------------------------------------------------------

/**
 * Whether the lists can render: they need only the API key.
 *
 * @return bool
 */
function echothread_comments_lists_ready() {
	$settings = echothread_comments_get_settings();
	return '' !== $settings['api_key'];
}

/**
 * The placeholder for one list, and recent.js enqueued to fill it.
 *
 * With no API key, visitors get nothing and administrators get a one-line
 * pointer to the settings screen, so an unconfigured widget is never a silent
 * empty box for the one person who can fix it.
 *
 * @param string               $mode 'recent' or 'popular'.
 * @param array<string,string> $opts limit, days, avatars ('1'/'0') and text.
 * @return string Safe HTML.
 */
function echothread_comments_list_html( $mode, $opts ) {
	if ( ! echothread_comments_lists_ready() ) {
		if ( current_user_can( 'manage_options' ) ) {
			return '<p class="echothread-list-notice">' . sprintf(
				wp_kses(
					/* translators: %s: link to the plugin settings screen. */
					__( 'EchoThread: <a href="%s">connect your site</a> to show this list. Only administrators see this note.', 'threadbridge-comments-for-echothread' ),
					array( 'a' => array( 'href' => array() ) )
				),
				esc_url( admin_url( 'options-general.php?page=threadbridge-comments-for-echothread' ) )
			) . '</p>';
		}
		return '';
	}
	$mode  = 'popular' === $mode ? 'popular' : 'recent';
	$html  = '<div data-et-' . $mode;
	$limit = isset( $opts['limit'] ) ? absint( $opts['limit'] ) : 0;
	if ( $limit > 0 ) {
		$html .= ' data-et-limit="' . esc_attr( min( 10, $limit ) ) . '"';
	}
	if ( 'popular' === $mode ) {
		$days = isset( $opts['days'] ) ? absint( $opts['days'] ) : 0;
		if ( $days > 0 ) {
			$html .= ' data-et-days="' . esc_attr( min( 30, $days ) ) . '"';
		}
	} elseif ( isset( $opts['avatars'] ) && '0' === (string) $opts['avatars'] ) {
		$html .= ' data-et-avatars="false"';
	}
	$text  = isset( $opts['text'] ) ? (string) $opts['text'] : '';
	$html .= '>' . esc_html( $text ) . '</div>';

	wp_enqueue_script(
		'echothread-recent',
		ECHOTHREAD_COMMENTS_RECENT_SRC,
		array(),
		ECHOTHREAD_COMMENTS_VERSION,
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
	return $html;
}

/**
 * Normalise a shortcode's yes/no attribute to '1' or '0'.
 *
 * @param string $value Attribute value.
 * @return string
 */
function echothread_comments_flag( $value ) {
	return in_array( strtolower( trim( (string) $value ) ), array( '0', 'false', 'no', 'off' ), true ) ? '0' : '1';
}

/**
 * [echothread_recent limit="5" avatars="true" text="No comments yet"]
 *
 * @param array<string,string>|string $atts Shortcode attributes.
 * @return string
 */
function echothread_comments_recent_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'   => '5',
			'avatars' => 'true',
			'text'    => '',
		),
		$atts,
		'echothread_recent'
	);
	$atts['avatars'] = echothread_comments_flag( $atts['avatars'] );
	return echothread_comments_list_html( 'recent', $atts );
}
add_shortcode( 'echothread_recent', 'echothread_comments_recent_shortcode' );

/**
 * [echothread_popular limit="5" days="7" text=""]
 *
 * @param array<string,string>|string $atts Shortcode attributes.
 * @return string
 */
function echothread_comments_popular_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit' => '5',
			'days'  => '7',
			'text'  => '',
		),
		$atts,
		'echothread_popular'
	);
	return echothread_comments_list_html( 'popular', $atts );
}
add_shortcode( 'echothread_popular', 'echothread_comments_popular_shortcode' );

/**
 * recent.js reads the API key and language off its own script tag, like
 * count.js (see echothread_comments_count_tag).
 *
 * @param string $tag    The full script tag.
 * @param string $handle The script handle.
 * @return string
 */
function echothread_comments_recent_tag( $tag, $handle ) {
	if ( 'echothread-recent' !== $handle ) {
		return $tag;
	}
	$tag      = echothread_comments_mark_tag( $tag );
	$settings = echothread_comments_get_settings();
	$attrs    = ' data-api-key="' . esc_attr( $settings['api_key'] ) . '"';
	if ( 'auto' !== $settings['lang'] && '' !== $settings['lang'] ) {
		$attrs .= ' data-lang="' . esc_attr( $settings['lang'] ) . '"';
	}
	if ( false === strpos( $tag, ' async' ) ) {
		$attrs .= ' async';
	}
	return str_replace( ' src=', $attrs . ' src=', $tag );
}
add_filter( 'script_loader_tag', 'echothread_comments_recent_tag', 10, 2 );

/**
 * The classic widget: Appearance → Widgets → "EchoThread: Recent comments /
 * Popular threads". Block-based widget screens list it under Legacy Widget.
 */
class EchoThread_Comments_Sidebar_Widget extends WP_Widget {

	/**
	 * Register the widget's name and description.
	 */
	public function __construct() {
		parent::__construct(
			'echothread_sidebar',
			__( 'EchoThread: Recent comments / Popular threads', 'threadbridge-comments-for-echothread' ),
			array(
				'description'                 => __( 'Your newest comments, or your busiest discussions, from EchoThread. Starter plan and above.', 'threadbridge-comments-for-echothread' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * The widget's saved settings over its defaults.
	 *
	 * @param array<string,mixed> $instance Saved settings.
	 * @return array<string,string>
	 */
	private function settings( $instance ) {
		return wp_parse_args(
			(array) $instance,
			array(
				'title'   => __( 'Recent comments', 'threadbridge-comments-for-echothread' ),
				'mode'    => 'recent',
				'limit'   => '5',
				'days'    => '7',
				'avatars' => '1',
				'text'    => '',
			)
		);
	}

	/**
	 * Front end.
	 *
	 * @param array<string,string> $args     Theme wrapper markup.
	 * @param array<string,mixed>  $instance Saved settings.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		$s    = $this->settings( $instance );
		$list = echothread_comments_list_html( $s['mode'], $s );
		if ( '' === $list ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		$title = apply_filters( 'widget_title', $s['title'], $instance, $this->id_base );
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		}
		echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by echothread_comments_list_html().
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/**
	 * Admin form.
	 *
	 * @param array<string,mixed> $instance Saved settings.
	 * @return string
	 */
	public function form( $instance ) {
		$s = $this->settings( $instance );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'threadbridge-comments-for-echothread' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $s['title'] ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>"><?php esc_html_e( 'Show', 'threadbridge-comments-for-echothread' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'mode' ) ); ?>">
				<option value="recent" <?php selected( $s['mode'], 'recent' ); ?>><?php esc_html_e( 'Recent comments', 'threadbridge-comments-for-echothread' ); ?></option>
				<option value="popular" <?php selected( $s['mode'], 'popular' ); ?>><?php esc_html_e( 'Popular threads', 'threadbridge-comments-for-echothread' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php esc_html_e( 'How many (1 to 10)', 'threadbridge-comments-for-echothread' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" type="number" min="1" max="10" step="1" value="<?php echo esc_attr( $s['limit'] ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'days' ) ); ?>"><?php esc_html_e( 'Popular threads: busiest over the last (days, 1 to 30)', 'threadbridge-comments-for-echothread' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'days' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'days' ) ); ?>" type="number" min="1" max="30" step="1" value="<?php echo esc_attr( $s['days'] ); ?>" />
		</p>
		<p>
			<input class="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'avatars' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'avatars' ) ); ?>" type="checkbox" value="1" <?php checked( $s['avatars'], '1' ); ?> />
			<label for="<?php echo esc_attr( $this->get_field_id( 'avatars' ) ); ?>"><?php esc_html_e( 'Recent comments: show avatars', 'threadbridge-comments-for-echothread' ); ?></label>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>"><?php esc_html_e( 'Text shown until the list loads, or if there is nothing to list', 'threadbridge-comments-for-echothread' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'text' ) ); ?>" type="text" value="<?php echo esc_attr( $s['text'] ); ?>" placeholder="<?php esc_attr_e( 'No comments yet', 'threadbridge-comments-for-echothread' ); ?>" />
		</p>
		<?php
		return '';
	}

	/**
	 * Sanitize on save.
	 *
	 * @param array<string,mixed> $new_instance Submitted settings.
	 * @param array<string,mixed> $old_instance Previous settings.
	 * @return array<string,string>
	 */
	public function update( $new_instance, $old_instance ) {
		$limit = absint( isset( $new_instance['limit'] ) ? $new_instance['limit'] : 5 );
		$days  = absint( isset( $new_instance['days'] ) ? $new_instance['days'] : 7 );
		return array(
			'title'   => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ),
			'mode'    => isset( $new_instance['mode'] ) && 'popular' === $new_instance['mode'] ? 'popular' : 'recent',
			'limit'   => (string) max( 1, min( 10, $limit ? $limit : 5 ) ),
			'days'    => (string) max( 1, min( 30, $days ? $days : 7 ) ),
			'avatars' => empty( $new_instance['avatars'] ) ? '0' : '1',
			'text'    => sanitize_text_field( isset( $new_instance['text'] ) ? $new_instance['text'] : '' ),
		);
	}
}

/**
 * Register the widget.
 *
 * @return void
 */
function echothread_comments_register_widgets() {
	register_widget( 'EchoThread_Comments_Sidebar_Widget' );
}
add_action( 'widgets_init', 'echothread_comments_register_widgets' );

// -------------------------------------------------------------------------
// Admin: settings page.
// -------------------------------------------------------------------------

/**
 * Register the settings menu item under Settings.
 *
 * @return void
 */
function echothread_comments_admin_menu() {
	add_options_page(
		__( 'EchoThread Comments', 'threadbridge-comments-for-echothread' ),
		__( 'EchoThread Comments', 'threadbridge-comments-for-echothread' ),
		'manage_options',
		'threadbridge-comments-for-echothread',
		'echothread_comments_settings_page'
	);
}
add_action( 'admin_menu', 'echothread_comments_admin_menu' );

/**
 * Register the setting + sanitizer.
 *
 * @return void
 */
function echothread_comments_register_settings() {
	register_setting(
		'echothread_comments',
		ECHOTHREAD_COMMENTS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'echothread_comments_sanitize',
			'default'           => echothread_comments_defaults(),
		)
	);
}
add_action( 'admin_init', 'echothread_comments_register_settings' );

/**
 * Sanitize submitted settings. Unknown keys are dropped; each value is
 * constrained to its allowed shape.
 *
 * @param mixed $input Raw $_POST option value.
 * @return array<string,string>
 */
function echothread_comments_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = echothread_comments_defaults();

	if ( isset( $input['shortname'] ) ) {
		// Shortnames are lowercase slugs; strip anything else.
		$out['shortname'] = sanitize_text_field( $input['shortname'] );
	}
	if ( isset( $input['api_key'] ) ) {
		$out['api_key'] = sanitize_text_field( $input['api_key'] );
	}
	if ( isset( $input['theme'] ) ) {
		$out['theme'] = echothread_comments_sanitize_theme( $input['theme'] );
	}
	if ( isset( $input['accent_color'] ) && '' !== trim( (string) $input['accent_color'] ) ) {
		$color               = sanitize_hex_color( $input['accent_color'] );
		$out['accent_color'] = $color ? $color : '';
	} else {
		$out['accent_color'] = '';
	}
	if ( isset( $input['lang'] ) ) {
		$out['lang'] = echothread_comments_sanitize_lang( $input['lang'] );
	}
	if ( isset( $input['auth_button_style'] ) && 'icons' === $input['auth_button_style'] ) {
		$out['auth_button_style'] = 'icons';
	}
	if ( isset( $input['placement'] ) && in_array( $input['placement'], array( 'replace', 'append', 'manual' ), true ) ) {
		$out['placement'] = $input['placement'];
	}
	$out['enabled'] = empty( $input['enabled'] ) ? '0' : '1';
	$out['counts']  = empty( $input['counts'] ) ? '0' : '1';

	return $out;
}

/**
 * Theme can be a keyword (auto/light/dark) or a hex color.
 *
 * @param string $theme Raw value.
 * @return string
 */
function echothread_comments_sanitize_theme( $theme ) {
	$theme = is_string( $theme ) ? trim( $theme ) : 'auto';
	if ( in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
		return $theme;
	}
	$hex = sanitize_hex_color( $theme );
	return $hex ? $hex : 'auto';
}

/**
 * Language must be the plugin's "auto" sentinel or one of the locales the
 * widget actually ships. Anything else falls back to auto, which is also what
 * an omitted attribute means, so a bad value can never pin readers to a
 * language the widget cannot render.
 *
 * @param string $lang Raw value.
 * @return string
 */
function echothread_comments_sanitize_lang( $lang ) {
	$lang = is_string( $lang ) ? trim( $lang ) : 'auto';
	return in_array( $lang, array( 'auto', 'en', 'ko', 'it', 'zh', 'el' ), true ) ? $lang : 'auto';
}

/**
 * Render the settings page.
 *
 * @return void
 */
function echothread_comments_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings   = echothread_comments_get_settings();
	$configured = echothread_comments_is_configured( $settings );
	// UTM so plugin-sourced signups are attributable (success metric on #391).
	$dash_url = 'https://echothread.io/register?utm_source=wordpress&utm_medium=plugin&utm_campaign=settings';
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'EchoThread Comments', 'threadbridge-comments-for-echothread' ); ?></h1>

		<?php if ( ! $configured ) : ?>
			<div class="notice notice-warning">
				<p>
					<?php
					printf(
						wp_kses(
							/* translators: %s: link to the EchoThread dashboard. */
							__( 'Comments will appear once you enter your site\'s <strong>shortname</strong> and <strong>API key</strong>. Both are in your <a href="%s" target="_blank" rel="noopener">EchoThread dashboard</a>.', 'threadbridge-comments-for-echothread' ),
							array(
								'strong' => array(),
								'a'      => array(
									'href'   => array(),
									'target' => array(),
									'rel'    => array(),
								),
							)
						),
						esc_url( $dash_url )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<form action="options.php" method="post">
			<?php settings_fields( 'echothread_comments' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php echo esc_html__( 'Enable comments', 'threadbridge-comments-for-echothread' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[enabled]" value="1" <?php checked( '1', $settings['enabled'] ); ?> />
							<?php echo esc_html__( 'Show EchoThread on posts and pages', 'threadbridge-comments-for-echothread' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Archive comment counts', 'threadbridge-comments-for-echothread' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[counts]" value="1" <?php checked( '1', $settings['counts'] ); ?> />
							<?php echo esc_html__( 'Show EchoThread comment counts on category, archive and home pages', 'threadbridge-comments-for-echothread' ); ?>
						</label>
						<p class="description"><?php echo esc_html__( 'WordPress\'s own counts stop changing once EchoThread hosts your comments. Tick this box to show EchoThread\'s number instead. If EchoThread can\'t be reached, readers see the number your theme printed. The [echothread-count] shortcode also needs it ticked.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-shortname"><?php echo esc_html__( 'Site shortname', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<input id="et-shortname" type="text" class="regular-text" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[shortname]" value="<?php echo esc_attr( $settings['shortname'] ); ?>" autocomplete="off" />
						<p class="description"><?php echo esc_html__( 'The short name EchoThread uses for your site, such as "my-blog". Copy it from your EchoThread dashboard.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-api-key"><?php echo esc_html__( 'API key', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<input id="et-api-key" type="text" class="regular-text" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[api_key]" value="<?php echo esc_attr( $settings['api_key'] ); ?>" autocomplete="off" />
						<p class="description"><?php echo esc_html__( 'Copy this from your EchoThread dashboard. The key is public, and anyone can see it in your page\'s HTML. It lets visitors load and post comments, and it can\'t open or change your account.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-placement"><?php echo esc_html__( 'Placement', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<select id="et-placement" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[placement]">
							<option value="replace" <?php selected( 'replace', $settings['placement'] ); ?>><?php echo esc_html__( 'Replace the theme comments (recommended)', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="append" <?php selected( 'append', $settings['placement'] ); ?>><?php echo esc_html__( 'Append below the post content', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="manual" <?php selected( 'manual', $settings['placement'] ); ?>><?php echo esc_html__( 'Manual (use the [echothread] shortcode)', 'threadbridge-comments-for-echothread' ); ?></option>
						</select>
						<p class="description"><?php echo esc_html__( '"Replace" puts EchoThread where your theme shows its comments. "Append" adds it at the end of the post. With "Manual", it appears only where you add the [echothread] shortcode.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-theme"><?php echo esc_html__( 'Theme', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<input id="et-theme" type="text" class="regular-text" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[theme]" value="<?php echo esc_attr( $settings['theme'] ); ?>" />
						<p class="description"><?php echo esc_html__( 'Enter auto, light, dark, or a hex background color such as #FAF7F2. With auto, the comments match your page\'s background.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-lang"><?php echo esc_html__( 'Language', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<select id="et-lang" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[lang]">
							<option value="auto" <?php selected( 'auto', $settings['lang'] ); ?>><?php echo esc_html__( 'Auto (each visitor\'s browser language)', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="en" <?php selected( 'en', $settings['lang'] ); ?>><?php echo esc_html__( 'English', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="ko" <?php selected( 'ko', $settings['lang'] ); ?>><?php echo esc_html__( 'Korean (한국어)', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="it" <?php selected( 'it', $settings['lang'] ); ?>><?php echo esc_html__( 'Italian (Italiano)', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="zh" <?php selected( 'zh', $settings['lang'] ); ?>><?php echo esc_html__( 'Simplified Chinese (简体中文)', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="el" <?php selected( 'el', $settings['lang'] ); ?>><?php echo esc_html__( 'Modern Greek (Ελληνικά)', 'threadbridge-comments-for-echothread' ); ?></option>
						</select>
						<p class="description"><?php echo esc_html__( 'The language of the buttons and labels. Pick one to show it to everyone. Comments themselves are not translated.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-auth-button-style"><?php echo esc_html__( 'Sign-in buttons', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<select id="et-auth-button-style" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[auth_button_style]">
							<option value="labelled" <?php selected( 'labelled', $settings['auth_button_style'] ); ?>><?php echo esc_html__( 'Text labels (default)', 'threadbridge-comments-for-echothread' ); ?></option>
							<option value="icons" <?php selected( 'icons', $settings['auth_button_style'] ); ?>><?php echo esc_html__( 'Icons only', 'threadbridge-comments-for-echothread' ); ?></option>
						</select>
						<p class="description"><?php echo esc_html__( 'Icons take less room in a narrow column. Screen readers still read out the name of each one.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="et-accent"><?php echo esc_html__( 'Accent color', 'threadbridge-comments-for-echothread' ); ?></label></th>
					<td>
						<input id="et-accent" type="text" class="regular-text" name="<?php echo esc_attr( ECHOTHREAD_COMMENTS_OPTION ); ?>[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" placeholder="#e8353a" />
						<p class="description"><?php echo esc_html__( 'A hex color for buttons and links. Leave it blank for EchoThread\'s own color.', 'threadbridge-comments-for-echothread' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr />
		<h2><?php echo esc_html__( 'Moving your existing comments', 'threadbridge-comments-for-echothread' ); ?></h2>
		<p>
			<?php
			printf(
				wp_kses(
					/* translators: 1: WP export link, 2: EchoThread import docs link. */
					__( 'For WordPress comments, download the file from <a href="%1$s">Tools &rarr; Export</a> and import it in your EchoThread dashboard. The <a href="%2$s" target="_blank" rel="noopener">import guide</a> has the steps, and covers Disqus too.', 'threadbridge-comments-for-echothread' ),
					array(
						'a' => array(
							'href'   => array(),
							'target' => array(),
							'rel'    => array(),
						),
					)
				),
				esc_url( admin_url( 'export.php' ) ),
				esc_url( 'https://echothread.io/docs#importing-comments' )
			);
			?>
		</p>
		<p class="description"><?php echo esc_html__( 'EchoThread shows no ads and uses no third-party trackers. It counts visits without cookies, and you can turn that off in your EchoThread site settings.', 'threadbridge-comments-for-echothread' ); ?></p>
	</div>
	<?php
}

/**
 * Add a "Settings" action link on the Plugins screen.
 *
 * @param array<string,string> $links Existing action links.
 * @return array<string,string>
 */
function echothread_comments_action_links( $links ) {
	$url      = admin_url( 'options-general.php?page=threadbridge-comments-for-echothread' );
	$settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'threadbridge-comments-for-echothread' ) . '</a>';
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'echothread_comments_action_links' );
