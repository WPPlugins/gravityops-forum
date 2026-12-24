<?php
/**
 * Keeps text written by forum members from running as shortcodes.
 *
 * @package GravityOps\Forum
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gravity_Ops_Forum_Visitor_Text
 *
 * Shortcodes run after merge tags are replaced, so a title, a post or a display name has to be
 * encoded when it goes into a notification. Every bracket is encoded, whatever follows it: which
 * names are shortcodes can change later, and WordPress or a mail template can change the text
 * around them. HTML shows the encoded characters as typed. Gravity Forms decodes them in subjects,
 * From names and plain-text messages, after its shortcodes ran.
 */
final class Gravity_Ops_Forum_Visitor_Text {

	/**
	 * Characters a shortcode's name cannot contain.
	 */
	const NOT_IN_NAME = '<>&\/\[\]\x00-\x20=';

	/**
	 * Replace merge tags in text whose own shortcodes have to keep running.
	 *
	 * All tags are replaced in one pass, so a tag in a value is never replaced.
	 *
	 * @param string $text       Text with merge tags.
	 * @param array  $values     Values from visitors by merge tag.
	 * @param array  $own_values Values the plugin built itself, inserted as they are, by merge tag.
	 * @param string $format     Gravity Forms' output format: html, text or url.
	 * @return string
	 */
	public static function fill( string $text, array $values, array $own_values, string $format ): string {
		$tags = array_merge( array_keys( $values ), array_keys( $own_values ) );
		if ( ! $tags ) {
			return $text;
		}
		$pattern = '/' . implode( '|', array_map( static fn( $tag ) => preg_quote( $tag, '/' ), $tags ) ) . '/';
		preg_match_all( $pattern, $text, $matches, PREG_OFFSET_CAPTURE );

		$output   = '';
		$position = 0;
		foreach ( $matches[0] as [ $tag, $offset ] ) {
			$output  .= substr( $text, $position, $offset - $position );
			$position = $offset + strlen( $tag );
			if ( isset( $own_values[ $tag ] ) ) {
				$output .= $own_values[ $tag ];
			} elseif ( 'url' === $format ) {
				$output .= rawurlencode( $values[ $tag ] );
			} else {
				// In "[{topic_title}]" the value would name the shortcode, so that bracket is text too.
				if ( preg_match( '/\[\/?[^' . self::NOT_IN_NAME . ']*$/D', $output, $name, PREG_OFFSET_CAPTURE ) ) {
					$output = substr_replace( $output, 'text' === $format ? '&#91;' : '&#091;', $name[0][1], 1 );
				}
				$output .= self::encode( (string) $values[ $tag ], $output, substr( $text, $position ), $format );
			}
		}

		return $output . substr( $text, $position );
	}

	/**
	 * Encode the brackets in finished HTML.
	 *
	 * A page can run shortcodes again on what a shortcode returned, for example when a block printed it.
	 * Scripts and styles are left alone: entities are not decoded there.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function protect_html( string $html ): string {
		$protected = preg_replace_callback(
			'#<(script|style)\b.*?</\1\s*>|\[#is',
			static fn( $matches ) => '[' === $matches[0] ? '&#091;' : $matches[0],
			$html
		);

		return $protected ?? str_replace( '[', '&#091;', $html );
	}

	/**
	 * Encode a value for the place it goes to.
	 *
	 * @param string $value  Value.
	 * @param string $before Finished text before the value.
	 * @param string $after  Text after the value, with its merge tags.
	 * @param string $format html or text.
	 * @return string
	 */
	private static function encode( string $value, string $before, string $after, string $format ): string {
		$is_text   = 'text' === $format;
		$shortcode = self::open_shortcode( $before, $after, $is_text );

		// WordPress ignores shortcodes inside an HTML tag or comment, so one left open here would switch off
		// those after it. Plain text shows the entity, so there only when there is a shortcode to protect.
		if ( ! $is_text || '' !== $shortcode || '' !== self::from_registered_shortcode( $after ) ) {
			$value = preg_replace( '/<(?=!--(?!.*?-->))|<(?!!--)(?![^<>]*>)/s', '&#060;', $value ) ?? str_replace( '<', '&#060;', $value );
		}

		// Gravity Forms decodes exactly these in plain text. In HTML the three-digit ones survive
		// do_shortcode(), and braces stay encoded if merge tags are replaced again.
		$map = $is_text
			? [
				'['  => '&#91;',
				']'  => '&#93;',
				'\\' => '&#92;',
				'{'  => '&#x7b;',
			]
			: [
				'['      => '&#091;',
				']'      => '&#093;',
				'\\'     => '&#092;',
				'{'      => '&#123;',
				'}'      => '&#125;',
				'&#91;'  => '&#091;',
				'&#93;'  => '&#093;',
				'&#x7b;' => '&#123;',
			];

		if ( '' !== $shortcode ) {
			$map += self::attribute_map( $shortcode, $after );
			if ( str_ends_with( $value, '/' ) && isset( $map[' '] ) ) {
				$value = substr( $value, 0, -1 ) . '&#047;'; // "/]" would make the shortcode self-closing.
			}
		}
		if ( ( ! $is_text || '' !== $shortcode ) && preg_match( '/<[a-z\/!][^>]*$/iD', $before ) ) {
			$map += [
				'"' => '&#034;',
				"'" => '&#039;',
				'<' => '&#060;',
				'>' => '&#062;',
			];
		}

		return strtr( $value, $map );
	}

	/**
	 * The shortcode tag a value sits in, from its bracket up to the value.
	 *
	 * @param string $before  Text before the value.
	 * @param string $after   Text after the value.
	 * @param bool   $is_text Whether the text is plain text.
	 * @return string Empty when the value is not inside a shortcode's tag.
	 */
	private static function open_shortcode( string $before, string $after, bool $is_text ): string {
		$tail = strrchr( $before, ']' );
		$tail = false === $tail ? $before : $tail;
		if ( ! str_contains( $after, ']' ) || ! preg_match( '/\[\/?[^' . self::NOT_IN_NAME . ']/', $tail, $match, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}

		// Plain text shows what is encoded for an attribute, so there "[New topic: {topic_title}]" is no shortcode.
		return $is_text ? self::from_registered_shortcode( $tail ) : substr( $tail, $match[0][1] );
	}

	/**
	 * The text from its first registered shortcode on.
	 *
	 * Only for plain text, whose shortcodes run right after this.
	 *
	 * @param string $text Text.
	 * @return string Empty when it has none.
	 */
	private static function from_registered_shortcode( string $text ): string {
		$names = array_keys( (array) ( $GLOBALS['shortcode_tags'] ?? [] ) );
		preg_match_all( '/\[\/?([^' . self::NOT_IN_NAME . ']+)/', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $matches as $match ) {
			foreach ( $names as $name ) {
				if ( str_starts_with( $match[1][0], (string) $name ) ) {
					return substr( $text, $match[0][1] );
				}
			}
		}
		return '';
	}

	/**
	 * What else to encode so that a value stays inside the attribute it was put in.
	 *
	 * @param string $shortcode The shortcode's tag up to the value.
	 * @param string $after     Text after the value.
	 * @return string[]
	 */
	private static function attribute_map( string $shortcode, string $after ): array {
		$map = [
			'"' => '&#034;',
			"'" => '&#039;',
		];

		// Spaces are safe only between quotes that WordPress will read as such: every attribute before
		// the value is well formed, and the quote closes before the tag does.
		$well_formed = '/^\[[^\s\/\]]+(?:\s+(?:[\w-]+\s*=\s*)?(?:"[^"]*"|\'[^\']*\'|[^\s"\'=]+))*\s+(?:[\w-]+\s*=\s*)?(["\'])(?:(?!\1).)*$/Ds';
		if ( preg_match( $well_formed, $shortcode, $match ) && preg_match( '/^[^\]' . $match[1] . ']*' . $match[1] . '[\s\]\/]/', $after ) ) {
			return $map;
		}

		foreach ( [ ' ', "\t", "\n", "\r", "\f", "\v", "\u{00A0}", "\u{200B}" ] as $space ) {
			$map[ $space ] = '&#032;';
		}
		if ( ! preg_match( '/=\s*\S*$/D', $shortcode ) ) {
			$map['='] = '&#061;'; // Not after "name=", so it would name an attribute.
		}

		return $map;
	}
}
