<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Health;

use WP_Site_Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Health check: can WordPress run the suite's scheduled tasks?
 *
 * Several suite plugins do their work from WP-Cron (mass email sends, recurring submissions,
 * workflow step runs). WP-Cron only runs when a page load spawns it over a loopback request,
 * or when a real cron job calls wp-cron.php. With DISABLE_WP_CRON set and no real cron, or a
 * loopback the host blocks, scheduled work silently never happens. This test says so, and
 * names the plugins that depend on it.
 *
 * A plugin declares that it depends on WP-Cron through the gravityops_suite_cron_dependents
 * filter (plain strings, so it works whichever copy of core is the provider).
 */
final class CronHealth {

	/**
	 * Site Health test id.
	 */
	public const TEST = 'gravityops_cron';

	/**
	 * Site transient caching the loopback probe.
	 */
	public const LOOPBACK_CACHE = 'gravityops_loopback_health_v1';

	/**
	 * Seconds an event may be overdue before it counts as not running.
	 */
	private const LATE_AFTER = 3600;

	/**
	 * Register the provider's hook.
	 *
	 * @return void
	 */
	public function boot() {
		add_filter( 'site_status_tests', [ $this, 'register_test' ] );
	}

	/**
	 * Add the direct test to Site Health, when an active plugin depends on WP-Cron.
	 *
	 * Without a dependent the test would report on cron for no GravityOps reason.
	 *
	 * @param array $tests Site Health tests.
	 *
	 * @return array
	 */
	public function register_test( $tests ) {
		if ( ! is_array( $tests ) || ! $this->dependents() ) {
			return $tests;
		}
		$tests['direct'][ self::TEST ] = [
			'label' => 'GravityOps scheduled tasks',
			'test'  => [ $this, 'run_test' ],
		];
		return $tests;
	}

	/**
	 * Run the test.
	 *
	 * @return array Site Health result.
	 */
	public function run_test() {
		$disabled   = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$late       = $this->late_events();
		$loopback   = $disabled ? '' : $this->loopback_status();
		$dependents = $this->dependents();
		$names      = $dependents ? ' Plugins that rely on them: ' . implode( ', ', $dependents ) . '.' : '';

		if ( $late && ( $disabled || 'failed' === $loopback ) ) {
			$status = 'critical';
			$label  = 'Scheduled tasks are not running';
			$detail = $disabled
				? 'WP-Cron is disabled (DISABLE_WP_CRON) and nothing else is running it: ' . $late . ' scheduled task(s) are more than an hour overdue. Add a server cron job that calls wp-cron.php every few minutes, or remove DISABLE_WP_CRON.'
				: 'WordPress cannot reach itself over HTTP (a loopback request), which is how WP-Cron starts, and ' . $late . ' scheduled task(s) are more than an hour overdue. Ask your host to allow loopback requests, or add a server cron job that calls wp-cron.php.';
		} elseif ( 'failed' === $loopback ) {
			$status = 'recommended';
			$label  = 'Scheduled tasks may not run';
			$detail = 'WordPress cannot reach itself over HTTP (a loopback request), which is how WP-Cron starts. Scheduled tasks will only run if a server cron job calls wp-cron.php.';
		} elseif ( $late ) {
			$status = 'recommended';
			$label  = 'Scheduled tasks are running late';
			$detail = $late . ' scheduled task(s) are more than an hour overdue. WP-Cron only runs when the site gets visits; a server cron job that calls wp-cron.php makes it reliable.';
		} else {
			$status = 'good';
			$label  = 'Scheduled tasks are running';
			$detail = $disabled ? 'WP-Cron is disabled and scheduled tasks are on time, so a server cron job is running them.' : 'WP-Cron can run and scheduled tasks are on time.';
		}

		return [
			'label'       => $label,
			'status'      => $status,
			'badge'       => [
				'label' => 'GravityOps',
				'color' => 'blue',
			],
			'description' => '<p>' . esc_html( $detail . $names ) . '</p>',
			'actions'     => '',
			'test'        => self::TEST,
		];
	}

	/**
	 * Names of suite plugins that declared they depend on WP-Cron.
	 *
	 * @return string[]
	 */
	private function dependents() {
		/**
		 * Filters the names of plugins that need WP-Cron to work.
		 *
		 * @param string[] $names Plugin names.
		 */
		$names = apply_filters( 'gravityops_suite_cron_dependents', [] );
		if ( ! is_array( $names ) ) {
			return [];
		}
		$names = array_filter(
			array_map(
				static function ( $name ) {
					return is_string( $name ) ? sanitize_text_field( $name ) : '';
				},
				$names
			)
		);
		return array_values( array_unique( $names ) );
	}

	/**
	 * Count scheduled events more than an hour overdue.
	 *
	 * @return int
	 */
	private function late_events() {
		if ( ! function_exists( 'wp_get_ready_cron_jobs' ) ) {
			return 0;
		}
		$late = 0;
		foreach ( wp_get_ready_cron_jobs() as $timestamp => $hooks ) {
			if ( (int) $timestamp < time() - self::LATE_AFTER && is_array( $hooks ) ) {
				foreach ( $hooks as $events ) {
					$late += is_array( $events ) ? count( $events ) : 0;
				}
			}
		}
		return $late;
	}

	/**
	 * Whether a loopback request works: 'good', 'failed', or '' when it cannot be checked.
	 *
	 * Uses core's own Site Health probe and caches the answer for six hours, since a probe can
	 * take seconds.
	 *
	 * @return string
	 */
	private function loopback_status() {
		$cached = get_site_transient( self::LOOPBACK_CACHE );
		if ( in_array( $cached, [ 'good', 'failed' ], true ) ) {
			return $cached;
		}
		if ( ! class_exists( WP_Site_Health::class ) || ! method_exists( WP_Site_Health::class, 'get_instance' ) ) {
			return '';
		}
		$health = WP_Site_Health::get_instance();
		if ( ! method_exists( $health, 'can_perform_loopback' ) ) {
			return '';
		}
		$result = $health->can_perform_loopback();
		$status = is_object( $result ) && isset( $result->status ) && 'good' === $result->status ? 'good' : 'failed';
		set_site_transient( self::LOOPBACK_CACHE, $status, 6 * HOUR_IN_SECONDS );
		return $status;
	}

	/**
	 * Remove the cached probe. For a suite-wide uninstall.
	 *
	 * @return void
	 */
	public static function uninstall() {
		delete_site_transient( self::LOOPBACK_CACHE );
	}
}
