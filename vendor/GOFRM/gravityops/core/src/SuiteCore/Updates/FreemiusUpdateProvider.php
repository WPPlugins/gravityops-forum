<?php
/**
 * Locally initialized Freemius SDK update discovery.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Updates;

use Freemius;
use FS_Plugin_Updater;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves SDK instances by intersected plugin basename, never a remote helper.
 */
final class FreemiusUpdateProvider implements UpdateProviderInterface {

	/**
	 * Resolve an already initialized active plugin instance.
	 *
	 * @param string $file Installed basename.
	 * @param array  $installed Local plugin headers.
	 * @return Freemius|null
	 */
	public function instance( $file, $installed ) {
		if ( ! is_string( $file ) || ! isset( $installed[ $file ] ) || ! is_plugin_active( $file ) || ! class_exists( Freemius::class ) || ! method_exists( Freemius::class, 'get_instance_by_file' ) ) {
			return null;
		}
		try {
			$instance = Freemius::get_instance_by_file( $file );
			return $instance instanceof Freemius ? $instance : null;
		} catch ( Throwable $error ) {
			unset( $error );
			return null;
		}
	}

	/**
	 * Refresh SDK data while preserving WordPress as the package authority.
	 *
	 * @param array $variant Validated variant.
	 * @param array $installed Local plugin headers.
	 * @return array
	 */
	public function refresh( $variant, $installed ) {
		if ( ! is_array( $variant ) || 'premium' !== ( $variant['channel'] ?? '' ) ) {
			return [
				'ok'   => false,
				'code' => 'invalid_variant',
			];
		}
		$instance = $this->instance( $variant['plugin_file'] ?? '', $installed );
		if ( ! $instance || ! method_exists( $instance, 'get_update' ) ) {
			return [
				'ok'   => false,
				'code' => 'unavailable',
			];
		}
		try {
			// Keep refresh behavior explicit across the bundled SDK versions.
			$update = $instance->get_update( false, true );
			if ( class_exists( FS_Plugin_Updater::class ) && method_exists( FS_Plugin_Updater::class, 'instance' ) ) {
				$updater = FS_Plugin_Updater::instance( $instance );
				if ( $update && is_object( $updater ) && method_exists( $updater, 'set_update_data' ) ) {
					$updater->set_update_data( $update );
				} elseif ( ! $update && is_object( $updater ) && method_exists( $updater, 'delete_update_data' ) ) {
					$updater->delete_update_data();
				}
			}
			return [
				'ok'   => true,
				'code' => 'refreshed',
			];
		} catch ( Throwable $error ) {
			unset( $error );
			return [
				'ok'   => false,
				'code' => 'provider_failed',
			];
		}
	}
}
