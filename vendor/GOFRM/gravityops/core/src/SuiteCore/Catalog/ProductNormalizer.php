<?php
/**
 * Compatibility fields derived from validated public products.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps existing SuiteCore page slugs and variant fields available.
 */
final class ProductNormalizer {

	/**
	 * Derive flat legacy fields without bundled product knowledge.
	 *
	 * @param array $products Validated public product list.
	 * @return array
	 */
	public function normalize( $products ): array {
		foreach ( $products as &$product ) {
			$product['canonical_slug'] = $product['slug'];
			$product['slug']           = $product['suite_slug'];
			$product['is_free']        = 'free' === $product['commercial_model'];
			$product['premium_file']   = '';
			$product['free_file']      = '';
			$product['wporg_slug']     = '';
			foreach ( $product['variants'] as $variant ) {
				$product[ $variant['channel'] . '_file' ] = $variant['plugin_file'];
				if ( 'free' === $variant['channel'] ) {
					$product['wporg_slug'] = $variant['wporg_slug'];
				}
			}
		}
		unset( $product );
		return $products;
	}

	/**
	 * Reconstruct public records before validating a locally filtered copy.
	 *
	 * @param mixed $products Filtered normalized product list.
	 * @return array
	 */
	public function public_records( $products ): array {
		if ( ! Schema::is_list( $products ) ) {
			Schema::fail( 'filtered products', 'must be a list' );
		}
		foreach ( $products as &$product ) {
			if ( ! is_array( $product ) || ! isset( $product['canonical_slug'], $product['slug'] ) ) {
				Schema::fail( 'filtered product', 'is incomplete' );
			}
			$product['suite_slug'] = $product['slug'];
			$product['slug']       = $product['canonical_slug'];
			unset( $product['canonical_slug'], $product['is_free'], $product['premium_file'], $product['free_file'], $product['wporg_slug'] );
		}
		unset( $product );
		return $products;
	}
}
