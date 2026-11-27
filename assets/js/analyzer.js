/**
 * Reading-time analyzer.
 *
 * JavaScript twin of the counting rules in includes/functions.php, used by the
 * block editor to show a live estimate. Keep the two files in sync.
 *
 * Exposed as window.timeToReadBlock for use by other scripts.
 */
( function ( root ) {
	'use strict';

	const SPACE =
		'\\s\\u00A0\\u1680\\u2000-\\u200B\\u2028\\u2029\\u202F\\u205F\\u3000\\uFEFF';
	// Chinese characters, hiragana and katakana (letters only, not punctuation).
	// Same explicit ranges as TIME_TO_READ_BLOCK_CJK_CHARS in PHP.
	const CJK_RE =
		/[\u3005-\u3007\u3021-\u3029\u3031-\u3035\u3038-\u303C\u3041-\u3096\u309D-\u309F\u30A1-\u30FA\u30FC-\u30FF\u31F0-\u31FF\u3400-\u4DBF\u4E00-\u9FFF\uF900-\uFAFF\uFF66-\uFF9F\u{20000}-\u{323AF}]/gu;
	const WORD_RE = new RegExp(
		'[^' + SPACE + ']*[\\p{L}\\p{N}][^' + SPACE + ']*',
		'gu'
	);

	function decodeEntities( text ) {
		const wp = root.wp;
		return wp && wp.htmlEntities
			? wp.htmlEntities.decodeEntities( text )
			: text;
	}

	function countMatches( text, re ) {
		const matches = text.match( re );
		return matches ? matches.length : 0;
	}

	/**
	 * Counts the readable words, CJK characters and images in post content.
	 *
	 * @param {string} content Raw post content (block markup, HTML or text).
	 * @return {{words: number, characters: number, images: number}} Counts.
	 */
	function analyze( content ) {
		let text = String( content || '' );

		// Remove things nobody reads: scripts, styles and comments (incl. block delimiters).
		text = text.replace( /<(script|style)\b[^>]*>[\s\S]*?<\/\1\s*>/gi, ' ' );
		text = text.replace( /<!--[\s\S]*?-->/g, ' ' );

		const images = countMatches( text, /<img\b/gi );

		// Remove shortcode tags (keeping any text they wrap) and HTML tags.
		text = text.replace( /\[\/?[a-z][\w-]*(?:\s[^\]]*)?\]/gi, ' ' );
		text = text.replace( /<[^>]*>/g, ' ' );
		text = decodeEntities( text );

		const characters = countMatches( text, CJK_RE );
		text = text.replace( CJK_RE, ' ' );

		// A word is any run of non-space characters containing a letter or number.
		const words = countMatches( text, WORD_RE );

		return { words, characters, images };
	}

	function getSettings() {
		return root.timeToReadBlockSettings || {};
	}

	/**
	 * Estimates reading time in seconds.
	 *
	 * @param {Object}  stats                         Result of analyze().
	 * @param {Object}  options
	 * @param {number}  options.wordsPerMinute        Reading speed. Default 200.
	 * @param {number}  options.charactersPerMinute   CJK reading speed. Default 500.
	 * @param {boolean} options.includeImages         Add viewing time for images.
	 * @return {number} Seconds.
	 */
	function estimateSeconds( stats, options ) {
		const opts = options || {};
		const rawWpm =
			opts.wordsPerMinute === undefined ? 200 : opts.wordsPerMinute;
		// Same as PHP's max( 1, absint( $wpm ) ).
		const wpm = Math.max( 1, Math.floor( Math.abs( Number( rawWpm ) ) ) || 0 );
		const cpm = Math.max(
			1,
			opts.charactersPerMinute || getSettings().charactersPerMinute || 500
		);

		let seconds =
			( stats.words / wpm ) * 60 + ( stats.characters / cpm ) * 60;

		if ( opts.includeImages ) {
			for ( let i = 0; i < stats.images; i++ ) {
				seconds += Math.max( 3, 12 - i );
			}
		}

		return seconds;
	}

	/**
	 * Estimates reading time in whole minutes (never less than 1).
	 *
	 * @param {Object} stats   Result of analyze().
	 * @param {Object} options See estimateSeconds().
	 * @return {number} Minutes.
	 */
	function estimateMinutes( stats, options ) {
		return Math.max( 1, Math.round( estimateSeconds( stats, options ) / 60 ) );
	}

	const api = { analyze, estimateSeconds, estimateMinutes };

	root.timeToReadBlock = Object.assign( root.timeToReadBlock || {}, api );

	if ( typeof module === 'object' && module.exports ) {
		module.exports = api;
	}
} )( typeof window !== 'undefined' ? window : globalThis );
