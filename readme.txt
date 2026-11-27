=== Time to Read Block ===
Tags: reading time, read time, block, word count, estimate
Requires at least: 6.3
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A block that shows how long the post it sits on takes to read.

== Description ==

Add the **Time to Read** block to a post, a page, or a template (single post template, Query Loop, etc.) and it shows an estimate such as "5 min read".

* Updates live in the editor as you write.
* Works inside the Query Loop block, so archive and blog pages can show the reading time of every post.
* Adjustable reading speed (words per minute).
* Three formats: "5 min read", "5 minutes", "5 min".
* Optional label, clock icon and word count.
* Optional extra time for images.
* Chinese and Japanese text is measured in characters (500 per minute by default), since those languages don't put spaces between words.
* Supports the standard colour, typography and spacing controls.
* No build step and no settings page. It stores nothing in the database.

== How it's calculated ==

The block reads the post's content, ignores block markup, HTML tags, shortcode tags, scripts and styles, and counts the remaining words. Time is words ÷ words per minute, rounded to the nearest minute, with a minimum of 1 minute.

When "Include time to look at images" is on, it adds 12 seconds for the first image, 11 for the second, and so on down to 3 seconds for every image from the tenth onward.

Password-protected posts don't show a reading time until they are unlocked.

== For developers ==

Get a post's reading time in PHP:

`$time = time_to_read_block_get_reading_time( $post_id, array( 'words_per_minute' => 230 ) );`

This returns an array with `words`, `characters`, `images`, `seconds` and `minutes`.

Filters:

* `time_to_read_block_content` - change the text that is measured (e.g. add custom fields). The editor preview only sees post content, so it won't reflect changes made here.
* `time_to_read_block_reading_time` - change the final result.
* `time_to_read_block_characters_per_minute` - reading speed for Chinese and Japanese text.

In JavaScript, `window.timeToReadBlock.analyze( html )` and `window.timeToReadBlock.estimateMinutes( stats, options )` are available in the editor.

== Installation ==

1. Upload the `time-to-read-block` folder to `/wp-content/plugins/`, or upload the zip under Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. In the editor, add the "Time to Read" block (search for "time to read" or "reading time").

== Changelog ==

= 1.0.0 =
* First release.
