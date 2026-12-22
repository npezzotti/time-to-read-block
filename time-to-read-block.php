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

/**
 * Registers the reading time binding source when Block Bindings is available.
 */
function time_to_read_block_register_binding_source() {
	if ( ! function_exists( 'register_block_bindings_source' ) ) {
		return;
	}

	register_block_bindings_source(
		'time-to-read/reading-time',
		array(
			'label'              => __( 'Reading time', 'time-to-read-block' ),
			'get_value_callback' => 'time_to_read_block_get_binding_value',
			'uses_context'       => array( 'postId', 'postType' ),
		)
	);
}
add_action( 'init', 'time_to_read_block_register_binding_source' );

/**
 * Returns the formatted reading time for a bound block attribute.
 *
 * @param array    $args  Binding arguments.
 * @param WP_Block $block Bound block instance.
 * @return string|null
 */
function time_to_read_block_get_binding_value( $args, $block ) {
	$post_id = ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();

	if ( ! $post_id || post_password_required( $post_id ) ) {
		return null;
	}

	$time = time_to_read_block_get_reading_time(
		$post_id,
		array(
			'words_per_minute' => $args['wordsPerMinute'] ?? TIME_TO_READ_BLOCK_DEFAULT_WPM,
			'include_images'   => ! empty( $args['includeImages'] ),
		)
	);

	if ( ! $time ) {
		return null;
	}

	$format = $args['format'] ?? 'minRead';
	if ( 'words' === $format ) {
		return time_to_read_block_format_word_count( $time['words'] + $time['characters'] );
	}

	return time_to_read_block_format_duration( $time['minutes'], $format );
}

/**
 * Registers a read-only reading time field for public post types with an editor.
 */
function time_to_read_block_register_rest_field() {
	$post_types = array();
	foreach ( get_post_types( array( 'public' => true ) ) as $post_type ) {
		if ( post_type_supports( $post_type, 'editor' ) ) {
			$post_types[] = $post_type;
		}
	}

	register_rest_field(
		$post_types,
		'reading_time',
		array(
			'get_callback' => 'time_to_read_block_get_rest_reading_time',
			'schema'       => array(
				'description' => __( 'Estimated reading time and content counts.', 'time-to-read-block' ),
				'type'        => array( 'object', 'null' ),
				'context'     => array( 'view', 'edit', 'embed' ),
				'readonly'    => true,
				'properties'  => array_fill_keys(
					array( 'words', 'characters', 'images', 'seconds', 'minutes' ),
					array( 'type' => 'integer' )
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'time_to_read_block_register_rest_field' );

/**
 * Returns the reading time for a post in a REST response.
 *
 * @param array           $data    Prepared post data.
 * @param string          $field   Field name.
 * @param WP_REST_Request $request REST request.
 * @return array|null
 */
function time_to_read_block_get_rest_reading_time( $data, $field, $request ) {
	$post = ! empty( $data['id'] ) ? get_post( (int) $data['id'] ) : null;
	if ( ! $post ) {
		return null;
	}

	if ( ! empty( $post->post_password ) && post_password_required( $post ) ) {
		$controller = new WP_REST_Posts_Controller( $post->post_type );
		if ( ! $controller->can_access_password_content( $post, $request ) ) {
			return null;
		}
	}

	return time_to_read_block_get_reading_time( $post );
}
