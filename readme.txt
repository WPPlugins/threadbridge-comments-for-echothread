=== Comments – EchoThread ===
Contributors: cigan1
Tags: comments, comment moderation, spam protection, threaded comments, privacy
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A Disqus alternative for WordPress with threaded comments, emoji reactions and spam filtering. No ads and no third-party trackers.

== Description ==

EchoThread is a hosted comment system for WordPress and a [Disqus alternative](https://echothread.io) with no ads. It replaces your theme's comment area with threaded comments that readers can join as a guest, if you allow it, or with an account they already have. You paste in two settings and choose where the comments appear. There is no code to edit.

The comments are stored, filtered for spam and moderated on EchoThread's servers, and the plugin loads the comment box into your pages (under 65 KB gzipped). It adds **no ads, no third-party trackers and no database tables**.

= What you get =

* Threaded replies and emoji reactions.
* Spam filtering on every plan. A machine-learning model scores each comment, which helps with AI-written spam that a list of banned words would miss.
* Your own list of restricted words, one-click bans, and a trusted list for commenters you know. You can also close comments on older posts automatically.
* No ads and no third-party trackers. We don't sell your readers' data.
* A comment box in English, Korean, Italian, Simplified Chinese or Modern Greek. It follows each visitor's browser, or you can pick one language for everyone.
* Light and dark modes, your own accent color, and small icon buttons for sign-in where space is tight.
* Scripts that load asynchronously and don't use jQuery, so your post appears without waiting for the comments.
* Import from Disqus or from WordPress's own comments, so old discussions come with you.
* Correct comment counts on your home, category and tag pages. WordPress's own numbers stop updating once your comments move.
* Share buttons for X, Facebook, email and copying the link, and a heart to like the page. None of them load third-party scripts.
* Recent comments and popular threads for your sidebar, which Disqus no longer offers. Use the classic widget, or the `[echothread_recent]` and `[echothread_popular]` shortcodes. This needs the EchoThread Starter plan or above.

You can start on the free plan without a credit card.

= How it works =

1. [Get the WordPress settings for your site](https://echothread.io/register?utm_source=wordpress&utm_medium=plugin&utm_campaign=readme&next=%2Fsites%3Fcreate%3D1%26setup%3Dwordpress). One personal site is free up to 5,000 page views and 50 approved comments per month. Organizations get a 14-day trial.
2. Install and activate this plugin.
3. Go to **Settings → EchoThread Comments**, paste your **shortname** and **API key**.
4. Choose where comments appear: *Replace the theme comments* (recommended), *Append below the post content*, or *Manual*, which uses the `[echothread]` shortcode.

Save, then open a post to see the comments.

= Privacy =

This plugin loads `https://cdn.echothread.io/widget.js` on singular posts/pages where comments are enabled, `https://cdn.echothread.io/count.js` on every page while **Archive comment counts** is on, and `https://cdn.echothread.io/recent.js` on pages that show a recent comments or popular threads list. These scripts contact the EchoThread API to load and post comments and to fetch counts and lists. The widget also counts visits for the site owner, without cookies. The plugin itself sets no cookies and collects no personal data. See the [EchoThread privacy policy](https://echothread.io/privacy) for how the hosted service handles comment data.

== Installation ==

1. Upload the `threadbridge-comments-for-echothread` folder to `/wp-content/plugins/`, or install via **Plugins → Add New**.
2. Activate the plugin through the **Plugins** screen.
3. Visit **Settings → EchoThread Comments** and enter your site **shortname** and **API key** from your EchoThread dashboard.
4. Save and open two published posts. Leave a reply on the first and check that it stays off the second. Choose **Check installation** in EchoThread to confirm the live domain.

Moving from Disqus? [Check your export locally](https://echothread.io/tools/disqus-migration-checker/) before import. Compare a nested reply with the original before removing the old embed.

== Frequently Asked Questions ==

= Do I need an EchoThread account? =

Yes. You can create one free at echothread.io. Your dashboard then gives you the shortname and API key to paste into the plugin.

= Is the API key safe to expose? =

Yes. It is a public key, and anyone can see it in your page's HTML. It lets visitors load and post comments on your site. It can't open or change your account.

= Will this slow down my site? =

Not noticeably. The widget is under 65 KB gzipped and loads asynchronously, so your post appears without waiting for it. Two small scripts can load as well: one for comment counts, which you can turn off, and one on pages where you add a recent comments or popular threads list.

= Can I migrate my existing WordPress or Disqus comments? =

Yes. For WordPress comments, download the file from **Tools → Export** and import it in your EchoThread dashboard. For Disqus, import the XML file that Disqus gives you when you export.

= Does the plugin track my visitors? =

The plugin doesn't, but the EchoThread widget it loads counts visits for you, the site owner. It does this without cookies or third-party trackers. You can turn visitor analytics off in your EchoThread site settings, and a reader can opt out from the **Privacy** menu under the comments.

= Does the October 2026 PHP security release affect this plugin? =

No. The flaws (CVE-2026-109618 and CVE-2026-109619) are in PHP itself, and the fix comes from your host. PHP released fixes in 8.5.12, 8.4.27, 8.3.36 and 8.2.35 on 21 October 2026. Check your version under **Tools → Site Health → Info → Server** and ask your host whether they have applied the update. The plugin still works on PHP 7.4 and later, but PHP 8.1 and older no longer get fixes from the PHP project, so move to 8.2 or newer where you can.

= How do I show comments somewhere specific? =

Set placement to **Manual** and add the `[echothread]` shortcode wherever you want the thread to appear.

= Why do my category pages say "0 Comments"? =

The number comes from WordPress's own comment table, which stops changing once EchoThread hosts your comments. If you had comments before, you see the old total. If you never had any, you see zero.

Tick **Archive comment counts** in **Settings → EchoThread Comments** to replace those numbers with the ones from EchoThread. New installs have it on. If you first set up the plugin before version 1.3.0, it stays off until you tick it. If EchoThread can't be reached, readers see the number your theme printed.

= Can I put a comment count somewhere myself? =

Yes. Use `[echothread-count]` inside the loop, or `[echothread-count id="123"]` for a specific post. Add `text="Join the discussion"` to choose what shows until the count arrives.

The count follows your **Language** setting (or, on Auto, each visitor's browser), so a Greek site shows "4 σχόλια" and an English one "4 Comments". On a dark theme, if the count would be too hard to read against your background, EchoThread changes its colour. A colour you set on the count yourself is left alone.

If the count is inside a link to the post, clicking it takes the reader straight to the comments. This includes the old `#comments` links that many themes use. A link to any other place on the page is left alone.

== Screenshots ==

1. The settings page. Paste your shortname and API key, choose where the comments go, and save.
2. A thread under a post, with nested replies and reactions. Readers of this site can sign in with Google or GitHub.
3. The moderation queue in your EchoThread dashboard. You can approve, reject or delete each waiting comment, and ban or trust its author. The first one here has spam flags.
4. The same thread at phone width.

== Changelog ==

= 1.5.4 =
* Changed: the help text under **Archive comment counts** now tells you to tick the box to show EchoThread's number. It used to say "leave this ticked", which made no sense on sites where the box was off.
* Your settings stay as they are, and comments work the same way as before.

= 1.5.3 =
* Changed: the help text on the settings page is clearer. It now explains that the "auto" theme matches your page's background, that the widget counts visits without cookies, and that the `[echothread-count]` shortcode needs **Archive comment counts** ticked.
* Fixed: a link on the settings page was labelled "EchoThread dashboard" but opened the import guide. The label now says so.
* Your settings stay as they are, and comments work the same way as before.

= 1.5.2 =
* Added: a FAQ on the October 2026 PHP security release, explaining that the flaws are in PHP itself and how to check your host has applied the fix. No code changes.

= 1.5.1 =
* Fixed: a post whose WordPress comments are closed no longer hides the whole comment area. Readers can still see the discussion already on the post, including an imported archive. The comment form is replaced with the usual "comments are closed" notice, and no new comments are accepted.
* Fixed: archived discussions on old posts now stay visible even when your site automatically closes comments after a number of days.

= 1.5.0 =
* Added: **EchoThread: Recent comments / Popular threads**, a widget for Appearance → Widgets. Show your newest comments (with avatars, a short excerpt, the post and how long ago) or your busiest threads over the last 1 to 30 days, up to 10 items. It takes your theme's fonts and link colours.
* Added: the `[echothread_recent limit="5"]` and `[echothread_popular days="7"]` shortcodes, for a post, a page or a Shortcode block. Add `avatars="false"` to hide avatars, and `text="..."` for what shows if there is nothing to list yet.
* Fixed: deleting the plugin now also removes the sidebar widget's saved settings, and the uninstall routine no longer defines unprefixed globals.
* The lists need the EchoThread Starter plan or above. On other plans readers see the widget's fallback text, and the EchoThread dashboard explains why.

= 1.4.1 =
* Fixed: comment counts now follow the **Language** setting. The count shown by `[echothread-count]` (and the archive counts) was always English, so a Greek or Korean site saw "4 Comments" next to its own translated labels. With Auto it follows each visitor's browser, as the widget does.
* Fixed: a count placed in a dark theme's post-meta area is no longer black on black. If the colour a count would inherit can't be read against the background, EchoThread changes it to one that can. A colour set by you or your theme is left alone.

= 1.4.0 =
* Added: a **Language** setting. The widget is available in English, Korean, Italian, Simplified Chinese and Modern Greek. By default each visitor sees it in their own browser language, or you can pick one language for everyone. This changes the widget's own labels and dates. Comments are not translated.
* Added: a **Sign-in buttons** setting. Choose "Icons only" to show the social sign-in buttons as small icons in narrow layouts. The default is the full "Continue with ..." buttons.
* Fixed: WP Rocket's "Minify JavaScript files" setting no longer breaks the widget or drops its discussion structured data. The plugin now tells WP Rocket not to minify EchoThread's scripts, as it did for delayed JavaScript in 1.3.2, so you don't have to add an exclusion. If you previously added cdn.echothread.io to WP Rocket's excluded files, it is safe to remove.

= 1.3.2 =
* Fixed: the comments widget now works with WP Rocket's "Delay JavaScript Execution" setting. With it enabled, the comments area stayed empty and the discussion structured data was missing from the page, because WP Rocket postponed the widget script until a visitor clicked or scrolled. The plugin now tells WP Rocket to leave EchoThread's scripts alone, so you don't have to add an exclusion. If you previously added cdn.echothread.io to WP Rocket's excluded files, it is safe to remove.

= 1.3.1 =
* Fixed: the archive comment count no longer shows hidden screen-reader text, such as a post title, when a count hasn't loaded yet or can't be reached.
* Fixed: updating from an earlier version no longer turns on Archive comment counts by itself. It stays exactly as it was until you enable it under Settings → EchoThread Comments.

= 1.3.0 =
* Added: real comment counts on category, tag, author and home-page listings. WordPress stops updating its own counts once EchoThread takes over, so those pages showed zero or the number from the day you moved. Turn on **Archive comment counts** in the settings screen. One request fills a whole page, and your theme's existing markup is left alone if it fails.
* Added: the `[echothread-count]` shortcode, for placing a count yourself.
* Comment counts now include replies, matching the count shown on the post itself.

= 1.2.0 =
* Renamed to "Comments – EchoThread". The plugin, its settings and its slug are the same. The old name didn't say what the plugin does. The settings screen is now under **Settings → EchoThread Comments**.
* The feature list now mentions the moderation tools released at the same time: a list of restricted words for each site, banning or trusting a commenter, and closing discussions on older posts automatically.

= 1.1.0 =
* Fixed: "Replace the theme comments" now works on block themes. Block themes render a comments block instead of calling the classic comments template, so on every default theme since Twenty Twenty-Two the recommended placement did nothing and the WordPress comments stayed.
* Fixed: on classic themes the widget no longer breaks out of the content column. The replacement template now includes the comment area's wrapper, so a theme's limit on comment width still applies.
* Tested up to WordPress 7.1.

= 1.0.0 =
* Initial release: settings page (shortname, API key, placement, theme, accent color), replace/append/shortcode placement, async widget loading, WXR migration guidance, multisite-safe uninstall.

== Upgrade Notice ==

= 1.5.4 =
Corrects one line of help text on the settings page. No change to your settings or comments.

= 1.5.3 =
Clearer help text on the settings page. No change to your settings or comments.

= 1.5.2 =
Documentation only: adds a FAQ on the October 2026 PHP security release.

= 1.5.1 =
Keeps archived comments visible on posts where WordPress comments are closed.

= 1.5.0 =
Adds a recent comments / popular threads widget and shortcodes, the replacement for Disqus's retired sidebar widgets.

= 1.4.1 =
Fixes comment counts that were always in English regardless of your Language setting, and counts that were invisible on dark themes. Recommended for everyone, and for Greek, Italian, Korean or Chinese sites in particular.

= 1.4.0 =
Adds a widget language choice (English, Korean, Italian, Simplified Chinese, Modern Greek), an icon-only sign-in button option, and a fix so WP Rocket's JavaScript minification no longer hides the comments or their structured data. Recommended for WP Rocket users.

= 1.3.2 =
Fixes comments and archive counts that can disappear when WP Rocket's "Delay JavaScript Execution" setting is on. Recommended if you use WP Rocket.

= 1.3.1 =
Fixes a display issue in 1.3.0's archive comment counts and makes sure the feature stays off until you turn it on. Recommended for everyone on 1.3.0.

= 1.3.0 =
Fixes the "0 Comments" your category and home pages have been showing since you moved off WordPress comments. Enable **Archive comment counts** under Settings → EchoThread Comments.

= 1.2.0 =
The plugin is now called "Comments – EchoThread" and its settings screen is at Settings → EchoThread Comments. Your settings stay as they are.

= 1.1.0 =
Fixes "Replace the theme comments" on block themes, where it previously did nothing. Recommended for anyone on Twenty Twenty-Two or later.

= 1.0.0 =
First release of ThreadBridge Comments for EchoThread.
