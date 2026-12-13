<?php

namespace GOFRM\GravityOps\Core\SuiteCore;

use GOFRM\GravityOps\Core\SuiteCore\Admin\CampaignNotice;
use GOFRM\GravityOps\Core\SuiteCore\Admin\NewsletterPanel;
use GOFRM\GravityOps\Core\SuiteCore\Admin\SurveyPrompter;
use GOFRM\GravityOps\Core\SuiteCore\Catalog\CatalogClient;
use GOFRM\GravityOps\Core\SuiteCore\Health\CronHealth;
use GOFRM\GravityOps\Core\SuiteCore\Updates\UpgradeRecorder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recognises installed GravityOps suite plugins without the catalog.
 *
 * The catalog is empty until an administrator loads it, and no copy of core may be running
 * when a plugin is updated or uninstalled. A suite plugin always ships a copy of core, so that
 * copy is how it is recognised: vendor/gravityops/core, or vendor/<PREFIX>/gravityops/core
 * after Strauss. These checks touch the filesystem; call them only from rare paths
 * (updates, uninstall), never on page loads.
 */
final class SuitePlugins {

	/**
	 * Sites fetched per query when a cleanup visits every site of a network.
	 */
	private const SITE_BATCH = 100;

	/**
	 * Whether an installed plugin bundles a copy of GravityOps core.
	 *
	 * @param string $file Plugin basename.
	 *
	 * @return bool
	 */
	public static function bundles_core( $file ) {
		if ( ! is_string( $file ) || ! defined( 'WP_PLUGIN_DIR' ) ) {
			return false;
		}
		$directory = dirname( $file );
		if ( '.' === $directory || '' === $directory ) {
			return false;
		}
		$root = WP_PLUGIN_DIR . '/' . $directory . '/vendor/';
		$core = 'gravityops/core/src/SuiteCore/SuiteCore.php';
		return is_file( $root . $core ) || glob( $root . '*/' . $core );
	}

	/**
	 * Installed suite plugins other than the given ones.
	 *
	 * @param string[] $except Plugin basenames to leave out (for example, the one being removed).
	 *
	 * @return string[]
	 */
	public static function installed_except( array $except = [] ) {
		$others = [];
		foreach ( array_keys( InstalledPlugins::all() ) as $file ) {
			if ( ! in_array( $file, $except, true ) && self::bundles_core( $file ) ) {
				$others[] = $file;
			}
		}
		return $others;
	}

	/**
	 * Remove the suite's shared data if no other suite plugin remains installed.
	 *
	 * The catalog cache, consent, key floor and refresh lock, the update recorder state, the cron
	 * probe cache, the survey state and users' newsletter and campaign dismissals are shared by
	 * every suite plugin on the site or network, so they may only go with the last
	 * one. Removing one plugin of several leaves them alone. A free and a premium edition of
	 * the same product count as two plugins.
	 *
	 * Only WordPress's own uninstall of the calling plugin counts. Gravity Forms runs an add-on's
	 * uninstall routine from its per-site Uninstall tab while the plugin stays installed (and on
	 * multisite possibly active on other sites), so there the caller still counts as installed
	 * and nothing shared is removed.
	 *
	 * @param string $plugin_file Basename of the plugin being uninstalled.
	 *
	 * @return bool Whether the shared data was removed.
	 */
	public static function uninstall_if_last( $plugin_file ) {
		if ( ! is_string( $plugin_file ) || '' === $plugin_file || ! self::wordpress_is_uninstalling( $plugin_file ) ) {
			return false;
		}
		InstalledPlugins::flush();
		if ( self::installed_except( [ $plugin_file ] ) ) {
			return false;
		}
		CatalogClient::uninstall();
		UpgradeRecorder::uninstall();
		CronHealth::uninstall();
		NewsletterPanel::uninstall();
		CampaignNotice::uninstall();
		self::each_site(
			static function () {
				CatalogClient::uninstall_site();
				SurveyPrompter::uninstall_site();
			}
		);
		return true;
	}

	/**
	 * Run a callback on the current site, or on every site of a network.
	 *
	 * Sites are fetched in batches so a large network is never loaded at once.
	 *
	 * @param callable $callback Per-site cleanup.
	 *
	 * @return void
	 */
	private static function each_site( callable $callback ) {
		if ( ! is_multisite() ) {
			$callback();
			return;
		}
		$offset = 0;
		do {
			$sites = get_sites(
				[
					'fields' => 'ids',
					'number' => self::SITE_BATCH,
					'offset' => $offset,
				]
			);
			foreach ( $sites as $site ) {
				switch_to_blog( (int) $site );
				try {
					$callback();
				} finally {
					restore_current_blog();
				}
			}
			$offset += self::SITE_BATCH;
		} while ( count( $sites ) === self::SITE_BATCH );
	}

	/**
	 * Whether WordPress is uninstalling this plugin in the current request.
	 *
	 * WordPress's uninstall_plugin() defines WP_UNINSTALL_PLUGIN as the basename before it
	 * includes uninstall.php, and otherwise runs the register_uninstall_hook() callback (Freemius's
	 * after_uninstall included) inside the uninstall_{basename} action.
	 *
	 * @param string $plugin_file Plugin basename.
	 *
	 * @return bool
	 */
	private static function wordpress_is_uninstalling( $plugin_file ) {
		if ( defined( 'WP_UNINSTALL_PLUGIN' ) && WP_UNINSTALL_PLUGIN === $plugin_file ) {
			return true;
		}
		return function_exists( 'doing_action' ) && doing_action( 'uninstall_' . $plugin_file );
	}
}
