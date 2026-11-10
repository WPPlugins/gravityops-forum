<?php
/**
 * Explicit no-update provider.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Leaves WordPress package data untouched.
 */
final class NoUpdateProvider implements UpdateProviderInterface {

	/**
	 * Report an unavailable provider without side effects.
	 *
	 * @param array $variant Validated variant.
	 * @param array $installed Local plugin headers.
	 * @return array
	 */
	public function refresh( $variant, $installed ) {
		return [
			'ok'   => false,
			'code' => 'unavailable',
		];
	}
}
