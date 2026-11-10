<?php
/**
 * Local update-provider contract.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refreshes only local installed variants; packages never come from the catalog.
 */
interface UpdateProviderInterface {

	/**
	 * Refresh trusted local provider state.
	 *
	 * @param array $variant Validated variant.
	 * @param array $installed Local plugin headers.
	 * @return array Safe provider outcome.
	 */
	public function refresh( $variant, $installed );
}
