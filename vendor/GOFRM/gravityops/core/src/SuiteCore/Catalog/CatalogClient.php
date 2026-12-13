<?php
/**
 * Bounded remote discovery with last-known-good persistence.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

use GOFRM\GravityOps\Core\SuiteCore\Config;
use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Performs no work until an authorized administrator needs catalog data.
 */
final class CatalogClient {

	/**
	 * Local trusted operational configuration.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Network persistence.
	 *
	 * @var CatalogCache
	 */
	private $cache;

	/**
	 * Avoid repeated requests within one request.
	 *
	 * @var bool
	 */
	private $attempted = false;

	/**
	 * Authentication against locally pinned roots.
	 *
	 * @var CatalogSignatureVerifier
	 */
	private $verifier;

	/**
	 * Compose services without fetching or registering hooks.
	 *
	 * @param Config                   $config Trusted configuration.
	 * @param CatalogCache             $cache Optional cache.
	 * @param CatalogSignatureVerifier $verifier Optional locally configured verifier.
	 */
	public function __construct( $config = null, $cache = null, $verifier = null ) {
		$this->config   = $config ?: new Config();
		$this->cache    = $cache ?: new CatalogCache();
		$this->verifier = $verifier ?: new CatalogSignatureVerifier( CatalogTrust::keys() );
	}

	/**
	 * Construct and validate an endpoint from local configuration only.
	 *
	 * @param string $kind Catalog or changelog.
	 * @param string $product_id Canonical validated identity.
	 * @return string
	 */
	public function endpoint( $kind = 'catalog', $product_id = '' ): string {
		$base = apply_filters( 'gravityops_suite_release_service_base_url', $this->config->get_release_service_base_url() );
		if ( ! $this->valid_endpoint( $base ) ) {
			return '';
		}
		if ( 'catalog' !== $kind && ( 'changelog' !== $kind || ! is_string( $product_id ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,99}$/D', $product_id ) ) ) {
			return '';
		}
		$path = 'catalog' === $kind ? '/catalog' : '/products/' . rawurlencode( $product_id ) . '/changelog';
		$url  = apply_filters( 'gravityops_suite_' . $kind . '_endpoint', rtrim( $base, '/' ) . $path, $product_id );
		return $this->valid_endpoint( $url ) ? $url : '';
	}

	/**
	 * Require HTTPS and reject ambiguous operational addresses.
	 *
	 * @param mixed $url Local filter result.
	 * @return bool
	 */
	private function valid_endpoint( $url ): bool {
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		return is_array( $parts ) && 'https' === ( $parts['scheme'] ?? '' ) && ! empty( $parts['host'] ) && ! array_intersect( [ 'user', 'pass', 'query', 'fragment' ], array_keys( $parts ) ) && ( ! isset( $parts['port'] ) || 443 === $parts['port'] );
	}

	/**
	 * Whether network discovery is permitted in this execution context.
	 *
	 * @return bool
	 */
	public function authorized(): bool {
		return ( defined( 'WP_CLI' ) && WP_CLI ) || ( is_admin() && ( current_user_can( 'manage_options' ) || current_user_can( 'install_plugins' ) || current_user_can( 'update_plugins' ) || current_user_can( 'activate_plugins' ) ) );
	}

	/**
	 * Site option that records an administrator's consent to download the catalog.
	 */
	public const CONSENT_OPTION = 'gravityops_catalog_consent_v1';

	/**
	 * Whether this request may contact the catalog service without the administrator asking.
	 *
	 * WordPress.org does not let a free plugin contact its developer's server without explicit
	 * opt-in. So the catalog is downloaded automatically only after an administrator has chosen to
	 * load it (the dashboard's Load product catalog button, or any explicit refresh, records that).
	 * Until then every screen renders the bundled suite overview and nothing is requested.
	 *
	 * @return bool
	 */
	public function automatic_refresh_allowed(): bool {
		return $this->filter_automatic_refresh( $this->has_consent() );
	}

	/**
	 * Whether withdrawing consent stops automatic refreshes.
	 *
	 * True unless a gravityops_suite_catalog_automatic_refresh callback enables them on its own.
	 *
	 * @return bool
	 */
	public function consent_required(): bool {
		return ! $this->filter_automatic_refresh( false );
	}

	/**
	 * Applies the automatic refresh filter.
	 *
	 * @param bool $allowed Whether an administrator has consented.
	 *
	 * @return bool
	 */
	private function filter_automatic_refresh( bool $allowed ): bool {
		/**
		 * Filters whether the suite catalog may be fetched without an explicit refresh.
		 *
		 * @param bool $allowed Whether an administrator has chosen to load the catalog.
		 */
		return (bool) apply_filters( 'gravityops_suite_catalog_automatic_refresh', $allowed );
	}

	/**
	 * Whether an administrator has chosen to load the catalog.
	 *
	 * @return bool
	 */
	public function has_consent(): bool {
		return (bool) get_site_option( self::CONSENT_OPTION, false );
	}

	/**
	 * Records that an administrator chose to load the catalog.
	 *
	 * @return bool Whether consent is now recorded.
	 */
	public function grant_consent(): bool {
		if ( ! $this->authorized() ) {
			return false;
		}
		return $this->has_consent() || update_site_option( self::CONSENT_OPTION, time() );
	}

	/**
	 * Withdraws consent: stops background refreshes and forgets the downloaded catalog.
	 *
	 * The key-version floor survives on purpose, so clearing the catalog cannot re-admit a revoked key.
	 *
	 * @return bool Whether consent is now withdrawn.
	 */
	public function revoke_consent(): bool {
		if ( ! $this->authorized() ) {
			return false;
		}
		delete_site_option( self::CONSENT_OPTION );
		wp_clear_scheduled_hook( 'gravityops_catalog_refresh' );
		$this->cache->set( 'snapshot', [] );
		return ! $this->has_consent();
	}

	/**
	 * Identify the stored snapshot and key floor without verifying them.
	 *
	 * Cheap enough to call on every read: callers use it to tell whether a view they computed
	 * earlier in the request is still current.
	 *
	 * @return string
	 */
	public function fingerprint(): string {
		return md5( serialize( [ $this->cache->get( 'snapshot', [] ), $this->cache->get( 'key_floor', 0 ) ] ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Hashed only, never unserialized.
	}

	/**
	 * Return the accepted snapshot, refreshing on first use when permitted.
	 *
	 * @return array
	 */
	public function snapshot(): array {
		$stored = $this->stored();
		if ( ! $this->authorized() || ! $this->automatic_refresh_allowed() ) {
			return $stored['snapshot'] ?? [];
		}
		if ( ! $stored && ! $this->attempted ) {
			$this->refresh();
			$stored = $this->stored();
		} elseif ( $stored && ! $this->fresh( $stored ) && ! wp_next_scheduled( 'gravityops_catalog_refresh' ) ) {
			wp_schedule_single_event( time() + 1, 'gravityops_catalog_refresh' );
		}
		return $stored['snapshot'] ?? [];
	}

	/**
	 * Validate persisted data too; malformed storage never becomes trusted input.
	 *
	 * @param bool $allow_expired Whether authentic history is needed for replay checks only.
	 * @return array
	 */
	private function stored( $allow_expired = false ): array {
		$stored = $this->cache->get( 'snapshot', [] );
		if ( ! is_array( $stored ) || ! isset( $stored['envelope'], $stored['fetched_at'] ) || ! is_int( $stored['fetched_at'] ) ) {
			return [];
		}
		try {
			$verified = $this->verifier->verify( $stored['envelope'], time(), $allow_expired );
			if ( $verified['key_version'] < $this->key_floor() ) {
				return [];
			}
			// Authentic history from an older core raises the floor before anything can wipe it.
			$this->raise_key_floor( $verified['key_version'] );
			$stored['snapshot'] = ( new CatalogValidator() )->validate( $verified['catalog'] );
			unset( $verified['catalog'] );
			$stored['authentication'] = $verified;
			return $stored;
		} catch ( InvalidArgumentException $error ) {
			unset( $error );
			return [];
		}
	}

	/**
	 * Lowest online-key version this site accepts: the shipped minimum or the highest version seen.
	 *
	 * @return int
	 */
	public function key_floor(): int {
		return max( CatalogSignatureVerifier::MIN_KEY_VERSION, $this->seen_key_version() );
	}

	/**
	 * Highest key version persisted by this site, or zero.
	 *
	 * WordPress returns a stored scalar option as a string, so accept only a canonical integer.
	 *
	 * @return int
	 */
	private function seen_key_version(): int {
		$seen = filter_var( $this->cache->get( 'key_floor', 0 ), FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 0 ] ] );
		return false === $seen ? 0 : $seen;
	}

	/**
	 * Remember a higher authenticated key version. The floor never decreases.
	 *
	 * @param int $version Authenticated online-key version.
	 * @return void
	 */
	private function raise_key_floor( $version ): void {
		if ( is_int( $version ) && $version > $this->seen_key_version() ) {
			$this->cache->set( 'key_floor', $version );
		}
	}

	/**
	 * Remove every piece of shared catalog state, including the key-version floor.
	 *
	 * Call only from a suite-wide cleanup when the last GravityOps plugin is uninstalled; the
	 * catalog cache and floor are shared by every GravityOps plugin on the site or network.
	 *
	 * @return void
	 */
	public static function uninstall(): void {
		$cache = new CatalogCache();
		foreach ( [ 'snapshot', 'fetched_at', 'etag', 'status', 'key_floor' ] as $name ) {
			$cache->delete( $name );
		}
		delete_site_option( self::CONSENT_OPTION );
		delete_site_transient( 'gravityops_catalog_retry_backoff_v1' );
		$cache->delete_lock();
		self::uninstall_site();
	}

	/**
	 * Remove the catalog refresh event from the current site's cron.
	 *
	 * A refresh is scheduled on whichever site's request found the catalog stale, so a
	 * multisite cleanup calls this on every site.
	 *
	 * @return void
	 */
	public static function uninstall_site(): void {
		wp_clear_scheduled_hook( 'gravityops_catalog_refresh' );
	}

	/**
	 * Determine freshness with a bounded local TTL.
	 *
	 * @param array $stored Accepted cache envelope.
	 * @return bool
	 */
	private function fresh( $stored ): bool {
		$ttl = apply_filters( 'gravityops_suite_catalog_ttl', 12 * HOUR_IN_SECONDS );
		$ttl = is_numeric( $ttl ) ? max( 60, min( 7 * DAY_IN_SECONDS, (int) $ttl ) ) : 12 * HOUR_IN_SECONDS;
		return ( $stored['fetched_at'] ?? 0 ) > time() - $ttl && ( $stored['authentication']['expires_at'] ?? 0 ) > time() + 300;
	}

	/**
	 * Refresh without invalidating any previously accepted snapshot on failure.
	 *
	 * @param bool $manual Bypass freshness/backoff after caller authorization.
	 * @return CatalogRefreshResult
	 */
	public function refresh( $manual = false ): CatalogRefreshResult {
		if ( ! $this->authorized() && ! wp_doing_cron() ) {
			return new CatalogRefreshResult( false, 'forbidden' );
		}
		// Only an explicit refresh may contact the service before the administrator has consented.
		if ( ! $manual && ! $this->automatic_refresh_allowed() ) {
			return new CatalogRefreshResult( false, 'consent_required' );
		}
		$this->attempted = true;
		$stored          = $this->stored();
		if ( ! $manual && $stored && $this->fresh( $stored ) ) {
			return new CatalogRefreshResult( true, 'fresh' );
		}
		if ( ! $manual && get_site_transient( 'gravityops_catalog_retry_backoff_v1' ) ) {
			return new CatalogRefreshResult( false, 'backoff' );
		}
		$token = $this->cache->lock();
		if ( '' === $token ) {
			return new CatalogRefreshResult( false, 'locked' );
		}
		$failure_code = 'invalid_catalog';
		try {
			// Read the rollback floor after acquiring the lease, not before a competing refresh.
			$previous = $this->stored( true );
			$stored   = $this->stored();
			$url      = $this->endpoint();
			if ( '' === $url ) {
				return $this->failure( 'invalid_endpoint' );
			}
			$args            = apply_filters(
                'gravityops_suite_catalog_request_args',
                [
					'timeout' => 5,
					'headers' => [],
				]
                );
			$args            = is_array( $args ) ? array_intersect_key( $args, array_flip( [ 'timeout', 'headers', 'user-agent' ] ) ) : [];
			$args['timeout'] = max( 1, min( 5, (float) ( $args['timeout'] ?? 5 ) ) );
			$args['headers'] = isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : [];
			if ( $stored && ! empty( $stored['etag'] ) ) {
				$args['headers']['If-None-Match'] = $stored['etag'];
			}
			$args['redirection']         = 0;
			$args['limit_response_size'] = CatalogSignatureVerifier::MAX_WIRE_BYTES + 1;
			$args['sslverify']           = true;
			$response                    = wp_remote_get( $url, $args );
			if ( is_wp_error( $response ) ) {
				return $this->failure( 'request_failed' );
			}
			$status = wp_remote_retrieve_response_code( $response );
			if ( 304 === $status && $stored ) {
				$this->verifier->verify( $stored['envelope'], time() );
				$snapshot    = $stored['snapshot'];
				$envelope    = $stored['envelope'];
				$key_version = $stored['authentication']['key_version'];
			} elseif ( 200 === $status ) {
				$body = wp_remote_retrieve_body( $response );
				if ( ! is_string( $body ) ) {
					return $this->failure( 'invalid_catalog' );
				}
				if ( strlen( $body ) > CatalogSignatureVerifier::MAX_WIRE_BYTES ) {
					return $this->failure( 'response_too_large' );
				}
				$failure_code = 'invalid_signature';
				$envelope     = json_decode( $body, true, 32 );
				$verified     = $this->verifier->verify( $envelope, time() );
				$prior        = $previous['authentication'] ?? null;
				if ( $verified['key_version'] < $this->key_floor() || ( $prior && ( $verified['key_version'] < $prior['key_version'] || ( $verified['key_version'] === $prior['key_version'] && ( $verified['key_hash'] !== $prior['key_hash'] || $verified['issued_at'] < $prior['issued_at'] || ( $verified['issued_at'] === $prior['issued_at'] && $verified['payload_hash'] !== $prior['payload_hash'] ) ) ) ) ) ) {
					return $this->failure( 'catalog_replay' );
				}
				$failure_code = 'invalid_catalog';
				$snapshot     = ( new CatalogValidator() )->validate( $verified['catalog'] );
				$key_version  = $verified['key_version'];
			} else {
				return $this->failure( 'http_error' );
			}
			$etag = wp_remote_retrieve_header( $response, 'etag' );
			$etag = is_string( $etag ) && strlen( $etag ) <= 200 && ! preg_match( '/[\x00-\x20\x7f]/', $etag ) ? $etag : '';
			if ( 304 === $status && '' === $etag ) {
				$etag = $stored['etag'] ?? '';
			}
			$next = [
				'snapshot'   => $snapshot,
				'envelope'   => $envelope,
				'fetched_at' => time(),
				'etag'       => $etag,
			];
			if ( ! $this->cache->set( 'snapshot', $next ) && $this->cache->get( 'snapshot' ) !== $next ) {
				return $this->failure( 'storage_failed' );
			}
			$this->raise_key_floor( $key_version );
			$this->cache->set( 'fetched_at', $next['fetched_at'] );
			$this->cache->set( 'etag', $etag );
			$diagnostics                 = $this->cache->get( 'status', [] );
			$diagnostics                 = is_array( $diagnostics ) ? $diagnostics : [];
			$diagnostics['last_success'] = time();
			$diagnostics['revision']     = $snapshot['revision'];
			$diagnostics['error_code']   = '';
			$this->cache->set( 'status', $diagnostics );
			delete_site_transient( 'gravityops_catalog_retry_backoff_v1' );
			do_action( 'gravityops_suite_catalog_refreshed', $snapshot['revision'] );
			return new CatalogRefreshResult( true, 304 === $status ? 'not_modified' : 'refreshed' );
		} catch ( InvalidArgumentException $error ) {
			unset( $error );
			return $this->failure( $failure_code );
		} finally {
			$this->cache->unlock( $token );
		}
	}

	/**
	 * Persist only safe failure context and retain last-known-good content.
	 *
	 * @param string $code Diagnostic symbol.
	 * @return CatalogRefreshResult
	 */
	public function failure( $code ): CatalogRefreshResult {
		$status                 = $this->cache->get( 'status', [] );
		$status                 = is_array( $status ) ? $status : [];
		$status['last_failure'] = time();
		$status['error_code']   = $code;
		$this->cache->set( 'status', $status );
		if ( 'invalid_local_filter' !== $code ) {
			set_site_transient( 'gravityops_catalog_retry_backoff_v1', true, 5 * MINUTE_IN_SECONDS );
		}
		do_action( 'gravityops_suite_catalog_refresh_failed', [ 'code' => $code ] );
		return new CatalogRefreshResult( false, $code );
	}

	/**
	 * Read safe support information without requesting the remote catalog.
	 *
	 * @return array
	 */
	public function status(): array {
		$stored  = $this->stored();
		$history = $stored ?: $this->stored( true );
		$status  = $this->cache->get( 'status', [] );
		$status  = is_array( $status ) ? $status : [];
		return array_merge(
            $status,
            [
				'host'                 => wp_parse_url( $this->endpoint(), PHP_URL_HOST ) ?: '',
				'revision'             => $stored['snapshot']['revision'] ?? '',
				'age'                  => $stored ? max( 0, time() - $stored['fetched_at'] ) : null,
				'state'                => $stored ? ( $this->fresh( $stored ) ? 'fresh' : 'stale' ) : 'absent',
				'signature_state'      => $stored ? 'verified' : ( $history ? 'expired' : 'absent' ),
				'signing_key_version'  => $history['authentication']['key_version'] ?? null,
				'signature_expires_at' => $history['authentication']['expires_at'] ?? null,
			]
            );
	}
}
