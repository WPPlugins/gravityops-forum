<?php
/**
 * Declarative, scheduled settings-page campaigns.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

use DateTimeImmutable;
use DateTimeZone;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accepts bounded presentation data and local audience rule identifiers only.
 */
final class CampaignValidator {

	/**
	 * Validate the entire campaign list, including disabled and future campaigns.
	 *
	 * @param mixed $campaigns Configured campaigns.
	 * @return array
	 */
	public function validate( $campaigns ): array {
		if ( ! Schema::is_list( $campaigns ) || count( $campaigns ) > 10 ) {
			Schema::fail( 'suite.campaigns', 'must be a list of at most ten campaigns' );
		}
		$ids  = [];
		$urls = new UrlValidator();
		foreach ( $campaigns as &$campaign ) {
			$campaign = Schema::known( $campaign, [ 'id', 'enabled', 'message', 'button_label', 'url', 'starts_at', 'ends_at', 'product_ids', 'exclude' ], 'suite.campaigns' );
			if ( ! is_string( $campaign['id'] ) || ! preg_match( '/^[a-z0-9][a-z0-9-]{0,39}$/D', $campaign['id'] ) || isset( $ids[ $campaign['id'] ] ) || ! is_bool( $campaign['enabled'] ) ) {
				Schema::fail( 'suite.campaigns', 'has an invalid or duplicate identity or enabled state' );
			}
			$ids[ $campaign['id'] ]   = true;
			$campaign['message']      = Schema::text( $campaign['message'], 500, 'suite.campaigns.message' );
			$campaign['button_label'] = Schema::text( $campaign['button_label'], 80, 'suite.campaigns.button_label' );
			$campaign['url']          = $urls->campaign( $campaign['url'] );
			$start                    = $this->timestamp( $campaign['starts_at'] );
			$end                      = $this->timestamp( $campaign['ends_at'] );
			if ( $end <= $start ) {
				Schema::fail( 'suite.campaigns.ends_at', 'must follow starts_at' );
			}
			if ( ! Schema::is_list( $campaign['product_ids'] ) || count( $campaign['product_ids'] ) > 200 || ! Schema::is_list( $campaign['exclude'] ) || count( $campaign['exclude'] ) > 4 ) {
				Schema::fail( 'suite.campaigns', 'has invalid product or exclusion lists' );
			}
			$products = [];
			foreach ( $campaign['product_ids'] as $id ) {
				Schema::identifier( $id, 'suite.campaigns.product_ids' );
				if ( isset( $products[ $id ] ) ) {
					Schema::fail( 'suite.campaigns.product_ids', 'contains a duplicate' );
				}
				$products[ $id ] = true;
			}
			$excluded = [];
			foreach ( $campaign['exclude'] as $rule ) {
				if ( ! in_array( $rule, [ 'bundle', 'agency', 'lifetime', 'white_label' ], true ) || isset( $excluded[ $rule ] ) ) {
					Schema::fail( 'suite.campaigns.exclude', 'contains an unknown or duplicate rule' );
				}
				$excluded[ $rule ] = true;
			}
		}
		unset( $campaign );
		return $campaigns;
	}

	/**
	 * Require a real UTC date, rejecting normalized invalid calendar dates.
	 *
	 * @param mixed $value ISO 8601 UTC timestamp.
	 * @return int
	 */
	private function timestamp( $value ): int {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $value ) ) {
			Schema::fail( 'suite.campaigns.schedule', 'must contain UTC timestamps' );
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i:s\Z', $value, new DateTimeZone( 'UTC' ) );
		if ( ! $date || $date->format( 'Y-m-d\TH:i:s\Z' ) !== $value ) {
			Schema::fail( 'suite.campaigns.schedule', 'contains an invalid date' );
		}
		return $date->getTimestamp();
	}
}
