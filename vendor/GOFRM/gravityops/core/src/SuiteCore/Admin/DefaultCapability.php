<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use GFCommon;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the default capability for suite admin prompts.
 *
 * Gravity Forms grants `gform_full_access` to administrators, but on sites without
 * Gravity Forms nobody has it. Suite plugins that run without Gravity Forms (Code
 * Snippet Manager, PHP Compatibility Scanner) fall back to `manage_options`, the
 * same way the GravityOps menu does.
 */
class DefaultCapability {

	/**
	 * Return the given capability, or the suite default when none was given.
	 *
	 * Call this when checking access, not at construction: a network-activated suite
	 * plugin can load before a site-activated Gravity Forms.
	 *
	 * @param mixed $capability Explicit capability, or an empty value for the default.
	 *
	 * @return string
	 */
	public static function resolve( $capability = '' ) {
		if ( is_string( $capability ) && '' !== $capability ) {
			return $capability;
		}

		$default = class_exists( GFCommon::class ) ? 'gform_full_access' : 'manage_options';

		/**
		 * Filter the default capability for GravityOps admin prompts (survey, review request).
		 *
		 * @param string $default Resolved default capability.
		 */
		return (string) apply_filters( 'gravityops_default_prompt_capability', $default );
	}
}
