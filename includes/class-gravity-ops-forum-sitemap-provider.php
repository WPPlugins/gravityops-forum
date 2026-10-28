<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sitemap provider shared by Yoast SEO and Rank Math.
 */
class Gravity_Ops_Forum_Sitemap_Provider {

	/**
	 * The SEO integration.
	 *
	 * @var Gravity_Ops_Forum_SEO
	 */
	protected $seo;

	/**
	 * The SEO plugin consuming this provider.
	 *
	 * @var string
	 */
	protected $engine;

	/**
	 * Constructor.
	 *
	 * @param Gravity_Ops_Forum_SEO $seo    The SEO integration.
	 * @param string                $engine Either yoast or rank_math.
	 */
	public function __construct( $seo, $engine ) {
		$this->seo    = $seo;
		$this->engine = $engine;
	}

	/**
	 * Build the provider Yoast will keep.
	 *
	 * Yoast drops anything that does not implement WPSEO_Sitemap_Provider. That
	 * interface is not loaded with this plugin, so the implementing class is
	 * declared only after Yoast is present.
	 *
	 * @param Gravity_Ops_Forum_SEO $seo The SEO integration.
	 * @return Gravity_Ops_Forum_Sitemap_Provider
	 */
	public static function for_yoast( $seo ) {
		if ( ! interface_exists( 'WPSEO_Sitemap_Provider' ) ) {
			return new self( $seo, 'yoast' );
		}

		if ( ! class_exists( 'Gravity_Ops_Forum_Yoast_Sitemap_Provider', false ) ) {
			require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-yoast-sitemap-provider.php';
		}

		return new Gravity_Ops_Forum_Yoast_Sitemap_Provider( $seo );
	}

	/**
	 * Build the provider Rank Math will keep.
	 *
	 * Rank Math is not part of this install, so this stays on the shared provider.
	 * A Rank Math-specific subclass would reference an interface that is not present here.
	 *
	 * @param Gravity_Ops_Forum_SEO $seo The SEO integration.
	 * @return Gravity_Ops_Forum_Sitemap_Provider
	 */
	public static function for_rank_math( $seo ) {
		return new self( $seo, 'rank_math' );
	}

	/**
	 * Tell the SEO plugin which sitemap type this provider handles.
	 *
	 * @param string $type The sitemap type.
	 * @return bool
	 */
	public function handles_type( $type ) {
		return 'gofrm' === $type;
	}

	/**
	 * Get sitemap index links, split to the requested limit.
	 *
	 * @param int $max_entries Maximum URLs per sitemap page.
	 * @return array
	 */
	public function get_index_links( $max_entries ) {
		$total = count( $this->seo->get_sitemap_entries() );
		if ( $total < 1 ) {
			return [];
		}

		$max_entries = max( 1, (int) $max_entries );
		$pages       = (int) ceil( $total / $max_entries );
		$links       = [];
		for ( $page = 1; $page <= $pages; $page++ ) {
			$name    = 1 === $page ? 'gofrm-sitemap.xml' : 'gofrm-sitemap' . $page . '.xml';
			$links[] = [
				'loc'     => $this->sitemap_url( $name ),
				'lastmod' => gmdate( DATE_W3C ),
			];
		}

		return $links;
	}

	/**
	 * Get the public forum and topic links for one sitemap page.
	 *
	 * @param string $type         The sitemap type.
	 * @param int    $max_entries  Maximum URLs per sitemap page.
	 * @param int    $current_page The sitemap page number.
	 * @return array
	 */
	public function get_sitemap_links( $type, $max_entries, $current_page ) {
		if ( ! $this->handles_type( $type ) ) {
			return [];
		}

		$max_entries = max( 1, (int) $max_entries );
		$offset      = max( 0, ( (int) $current_page - 1 ) * $max_entries );
		return array_slice( $this->seo->get_sitemap_entries(), $offset, $max_entries );
	}

	/**
	 * Build a sitemap URL with the active SEO plugin's router when it is available.
	 *
	 * @param string $name The sitemap filename.
	 * @return string
	 */
	protected function sitemap_url( $name ) {
		if ( 'yoast' === $this->engine && class_exists( 'WPSEO_Sitemaps_Router' ) ) {
			return WPSEO_Sitemaps_Router::get_base_url( $name );
		}

		$rank_math_router = 'RankMath\\Sitemap\\Router';
		if ( 'rank_math' === $this->engine && class_exists( $rank_math_router ) ) {
			return $rank_math_router::get_base_url( $name );
		}

		return home_url( '/' . $name );
	}
}
