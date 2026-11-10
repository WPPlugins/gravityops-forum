<?php

namespace GOFRM\GravityOps\Core\SuiteCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Centralized configuration values for GravityOps core.
 */
class Config {

	/**
	 * Default configuration values.
	 *
	 * @var array<string,mixed>
	 */
	private array $defaults = [
		'release_service_base_url'   => 'https://brightleafdigital.io/wp-json/gravityops/v1',
		'review_endpoint'            => 'https://brightleafdigital.io/wp-json/bld-freemius-backend/v1/get_review_link',
		'survey_endpoint'            => 'https://brightleafdigital.io/wp-json/gf/v2/forms/31/submissions',
		'newsletter_signup_endpoint' => 'https://brightleafdigital.io/wp-json/gf/v2/forms/64/submissions',
		'trustedlogin_api_key'       => 'd7818caaf4075548',
		'trustedlogin_webhook_url'   => 'https://brightleafdigital.io/wp-json/trustedlogin/v1/webhook',
		'trustedlogin_vendor'        => [],
		'load_admin_assets_globally' => true,
		'style_freemius_screens'     => true,
	];

	/**
	 * Config constructor.
	 */
	public function __construct() {
		$state = &SuiteCore::config_state();
		if ( empty( $state ) ) {
			$state = $this->defaults;
		}
	}

	/**
	 * Get the locally trusted release-service root.
	 *
	 * @return string
	 */
	public function get_release_service_base_url() {
		return $this->get_value( 'release_service_base_url', $this->defaults['release_service_base_url'] );
	}

	/**
	 * Get the locally trusted newsletter submission endpoint.
	 *
	 * @return string
	 */
	public function get_newsletter_signup_endpoint() {
		return $this->get_value( 'newsletter_signup_endpoint', $this->defaults['newsletter_signup_endpoint'] );
	}

	/**
	 * Merge configuration overrides.
	 *
	 * @param array<string,mixed> $overrides Config overrides.
	 * @return void
	 */
	public function apply_overrides( array $overrides ) {
		$state = &SuiteCore::config_state();
		foreach ( $overrides as $key => $value ) {
			if ( null === $value ) {
				continue;
			}
			$state[ $key ] = $value;
		}
	}

	/**
	 * Read the validated cached Join-community destination.
	 *
	 * @deprecated Use SuiteCatalog::suite() instead.
	 *
	 * @return string The cached destination, or an empty string.
	 */
	public function get_join_community_url() {
		$suite = SuiteCore::instance()->catalog()->suite();
		return $suite['links']['join_community'] ?? '';
	}

	/**
	 * Read the validated cached affiliate destination.
	 *
	 * @deprecated Use SuiteCatalog::suite() instead.
	 *
	 * @return string The cached destination, or an empty string.
	 */
	public function get_affiliate_url() {
		$suite = SuiteCore::instance()->catalog()->suite();
		return $suite['links']['affiliate'] ?? '';
	}

	/**
	 * Retrieves the review endpoint from the stored values or defaults.
	 *
	 * @return string The review endpoint as a string. Defaults to the provided default value if not found.
	 */
	public function get_review_endpoint() {
		return (string) $this->get_value( 'review_endpoint', $this->defaults['review_endpoint'] );
	}

	/**
	 * Retrieves the survey endpoint from the stored values or defaults.
	 *
	 * @return string The survey endpoint as a string. Returns the default value if not set.
	 */
	public function get_survey_endpoint() {
		return (string) $this->get_value( 'survey_endpoint', $this->defaults['survey_endpoint'] );
	}

	/**
	 * Retrieves the coupon codes from the stored values or defaults.
	 *
	 * @return array An array of coupon codes. Returns an empty array if no valid array is found.
	 */
	public function get_coupon_codes() {
		$codes = [];
		foreach ( SuiteCore::instance()->catalog()->all() as $item ) {
			if ( ! empty( $item['promotion']['enabled'] ) ) {
				$codes[ $item['slug'] ] = $item['promotion']['code'];
			}
		}
		return $codes;
	}

	/**
	 * Retrieves the TrustedLogin API key from the stored values or defaults.
	 *
	 * @return string The TrustedLogin API key as a string. Returns an empty string if no key is found.
	 */
	public function get_trustedlogin_api_key() {
		return (string) $this->get_value( 'trustedlogin_api_key', $this->defaults['trustedlogin_api_key'] );
	}

	/**
	 * Retrieves the TrustedLogin webhook URL from the stored values or defaults.
	 *
	 * @return string The TrustedLogin webhook URL. Returns an empty string if no value is found.
	 */
	public function get_trustedlogin_webhook_url() {
		return (string) $this->get_value( 'trustedlogin_webhook_url', $this->defaults['trustedlogin_webhook_url'] );
	}

	/**
	 * Retrieves the TrustedLogin vendor information from the stored values or defaults.
	 *
	 * @return array An array containing the TrustedLogin vendor details. Returns an empty array if no valid array is found.
	 */
	public function get_trustedlogin_vendor() {
		$value = $this->get_value( 'trustedlogin_vendor', $this->defaults['trustedlogin_vendor'] );
		return is_array( $value ) ? $value : [];
	}

	/**
	 * Determines whether admin assets should be loaded globally.
	 *
	 * @return bool True if admin assets are set to load globally, false otherwise.
	 */
	public function load_admin_assets_globally() {
		return (bool) $this->get_value( 'load_admin_assets_globally', $this->defaults['load_admin_assets_globally'] );
	}

	/**
	 * Determines whether Freemius screens should be styled based on stored values or defaults.
	 *
	 * @return bool True if Freemius screens should be styled, otherwise false.
	 */
	public function style_freemius_screens() {
		return (bool) $this->get_value( 'style_freemius_screens', $this->defaults['style_freemius_screens'] );
	}

	/**
	 * Fetch a config value from shared state.
	 *
	 * @param string $key Config key.
	 * @param mixed  $default_value Default value.
	 *
	 * @return mixed
	 */
	private function get_value( string $key, $default_value ) {
		$state = SuiteCore::config_state();
		return $state[ $key ] ?? $default_value;
	}
}
