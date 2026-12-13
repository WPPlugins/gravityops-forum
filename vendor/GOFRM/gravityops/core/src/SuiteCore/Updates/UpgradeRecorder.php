<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Updates;

use GOFRM\GravityOps\Core\SuiteCore\InstalledPlugins;
use GOFRM\GravityOps\Core\SuiteCore\SuitePlugins;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remembers which suite plugins were active before an update, and offers to turn them back on.
 *
 * WordPress deactivates a plugin before replacing its files (upgrader_pre_install, priority
 * 10) and only some update paths re-activate it afterwards. For a network-activated plugin a
 * missed re-activation removes it from every site; that is how GravityOps Code Snippet
 * Manager stopped running across the BrightLeaf network on 2026-11-01. The dashboard's own
 * update path restores activation itself; this covers every other path (Plugins screen,
 * Freemius, other dashboards, WP-CLI, auto-updates).
 *
 * On multisite a plugin can also be active on individual subsites. Those activations are read
 * once, when the update starts (one batched query per 200 sites, at most MAX_SITES sites), and
 * restored together from Network Admin. Page loads never scan the network: a site screen only
 * checks its own site, and Network Admin re-reads the recorded sites only while an entry is
 * pending, which is only after an update.
 *
 * State is one network-wide option, keyed by plugin basename. An entry is removed when every
 * recorded activation is back, when the plugin is no longer installed, or after a week (a
 * backstop for entries nobody resolves; the suite-wide uninstall deletes the option).
 */
final class UpgradeRecorder {

	/**
	 * Site option holding the recorded state.
	 */
	public const OPTION = 'gravityops_upgrade_state_v1';

	/**
	 * Seconds to wait before offering reactivation, so an update still in progress (or a
	 * path that re-activates on its own) can finish.
	 */
	public const GRACE = 60;

	/**
	 * Seconds after which an unresolved entry is forgotten.
	 */
	private const LIFETIME = 604800;

	/**
	 * Most subsites read when recording. Larger networks record the first MAX_SITES.
	 */
	public const MAX_SITES = 10000;

	/**
	 * Sites read per query.
	 */
	private const CHUNK = 200;

	/**
	 * Admin-post action for the reactivate buttons.
	 */
	public const ACTION = 'gops_reactivate_plugin';

	/**
	 * Returns plugin basenames the suite catalog knows about.
	 *
	 * @var callable
	 */
	private $catalog_files;

	/**
	 * Returns the ids, among the given sites, where a plugin is site-activated.
	 *
	 * @var callable
	 */
	private $site_reader;

	/**
	 * Wire the recorder.
	 *
	 * @param callable      $catalog_files Returns the plugin basenames listed in the suite catalog.
	 * @param callable|null $site_reader   ( int[] $site_ids, string $file ): int[]; defaults to one
	 *                                     batched query over the sites' active_plugins options.
	 */
	public function __construct( callable $catalog_files, $site_reader = null ) {
		$this->catalog_files = $catalog_files;
		$this->site_reader   = is_callable( $site_reader ) ? $site_reader : [ self::class, 'read_active_sites' ];
	}

	/**
	 * Register the provider's hooks.
	 *
	 * @return void
	 */
	public function boot() {
		// Priority 9: before WordPress deactivates the plugin at 10.
		add_filter( 'upgrader_pre_install', [ $this, 'record' ], 9, 2 );
		add_action( 'admin_notices', [ $this, 'render_notices' ] );
		add_action( 'network_admin_notices', [ $this, 'render_notices' ] );
		add_action( 'admin_post_' . self::ACTION, [ $this, 'handle_reactivate' ] );
	}

	/**
	 * Record a suite plugin's activations just before WordPress deactivates it for an update.
	 *
	 * @param bool|WP_Error $response   Install response; returned unchanged.
	 * @param array         $hook_extra Upgrade details; 'plugin' names the plugin being updated.
	 *
	 * @return bool|WP_Error
	 */
	public function record( $response, $hook_extra ) {
		$file = is_array( $hook_extra ) && isset( $hook_extra['plugin'] ) && is_string( $hook_extra['plugin'] ) ? $hook_extra['plugin'] : '';
		if ( '' === $file || is_wp_error( $response ) || ! $this->is_suite_plugin( $file ) ) {
			return $response;
		}
		self::load_plugin_functions();

		if ( is_multisite() ) {
			$network = is_plugin_active_for_network( $file );
			$sites   = $this->active_sites( self::site_ids(), $file );
		} else {
			$network = false;
			$sites   = is_plugin_active( $file ) ? [ get_current_blog_id() ] : [];
		}
		if ( ! $network && ! $sites ) {
			return $response;
		}

		$installed      = InstalledPlugins::all();
		$state          = self::state();
		$state[ $file ] = [
			'network'     => $network,
			'sites'       => $sites,
			'name'        => (string) ( $installed[ $file ]['Name'] ?? $file ),
			'version'     => (string) ( $installed[ $file ]['Version'] ?? '' ),
			'recorded_at' => time(),
		];
		update_site_option( self::OPTION, $state );

		return $response;
	}

	/**
	 * Show reactivate notices for recorded activations an update did not bring back.
	 *
	 * Network Admin offers the network activation and the subsites together; a site screen
	 * offers only its own site.
	 *
	 * @return void
	 */
	public function render_notices() {
		$state = self::state();
		if ( ! $state ) {
			return;
		}
		self::load_plugin_functions();

		$installed     = InstalledPlugins::all();
		$network_admin = is_network_admin();
		$blog          = get_current_blog_id();
		$notices       = [];
		foreach ( $state as $file => $entry ) {
			$recorded_at = (int) ( $entry['recorded_at'] ?? 0 );
			if ( ! isset( $installed[ $file ] ) || time() - $recorded_at > self::LIFETIME || ( is_multisite() && is_plugin_active_for_network( $file ) ) ) {
				// Network-active again means it runs on every site, so nothing is left to restore.
				unset( $state[ $file ] );
				continue;
			}
			$entry['network'] = ! empty( $entry['network'] );
			$sites            = self::sites( $entry );
			if ( $network_admin ) {
				$sites = array_values( array_diff( $sites, $this->active_sites( $sites, $file ) ) );
			} elseif ( in_array( $blog, $sites, true ) && is_plugin_active( $file ) ) {
				$sites = array_values( array_diff( $sites, [ $blog ] ) );
			}
			$entry['sites'] = $sites;
			if ( ! $entry['network'] && ! $sites ) {
				unset( $state[ $file ] );
				continue;
			}
			$state[ $file ] = $entry;
			if ( time() - $recorded_at >= self::GRACE ) {
				$notices[ $file ] = $entry;
			}
		}
		self::save( $state );

		foreach ( $notices as $file => $entry ) {
			if ( $network_admin ) {
				if ( ! current_user_can( 'manage_network_plugins' ) ) {
					continue;
				}
				if ( $entry['network'] ) {
					$this->render_notice( $file, $entry, 'network', 'was network-activated before it was updated and is not network-active now.', 'Network activate it again' );
				}
				if ( $entry['sites'] ) {
					$count = count( $entry['sites'] );
					$this->render_notice( $file, $entry, 'sites', sprintf( 'was active on %d %s before it was updated and is inactive there now.', $count, 1 === $count ? 'site' : 'sites' ), 1 === $count ? 'Activate it again on that site' : 'Activate it again on those sites' );
				}
			} elseif ( in_array( $blog, $entry['sites'], true ) && current_user_can( 'activate_plugins' ) ) {
				$this->render_notice( $file, $entry, 'site', 'was active before it was updated and is inactive now.', 'Activate it again' );
			}
		}
	}

	/**
	 * Print one reactivate notice.
	 *
	 * @param string $file    Plugin basename.
	 * @param array  $entry   Recorded state.
	 * @param string $scope   network, sites or site.
	 * @param string $message Sentence after the plugin name.
	 * @param string $button  Button label.
	 *
	 * @return void
	 */
	private function render_notice( $file, $entry, $scope, $message, $button ) {
		?>
		<div class="notice notice-warning gops-reactivate-notice">
			<form method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p>
					<strong><?= esc_html( (string) ( $entry['name'] ?? $file ) ); ?></strong>
					<?= esc_html( $message ); ?>
					<input type="hidden" name="action" value="<?= esc_attr( self::ACTION ); ?>">
					<input type="hidden" name="plugin" value="<?= esc_attr( $file ); ?>">
					<input type="hidden" name="scope" value="<?= esc_attr( $scope ); ?>">
					<?php wp_nonce_field( self::nonce_action( $file, $scope ) ); ?>
					<button type="submit" class="button button-primary"><?= esc_html( $button ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle a reactivate button.
	 *
	 * @return void
	 */
	public function handle_reactivate() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is bound to this plugin and scope and verified next.
		$file  = isset( $_POST['plugin'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin'] ) ) : '';
		$scope = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		check_admin_referer( self::nonce_action( $file, $scope ) );

		$result = $this->reactivate( $file, $scope );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', [ 'response' => 'forbidden' === $result->get_error_code() ? 403 : 400 ] );
		}

		$fallback = 'site' === $scope ? admin_url( 'plugins.php' ) : network_admin_url( 'plugins.php' );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : $fallback );
		exit;
	}

	/**
	 * Re-activate a recorded plugin.
	 *
	 * The request only names an entry and a scope; the sites come from the recorded state.
	 *
	 * @param string $file  Plugin basename.
	 * @param string $scope network (restore the network activation), sites (every recorded
	 *                      subsite, Network Admin) or site (the current site).
	 *
	 * @return true|WP_Error
	 */
	public function reactivate( $file, $scope = 'site' ) {
		$state = self::state();
		if ( ! is_string( $file ) || ! isset( $state[ $file ] ) || ! in_array( $scope, [ 'network', 'sites', 'site' ], true ) ) {
			return new WP_Error( 'unknown', 'There is no recorded update for that plugin.' );
		}
		$entry   = $state[ $file ];
		$sites   = self::sites( $entry );
		$nothing = ( 'network' === $scope && empty( $entry['network'] ) )
			|| ( 'site' === $scope && ! in_array( get_current_blog_id(), $sites, true ) )
			|| ( 'sites' === $scope && ! $sites );
		if ( $nothing ) {
			return new WP_Error( 'unknown', 'There is no recorded activation to restore there.' );
		}
		if ( ! current_user_can( 'site' === $scope ? 'activate_plugins' : 'manage_network_plugins' ) ) {
			return new WP_Error( 'forbidden', 'You do not have permission to activate this plugin.' );
		}
		self::load_plugin_functions();

		if ( 'network' === $scope ) {
			$result = activate_plugin( $file, '', true );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$entry['network'] = false;
		} elseif ( 'site' === $scope ) {
			$result = activate_plugin( $file );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$sites = array_values( array_diff( $sites, [ get_current_blog_id() ] ) );
		} else {
			$failed = [];
			foreach ( $sites as $site ) {
				switch_to_blog( $site );
				// activate_plugin() leaves a site where the plugin is already active untouched.
				$result = activate_plugin( $file );
				restore_current_blog();
				if ( is_wp_error( $result ) ) {
					$failed[] = $site;
				}
			}
			$sites = $failed;
			if ( $failed ) {
				$entry['sites'] = $sites;
				$state[ $file ] = $entry;
				self::save( $state );
				return new WP_Error( 'partial', sprintf( 'The plugin could not be activated on %d site(s).', count( $failed ) ) );
			}
		}

		$entry['sites'] = $sites;
		if ( empty( $entry['network'] ) && ! $sites ) {
			unset( $state[ $file ] );
		} else {
			$state[ $file ] = $entry;
		}
		self::save( $state );

		return true;
	}

	/**
	 * Remove the stored state. Called by the suite-wide uninstall (SuiteCore::uninstall()).
	 *
	 * @return void
	 */
	public static function uninstall() {
		delete_site_option( self::OPTION );
	}

	/**
	 * Read which of the given sites have a plugin in their active_plugins option.
	 *
	 * One UNION query per CHUNK sites; options are read from the database, not per-site
	 * switch_to_blog() calls.
	 *
	 * @param int[]  $site_ids Site ids.
	 * @param string $file     Plugin basename.
	 *
	 * @return int[]
	 */
	public static function read_active_sites( $site_ids, $file ) {
		global $wpdb;
		$active = [];
		foreach ( array_chunk( array_map( 'intval', (array) $site_ids ), self::CHUNK ) as $chunk ) {
			$selects = [];
			foreach ( $chunk as $site ) {
				$selects[] = $wpdb->prepare( 'SELECT %d AS blog_id, option_value FROM ' . esc_sql( $wpdb->get_blog_prefix( $site ) ) . "options WHERE option_name = 'active_plugins'", $site ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name comes from WordPress and is escaped.
			}
			$rows = $wpdb->get_results( implode( ' UNION ALL ', $selects ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Every part was prepared above.
			foreach ( (array) $rows as $row ) {
				$plugins = maybe_unserialize( $row->option_value );
				if ( is_array( $plugins ) && in_array( $file, $plugins, true ) ) {
					$active[] = (int) $row->blog_id;
				}
			}
		}
		return $active;
	}

	/**
	 * Ids of the network's sites, at most MAX_SITES.
	 *
	 * @return int[]
	 */
	private static function site_ids() {
		$ids = get_sites(
			[
				'fields'  => 'ids',
				'number'  => self::MAX_SITES,
				'deleted' => 0,
			]
		);
		return array_map( 'intval', is_array( $ids ) ? $ids : [] );
	}

	/**
	 * Which of the given sites have the plugin site-activated.
	 *
	 * @param int[]  $sites Site ids.
	 * @param string $file  Plugin basename.
	 *
	 * @return int[]
	 */
	private function active_sites( $sites, $file ) {
		if ( ! $sites ) {
			return [];
		}
		$active = call_user_func( $this->site_reader, $sites, $file );
		return array_values( array_intersect( $sites, array_map( 'intval', is_array( $active ) ? $active : [] ) ) );
	}

	/**
	 * Recorded site ids of an entry.
	 *
	 * @param array $entry Recorded state.
	 *
	 * @return int[]
	 */
	private static function sites( $entry ) {
		return isset( $entry['sites'] ) && is_array( $entry['sites'] ) ? array_values( array_map( 'intval', $entry['sites'] ) ) : [];
	}

	/**
	 * Whether a plugin belongs to the suite: listed in the catalog, or bundling core.
	 *
	 * @param string $file Plugin basename.
	 *
	 * @return bool
	 */
	private function is_suite_plugin( $file ) {
		return in_array( $file, (array) call_user_func( $this->catalog_files ), true ) || SuitePlugins::bundles_core( $file );
	}

	/**
	 * Load WordPress's plugin functions outside wp-admin (cron, WP-CLI).
	 *
	 * @return void
	 */
	private static function load_plugin_functions() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}

	/**
	 * Nonce action for one plugin's reactivate button.
	 *
	 * @param string $file  Plugin basename.
	 * @param string $scope Scope.
	 *
	 * @return string
	 */
	private static function nonce_action( $file, $scope ) {
		return self::ACTION . '_' . $scope . '_' . $file;
	}

	/**
	 * Recorded state, keyed by plugin basename.
	 *
	 * @return array<string,array>
	 */
	private static function state() {
		$state = get_site_option( self::OPTION, [] );
		return is_array( $state ) ? $state : [];
	}

	/**
	 * Store the state, deleting the option once nothing is left.
	 *
	 * @param array $state Recorded state.
	 *
	 * @return void
	 */
	private static function save( $state ) {
		if ( self::state() === $state ) {
			return;
		}
		if ( $state ) {
			update_site_option( self::OPTION, $state );
		} else {
			delete_site_option( self::OPTION );
		}
	}
}
