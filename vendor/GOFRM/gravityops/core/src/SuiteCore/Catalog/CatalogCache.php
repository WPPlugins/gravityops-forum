<?php
/**
 * Shared network catalog persistence.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores the snapshot and its freshness together for atomic readers.
 */
final class CatalogCache {

	/**
	 * Read a shared value without autoloading it on single-site installs.
	 *
	 * @param string $name Cache key suffix.
	 * @param mixed  $default_value Missing value.
	 * @return mixed
	 */
	public function get( $name, $default_value = false ) {
		$key = 'gravityops_catalog_' . $name . '_v1';
		return is_multisite() ? get_site_option( $key, $default_value ) : get_option( $key, $default_value );
	}

	/**
	 * Write a shared value.
	 *
	 * @param string $name Cache key suffix.
	 * @param mixed  $value Validated value.
	 * @return bool
	 */
	public function set( $name, $value ): bool {
		$key = 'gravityops_catalog_' . $name . '_v1';
		return is_multisite() ? update_site_option( $key, $value ) : update_option( $key, $value, false );
	}

	/**
	 * Remove a shared value.
	 *
	 * @param string $name Cache key suffix.
	 * @return bool
	 */
	public function delete( $name ): bool {
		$key = 'gravityops_catalog_' . $name . '_v1';
		return is_multisite() ? delete_site_option( $key ) : delete_option( $key );
	}

	/**
	 * Obtain one atomic lease from the network main site's unique option key.
	 *
	 * @return string Owner token, or empty when another refresh holds the lease.
	 */
	public function lock(): string {
		$switched = is_multisite() && get_current_blog_id() !== get_main_site_id();
		if ( $switched ) {
			switch_to_blog( get_main_site_id() );
		}
		try {
			$key      = 'gravityops_catalog_refresh_lock_v1';
			$existing = get_option( $key );
			if ( false !== $existing && ( ! is_array( $existing ) || ( $existing['expires'] ?? 0 ) < time() ) ) {
				$this->delete_lease( $existing );
			}
			$token = wp_generate_uuid4();
			$value = [
				'owner'   => $token,
				'expires' => time() + 60,
			];
			global $wpdb;
			// add_option() upserts on a concurrent insert, so acquire with INSERT IGNORE.
			$acquired = 1 === $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $wpdb->options (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, maybe_serialize( $value ) ) );
			wp_cache_delete( $key, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			if ( $acquired ) {
				set_site_transient( $key, $value, 60 );
			}
			return $acquired ? $token : '';
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Release only the caller's lease, even after a newer owner replaces it.
	 *
	 * @param string $token Owner token.
	 * @return void
	 */
	public function unlock( $token ): void {
		$switched = is_multisite() && get_current_blog_id() !== get_main_site_id();
		if ( $switched ) {
			switch_to_blog( get_main_site_id() );
		}
		try {
			$value = get_option( 'gravityops_catalog_refresh_lock_v1' );
			if ( is_array( $value ) && ( $value['owner'] ?? null ) === $token && $this->delete_lease( $value ) ) {
				delete_site_transient( 'gravityops_catalog_refresh_lock_v1' );
			}
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Compare and delete so an expired owner cannot delete a successor's lease.
	 *
	 * @param mixed $expected Previously observed lease.
	 * @return bool
	 */
	private function delete_lease( $expected ): bool {
		global $wpdb;
		$key     = 'gravityops_catalog_refresh_lock_v1';
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->options WHERE option_name = %s AND option_value = %s", $key, maybe_serialize( $expected ) ) );
		wp_cache_delete( $key, 'options' );
		return 1 === $deleted;
	}

	/**
	 * Remove the refresh lease from the network main site. For a suite-wide uninstall.
	 *
	 * @return void
	 */
	public function delete_lock(): void {
		$switched = is_multisite() && get_current_blog_id() !== get_main_site_id();
		if ( $switched ) {
			switch_to_blog( get_main_site_id() );
		}
		try {
			delete_option( 'gravityops_catalog_refresh_lock_v1' );
			delete_site_transient( 'gravityops_catalog_refresh_lock_v1' );
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}
}
