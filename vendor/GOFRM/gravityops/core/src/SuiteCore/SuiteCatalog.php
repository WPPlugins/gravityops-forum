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
	 * Filtered view computed earlier in this request.
	 *
	 * @var array|null
	 */
	private $view = null;

	/**
	 * Inputs the stored view was computed from.
	 *
	 * @var string
	 */
	private $view_key = '';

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
					$installed = InstalledPlugins::all();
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
	 * Return the filtered view of the accepted snapshot, once per request.
	 *
	 * @return array
	 */
	private function view(): array {
		// all(), find() and suite() are called many times per admin request, and every call used
		// to re-verify the signed snapshot and re-run the local filters. Reuse the result until
		// one of its inputs changes: the stored snapshot, the filters' callbacks, or the blog.
		$key = $this->view_key();
		if ( null !== $this->view && $key === $this->view_key ) {
			return $this->view;
		}
		$this->view = $this->compute_view();
		// Keyed after computing: a first read may refresh, which replaces the stored snapshot.
		$this->view_key = $this->view_key();
		return $this->view;
	}

	/**
	 * Identify everything the filtered view depends on.
	 *
	 * @return string
	 */
	private function view_key(): string {
		global $wp_filter;
		$key = get_current_blog_id() . '|' . $this->client->fingerprint();
		foreach ( [ 'gravityops_suite_catalog_suite', 'gravityops_suite_catalog_products' ] as $hook ) {
			$callbacks = isset( $wp_filter[ $hook ] ) && is_object( $wp_filter[ $hook ] ) && isset( $wp_filter[ $hook ]->callbacks ) ? $wp_filter[ $hook ]->callbacks : [];
			foreach ( (array) $callbacks as $priority => $registered ) {
				$key .= '|' . $hook . '@' . $priority . ':' . implode( ',', array_keys( (array) $registered ) );
			}
		}
		return $key;
	}

	/**
	 * Apply local filters to a working copy, retaining the accepted original.
	 *
	 * @return array
	 */
	private function compute_view(): array {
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
