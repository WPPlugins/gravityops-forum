<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Yoast sitemap provider.
 *
 * Loaded only after WPSEO_Sitemap_Provider exists. Yoast drops providers that do not implement it.
 */
class Gravity_Ops_Forum_Yoast_Sitemap_Provider extends Gravity_Ops_Forum_Sitemap_Provider implements WPSEO_Sitemap_Provider {

	/**
	 * Constructor.
	 *
	 * @param Gravity_Ops_Forum_SEO $seo The SEO integration.
	 */
	public function __construct( $seo ) {
		parent::__construct( $seo, 'yoast' );
	}
}
