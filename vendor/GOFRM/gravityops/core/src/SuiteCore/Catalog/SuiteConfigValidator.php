<?php
/**
 * Suite-level presentation schema.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Requires the complete vendor/navigation record.
 */
final class SuiteConfigValidator {

	/**
	 * Validate the complete record before exposing any of it.
	 *
	 * @param mixed $record Suite configuration.
	 * @return array
	 */
	public function validate( $record ): array {
		$has_campaigns = is_array( $record ) && array_key_exists( 'campaigns', $record );
		$keys          = [ 'name', 'website_url', 'support_email', 'links', 'categories', 'newsletter' ];
		Schema::keys( $record, $has_campaigns ? array_merge( $keys, [ 'campaigns' ] ) : $keys, 'suite' );
		if ( $has_campaigns ) {
			$record['campaigns'] = ( new CampaignValidator() )->validate( $record['campaigns'] );
		}
		Schema::keys( $record['links'], [ 'docs', 'community_forum', 'support', 'join_community', 'affiliate' ], 'suite.links' );
		$record['name'] = Schema::text( $record['name'], 100, 'suite.name' );
		$email          = Schema::text( $record['support_email'], 254, 'suite.support_email' );
		$email          = sanitize_email( $email );
		if ( ! is_email( $email ) || 'brightleafdigital.io' !== strtolower( substr( strrchr( $email, '@' ), 1 ) ) ) {
			Schema::fail( 'suite.support_email', 'must use the approved email domain' );
		}
		$record['support_email'] = $email;
		$urls                    = new UrlValidator();
		$record['website_url']   = $urls->validate( $record['website_url'], [ 'brightleafdigital.io' ], 'suite.website_url' );
		foreach ( $record['links'] as $key => $value ) {
			$record['links'][ $key ] = $urls->validate( $value, [ 'brightleafdigital.io' ], 'suite.links.' . $key );
		}
		$record['categories'] = $this->categories( $record['categories'] );
		$record['newsletter'] = $this->newsletter( $record['newsletter'], $urls );
		return $record;
	}

	/**
	 * Require the approved dashboard groups in their configured order.
	 *
	 * @param mixed $categories Category list.
	 * @return array
	 */
	private function categories( $categories ): array {
		if ( ! is_array( $categories ) || ! Schema::is_list( $categories ) || [] === $categories ) {
			Schema::fail( 'suite.categories', 'must be a nonempty list' );
		}
		$ids = [];
		foreach ( $categories as &$category ) {
			Schema::keys( $category, [ 'id', 'label' ], 'suite.categories' );
			if ( ! is_string( $category['id'] ) || ! preg_match( '/^[a-z0-9-]{1,40}$/D', $category['id'] ) || isset( $ids[ $category['id'] ] ) ) {
				Schema::fail( 'suite.categories.id', 'must be a unique lowercase identifier' );
			}
			$ids[ $category['id'] ] = true;
			$category['label']      = Schema::text( $category['label'], 50, 'suite.categories.label' );
		}
		unset( $category );
		return $categories;
	}

	/**
	 * Require the complete newsletter panel without extra operational fields.
	 *
	 * @param mixed        $newsletter Panel copy.
	 * @param UrlValidator $urls       URL rules.
	 * @return array
	 */
	private function newsletter( $newsletter, $urls ): array {
		Schema::keys( $newsletter, [ 'title', 'description', 'privacy_note', 'page_url' ], 'suite.newsletter' );
		$newsletter['title']        = Schema::text( $newsletter['title'], 100, 'suite.newsletter.title' );
		$newsletter['description']  = Schema::text( $newsletter['description'], 300, 'suite.newsletter.description' );
		$newsletter['privacy_note'] = Schema::text( $newsletter['privacy_note'], 300, 'suite.newsletter.privacy_note' );
		$newsletter['page_url']     = $urls->validate( $newsletter['page_url'], [ 'brightleafdigital.io' ], 'suite.newsletter.page_url' );
		return $newsletter;
	}
}
