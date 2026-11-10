<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use Exception;
use GOFRM\GravityOps\Core\SuiteCore\Updates\FreemiusUpdateProvider;
use Throwable;
use GOFRM\GravityOps\Core\SuiteCore\SuiteCore;
use GOFRM\TrustedLogin\Config;
use GOFRM\TrustedLogin\Client;
use GOFRM\TrustedLogin\Form;
use GOFRM\TrustedLogin\Logging;
use GOFRM\TrustedLogin\SiteAccess;
use GOFRM\TrustedLogin\SupportUser;

/**
 * TrustedLogin integration for GravityOps.
 *
 * This class handles the secure support access feature using the TrustedLogin library.
 * It integrates with Freemius to automatically include license keys in the support request.
 */
class TrustedLogin {

	/**
	 * The unique identifier for this integration.
	 */
	const ID = 'gravityops_trustedlogin';

	/**
	 * API key.
     *
	 * @var string
	 */
	const TL_API_KEY = 'd7818caaf4075548';

	/**
	 * TrustedLogin client instance.
	 *
	 * @var Client|null
	 */
	private $client = null;

	/**
	 * SuiteCore instance.
	 *
	 * @var SuiteCore
	 */
	private SuiteCore $core;

	/**
	 * Class constructor.
	 *
	 * @param SuiteCore $core SuiteCore instance.
	 */
	public function __construct( SuiteCore $core ) {
		$this->core = $core;
		try {
			$config_data  = $this->get_config();
			$this->client = new Client(
				new Config( $config_data )
			);
		} catch ( Exception $e ) {
			// Silently fail if TL cannot be initialized, to avoid crashing the admin.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'GravityOps TrustedLogin initialization failed: ' . $e->getMessage() );
			}
		}
	}

	/**
	 * Returns the TrustedLogin configuration array.
	 *
	 * @throws Exception When validated vendor metadata is unavailable.
	 *
	 * @return array
	 */
	public function get_config() {
		$suite = $this->core->catalog()->suite();
		if ( empty( $suite['website_url'] ) || empty( $suite['links']['support'] ) || empty( $suite['support_email'] ) ) {
			throw new Exception( 'Support access is unavailable until the product catalog is available.' );
		}
		$vendor_default = [
			'namespace'    => self::ID,
			'title'        => 'GravityOps',
			'email'        => $suite['support_email'],
			'website'      => $suite['website_url'],
			'support_url'  => $suite['links']['support'],
			'display_name' => 'GravityOps Support',
			'logo_url'     => $this->core->suite_menu()->get_icon(),
		];

		$api_key = $this->core->config()->get_trustedlogin_api_key();
		$vendor  = $this->core->config()->get_trustedlogin_vendor();
		$vendor  = is_array( $vendor ) ? array_merge( $vendor_default, array_intersect_key( $vendor, array_flip( [ 'title', 'display_name', 'logo_url' ] ) ) ) : $vendor_default;

		$config = [
			'auth'            => [
				'api_key' => $api_key,
			],
			'menu'            => [
				'slug' => false, // We handle menu registration ourselves.
			],
			'decay'           => 604800, // Access expires in one week.
			'role'            => 'administrator',
			'clone_role'      => false,
			'logging'         => [
				'enabled' => false,
			],
			'vendor'          => $vendor,
			'register_assets' => true,
			'paths'           => [
				'css' => $this->resolve_trustedlogin_css(),
			],
			'webhook'         => [
				'url'           => $this->core->config()->get_trustedlogin_webhook_url(),
				'debug_data'    => true,
				'create_ticket' => true,
			],
		];

		// Try to find a license key from any active Freemius instance in the suite.
		$license_key = $this->get_license_key();
		if ( $license_key ) {
			$config['auth']['license_key'] = $license_key;
		}

		return $config;
	}

	/**
	 * Attempts to retrieve a license key from registered Freemius instances.
	 *
	 * @return string|null
	 */
	private function get_license_key() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$installed = get_plugins();
		$provider  = new FreemiusUpdateProvider();
		foreach ( $this->core->catalog()->all() as $product ) {
			foreach ( $product['variants'] as $variant ) {
				if ( 'premium' !== $variant['channel'] || 'freemius' !== $variant['update_provider'] ) {
					continue;
				}
				$instance = $provider->instance( $variant['plugin_file'], $installed );
				if ( ! $instance || ! method_exists( $instance, 'is_registered' ) ) {
					continue;
				}
				try {
					if ( ! $instance->is_registered() ) {
						continue;
					}
					$license = method_exists( $instance, '_get_license' ) ? $instance->_get_license() : null;
					if ( ! $license && method_exists( $instance, 'get_available_premium_licenses' ) ) {
						$licenses = $instance->get_available_premium_licenses();
						$license  = is_array( $licenses ) && $licenses ? reset( $licenses ) : null;
					}
					if ( is_object( $license ) && is_string( $license->secret_key ?? null ) && '' !== $license->secret_key ) {
						return $license->secret_key;
					}
				} catch ( Throwable $error ) {
					unset( $error );
					// An unavailable local SDK must not break support access.
				}
			}
		}

		return null;
	}

	/**
	 * Renders the TrustedLogin support authentication screen.
	 *
	 * @return void
	 */
	public function render_support_screen() {
		if ( null === $this->client ) {
			echo '<div class="notice notice-error"><p>Support access is currently unavailable. Please refresh the catalog and try again.</p></div>';
			return;
		}
		try {
			$config_data = $this->get_config();
			$tl_config   = new Config( $config_data );
			$tl_logging  = new Logging( $tl_config );
			$tl_form     = new Form(
				$tl_config,
				$tl_logging,
				new SupportUser( $tl_config, $tl_logging ),
				new SiteAccess( $tl_config, $tl_logging )
			);

			echo '<div class="gops-tl-logo-wrapper">';
			echo '<img src="' . esc_url( $this->core->suite_menu()->get_icon() ) . '" alt="GravityOps" class="gops-tl-logo" />';
			echo '<span class="gops-tl-brand">GravityOps</span>';
			echo '</div>';

			$tl_form->print_auth_screen();
		} catch ( Exception $e ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
		}
	}

	/**
	 * Resolve the TrustedLogin stylesheet URL.
	 *
	 * @return string
	 */
	private function resolve_trustedlogin_css(): string {
		$assets = $this->core->shell()->resolve_assets_urls();
		if ( empty( $assets['base_url'] ) ) {
			return '';
		}
		return trailingslashit( $assets['base_url'] ) . 'css/trustedlogin.css';
	}
}
