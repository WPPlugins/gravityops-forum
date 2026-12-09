<?php
/**
 * Customer catalog envelope validation.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accepts a complete schema-version-one snapshot or rejects it as a unit.
 */
final class CatalogValidator {

	/**
	 * Validate an untrusted decoded response.
	 *
	 * @param mixed $snapshot Remote snapshot.
	 * @return array
	 */
	public function validate( $snapshot ): array {
		$snapshot = Schema::known( $snapshot, [ 'schema_version', 'revision', 'generated_at', 'suite', 'products' ], 'catalog' );
		if ( 1 !== $snapshot['schema_version'] || ! is_string( $snapshot['revision'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $snapshot['revision'] ) || ! is_string( $snapshot['generated_at'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $snapshot['generated_at'] ) || ! Schema::is_list( $snapshot['products'] ) || [] === $snapshot['products'] || count( $snapshot['products'] ) > 200 ) {
			Schema::fail( 'catalog', 'has an invalid envelope' );
		}
		$snapshot['suite'] = ( new SuiteConfigValidator() )->validate( $snapshot['suite'] );
		$records           = [];
		foreach ( $snapshot['products'] as $product ) {
			$id = is_array( $product ) ? ( $product['product_id'] ?? null ) : null;
			Schema::identifier( $id, 'product_id' );
			if ( isset( $records[ $id ] ) ) {
				Schema::fail( 'products', 'contains a duplicate identity' );
			}
			$records[ $id ] = $product;
		}
		$records = ( new ProductRegistryValidator() )->validate( $records, array_column( $snapshot['suite']['categories'], 'id' ) );
		usort(
            $records,
            static function ( $left, $right ) {
				return $left['order'] <=> $right['order'];
			}
            );
		$snapshot['products'] = $records;
		return $snapshot;
	}
}
