<?php
/**
 * Field-specific presentation URL trust rules.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps presentation links separate from operational destinations.
 */
final class UrlValidator {

	/**
	 * Validate and normalize a configured HTTPS URL.
	 *
	 * @param mixed    $value    Configured URL.
	 * @param string[] $hosts    Exact allowed hosts.
	 * @param string   $field    Diagnostic field.
	 * @param bool     $fragment Whether fragments are allowed.
	 * @param bool     $allow_empty    Whether an empty string is allowed.
	 * @return string
	 */
	public function validate( $value, $hosts, $field, $fragment = false, $allow_empty = false ): string {
		if ( $allow_empty && '' === $value ) {
			return '';
		}
		if ( ! is_string( $value ) || '' === $value || strlen( $value ) > 2048 || ! preg_match( '//u', $value ) || preg_match( '/[\x00-\x20\x7f\\\\]/', $value ) ) {
			Schema::fail( $field, 'must be a bounded HTTPS URL' );
		}
		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || ! in_array( strtolower( $parts['host'] ?? '' ), $hosts, true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( isset( $parts['port'] ) && 443 !== $parts['port'] ) || array_key_exists( 'query', $parts ) || ( ! $fragment && array_key_exists( 'fragment', $parts ) ) ) {
			Schema::fail( $field, 'uses a prohibited URL component or host' );
		}
		$url = 'https://' . strtolower( $parts['host'] ) . ( $parts['path'] ?? '' );
		return array_key_exists( 'fragment', $parts ) ? $url . '#' . $parts['fragment'] : $url;
	}

	/**
	 * Allow only bounded campaign attribution on an approved presentation URL.
	 *
	 * @param mixed $value Campaign destination.
	 * @return string
	 */
	public function campaign( $value ): string {
		if ( ! is_string( $value ) || strlen( $value ) > 2048 ) {
			Schema::fail( 'suite.campaigns.url', 'must be a bounded HTTPS URL' );
		}
		$pieces = explode( '?', $value, 2 );
		$url    = $this->validate( $pieces[0], [ 'brightleafdigital.io' ], 'suite.campaigns.url' );
		if ( 1 === count( $pieces ) ) {
			return $url;
		}
		$keys = [];
		foreach ( explode( '&', $pieces[1] ) as $pair ) {
			if ( ! preg_match( '/^(utm_source|utm_medium|utm_campaign)=([a-zA-Z0-9_-]{1,80})$/D', $pair, $match ) || isset( $keys[ $match[1] ] ) ) {
				Schema::fail( 'suite.campaigns.url', 'contains invalid attribution' );
			}
			$keys[ $match[1] ] = true;
		}
		return $url . '?' . $pieces[1];
	}

	/**
	 * Require the approved static directory and immutable filename convention.
	 *
	 * BLD served its uploads from /sites/6/ while it was a multisite subsite; since it moved to
	 * its own site the files live without that segment, and the old URLs redirect. Both forms
	 * are accepted so the catalog can move to the new URLs once older clients have updated.
	 *
	 * @param mixed  $value      URL.
	 * @param string $product_id Product identity.
	 * @param bool   $allow_empty      Whether an empty string is permitted.
	 * @return string
	 */
	public function icon( $value, $product_id, $allow_empty ): string {
		$url = $this->validate( $value, [ 'brightleafdigital.io' ], $product_id . '.icon_url', false, $allow_empty );
		if ( '' !== $url && ! preg_match( '~^/wp-content/uploads/(?:sites/6/)?gravityops/products/' . preg_quote( $product_id, '~' ) . '/icon-v[1-9][0-9]*\.svg$~D', wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			Schema::fail( $product_id . '.icon_url', 'must use its revisioned static icon path' );
		}
		return $url;
	}

	/**
	 * Require the community host and at most one forum tag.
	 *
	 * @param mixed  $value Configured URL.
	 * @param string $field Diagnostic field.
	 * @return string
	 */
	public function community( $value, $field ): string {
		if ( '' === $value ) {
			return '';
		}
		if ( ! is_string( $value ) || strlen( $value ) > 2048 || ! preg_match( '//u', $value ) || preg_match( '/[\x00-\x20\x7f%\\\\]/', $value ) ) {
			Schema::fail( $field, 'must be a bounded HTTPS URL' );
		}
		$parts = wp_parse_url( $value );
		$path  = $parts['path'] ?? '';
		if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || 'brightleafdigital.io' !== strtolower( $parts['host'] ?? '' ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( isset( $parts['port'] ) && 443 !== $parts['port'] ) || array_key_exists( 'fragment', $parts ) || ! preg_match( '~^/community/(?!.*\.\.)~', $path ) ) {
			Schema::fail( $field, 'must use the approved community path' );
		}
		if ( ! array_key_exists( 'query', $parts ) ) {
			return 'https://' . strtolower( $parts['host'] ) . $path;
		}
		if ( ! preg_match( '/^gofrm_tag=([a-z0-9-]{1,40})$/D', $parts['query'], $tag ) ) {
			Schema::fail( $field, 'must carry exactly one community tag' );
		}
		return 'https://' . strtolower( $parts['host'] ) . $path . '?gofrm_tag=' . $tag[1];
	}
}
