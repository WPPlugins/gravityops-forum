<?php

namespace GOFRM\GravityOps\Core\SuiteCore;

use GOFRM\GravityOps\Core\SuiteCore\Admin\AdminShell;
use GOFRM\GravityOps\Core\SuiteCore\Admin\ReviewPrompter;
use GOFRM\GravityOps\Core\SuiteCore\Admin\SuiteMenu;
use GOFRM\GravityOps\Core\SuiteCore\Admin\SurveyPrompter;
use GOFRM\GravityOps\Core\SuiteCore\Admin\TrustedLogin;
use GOFRM\GravityOps\Core\SuiteCore\Health\CronHealth;
use GOFRM\GravityOps\Core\SuiteCore\Updates\UpgradeRecorder;
use ReflectionClass;
use ReflectionException;
use ReflectionProperty;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SuiteCore entry point for GravityOps shared functionality.
 */
class SuiteCore {

	public const VERSION = '2.6.1';

	private const STATE_KEY = 'gravityops_suite_core_state';

	/**
	 * Priority on plugins_loaded at which the provider boots.
	 */
	private const BOOT_PRIORITY = 20;

	/**
	 * Request parameter the admin UI uses to name the core version that drew the page.
	 */
	public const AJAX_VERSION_PARAM = 'gops_core_version';

	/**
	 * First core release that honours AJAX_VERSION_PARAM.
	 *
	 * Older copies elect by version alone, so they must never count as the copy that drew the
	 * page: they would win only when they load first, and their boot strips newer copies' hooks.
	 */
	private const AJAX_VERSION_GUARD_SINCE = '2.3.0';

	/**
	 * Local singleton instance (per loaded copy).
	 *
	 * @var SuiteCore|null
	 */
	private static ?SuiteCore $local_instance = null;

	/**
	 * Holds config state.
	 *
	 * @var Config
	 */
	private Config $config;

	/**
	 * Holds suite catalog state.
	 *
	 * @var SuiteCatalog
	 */
	private SuiteCatalog $catalog;

	/**
	 * Holds admin shell state.
	 *
	 * @var AdminShell
	 */
	private AdminShell $shell;

	/**
	 * Holds suite menu state.
	 *
	 * @var SuiteMenu
	 */
	private SuiteMenu $suite_menu;

	/**
	 * Holds admin assets state.
	 *
	 * @var AdminAssetHelper
	 */
	private AdminAssetHelper $admin_assets;

	/**
	 * Holds trusted login state.
	 *
	 * @var TrustedLogin|null
	 */
	private ?TrustedLogin $trusted_login = null;

	/**
	 * Shared suite survey helper.
	 *
	 * @var SurveyPrompter|null
	 */
	private ?SurveyPrompter $survey_prompter = null;

	/**
	 * Flag indicating whether the boot hook has been registered.
	 *
	 * @var bool
	 */
	private bool $boot_hook_registered = false;

	/**
	 * Flag indicating whether the admin shell has been booted.
	 *
	 * Older copies read this by reflection to tell whether a provider has booted, so keep
	 * the name.
	 *
	 * @var bool
	 */
	private bool $did_boot = false;

	/**
	 * Whether this copy has registered before in this request.
	 *
	 * @var bool
	 */
	private bool $did_register = false;

	/**
	 * Base URL for plugin assets.
	 *
	 * @var string
	 */
	private string $assets_base_url = '';

	/**
	 * Initialize the SuiteCore instance.
	 */
	private function __construct() {
		$this->config       = new Config();
		$this->catalog      = new SuiteCatalog();
		$this->admin_assets = new AdminAssetHelper( $this );
		$this->suite_menu   = new SuiteMenu( $this );
		$this->shell        = new AdminShell( $this );
	}

	/**
	 * Register a plugin's assets with SuiteCore.
	 *
	 * @param array $args Registration metadata.
	 *
	 * @return object SuiteCore provider instance.
	 */
	public static function register( array $args = [] ) {
		$instance = self::local_instance();
		if ( ! $instance->did_register ) {
			$instance->did_register = true;
			$instance->maybe_warn_late_registration();
		}
		$instance->register_plugin( $args );
		$instance->maybe_set_provider( $args );
		$instance->register_boot_hook();
		return self::instance();
	}

	/**
	 * Suite-wide uninstall: call from a plugin's own uninstall routine.
	 *
	 * Removes the data every suite plugin shares (catalog, update recorder, cron health) only
	 * when the plugin being uninstalled is the last suite plugin installed; otherwise does
	 * nothing. Safe to call from any copy and when no copy has booted, as during WordPress's
	 * uninstall request. Pass the plugin's basename, e.g. plugin_basename( __FILE__ ). Only
	 * WordPress's uninstall of that plugin counts (uninstall.php, register_uninstall_hook() or
	 * Freemius after_uninstall); a Gravity Forms add-on uninstalled from its Uninstall tab keeps
	 * the shared data, because its plugin is still installed.
	 *
	 * @param string $plugin_file Basename of the plugin being uninstalled.
	 *
	 * @return bool Whether the shared data was removed.
	 */
	public static function uninstall( $plugin_file ) {
		return SuitePlugins::uninstall_if_last( $plugin_file );
	}

	/**
	 * Return the negotiated SuiteCore provider instance.
	 *
	 * @return object SuiteCore provider instance.
	 */
	public static function instance() {
		$state = &self::state();
		if ( isset( $state['provider'] ) && is_object( $state['provider'] ) ) {
			return $state['provider'];
		}

		$instance                  = self::local_instance();
		$state['provider']         = $instance;
		$state['provider_version'] = self::VERSION;
		if ( $instance->assets_base_url ) {
			$state['provider_assets_base_url'] = $instance->assets_base_url;
		}
		return $instance;
	}

	/**
	 * Return the config state array shared across prefixed copies.
	 *
	 * @return array
	 */
	public static function &config_state() {
		$state = &self::state();
		if ( empty( $state['config'] ) || ! is_array( $state['config'] ) ) {
			$state['config'] = [];
		}
		return $state['config'];
	}

	/**
	 * Retrieve the AdminShell instance.
	 *
	 * @return AdminShell The instance of the shell.
	 */
	public function shell() {
		return $this->shell;
	}

	/**
	 * Retrieve the suite menu instance.
	 *
	 * @return SuiteMenu The suite menu instance.
	 */
	public function suite_menu() {
		return $this->suite_menu;
	}

	/**
	 * Retrieve the suite catalog instance.
	 *
	 * @return SuiteCatalog The suite catalog instance.
	 */
	public function catalog() {
		return $this->catalog;
	}

	/**
	 * Retrieve the configuration instance.
	 *
	 * @return Config The configuration instance.
	 */
	public function config() {
		return $this->config;
	}

	/**
	 * Retrieve the admin asset helper instance.
	 *
	 * @return AdminAssetHelper The admin asset helper.
	 */
	public function admin_assets() {
		return $this->admin_assets;
	}

	/**
	 * Retrieve the TrustedLogin instance, creating it if needed.
	 *
	 * @return TrustedLogin The trusted login helper.
	 */
	public function trusted_login() {
		if ( null === $this->trusted_login ) {
			$this->trusted_login = new TrustedLogin( $this );
		}
		return $this->trusted_login;
	}

	/**
	 * Create a review prompter for the given plugin details.
	 *
	 * @param string $prefix               Plugin prefix used for option keys.
	 * @param string $plugin_title         Human-readable plugin title.
	 * @param mixed  $review_url_or_params Review URL or configuration parameters.
	 * @param string $capability           Capability required to use the prompt. Empty uses the suite default.
	 *
	 * @return ReviewPrompter The configured review prompter.
	 */
	public function review_prompter( string $prefix, string $plugin_title, $review_url_or_params, string $capability = '' ) {
		return new ReviewPrompter( $prefix, $plugin_title, $review_url_or_params, $capability );
	}

	/**
	 * Return the shared suite survey prompter.
	 *
	 * Legacy plugin releases may still pass their former per-plugin survey
	 * arguments. Register that metadata so staggered suite updates remain safe.
	 *
	 * @param mixed ...$legacy_args Legacy prefix, title, version, and plan resolver.
	 *
	 * @return SurveyPrompter The configured survey prompter.
	 */
	public function survey_prompter( ...$legacy_args ) {
		if ( count( $legacy_args ) >= 4 ) {
			$this->register_survey_product(
				(string) $legacy_args[0],
				(string) $legacy_args[1],
				(string) $legacy_args[2],
				$legacy_args[3]
			);
		}

		if ( null === $this->survey_prompter ) {
			$this->survey_prompter = new SurveyPrompter( $this );
		}

		if ( count( $legacy_args ) >= 4 ) {
			$capability = $legacy_args[4] ?? 'manage_options';
			$endpoint   = $legacy_args[5] ?? '';
			$delay      = $legacy_args[6] ?? 5 * DAY_IN_SECONDS;
			$this->survey_prompter->configure( $capability, $endpoint, $delay );
			$state = &self::state();
			$state['survey_products'][ (string) $legacy_args[0] ]['survey_config'] = [
				'capability' => $capability,
				'endpoint'   => $endpoint,
				'delay'      => $delay,
			];
		}

		return $this->survey_prompter;
	}

	/**
	 * Register a product for inclusion in the suite-wide survey metadata.
	 *
	 * @param string $prefix         Stable plugin prefix.
	 * @param string $plugin_title   Human-readable plugin title.
	 * @param string $plugin_version Current plugin version.
	 * @param mixed  $plan_resolver  Plan resolver or plan value.
	 *
	 * @return void
	 */
	public function register_survey_product( string $prefix, string $plugin_title, string $plugin_version, $plan_resolver ) {
		$state = &self::state();
		if ( empty( $state['survey_products'] ) || ! is_array( $state['survey_products'] ) ) {
			$state['survey_products'] = [];
		}

		$state['survey_products'][ $prefix ] = [
			'title'         => $plugin_title,
			'version'       => $plugin_version,
			'plan_resolver' => $plan_resolver,
		];
	}

	/**
	 * Return products registered for the suite-wide survey.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function survey_products() {
		$state = &self::state();
		return isset( $state['survey_products'] ) && is_array( $state['survey_products'] ) ? $state['survey_products'] : [];
	}

	/**
	 * Get the base URL used for SuiteCore assets.
	 *
	 * @return string The normalized base URL.
	 */
	public function assets_base_url() {
		if ( $this->assets_base_url ) {
			return $this->assets_base_url;
		}
		$state = self::state();
		return isset( $state['provider_assets_base_url'] ) && is_string( $state['provider_assets_base_url'] ) ? $state['provider_assets_base_url'] : '';
	}

	/**
	 * Boot the admin shell if this instance is the active provider.
	 *
	 * @return void
	 */
	public function maybe_boot() {
		if ( $this->did_boot ) {
			return;
		}
		$state = self::state();
		if ( isset( $state['provider'] ) && $state['provider'] === $this ) {
			$this->boot();
		}
	}

	/**
	 * Tell an administrator when no copy managed to boot.
	 *
	 * Runs on admin notices, after plugins_loaded has finished (including the PHP_INT_MAX
	 * retry). Only one copy prints it.
	 *
	 * @return void
	 */
	public function maybe_render_load_failure_notice() {
		$state = &self::state();
		if ( ! empty( $state['load_failure_notice'] ) || ! did_action( 'plugins_loaded' ) || self::provider_booted( $state ) ) {
			return;
		}
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$state['load_failure_notice'] = true;
		?>
		<div class="notice notice-error">
			<p><strong>GravityOps did not load correctly.</strong> The shared GravityOps library never started in this request, so GravityOps plugin pages and settings may be missing. Deactivate and reactivate your GravityOps plugins. If this keeps happening, contact BrightLeaf Digital support.</p>
		</div>
		<?php
	}

	/**
	 * Boot the admin shell once.
	 *
	 * @return void
	 */
	private function boot() {
		if ( $this->did_boot ) {
			return;
		}
		$this->inherit_loaded_registrations();
		$state                   = &self::state();
		$state['booted']         = true;
		$state['booted_version'] = self::VERSION;
		$this->catalog->boot();
		$catalog = $this->catalog;
		( new UpgradeRecorder(
			static function () use ( $catalog ) {
				$files = [];
				foreach ( $catalog->all() as $product ) {
					foreach ( $product['variants'] ?? [] as $variant ) {
						$files[] = $variant['plugin_file'] ?? '';
					}
				}
				return $files;
			}
		) )->boot();
		( new CronHealth() )->boot();
		$this->shell->boot();
		$this->suite_menu->register_ajax_handlers();
		if ( is_admin() ) {
			$this->survey_prompter()->init();
			add_action( 'wp_ajax_gops_dismiss_review', [ ReviewPrompter::class, 'ajax_dismiss' ] );
		}
		$this->did_boot = true;
	}

	/**
	 * Register plugin config overrides and asset URL.
	 *
	 * @param array $args Registration metadata.
	 *
	 * @return void
	 */
	private function register_plugin( array $args ): void {
		if ( ! empty( $args['config'] ) && is_array( $args['config'] ) ) {
			$this->config->apply_overrides( $args['config'] );
		}

		if ( ! empty( $args['assets_base_url'] ) && is_string( $args['assets_base_url'] ) ) {
			$this->assets_base_url = $this->normalize_base_url( $args['assets_base_url'] );
		}
	}

	/**
	 * Set this instance as the provider if it has the best version, until a provider boots.
	 *
	 * The newest copy wins while plugins register. Once a copy has booted it stays the
	 * provider for the rest of the request: a later copy's pages and config reach it through
	 * register()'s return value and the shared config state, and nothing has to be unhooked.
	 *
	 * @param array $args Registration metadata.
	 *
	 * @return void
	 */
	private function maybe_set_provider( $args ) {
		$state = &self::state();
		if ( self::provider_booted( $state ) ) {
			return;
		}

		$current_version = isset( $state['provider_version'] ) ? (string) $state['provider_version'] : '';
		if ( ! self::outranks( self::VERSION, $current_version ) ) {
			return;
		}

		$previous = $state['provider'] ?? null;
		if ( is_object( $previous ) && $previous !== $this && method_exists( $previous, 'shell' ) ) {
			$this->shell->inherit_registrations( $previous->shell() );
		}
		$this->inherit_loaded_registrations();
		$state['provider']         = $this;
		$state['provider_version'] = self::VERSION;

		if ( ! empty( $args['assets_base_url'] ) && is_string( $args['assets_base_url'] ) ) {
			$this->assets_base_url             = $this->normalize_base_url( $args['assets_base_url'] );
			$state['provider_assets_base_url'] = $this->assets_base_url;
		} elseif ( $this->assets_base_url ) {
			$state['provider_assets_base_url'] = $this->assets_base_url;
		}
	}

	/**
	 * Recover registrations from every loaded supported older provider copy.
	 *
	 * Earlier providers do not export their local instances. Reading only that
	 * known static property also recovers pages displaced by another old copy.
	 *
	 * @return void
	 */
	private function inherit_loaded_registrations() {
		$suffix = implode( '\\', array_slice( explode( '\\', self::class ), -2 ) );
		foreach ( get_declared_classes() as $class ) {
			if ( ! preg_match( '/' . preg_quote( $suffix, '/' ) . '$/D', $class ) ) {
				continue;
			}
			try {
				$reflection = new ReflectionClass( $class );
			} catch ( ReflectionException $error ) {
				unset( $error );
				continue;
			}
			if ( ! $reflection->hasProperty( 'local_instance' ) ) {
				continue;
			}
			$property = $reflection->getProperty( 'local_instance' );
			// Needed before PHP 8.1, deprecated since 8.5.
			if ( PHP_VERSION_ID < 80100 ) {
				$property->setAccessible( true );
			}
			$instance = $property->getValue();
			if ( is_object( $instance ) && $instance !== $this && method_exists( $instance, 'shell' ) ) {
				$this->shell->inherit_registrations( $instance->shell() );
			}
		}
	}

	/**
	 * Whether a candidate version should replace the current provider's.
	 *
	 * Normally the newer version wins. An AJAX request from a GravityOps admin page names the
	 * core version that drew the page; copies at or below that version are preferred, so the
	 * copy that rendered the page answers it even if a newer copy has since been installed
	 * (for example, another plugin updated in a second tab). If no loaded copy is at or below
	 * it, the newest still wins, so the request is always answered. Copies older than
	 * AJAX_VERSION_GUARD_SINCE never fit, since they do not take part in this negotiation.
	 *
	 * @param string $candidate Version of the registering copy.
	 * @param string $current   Version of the current provider, or ''.
	 *
	 * @return bool
	 */
	private static function outranks( $candidate, $current ) {
		if ( '' === $current ) {
			return true;
		}
		$page = self::ajax_page_version();
		if ( '' !== $page ) {
			$candidate_fits = self::fits_page( $candidate, $page );
			$current_fits   = self::fits_page( $current, $page );
			if ( $candidate_fits !== $current_fits ) {
				return $candidate_fits;
			}
		}
		return version_compare( $candidate, $current, '>' );
	}

	/**
	 * Whether a copy may answer for a page drawn by the given core version.
	 *
	 * @param string $version Version of the copy.
	 * @param string $page    Version that drew the page.
	 *
	 * @return bool
	 */
	private static function fits_page( $version, $page ) {
		return version_compare( $version, self::AJAX_VERSION_GUARD_SINCE, '>=' ) && version_compare( $version, $page, '<=' );
	}

	/**
	 * Core version that drew the admin page sending this AJAX request, or ''.
	 *
	 * Only chooses which copy answers; the handler still verifies the nonce and capability.
	 *
	 * @return string
	 */
	private static function ajax_page_version() {
		if ( ! function_exists( 'wp_doing_ajax' ) || ! wp_doing_ajax() ) {
			return '';
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only routing hint; each handler verifies its own nonce.
		$action  = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		$version = isset( $_REQUEST[ self::AJAX_VERSION_PARAM ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ self::AJAX_VERSION_PARAM ] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( 0 !== strpos( $action, 'gops_' ) || ! preg_match( '/^\d+\.\d+\.\d+$/D', $version ) ) {
			return '';
		}
		return $version;
	}

	/**
	 * Whether the elected provider has booted in this request.
	 *
	 * Copies from this release on record it in the shared state; older copies only set their
	 * own private did_boot flag, so read that when the state is silent.
	 *
	 * @param array $state Shared state.
	 *
	 * @return bool
	 */
	private static function provider_booted( $state ) {
		if ( ! empty( $state['booted'] ) ) {
			return true;
		}
		$provider = $state['provider'] ?? null;
		if ( ! is_object( $provider ) ) {
			return false;
		}
		try {
			$property = new ReflectionProperty( get_class( $provider ), 'did_boot' );
		} catch ( ReflectionException $error ) {
			unset( $error );
			return false;
		}
		// Needed before PHP 8.1, deprecated since 8.5.
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}
		return (bool) $property->getValue( $provider );
	}

	/**
	 * Flag a copy that registers after the provider booted; it will never be used.
	 *
	 * WordPress itself loads plugin files late when it activates a plugin or runs an
	 * uninstall, which is not a mistake. The notice waits for shutdown so it cannot break
	 * headers when WP_DEBUG_DISPLAY is on.
	 *
	 * @return void
	 */
	private function maybe_warn_late_registration() {
		if ( ! self::provider_booted( self::state() ) || defined( 'WP_SANDBOX_SCRAPING' ) || did_action( 'pre_uninstall_plugin' ) ) {
			return;
		}
		$message = sprintf(
			'GravityOps core %s (%s) registered after the suite booted, so this copy is never used. Call SuiteCore::register() on plugins_loaded before priority %d.',
			self::VERSION,
			self::class,
			self::BOOT_PRIORITY
		);
		add_action(
			'shutdown',
			static function () use ( $message ) {
				_doing_it_wrong( 'SuiteCore::register', esc_html( $message ), esc_html( self::VERSION ) );
			}
		);
	}

	/**
	 * Register the hook that triggers the admin shell boot.
	 *
	 * @return void
	 */
	private function register_boot_hook() {
		if ( $this->boot_hook_registered ) {
			return;
		}
		$this->boot_hook_registered = true;

		add_action( 'admin_notices', [ $this, 'maybe_render_load_failure_notice' ] );
		add_action( 'network_admin_notices', [ $this, 'maybe_render_load_failure_notice' ] );

		$has_run_already = did_action( 'plugins_loaded' ) && ! doing_action( 'plugins_loaded' );
		if ( $has_run_already ) {
			$this->maybe_boot();
			return;
		}

		add_action( 'plugins_loaded', [ $this, 'maybe_boot' ], self::BOOT_PRIORITY );
		// WordPress core bug #64653 can skip a plugins_loaded callback when another plugin
		// removes itself from the hook mid-iteration. Retry last; maybe_boot() is idempotent.
		add_action( 'plugins_loaded', [ $this, 'maybe_boot' ], PHP_INT_MAX );
	}

	/**
	 * Normalize a base URL by ensuring a trailing slash.
	 *
	 * @param string $url Base URL to normalize.
	 *
	 * @return string Normalized base URL.
	 */
	private function normalize_base_url( $url ) {
		return trailingslashit( $url );
	}

	/**
	 * Retrieves the local instance of the SuiteCore class. If the instance
	 * does not already exist, it initializes a new one.
	 *
	 * @return SuiteCore The single local instance of the SuiteCore class.
	 */
	private static function local_instance() {
		if ( null === self::$local_instance ) {
			self::$local_instance = new self();
		}
		return self::$local_instance;
	}

	/**
	 * Retrieve the shared state for SuiteCore provider negotiation.
	 *
	 * @return array Shared state array.
	 */
	private static function &state() {
		if ( empty( $GLOBALS[ self::STATE_KEY ] ) || ! is_array( $GLOBALS[ self::STATE_KEY ] ) ) {
			$GLOBALS[ self::STATE_KEY ] = [
				'provider'                 => null,
				'provider_version'         => '',
				'provider_assets_base_url' => '',
				'config'                   => [],
				'survey_products'          => [],
			];
		}
		return $GLOBALS[ self::STATE_KEY ];
	}
}
