<?php
/**
 * Safe catalog refresh outcome.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carries no response bodies or credentials.
 */
final class CatalogRefreshResult {

	/**
	 * Whether a validated snapshot is fresh.
	 *
	 * @var bool
	 */
	public $fresh;

	/**
	 * Safe outcome symbol.
	 *
	 * @var string
	 */
	public $code;

	/**
	 * Capture the outcome.
	 *
	 * @param bool   $fresh Freshness.
	 * @param string $code Safe status.
	 */
	public function __construct( $fresh, $code ) {
		$this->fresh = $fresh;
		$this->code  = $code;
	}
}
