<?php

namespace GOFRM\GravityOps\Core\SuiteCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One get_plugins() result per request, shared by every SuiteCore component.
 *
 * The dashboard, catalog, notices and TrustedLogin each need the installed-plugins list,
 * often several times while handling one request. WordPress caches get_plugins() itself,
 * but every call still copies the whole array out of the object cache. Reading it once and
 * passing the same copy around keeps that work flat however many callers ask.
 *
 * Anything that changes which plugins are installed (an update, an install) must call
 * flush() after wp_clean_plugins_cache(), so the next read sees the new versions.
 */
final class InstalledPlugins {

	/**
	 * Installed plugins keyed by basename, or null before the first read.
	 *
	 * @var array|null
	 */
	private static $plugins = null;

	/**
	 * Return the installed plugins, reading them on first use.
	 *
	 * @return array<string,array> Plugin headers keyed by plugin basename.
	 */
	public static function all() {
		if ( null === self::$plugins ) {
			if ( ! function_exists( 'get_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugins       = get_plugins();
			self::$plugins = is_array( $plugins ) ? $plugins : [];
		}

		return self::$plugins;
	}

	/**
	 * Forget the stored list so the next read asks WordPress again.
	 *
	 * @return void
	 */
	public static function flush() {
		self::$plugins = null;
	}
}
