<?php
/**
 * Plugin Name:       Time to Read Block
 * Description:       Adds a "Time to Read" block that shows the estimated reading time of the post it is placed on.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       time-to-read-block
 *
 * @package TimeToReadBlock
 */

defined( 'ABSPATH' ) || exit;

define( 'TIME_TO_READ_BLOCK_VERSION', '1.0.0' );
define( 'TIME_TO_READ_BLOCK_DEFAULT_WPM', 200 );

require_once __DIR__ . '/includes/functions.php';

/**
 * Registers the shared analyzer script and the block itself.
 *
 * The analyzer script contains the JavaScript twin of the PHP counting logic
 * in includes/functions.php, so the editor preview matches the front end.
 */
function time_to_read_block_register() {
	wp_register_script(
		'time-to-read-block-analyzer',
		plugins_url( 'assets/js/analyzer.js', __FILE__ ),
		array( 'wp-html-entities' ),
		TIME_TO_READ_BLOCK_VERSION,
		true
	);

	wp_add_inline_script(
		'time-to-read-block-analyzer',
		'window.timeToReadBlockSettings = ' . wp_json_encode(
			array(
				'charactersPerMinute' => time_to_read_block_characters_per_minute(),
			)
		) . ';',
		'before'
	);

	register_block_type( __DIR__ . '/block' );
}
add_action( 'init', 'time_to_read_block_register' );
