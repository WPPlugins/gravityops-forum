<?php

namespace GOFRM\GravityOps\Core\SuiteCore;

use GOFRM\GravityOps\Core\SuiteCore\Catalog\CatalogClient;
use GOFRM\GravityOps\Core\SuiteCore\Catalog\CatalogValidator;
use GOFRM\GravityOps\Core\SuiteCore\Catalog\ProductNormalizer;
use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Backward-compatible facade over the shared validated remote snapshot.
 */
class SuiteCatalog {

	/**
	 * Remote catalog service.
	 *
	 * @var CatalogClient
	 */
	private $client;

	/**
	 * Compose without network access or hooks before provider election.
	 *
	 * @param CatalogClient $client Optional client.
	 */
	public function __construct( $client = null ) {
		$this->client = $client ?: new CatalogClient();
	}

	/**
	 * Register the elected provider's cron fallback.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'gravityops_catalog_refresh', [ $this, 'refresh' ] );
	}

	/**
	 * Return normalized products with lifecycle visibility applied locally.
	 *
	 * @return array
	 */
	public function all(): array {
		$snapshot  = $this->view();
		$installed = null;
		return array_values(
            array_filter(
            $snapshot['products'] ?? [],
            static function ( $product ) use ( &$installed ) {
				if ( 'hidden' === $product['status'] ) {
					return false;
				}
				if ( 'retired' !== $product['status'] ) {
					return true;
				}
				if ( null === $installed ) {
					if ( ! function_exists( 'get_plugins' ) ) {
						require_once ABSPATH . 'wp-admin/includes/plugin.php';
					}
					$installed = get_plugins();
				}
				foreach ( $product['variants'] as $variant ) {
					if ( isset( $installed[ $variant['plugin_file'] ] ) ) {
						return true;
					}
				}
				return false;
			}
            )
            );
	}

	/**
	 * Resolve every supported identifier case-insensitively.
	 *
	 * @param string $slug Product identity, page slug, or alias.
	 * @return array|null
	 */
	public function find( $slug ): ?array {
		if ( ! is_string( $slug ) ) {
			return null;
		}
		foreach ( $this->all() as $product ) {
			foreach ( array_merge( [ $product['product_id'], $product['canonical_slug'], $product['slug'] ], $product['aliases'] ) as $alias ) {
				if ( strtolower( $alias ) === strtolower( $slug ) ) {
					return $product;
				}
			}
		}
		return null;
	}

	/**
	 * Read complete validated suite metadata from the same snapshot.
	 *
	 * @return array
	 */
	public function suite(): array {
		return $this->view()['suite'] ?? [];
	}

	/**
	 * Apply local filters to a working copy, retaining the accepted original.
	 *
	 * @return array
	 */
	private function view(): array {
		$snapshot = $this->client->snapshot();
		if ( ! $snapshot ) {
			return [];
		}
		$normalizer = new ProductNormalizer();
		$original   = $normalizer->normalize( $snapshot['products'] );
		try {
			$copy             = $snapshot;
			$copy['suite']    = apply_filters( 'gravityops_suite_catalog_suite', $snapshot['suite'] );
			$copy['products'] = $normalizer->public_records( apply_filters( 'gravityops_suite_catalog_products', $original ) );
			$copy             = ( new CatalogValidator() )->validate( $copy );
			$copy['products'] = $normalizer->normalize( $copy['products'] );
			return $copy;
		} catch ( InvalidArgumentException $error ) {
			unset( $error );
			$this->client->failure( 'invalid_local_filter' );
			$snapshot['products'] = $original;
			return $snapshot;
		}
	}

	/**
	 * Refresh from an authorized caller, or the cron fallback.
	 *
	 * @param bool $manual Bypass freshness and backoff after authorization.
	 * @return object
	 */
	public function refresh( $manual = false ) {
		return $this->client->refresh( $manual );
	}

	/**
	 * Whether the catalog may be downloaded without an explicit refresh.
	 *
	 * @return bool
	 */
	public function automatic_refresh_allowed(): bool {
		return $this->client->automatic_refresh_allowed();
	}

	/**
	 * Records that an administrator chose to load the catalog.
	 *
	 * @return bool
	 */
	public function grant_consent(): bool {
		return $this->client->grant_consent();
	}

	/**
	 * Whether an administrator has chosen to load the catalog.
	 *
	 * @return bool
	 */
	public function has_consent(): bool {
		return $this->client->has_consent();
	}

	/**
	 * Whether withdrawing consent stops automatic refreshes.
	 *
	 * @return bool
	 */
	public function consent_required(): bool {
		return $this->client->consent_required();
	}

	/**
	 * Withdraws consent and forgets the downloaded catalog.
	 *
	 * @return bool
	 */
	public function revoke_consent(): bool {
		return $this->client->revoke_consent();
	}

	/**
	 * Resolve an identifier before constructing a read-only changelog route.
	 *
	 * @param string $identifier Requested product.
	 * @return string
	 */
	public function changelog_endpoint( $identifier ): string {
		$item = $this->find( $identifier );
		return $item ? $this->client->endpoint( 'changelog', $item['product_id'] ) : '';
	}

	/**
	 * Return read-only safe support diagnostics.
	 *
	 * @return array
	 */
	public function status(): array {
		return $this->client->status();
	}
}
