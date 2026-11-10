<?php
/**
 * Local mapping from declarative provider IDs to trusted PHP objects.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Updates;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remote records never choose executable callbacks or package destinations.
 */
final class UpdateProviderRegistry {

	/**
	 * Refresh the installed variants in an accepted catalog.
	 *
	 * @param array $items Normalized catalog items.
	 * @param array $installed Local plugin headers.
	 * @return void
	 */
	public function refresh( $items, $installed ): void {
		$providers = apply_filters(
            'gravityops_suite_update_providers',
            [
				'freemius'      => new FreemiusUpdateProvider(),
				'wordpress-org' => new WordPressOrgUpdateProvider(),
				'none'          => new NoUpdateProvider(),
			]
            );
		if ( ! is_array( $providers ) || ! is_array( $items ) || ! is_array( $installed ) ) {
			return;
		}
		foreach ( $items as $item ) {
			if ( ! in_array( $item['status'] ?? '', [ 'published', 'retired' ], true ) ) {
				continue;
			}
			foreach ( $item['variants'] ?? [] as $variant ) {
				$provider = $providers[ $variant['update_provider'] ?? '' ] ?? null;
				if ( ! isset( $installed[ $variant['plugin_file'] ?? '' ] ) || ! is_object( $provider ) || ! is_callable( [ $provider, 'refresh' ] ) ) {
					continue;
				}
				try {
					$provider->refresh( $variant, $installed );
				} catch ( Throwable $error ) {
					unset( $error );
					// A trusted extension's failure cannot break dashboard rendering.
					do_action( 'gravityops_suite_catalog_refresh_failed', [ 'code' => 'update_provider_failed' ] );
				}
			}
		}
	}
}
