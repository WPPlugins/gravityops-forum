<?php
/**
 * Shared configuration validation primitives.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates static configuration without allowing executable metadata.
 */
final class Schema {

	/**
	 * Check ordered-list keys on PHP 7.4.
	 *
	 * @param mixed $value Candidate list.
	 * @return bool
	 */
	public static function is_list( $value ): bool {
		return is_array( $value ) && ( [] === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) );
	}


	/**
	 * Require exactly the declared keys.
	 *
	 * @param mixed    $value Configuration value.
	 * @param string[] $keys  Expected keys.
	 * @param string   $path  Safe diagnostic location.
	 * @return void
	 */
	public static function keys( $value, $keys, $path ): void {
		if ( ! is_array( $value ) ) {
			self::fail( $path, 'must be an object' );
		}
		$actual = array_keys( $value );
		sort( $actual );
		sort( $keys );
		if ( $actual !== $keys ) {
			self::fail( $path, 'has missing or unknown fields' );
		}
	}

	/**
	 * Require bounded UTF-8 plain text.
	 *
	 * @param mixed  $value Value.
	 * @param int    $limit Character limit.
	 * @param string $path  Safe diagnostic location.
	 * @param bool   $allow_empty Whether empty text is permitted.
	 * @return string
	 */
	public static function text( $value, $limit, $path, $allow_empty = false ): string {
		if ( ! is_string( $value ) || ! preg_match( '//u', $value ) || strlen( $value ) > $limit * 4 || preg_match_all( '/./us', $value ) > $limit || ( ! $allow_empty && '' === trim( $value ) ) || preg_match( '/[\x00-\x1f\x7f<>]/', $value ) ) {
			self::fail( $path, 'must be bounded plain text' );
		}
		return $value;
	}

	/**
	 * Require an ASCII identifier or slug.
	 *
	 * @param mixed  $value Value.
	 * @param string $path  Safe diagnostic location.
	 * @param bool   $legacy_case Whether legacy casing must be preserved.
	 * @return string
	 */
	public static function identifier( $value, $path, $legacy_case = false ): string {
		$pattern = $legacy_case ? '/^[a-z0-9][a-z0-9_-]{0,99}$/iD' : '/^[a-z0-9][a-z0-9_-]{0,99}$/D';
		if ( ! is_string( $value ) || ! preg_match( $pattern, $value ) ) {
			self::fail( $path, 'must be a canonical identifier' );
		}
		return $value;
	}

	/**
	 * Throw an actionable error without echoing the configured value.
	 *
	 * @param string $path    Safe diagnostic location.
	 * @param string $message Validation failure.
	 * @throws InvalidArgumentException When a configuration field is invalid.
	 * @return void
	 */
	public static function fail( $path, $message ): void {
		throw new InvalidArgumentException( esc_html( $path . ' ' . $message . '.' ) );
	}
}
