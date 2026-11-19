<?php
/**
 * Base class for a group of abilities registered by a GravityOps plugin.
 *
 * @package GravityOps\Core
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Abilities;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared registration, permission and result helpers for WordPress abilities.
 *
 * A plugin extends this once per related set of abilities, names its prefix, states who may
 * use the abilities, and lists them in register(). Everything a suite ability should have in
 * common is applied here, so plugins cannot drift apart: the shared category, exposure to the
 * REST API and to assistants, behaviour annotations, a usable input schema, and one error shape.
 *
 * Abilities are the suite's programmatic surface. WordPress serves any ability registered here
 * over its REST API, so a plugin does not add REST routes of its own for the same operations.
 */
abstract class AbilityGroup {

	/**
	 * The ability category shared by every GravityOps plugin.
	 */
	const CATEGORY = 'gravityops';

	/**
	 * The plugin's ability namespace, such as "gocsm". Lowercase letters, numbers and dashes.
	 *
	 * @return string
	 */
	abstract protected function prefix();

	/**
	 * Registers this group's abilities by calling add(). Runs on wp_abilities_api_init.
	 *
	 * @return void
	 */
	abstract public function register();

	/**
	 * Whether the current user may use this group's abilities at all.
	 *
	 * This must be the same capability and plan check as the plugin's matching admin screen.
	 * WordPress replaces whatever is returned here with a generic "permission denied" error, so
	 * a refusal the caller can act on (a feature switched off, a plan that does not include it)
	 * belongs in the ability's own callback instead: return refused() from there.
	 *
	 * @return bool
	 */
	abstract public function can_use();

	/**
	 * Registers one ability with the suite defaults.
	 *
	 * @param string              $name        Ability name without the plugin prefix, such as "list-feeds".
	 * @param array<string,mixed> $args        wp_register_ability() arguments: label, description,
	 *                                         execute_callback, and optionally input_schema and
	 *                                         output_schema. The category, permission callback and
	 *                                         exposure metadata are set here and cannot be passed in.
	 * @param array<string,bool>  $annotations From read_only() or writes().
	 * @return void
	 */
	final protected function add( $name, array $args, array $annotations ) {
		// The Abilities API arrived in WordPress 6.9. Older sites simply have no abilities.
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		// An ability without an input schema rejects every call, including the empty object
		// that assistants always send, so "no input" is declared as an explicit empty object.
		if ( empty( $args['input_schema'] ) ) {
			$args['input_schema'] = $this->no_input_schema();
		}

		$args['category']            = self::CATEGORY;
		$args['permission_callback'] = [ $this, 'can_use' ];
		$args['meta']                = [
			'public'       => true,
			'show_in_rest' => true,
			'annotations'  => $annotations,
		];

		wp_register_ability( $this->prefix() . '/' . $name, $args );
	}

	/**
	 * Annotations for an ability that changes nothing.
	 *
	 * @return array<string,bool>
	 */
	protected function read_only() {
		return [
			'readonly'    => true,
			'destructive' => false,
			'idempotent'  => true,
		];
	}

	/**
	 * Annotations for an ability that changes the site or calls a billed outside service.
	 *
	 * @param bool $destructive Whether it can remove or overwrite data.
	 * @param bool $idempotent  Whether repeating the same call has no further effect.
	 * @return array<string,bool>
	 */
	protected function writes( $destructive, $idempotent ) {
		return [
			'readonly'    => false,
			'destructive' => (bool) $destructive,
			'idempotent'  => (bool) $idempotent,
		];
	}

	/**
	 * Builds the error an ability returns when it fails.
	 *
	 * @param string|string[] $messages One message, or several.
	 * @param string          $code     Error code. Defaults to "{prefix}_failed".
	 * @param int             $status   HTTP status for REST responses.
	 * @return WP_Error
	 */
	protected function error( $messages, $code = '', $status = 400 ) {
		$messages = array_values( array_filter( array_map( 'strval', (array) $messages ) ) );

		return new WP_Error(
			'' !== $code ? $code : str_replace( '-', '_', $this->prefix() ) . '_failed',
			$messages ? implode( ' ', $messages ) : 'The request failed.',
			[
				'status' => (int) $status,
				'errors' => $messages,
			]
		);
	}

	/**
	 * Builds the error for a request that is understood but not allowed, with the reason.
	 *
	 * Use it from an ability's own callback for a refusal the caller can act on.
	 *
	 * @param string $message Why it was refused and, where possible, how to allow it.
	 * @param string $code    Error code. Defaults to "{prefix}_not_allowed".
	 * @return WP_Error
	 */
	protected function refused( $message, $code = '' ) {
		return $this->error( $message, '' !== $code ? $code : str_replace( '-', '_', $this->prefix() ) . '_not_allowed', 403 );
	}

	/**
	 * Reads a positive integer from ability input.
	 *
	 * @param mixed  $input Ability input.
	 * @param string $key   Property name.
	 * @return int Zero when absent or not a positive integer.
	 */
	protected function id( $input, $key = 'id' ) {
		if ( is_object( $input ) ) {
			$input = (array) $input;
		}

		return is_array( $input ) && isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? absint( $input[ $key ] ) : 0;
	}

	/**
	 * Input schema for an ability that takes no input.
	 *
	 * @return array<string,mixed>
	 */
	protected function no_input_schema() {
		return [
			'type'                 => 'object',
			'default'              => (object) [],
			'properties'           => [],
			'additionalProperties' => false,
		];
	}

	/**
	 * Input schema for an object holding one required integer ID.
	 *
	 * @param string $description What the ID identifies.
	 * @param string $key         Property name.
	 * @return array<string,mixed>
	 */
	protected function id_schema( $description, $key = 'id' ) {
		return [
			'type'                 => 'object',
			'properties'           => [
				$key => [
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => $description,
				],
			],
			'required'             => [ $key ],
			'additionalProperties' => false,
		];
	}

	/**
	 * Output schema for a simple success result.
	 *
	 * @param array<string,mixed> $extra Extra properties.
	 * @return array<string,mixed>
	 */
	protected function ok_schema( array $extra = [] ) {
		return [
			'type'       => 'object',
			'properties' => array_merge( [ 'ok' => [ 'type' => 'boolean' ] ], $extra ),
		];
	}
}
