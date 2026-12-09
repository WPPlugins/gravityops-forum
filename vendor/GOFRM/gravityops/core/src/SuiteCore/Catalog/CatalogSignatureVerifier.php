<?php
/**
 * Ed25519 authentication of bounded catalog bytes and offline-root delegation.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Authenticates before catalog schema validation or persistence.
 */
final class CatalogSignatureVerifier {

	const MAX_WIRE_BYTES = 393216;
	const CATALOG_DOMAIN = "gravityops-catalog-v1\n";
	const KEY_DOMAIN     = "gravityops-catalog-key-v1\n";

	/**
	 * Outer bound on an online-key certificate. Rotation every 90 days is advised, not enforced.
	 */
	const MAX_KEY_LIFETIME = 3650 * 86400;

	/**
	 * Lowest online-key version this release accepts, even on a site with no catalog history.
	 *
	 * Raise it to the current live version after a rotation that revokes an exposed key, so new
	 * installs and sites that cleared their catalog refuse the revoked certificate too. Sites also
	 * persist the highest version they have seen (CatalogClient::key_floor()), which only rises.
	 */
	const MIN_KEY_VERSION = 1;

	/**
	 * Root ID to base64 Ed25519 public key, supplied locally.
	 *
	 * @var array
	 */
	private $roots;

	/**
	 * Lowest accepted online-key version; never below MIN_KEY_VERSION.
	 *
	 * @var int
	 */
	private $minimum_key_version;

	/**
	 * Avoid repeating expensive signature checks within one request.
	 *
	 * @var array
	 */
	private $authenticated = [];

	/**
	 * Trust is injected locally, never taken from the signed envelope itself.
	 *
	 * @param array $roots Pinned public keys.
	 * @param int   $minimum_key_version Optional higher minimum; it can only raise MIN_KEY_VERSION.
	 */
	public function __construct( $roots, $minimum_key_version = self::MIN_KEY_VERSION ) {
		$this->roots               = is_array( $roots ) ? $roots : [];
		$this->minimum_key_version = max( self::MIN_KEY_VERSION, is_int( $minimum_key_version ) ? $minimum_key_version : 0 );
	}

	/**
	 * Verify exact signed bytes, delegated authority, purpose and time bounds.
	 *
	 * Expired authentic cache may be inspected only to retain its rollback floor.
	 *
	 * @param mixed $envelope Signed envelope.
	 * @param int   $now Local Unix time.
	 * @param bool  $allow_expired Whether only authentication history is needed.
	 * @return array
	 */
	public function verify( $envelope, $now, $allow_expired = false ): array {
		Schema::keys( $envelope, [ 'signature_version', 'key', 'payload', 'signature' ], 'catalog.signature' );
		if ( 1 !== $envelope['signature_version'] || ! is_int( $now ) || $now < 0 ) {
			Schema::fail( 'catalog.signature', 'has an unsupported version or clock' );
		}
		$encoded = wp_json_encode( $envelope );
		if ( false === $encoded || strlen( $encoded ) > self::MAX_WIRE_BYTES ) {
			Schema::fail( 'catalog.signature', 'exceeds the envelope size limit' );
		}
		$hash = hash( 'sha256', $encoded );
		if ( ! isset( $this->authenticated[ $hash ] ) ) {
			$key = $this->verify_key( $envelope['key'], $now, true );
			$raw = $this->decode( $envelope['payload'], 262144 );
			$this->signature( $envelope['signature'], self::CATALOG_DOMAIN . $raw, $key['public_key'] );
			$document = json_decode( $raw, true, 32 );
			Schema::keys( $document, [ 'purpose', 'key_id', 'key_version', 'key_hash', 'issued_at', 'expires_at', 'catalog' ], 'catalog.signed_payload' );
			if ( 'gravityops-catalog' !== $document['purpose'] || $key['key_id'] !== $document['key_id'] || $key['version'] !== $document['key_version'] || $key['hash'] !== $document['key_hash'] || ! is_array( $document['catalog'] ) ) {
				Schema::fail( 'catalog.signed_payload', 'has the wrong purpose or delegated key' );
			}
			$this->window( $document, 172800 );
			if ( $document['issued_at'] < $key['issued_at'] || $document['expires_at'] > $key['expires_at'] ) {
				Schema::fail( 'catalog.signed_payload', 'exceeds its signing authority' );
			}
			$this->authenticated[ $hash ] = [
				'catalog'        => $document['catalog'],
				'key_version'    => $key['version'],
				'key_hash'       => $key['hash'],
				'payload_hash'   => hash( 'sha256', $raw ),
				'issued_at'      => $document['issued_at'],
				'expires_at'     => $document['expires_at'],
				'key_issued_at'  => $key['issued_at'],
				'key_expires_at' => $key['expires_at'],
			];
		}
		$verified = $this->authenticated[ $hash ];
		if ( $verified['issued_at'] > $now + 300 || $verified['key_issued_at'] > $now + 300 || ( ! $allow_expired && ( $verified['expires_at'] <= $now || $verified['key_expires_at'] <= $now ) ) ) {
			Schema::fail( 'catalog.signature', 'is expired or issued in the future' );
		}
		return $verified;
	}

	/**
	 * Verify an online key certificate against a pinned offline root.
	 *
	 * @param mixed $certificate Root-signed delegation.
	 * @param int   $now Current time.
	 * @param bool  $allow_expired Whether authentic history is being inspected.
	 * @return array
	 */
	public function verify_key( $certificate, $now, $allow_expired = false ): array {
		Schema::keys( $certificate, [ 'root_key_id', 'payload', 'signature' ], 'catalog.signing_key' );
		$id = $certificate['root_key_id'];
		if ( ! is_string( $id ) || ! isset( $this->roots[ $id ] ) ) {
			Schema::fail( 'catalog.signing_key', 'has no locally trusted root' );
		}
		$raw = $this->decode( $certificate['payload'], 4096 );
		$this->signature( $certificate['signature'], self::KEY_DOMAIN . $raw, $this->roots[ $id ] );
		$key = json_decode( $raw, true, 8 );
		Schema::keys( $key, [ 'purpose', 'version', 'issued_at', 'expires_at', 'key_id', 'public_key' ], 'catalog.signing_key' );
		if ( 'gravityops-catalog-key' !== $key['purpose'] || ! is_int( $key['version'] ) || $key['version'] < 1 || ! is_string( $key['key_id'] ) || ! preg_match( '/^[a-z0-9][a-z0-9-]{0,39}$/D', $key['key_id'] ) ) {
			Schema::fail( 'catalog.signing_key', 'has an invalid purpose or identity' );
		}
		if ( $key['version'] < $this->minimum_key_version ) {
			Schema::fail( 'catalog.signing_key', 'has a revoked key version' );
		}
		$this->decode( $key['public_key'], 32, 32 );
		$this->window( $key, self::MAX_KEY_LIFETIME );
		if ( $key['issued_at'] > $now + 300 || ( ! $allow_expired && $key['expires_at'] <= $now ) ) {
			Schema::fail( 'catalog.signing_key', 'is expired or issued in the future' );
		}
		$key['hash'] = hash( 'sha256', $raw );
		return $key;
	}

	/**
	 * Reject ambiguous encodings and unbounded binary inputs.
	 *
	 * @param mixed $value Base64 value.
	 * @param int   $maximum Maximum decoded length.
	 * @param int   $exact Required decoded length, or zero.
	 * @return string
	 */
	private function decode( $value, $maximum, $exact = 0 ): string {
		if ( ! is_string( $value ) || '' === $value || strlen( $value ) > 4 * (int) ceil( $maximum / 3 ) ) {
			Schema::fail( 'catalog.signature', 'has invalid encoded data' );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Canonical Ed25519 binary transport; never evaluated as code.
		$decoded = base64_decode( $value, true );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Canonical Ed25519 binary transport; never evaluated as code.
		if ( false === $decoded || strlen( $decoded ) > $maximum || ( $exact && strlen( $decoded ) !== $exact ) || base64_encode( $decoded ) !== $value ) {
			Schema::fail( 'catalog.signature', 'has invalid encoded data' );
		}
		return $decoded;
	}

	/**
	 * Verify with native Sodium or WordPress's compatible Sodium implementation.
	 *
	 * @param mixed  $signature Base64 Ed25519 signature.
	 * @param string $message Domain-separated message bytes.
	 * @param mixed  $public_key Base64 public key.
	 * @return void
	 */
	private function signature( $signature, $message, $public_key ): void {
		$signature  = $this->decode( $signature, 64, 64 );
		$public_key = $this->decode( $public_key, 32, 32 );
		$valid      = false;
		try {
			$valid = function_exists( 'sodium_crypto_sign_verify_detached' ) && sodium_crypto_sign_verify_detached( $signature, $message, $public_key );
		} catch ( Throwable $error ) {
			unset( $error );
		}
		if ( ! $valid ) {
			Schema::fail( 'catalog.signature', 'could not be authenticated' );
		}
	}

	/**
	 * Bound validity using signed timestamps, never the cache's fetch time.
	 *
	 * @param array $record Authenticated timestamps.
	 * @param int   $maximum Maximum lifetime in seconds.
	 * @return void
	 */
	private function window( $record, $maximum ): void {
		if ( ! is_int( $record['issued_at'] ) || ! is_int( $record['expires_at'] ) || $record['issued_at'] < 0 || $record['expires_at'] <= $record['issued_at'] || $record['expires_at'] - $record['issued_at'] > $maximum ) {
			Schema::fail( 'catalog.signature', 'has an invalid validity window' );
		}
	}
}
