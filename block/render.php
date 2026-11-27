<?php
/**
 * Front-end markup for the "Time to Read" block.
 *
 * The editor builds the same markup in block/index.js (renderParts()).
 *
 * @package TimeToReadBlock
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused, this is a dynamic block).
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

// postId comes from block context, so the block also works inside a Query Loop.
$ttr_post_id = ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();

if ( ! $ttr_post_id || post_password_required( $ttr_post_id ) ) {
	return;
}

$ttr_time = time_to_read_block_get_reading_time(
	$ttr_post_id,
	array(
		'words_per_minute' => isset( $attributes['wordsPerMinute'] ) ? $attributes['wordsPerMinute'] : TIME_TO_READ_BLOCK_DEFAULT_WPM,
		'include_images'   => ! empty( $attributes['includeImages'] ),
	)
);

if ( ! $ttr_time ) {
	return;
}

$ttr_class = 'wp-block-time-to-read-reading-time';
$ttr_parts = array();

if ( ! empty( $attributes['showIcon'] ) ) {
	$ttr_parts[] = time_to_read_block_icon( $ttr_class . '__icon' );
}

if ( ! empty( $attributes['prefix'] ) ) {
	$ttr_parts[] = sprintf( '<span class="%s__prefix">%s</span>', $ttr_class, esc_html( $attributes['prefix'] ) );
}

$ttr_parts[] = sprintf(
	'<time class="%s__value" datetime="PT%dM">%s</time>',
	$ttr_class,
	$ttr_time['minutes'],
	esc_html( time_to_read_block_format_duration( $ttr_time['minutes'], isset( $attributes['displayStyle'] ) ? $attributes['displayStyle'] : 'minRead' ) )
);

if ( ! empty( $attributes['showWordCount'] ) ) {
	$ttr_parts[] = sprintf( '<span class="%s__separator" aria-hidden="true">&middot;</span>', $ttr_class );
	$ttr_parts[] = sprintf(
		'<span class="%s__words">%s</span>',
		$ttr_class,
		esc_html( time_to_read_block_format_word_count( $ttr_time['words'] + $ttr_time['characters'] ) )
	);
}

$ttr_wrapper = get_block_wrapper_attributes(
	array(
		'class' => empty( $attributes['textAlign'] ) ? '' : 'has-text-align-' . sanitize_html_class( $attributes['textAlign'] ),
	)
);

// All parts are escaped above.
printf( '<div %s>%s</div>', $ttr_wrapper, implode( ' ', $ttr_parts ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
