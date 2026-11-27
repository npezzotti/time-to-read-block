<?php
/**
 * Reading-time calculation helpers.
 *
 * The counting rules here are mirrored in assets/js/analyzer.js. If you change
 * one, change the other so the editor preview keeps matching the front end.
 *
 * @package TimeToReadBlock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Characters that separate words. Listed explicitly (rather than relying on \s
 * alone) so PHP and JavaScript treat Unicode spaces identically.
 */
const TIME_TO_READ_BLOCK_SPACE_CHARS = '\s\x{00A0}\x{1680}\x{2000}-\x{200B}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}';

/**
 * Chinese characters, hiragana and katakana (letters only, not punctuation).
 * These are written without spaces between words, so they are measured in
 * characters instead. Listed as explicit ranges rather than \p{Han} etc.
 * because PCRE versions disagree on what those properties include.
 */
const TIME_TO_READ_BLOCK_CJK_CHARS = '\x{3005}-\x{3007}\x{3021}-\x{3029}\x{3031}-\x{3035}\x{3038}-\x{303C}\x{3041}-\x{3096}\x{309D}-\x{309F}\x{30A1}-\x{30FA}\x{30FC}-\x{30FF}\x{31F0}-\x{31FF}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{F900}-\x{FAFF}\x{FF66}-\x{FF9F}\x{20000}-\x{323AF}';

/**
 * SVG path for the clock icon. Mirrored in block/index.js.
 */
const TIME_TO_READ_BLOCK_ICON_PATH = 'M12 3.75a8.25 8.25 0 1 0 0 16.5 8.25 8.25 0 0 0 0-16.5ZM2.25 12a9.75 9.75 0 1 1 19.5 0 9.75 9.75 0 0 1-19.5 0Zm10.5-5.25v4.85l3.28 2.19-.83 1.25-3.95-2.64V6.75h1.5Z';

/**
 * Reading speed for Chinese and Japanese text, in characters per minute.
 *
 * @return int
 */
function time_to_read_block_characters_per_minute() {
	/**
	 * Filters the reading speed used for Chinese and Japanese text.
	 *
	 * @param int $characters_per_minute Default 500.
	 */
	return max( 1, (int) apply_filters( 'time_to_read_block_characters_per_minute', 500 ) );
}

/**
 * Counts the readable words, CJK characters and images in a chunk of post content.
 *
 * @param string $content Raw post content (block markup, HTML or plain text).
 * @return array{words:int, characters:int, images:int}
 */
function time_to_read_block_analyze( $content ) {
	$content = wp_check_invalid_utf8( (string) $content, true );

	// Remove things nobody reads: scripts, styles and comments (which includes block delimiters).
	$content = preg_replace( '#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', $content );
	$content = preg_replace( '/<!--.*?-->/s', ' ', $content );

	$images = preg_match_all( '/<img\b/i', $content );

	// Remove shortcode tags (keeping any text they wrap) and HTML tags.
	$content = preg_replace( '/\[\/?[a-z][\w-]*(?:\s[^\]]*)?\]/i', ' ', $content );
	$content = preg_replace( '/<[^>]*>/', ' ', $content );
	$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	$cjk_pattern = '/[' . TIME_TO_READ_BLOCK_CJK_CHARS . ']/u';
	$characters  = preg_match_all( $cjk_pattern, $content );
	$content     = preg_replace( $cjk_pattern, ' ', $content );

	// A word is any run of non-space characters that contains a letter or a number.
	$space = TIME_TO_READ_BLOCK_SPACE_CHARS;
	$words = preg_match_all( '/[^' . $space . ']*[\p{L}\p{N}][^' . $space . ']*/u', (string) $content );

	return array(
		'words'      => (int) $words,
		'characters' => (int) $characters,
		'images'     => (int) $images,
	);
}

/**
 * Estimates how long content takes to read.
 *
 * Images (when included) follow the approach popularised by Medium: 12 seconds
 * for the first image, one second less for each one after it, down to 3 seconds.
 *
 * @param array $stats            Result of time_to_read_block_analyze().
 * @param int   $words_per_minute Reading speed.
 * @param bool  $include_images   Whether to add viewing time for images.
 * @return float Seconds.
 */
function time_to_read_block_estimate_seconds( array $stats, $words_per_minute, $include_images = false ) {
	$wpm     = max( 1, absint( $words_per_minute ) );
	$cpm     = time_to_read_block_characters_per_minute();
	$seconds = ( $stats['words'] / $wpm ) * 60 + ( $stats['characters'] / $cpm ) * 60;

	if ( $include_images ) {
		for ( $i = 0; $i < $stats['images']; $i++ ) {
			$seconds += max( 3, 12 - $i );
		}
	}

	return $seconds;
}

/**
 * Returns the reading time of a post.
 *
 * Usable from themes and other plugins, e.g.:
 *
 *     $time = time_to_read_block_get_reading_time( get_the_ID() );
 *     echo esc_html( $time['minutes'] );
 *
 * @param int|WP_Post|null $post Post ID or object. Defaults to the current post.
 * @param array            $args {
 *     Optional. Calculation settings.
 *
 *     @type int  $words_per_minute Reading speed. Default 200.
 *     @type bool $include_images   Add viewing time for images. Default false.
 * }
 * @return array{words:int, characters:int, images:int, seconds:int, minutes:int}|null
 *         Null when the post does not exist.
 */
function time_to_read_block_get_reading_time( $post = null, $args = array() ) {
	$post = get_post( $post );

	if ( ! $post ) {
		return null;
	}

	$args = wp_parse_args(
		$args,
		array(
			'words_per_minute' => TIME_TO_READ_BLOCK_DEFAULT_WPM,
			'include_images'   => false,
		)
	);

	/**
	 * Filters the content measured for a post's reading time.
	 *
	 * Useful for adding text stored outside post_content, such as custom fields.
	 * Note: the editor preview only sees post content, so it will not reflect
	 * anything added here.
	 *
	 * @param string  $content Raw post content.
	 * @param WP_Post $post    The post being measured.
	 */
	$content = apply_filters( 'time_to_read_block_content', $post->post_content, $post );

	$stats   = time_to_read_block_analyze( $content );
	$seconds = time_to_read_block_estimate_seconds( $stats, $args['words_per_minute'], $args['include_images'] );

	$result = array_merge(
		$stats,
		array(
			'seconds' => (int) round( $seconds ),
			'minutes' => max( 1, (int) round( $seconds / 60 ) ),
		)
	);

	/**
	 * Filters the calculated reading time of a post.
	 *
	 * @param array   $result Keys: words, characters, images, seconds, minutes.
	 * @param WP_Post $post   The post being measured.
	 * @param array   $args   Calculation settings.
	 */
	return apply_filters( 'time_to_read_block_reading_time', $result, $post, $args );
}

/**
 * Formats a number of minutes for display.
 *
 * @param int    $minutes Minutes.
 * @param string $style   One of 'minRead' (5 min read), 'minutes' (5 minutes) or 'compact' (5 min).
 * @return string
 */
function time_to_read_block_format_duration( $minutes, $style = 'minRead' ) {
	$number = number_format_i18n( $minutes );

	switch ( $style ) {
		case 'minutes':
			/* translators: %s: Number of minutes. */
			return sprintf( _n( '%s minute', '%s minutes', $minutes, 'time-to-read-block' ), $number );

		case 'compact':
			/* translators: %s: Number of minutes, abbreviated, e.g. "5 min". */
			return sprintf( _n( '%s min', '%s min', $minutes, 'time-to-read-block' ), $number );

		default:
			/* translators: %s: Number of minutes. */
			return sprintf( _n( '%s min read', '%s min read', $minutes, 'time-to-read-block' ), $number );
	}
}

/**
 * Formats a word count for display.
 *
 * @param int $count Number of words.
 * @return string
 */
function time_to_read_block_format_word_count( $count ) {
	/* translators: %s: Number of words. */
	return sprintf( _n( '%s word', '%s words', $count, 'time-to-read-block' ), number_format_i18n( $count ) );
}

/**
 * Returns the clock icon markup.
 *
 * @param string $class_name CSS class for the <svg> element.
 * @return string
 */
function time_to_read_block_icon( $class_name ) {
	return sprintf(
		'<svg class="%s" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="%s"></path></svg>',
		esc_attr( $class_name ),
		esc_attr( TIME_TO_READ_BLOCK_ICON_PATH )
	);
}
