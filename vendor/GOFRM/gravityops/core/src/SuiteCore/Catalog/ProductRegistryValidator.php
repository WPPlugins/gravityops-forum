<?php
/**
 * Complete product registry schema validation.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rejects an invalid registry as a unit instead of silently omitting products.
 */
final class ProductRegistryValidator {

	/**
	 * Validate configuration and normalize presentation URLs.
	 *
	 * @param mixed $records Registry keyed by product identity.
	 * @param array $categories Validated category identifiers.
	 * @return array
	 */
	public function validate( $records, $categories ): array {
		if ( ! is_array( $records ) || [] === $records ) {
			Schema::fail( 'products', 'must contain product records' );
		}
		$identifiers = [];
		$orders      = [];
		$files       = [];
		$urls        = new UrlValidator();
		foreach ( $records as $id => &$record ) {
			Schema::identifier( $id, 'product key' );
			$record = Schema::known( $record, [ 'product_id', 'slug', 'suite_slug', 'aliases', 'type', 'status', 'order', 'name', 'description', 'commercial_model', 'marketing_url', 'purchase_url', 'download_url', 'docs_url', 'changelog_url', 'icon_url', 'category', 'admin_path', 'community_url', 'promotion', 'variants', 'latest_version', 'released_at' ], $id );
			if ( $id !== $record['product_id'] ) {
				Schema::fail( $id . '.product_id', 'must match its registry key' );
			}
			foreach ( [ 'slug', 'suite_slug' ] as $field ) {
				Schema::identifier( $record[ $field ], $id . '.' . $field, 'suite_slug' === $field );
			}
			if ( 'plugin' !== $record['type'] || ! in_array( $record['status'], [ 'published', 'coming-soon', 'hidden', 'retired' ], true ) || ! in_array( $record['commercial_model'], [ 'free', 'freemium', 'premium' ], true ) ) {
				Schema::fail( $id, 'has an unsupported enumeration' );
			}
			if ( ! is_int( $record['order'] ) || $record['order'] < 0 || isset( $orders[ $record['order'] ] ) ) {
				Schema::fail( $id . '.order', 'must be a unique nonnegative integer' );
			}
			$orders[ $record['order'] ] = true;
			Schema::text( $record['name'], 100, $id . '.name' );
			Schema::text( $record['description'], 1000, $id . '.description' );
			if ( ! is_array( $record['aliases'] ) || ! Schema::is_list( $record['aliases'] ) ) {
				Schema::fail( $id . '.aliases', 'must be a list of identifiers' );
			}
			$aliases = array_merge( [ $id, $record['slug'], $record['suite_slug'] ], $record['aliases'] );
			foreach ( $aliases as $alias ) {
				if ( ! is_string( $alias ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,99}$/iD', $alias ) ) {
					Schema::fail( $id . '.aliases', 'contains an invalid identifier' );
				}
				$alias = strtolower( $alias );
				if ( isset( $identifiers[ $alias ] ) && $id !== $identifiers[ $alias ] ) {
					Schema::fail( $id . '.aliases', 'collides with another product' );
				}
				$identifiers[ $alias ] = $id;
			}
			$optional = ! in_array( $record['status'], [ 'published', 'coming-soon' ], true );
			foreach ( [ 'marketing_url', 'docs_url', 'changelog_url' ] as $field ) {
				$record[ $field ] = $urls->validate( $record[ $field ], [ 'brightleafdigital.io' ], $id . '.' . $field, false, $optional );
			}
			$free = 'free' === $record['commercial_model'];
			if ( ( $free && '' !== $record['purchase_url'] ) || ( 'premium' === $record['commercial_model'] && '' !== $record['download_url'] ) ) {
				Schema::fail( $id, 'has a destination inconsistent with its commercial model' );
			}
			$record['purchase_url'] = $urls->validate( $record['purchase_url'], [ 'brightleafdigital.io' ], $id . '.purchase_url', true, $free );
			$record['download_url'] = $urls->validate( $record['download_url'], [ 'brightleafdigital.io', 'wordpress.org' ], $id . '.download_url', false, 'premium' === $record['commercial_model'] );
			$record['icon_url']     = $urls->icon( $record['icon_url'], $id, $optional );
			if ( ! is_string( $record['category'] ) || ! in_array( $record['category'], $categories, true ) ) {
				Schema::fail( $id . '.category', 'is not a suite category' );
			}
			$record['admin_path']    = $this->admin_path( $record['admin_path'], $id );
			$record['community_url'] = $urls->community( $record['community_url'], $id . '.community_url' );
			$record['variants']      = $this->variants( $record, $files );
			$this->promotion( $record );
			if ( ! is_string( $record['latest_version'] ) || ( '' !== $record['latest_version'] && ! preg_match( '/^[0-9][0-9A-Za-z._+-]{0,63}$/D', $record['latest_version'] ) ) || ! is_string( $record['released_at'] ) || ( '' !== $record['released_at'] && ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $record['released_at'] ) ) ) {
				Schema::fail( $id, 'has invalid release metadata' );
			}
		}
		unset( $record );
		return $records;
	}

	/**
	 * Accept only an approved local WordPress admin screen.
	 *
	 * @param mixed  $value Configured path.
	 * @param string $id    Product identity.
	 * @return string
	 */
	private function admin_path( $value, $id ): string {
		if ( '' === $value ) {
			return '';
		}
		if ( ! is_string( $value ) || ! preg_match( '/^(admin|tools|options-general)\.php\?page=[a-z0-9_-]{1,100}$/D', $value ) ) {
			Schema::fail( $id . '.admin_path', 'must be an approved local admin path' );
		}
		return $value;
	}

	/**
	 * Check installed plugin identities and update provider consistency.
	 *
	 * @param array $record Product.
	 * @param array $files  Registry-wide file identities.
	 * @return array Variants without fields this client does not know.
	 */
	private function variants( $record, &$files ): array {
		$id = $record['product_id'];
		if ( ! is_array( $record['variants'] ) || ! Schema::is_list( $record['variants'] ) || [] === $record['variants'] ) {
			Schema::fail( $id . '.variants', 'must be a nonempty list' );
		}
		$channels = [];
		$variants = [];
		foreach ( $record['variants'] as $variant ) {
			$variant    = Schema::known( $variant, [ 'channel', 'plugin_file', 'update_provider', 'wporg_slug' ], $id . '.variants' );
			$variants[] = $variant;
			$channel    = $variant['channel'];
			if ( ! in_array( $channel, [ 'free', 'premium' ], true ) || isset( $channels[ $channel ] ) || ! in_array( $variant['update_provider'], [ 'wordpress-org', 'freemius', 'none' ], true ) ) {
				Schema::fail( $id . '.variants', 'has an invalid or duplicate channel/provider' );
			}
			$channels[ $channel ][] = $variant['update_provider'];
			$file                   = $variant['plugin_file'];
			if ( ! is_string( $file ) || ! preg_match( '~^[a-z0-9][a-z0-9_-]*/[a-z0-9][a-z0-9_-]*\.php$~iD', $file ) || isset( $files[ strtolower( $file ) ] ) ) {
				Schema::fail( $id . '.variants.plugin_file', 'must be a unique normalized plugin basename' );
			}
			$files[ strtolower( $file ) ] = true;
			if ( 'wordpress-org' === $variant['update_provider'] ) {
				if ( ! is_string( $variant['wporg_slug'] ) || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $variant['wporg_slug'] ) ) {
					Schema::fail( $id . '.variants.wporg_slug', 'must be a bare WordPress.org slug' );
				}
				$expected_path = '/plugins/' . $variant['wporg_slug'] . '/';
				$download_host = wp_parse_url( $record['download_url'], PHP_URL_HOST );
				$download_path = wp_parse_url( $record['download_url'], PHP_URL_PATH );
				if ( 'wordpress.org' === $download_host && $expected_path !== $download_path ) {
					Schema::fail( $id . '.download_url', 'does not match its WordPress.org identity' );
				}
			} elseif ( '' !== $variant['wporg_slug'] ) {
				Schema::fail( $id . '.variants.wporg_slug', 'must be empty for this provider' );
			}
		}
		if ( ( 'free' === $record['commercial_model'] && ( 1 !== count( $record['variants'] ) || [ 'free' ] !== array_keys( $channels ) ) ) || ( 'premium' === $record['commercial_model'] && [ 'premium' ] !== array_keys( $channels ) ) || ( 'freemium' === $record['commercial_model'] && ( 2 !== count( $record['variants'] ) || [ 'wordpress-org' ] !== ( $channels['free'] ?? null ) || [ 'freemius' ] !== ( $channels['premium'] ?? null ) ) ) ) {
			Schema::fail( $id . '.variants', 'does not match its commercial model' );
		}
		return $variants;
	}

	/**
	 * Validate optional marketing promotions.
	 *
	 * @param array $record Product.
	 * @return void
	 */
	private function promotion( &$record ): void {
		$promotion = $record['promotion'];
		if ( null === $promotion ) {
			return;
		}
		if ( ! is_array( $promotion ) || ! isset( $promotion['enabled'] ) || ! is_bool( $promotion['enabled'] ) ) {
			Schema::fail( $record['product_id'] . '.promotion', 'has invalid fields' );
		}
		if ( ! $promotion['enabled'] ) {
			$record['promotion'] = [ 'enabled' => false ];
			return;
		}
		$promotion           = Schema::known( $promotion, [ 'enabled', 'code', 'discount_percent', 'message' ], $record['product_id'] . '.promotion' );
		$record['promotion'] = $promotion;
		if ( 'free' === $record['commercial_model'] || ! is_string( $promotion['code'] ) || ! preg_match( '/^[a-z0-9_-]{1,100}$/iD', $promotion['code'] ) || ! is_int( $promotion['discount_percent'] ) || $promotion['discount_percent'] < 1 || $promotion['discount_percent'] > 100 ) {
			Schema::fail( $record['product_id'] . '.promotion', 'is inconsistent or invalid' );
		}
		Schema::text( $promotion['message'], 200, $record['product_id'] . '.promotion.message' );
	}
}
