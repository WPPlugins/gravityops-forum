<?php
/**
 * Built-in WordPress.org bulk update discovery.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs the WordPress bulk check once for each provider refresh pass.
 */
final class WordPressOrgUpdateProvider implements UpdateProviderInterface {

	/**
	 * Whether this pass already performed the bulk check.
	 *
	 * @var bool
	 */
	private $refreshed = false;

	/**
	 * Refresh only a validated, installed WordPress.org free variant.
	 *
	 * @param array $variant Validated variant.
	 * @param array $installed Local plugin headers.
	 * @return array
	 */
	public function refresh( $variant, $installed ) {
		if ( ! is_array( $variant ) || 'free' !== ( $variant['channel'] ?? '' ) || ! isset( $installed[ $variant['plugin_file'] ?? '' ] ) || ! is_string( $variant['wporg_slug'] ?? null ) || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $variant['wporg_slug'] ) ) {
			return [
				'ok'   => false,
				'code' => 'invalid_variant',
			];
		}
		if ( ! $this->refreshed ) {
			wp_update_plugins();
			$this->refreshed = true;
		}
		return [
			'ok'   => true,
			'code' => 'refreshed',
		];
	}
}
