/**
 * Editor script for the "Time to Read" block.
 *
 * Written in plain JavaScript (no JSX) so the plugin works without a build
 * step. Block metadata comes from block.json, registered on the server.
 */
( function ( wp, analyzer ) {
	'use strict';

	const { registerBlockType, serialize } = wp.blocks;
	const { __, _n, sprintf } = wp.i18n;
	const { createElement: el, Fragment, useMemo } = wp.element;
	const { useBlockProps, InspectorControls, BlockControls, AlignmentControl } =
		wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } =
		wp.components;
	const { useSelect } = wp.data;

	const CLASS_NAME = 'wp-block-time-to-read-reading-time';

	// Must match TIME_TO_READ_BLOCK_ICON_PATH in includes/functions.php.
	const ICON_PATH =
		'M12 3.75a8.25 8.25 0 1 0 0 16.5 8.25 8.25 0 0 0 0-16.5ZM2.25 12a9.75 9.75 0 1 1 19.5 0 9.75 9.75 0 0 1-19.5 0Zm10.5-5.25v4.85l3.28 2.19-.83 1.25-3.95-2.64V6.75h1.5Z';

	// Shown when there is no post to measure, e.g. while editing a template.
	const SAMPLE_STATS = { words: 1000, characters: 0, images: 0 };

	function formatNumber( number ) {
		try {
			return number.toLocaleString(
				document.documentElement.lang || undefined
			);
		} catch ( error ) {
			return String( number );
		}
	}

	function formatDuration( minutes, style ) {
		const number = formatNumber( minutes );

		switch ( style ) {
			case 'minutes':
				return sprintf(
					/* translators: %s: Number of minutes. */
					_n( '%s minute', '%s minutes', minutes, 'time-to-read-block' ),
					number
				);
			case 'compact':
				return sprintf(
					/* translators: %s: Number of minutes, abbreviated, e.g. "5 min". */
					_n( '%s min', '%s min', minutes, 'time-to-read-block' ),
					number
				);
			default:
				return sprintf(
					/* translators: %s: Number of minutes. */
					_n( '%s min read', '%s min read', minutes, 'time-to-read-block' ),
					number
				);
		}
	}

	function formatWordCount( count ) {
		return sprintf(
			/* translators: %s: Number of words. */
			_n( '%s word', '%s words', count, 'time-to-read-block' ),
			formatNumber( count )
		);
	}

	/**
	 * Analyzes a post's content, including unsaved edits.
	 *
	 * @param {number} postId
	 * @param {string} postType
	 * @return {Object|null} Stats from the analyzer, or null if unavailable.
	 */
	function usePostStats( postId, postType ) {
		const { blocks, content } = useSelect(
			( select ) => {
				if ( ! postId || ! postType ) {
					return {};
				}
				const record = select( 'core' ).getEditedEntityRecord(
					'postType',
					postType,
					postId
				);
				return record
					? { blocks: record.blocks, content: record.content }
					: {};
			},
			[ postId, postType ]
		);

		return useMemo( () => {
			let html;
			// Unsaved edits live in `blocks`; fall back to the saved raw content.
			if ( Array.isArray( blocks ) ) {
				html = serialize( blocks );
			} else if ( typeof content === 'string' ) {
				html = content;
			} else {
				return null;
			}
			return analyzer.analyze( html );
		}, [ blocks, content ] );
	}

	/**
	 * Builds the same markup as block/render.php.
	 *
	 * @param {Object} attributes
	 * @param {Object} stats
	 * @return {Array} Child elements, separated by spaces.
	 */
	function renderParts( attributes, stats ) {
		const minutes = analyzer.estimateMinutes( stats, {
			wordsPerMinute: attributes.wordsPerMinute,
			includeImages: attributes.includeImages,
		} );
		const parts = [];

		if ( attributes.showIcon ) {
			parts.push(
				el(
					'svg',
					{
						className: CLASS_NAME + '__icon',
						xmlns: 'http://www.w3.org/2000/svg',
						viewBox: '0 0 24 24',
						width: 24,
						height: 24,
						'aria-hidden': 'true',
						focusable: 'false',
					},
					el( 'path', { d: ICON_PATH } )
				)
			);
		}

		if ( attributes.prefix ) {
			parts.push(
				el( 'span', { className: CLASS_NAME + '__prefix' }, attributes.prefix )
			);
		}

		parts.push(
			el(
				'time',
				{ className: CLASS_NAME + '__value', dateTime: 'PT' + minutes + 'M' },
				formatDuration( minutes, attributes.displayStyle )
			)
		);

		if ( attributes.showWordCount ) {
			parts.push(
				el(
					'span',
					{ className: CLASS_NAME + '__separator', 'aria-hidden': 'true' },
					'\u00B7'
				),
				el(
					'span',
					{ className: CLASS_NAME + '__words' },
					formatWordCount( stats.words + stats.characters )
				)
			);
		}

		return parts.reduce(
			( children, part, index ) =>
				index ? [children.concat( ' ', part )] : [ part ],
			[],
		);
	}

	function Edit( { attributes, setAttributes, context } ) {
		const {
			textAlign,
			wordsPerMinute,
			displayStyle,
			prefix,
			showIcon,
			showWordCount,
			includeImages,
		} = attributes;

		const postStats = usePostStats( context.postId, context.postType );
		const isSample = ! postStats;

		const blockProps = useBlockProps( {
			className: textAlign ? 'has-text-align-' + textAlign : undefined,
		} );

		return el(
			Fragment,
			null,
			el(
				BlockControls,
				{ group: 'block' },
				el( AlignmentControl, {
					value: textAlign,
					onChange: ( value ) => setAttributes( { textAlign: value } ),
				} )
			),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Settings', 'time-to-read-block' ) },
					isSample &&
						el(
							'p',
							{ className: 'components-base-control__help' },
							__(
								'Showing a sample value. The real reading time is calculated for each post.',
								'time-to-read-block'
							)
						),
					el( RangeControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Reading speed (words per minute)', 'time-to-read-block' ),
						help: __(
							'Adults read around 200–250 words per minute on screen.',
							'time-to-read-block'
						),
						value: wordsPerMinute,
						min: 100,
						max: 500,
						step: 10,
						allowReset: true,
						resetFallbackValue: 200,
						onChange: ( value ) =>
							setAttributes( { wordsPerMinute: value || 200 } ),
					} ),
					el( SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Format', 'time-to-read-block' ),
						value: displayStyle,
						options: [
							{ value: 'minRead', label: formatDuration( 5, 'minRead' ) },
							{ value: 'minutes', label: formatDuration( 5, 'minutes' ) },
							{ value: 'compact', label: formatDuration( 5, 'compact' ) },
						],
						onChange: ( value ) => setAttributes( { displayStyle: value } ),
					} ),
					el( TextControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Label', 'time-to-read-block' ),
						help: __(
							'Optional text shown before the time, e.g. "Reading time:".',
							'time-to-read-block'
						),
						value: prefix,
						onChange: ( value ) => setAttributes( { prefix: value } ),
					} ),
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Show clock icon', 'time-to-read-block' ),
						checked: showIcon,
						onChange: ( value ) => setAttributes( { showIcon: value } ),
					} ),
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Show word count', 'time-to-read-block' ),
						checked: showWordCount,
						onChange: ( value ) => setAttributes( { showWordCount: value } ),
					} ),
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Include time to look at images', 'time-to-read-block' ),
						help: __(
							'Adds 12 seconds for the first image, 1 second less for each one after it, down to 3 seconds.',
							'time-to-read-block'
						),
						checked: includeImages,
						onChange: ( value ) => setAttributes( { includeImages: value } ),
					} )
				)
			),
			el(
				'div',
				blockProps,
				...renderParts( attributes, postStats || SAMPLE_STATS )
			)
		);
	}

	registerBlockType( 'time-to-read/reading-time', {
		edit: Edit,
		save: () => null, // Rendered on the server by render.php.
	} );
} )( window.wp, window.timeToReadBlock );
