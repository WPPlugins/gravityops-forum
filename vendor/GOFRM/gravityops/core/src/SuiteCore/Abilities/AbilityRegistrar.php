<?php
/**
 * Registers a GravityOps plugin's ability groups with WordPress.
 *
 * @package GravityOps\Core
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Abilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks a plugin's ability groups into the WordPress Abilities API.
 *
 * Call register() once while the plugin loads:
 *
 *     AbilityRegistrar::register(
 *         'goaif',
 *         static function () {
 *             return [ new FeedAbilities(), new UsageAbilities() ];
 *         }
 *     );
 *
 * The groups are built only when WordPress asks for abilities, so nothing is loaded on requests
 * that never use them, and nothing at all happens before WordPress 6.9.
 */
final class AbilityRegistrar {

	/**
	 * Registers a plugin's ability groups.
	 *
	 * @param string   $prefix The plugin's ability namespace, such as "goaif".
	 * @param callable $groups Returns the plugin's AbilityGroup instances.
	 * @return bool Whether the Abilities API is available and the hooks were added.
	 */
	public static function register( $prefix, callable $groups ) {
		if ( ! function_exists( 'wp_register_ability' ) || ! self::valid_prefix( $prefix ) ) {
			return false;
		}

		add_action( 'wp_abilities_api_categories_init', [ __CLASS__, 'register_category' ] );
		add_action(
			'wp_abilities_api_init',
			static function () use ( $groups ) {
				$built = call_user_func( $groups );
				foreach ( is_array( $built ) ? $built : [] as $group ) {
					if ( $group instanceof AbilityGroup ) {
						$group->register();
					}
				}
			}
		);

		return true;
	}

	/**
	 * Registers the shared GravityOps category unless another copy of this library already did.
	 *
	 * Every suite plugin bundles its own copy, so this runs once per plugin.
	 *
	 * @return void
	 */
	public static function register_category() {
		if ( ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_register_ability_category' ) || wp_has_ability_category( AbilityGroup::CATEGORY ) ) {
			return;
		}

		wp_register_ability_category(
			AbilityGroup::CATEGORY,
			[
				'label'       => 'GravityOps',
				'description' => 'Abilities provided by GravityOps plugins.',
			]
		);
	}

	/**
	 * Whether a prefix is a usable ability namespace.
	 *
	 * @param mixed $prefix Proposed prefix.
	 * @return bool
	 */
	public static function valid_prefix( $prefix ) {
		return is_string( $prefix ) && 1 === preg_match( '/^[a-z0-9][a-z0-9\-]*$/', $prefix );
	}
}
