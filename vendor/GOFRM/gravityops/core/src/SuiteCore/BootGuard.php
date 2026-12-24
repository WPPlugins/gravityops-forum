<?php

namespace GOFRM\GravityOps\Core\SuiteCore;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a failure in one suite plugin's bootstrap from taking the whole site down.
 *
 * A plugin that cannot start (a file missing from its release zip, a bad prefixed build,
 * code that needs a newer PHP) throws from its gform_loaded bootstrap. Uncaught, that is a
 * fatal on every request, wp-admin included, so the site owner cannot even reach the
 * plugins screen to deactivate it: Recurring Form Submissions 1.5.0 did exactly that. Run
 * through run(), the failure costs only that plugin. It is never swallowed: it goes to the
 * PHP error log and to an admin notice for users who can activate plugins.
 *
 * Each plugin calls the copy it bundles, never the elected provider, so nothing here is on
 * the SuiteCore::instance() path. Parse errors cannot be caught; PHPCS gates those before a
 * release.
 */
final class BootGuard {

	/**
	 * Bootstrap failures seen in this request: plugin name => reason.
	 *
	 * @var array<string,string>
	 */
	private static $failures = [];

	/**
	 * Run a plugin's bootstrap and contain anything it throws.
	 *
	 * @param string   $plugin_name Plugin name, as shown in the notice and the log.
	 * @param callable $bootstrap   The bootstrap to run.
	 * @param mixed    ...$args     Passed on to the bootstrap (the hook's arguments).
	 * @return mixed What the bootstrap returned, or null when it threw.
	 */
	public static function run( $plugin_name, $bootstrap, ...$args ) {
		if ( ! is_callable( $bootstrap ) ) {
			self::report( $plugin_name, 'its bootstrap is not callable.' );
			return null;
		}

		try {
			return call_user_func_array( $bootstrap, $args );
		} catch ( Throwable $error ) {
			self::report(
				$plugin_name,
				sprintf( '%s: %s in %s on line %d', get_class( $error ), $error->getMessage(), $error->getFile(), $error->getLine() )
			);
			return null;
		}
	}

	/**
	 * Record a plugin that did not start: error log, admin notice and an action.
	 *
	 * @param string $plugin_name Plugin name.
	 * @param string $reason      What went wrong.
	 * @return void
	 */
	public static function report( $plugin_name, $reason ) {
		$plugin_name = is_string( $plugin_name ) && '' !== $plugin_name ? $plugin_name : 'A GravityOps plugin';
		$reason      = is_scalar( $reason ) ? (string) $reason : '';

		// The log is the point: the failure has to be on record even if nobody opens wp-admin.
		error_log( sprintf( 'GravityOps: %s did not start. %s', $plugin_name, $reason ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Deliberate: a plugin that failed to load must never fail silently.

		if ( empty( self::$failures ) && function_exists( 'add_action' ) ) {
			add_action( 'admin_notices', [ self::class, 'render_notice' ] );
			add_action( 'network_admin_notices', [ self::class, 'render_notice' ] );
		}
		self::$failures[ $plugin_name ] = $reason;

		if ( function_exists( 'do_action' ) ) {
			/**
			 * Fires when a suite plugin's bootstrap failed and the plugin is not running.
			 *
			 * @param string $plugin_name Plugin name.
			 * @param string $reason      What went wrong.
			 */
			do_action( 'gravityops_plugin_boot_failed', $plugin_name, $reason );
		}
	}

	/**
	 * Bootstrap failures recorded in this request.
	 *
	 * @return array<string,string> Plugin name => reason.
	 */
	public static function failures() {
		return self::$failures;
	}

	/**
	 * Tell users who can act on it which plugin did not start.
	 *
	 * @return void
	 */
	public static function render_notice() {
		if ( empty( self::$failures ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		foreach ( self::$failures as $plugin_name => $reason ) {
			?>
			<div class="notice notice-error gops-boot-failure-notice">
				<p><strong><?= esc_html( $plugin_name ); ?></strong> could not start, so it is not running. The rest of the site is unaffected. Reinstalling the plugin usually fixes this; the details are also in the PHP error log.</p>
				<?php if ( '' !== $reason ) : ?>
					<p><code><?= esc_html( $reason ); ?></code></p>
				<?php endif; ?>
			</div>
			<?php
		}
	}
}
