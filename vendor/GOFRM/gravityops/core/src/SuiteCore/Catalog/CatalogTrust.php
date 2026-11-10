<?php
/**
 * Locally pinned public trust anchors, never learned from a remote response.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries public keys only; private signing material never belongs in a plugin.
 */
final class CatalogTrust {

	/**
	 * Read bundled roots or an explicit trusted local PHP override.
	 *
	 * @return array
	 */
	public static function keys(): array {
		if ( ! defined( 'GRAVITYOPS_CATALOG_ROOT_PUBLIC_KEYS' ) && ! is_readable( __DIR__ . '/root-public-keys.json' ) ) {
			return [];
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a fixed local configuration file, never a remote URL.
		$keys = defined( 'GRAVITYOPS_CATALOG_ROOT_PUBLIC_KEYS' ) ? GRAVITYOPS_CATALOG_ROOT_PUBLIC_KEYS : json_decode( file_get_contents( __DIR__ . '/root-public-keys.json' ), true );
		return is_array( $keys ) ? $keys : [];
	}
}
