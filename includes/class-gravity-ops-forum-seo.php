<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SEO integrations for forum rewrite routes.
 *
 * Shortcode pages keep the WordPress page title. Only pretty forum routes are replaced.
 */
class Gravity_Ops_Forum_SEO {

	/**
	 * The repository instance.
	 *
	 * @var Gravity_Ops_Forum_Repository
	 */
	protected $repository;

	/**
	 * Cached forum route data.
	 *
	 * @var array|false|null
	 */
	protected $route_data;

	/**
	 * Cached public sitemap entries.
	 *
	 * @var array|null
	 */
	protected $sitemap_entries;

	/**
	 * Constructor.
	 *
	 * @param Gravity_Ops_Forum_Repository $repository The repository instance.
	 */
	public function __construct( $repository ) {
		$this->repository = $repository;

		add_filter( 'pre_get_document_title', [ $this, 'filter_document_title' ], 50 );
		add_filter( 'wp_robots', [ $this, 'filter_wp_robots' ] );
		add_action( 'wp_head', [ $this, 'output_fallback_meta' ], 1 );
		add_action( 'wp_head', [ $this, 'output_topic_schema' ], 20 );

		add_filter( 'wpseo_title', [ $this, 'filter_title' ] );
		add_filter( 'wpseo_metadesc', [ $this, 'filter_description' ] );
		add_filter( 'wpseo_canonical', [ $this, 'filter_canonical' ] );
		add_filter( 'wpseo_robots', [ $this, 'filter_yoast_robots' ] );
		add_filter( 'wpseo_robots_array', [ $this, 'filter_yoast_robots' ] );
		add_filter( 'wpseo_opengraph_title', [ $this, 'filter_title' ] );
		add_filter( 'wpseo_opengraph_desc', [ $this, 'filter_description' ] );
		add_filter( 'wpseo_opengraph_url', [ $this, 'filter_canonical' ] );
		add_filter( 'wpseo_twitter_title', [ $this, 'filter_title' ] );
		add_filter( 'wpseo_twitter_description', [ $this, 'filter_description' ] );
		add_filter( 'wpseo_json_ld_output', [ $this, 'filter_yoast_schema' ] );

		add_filter( 'rank_math/frontend/title', [ $this, 'filter_title' ] );
		add_filter( 'rank_math/frontend/description', [ $this, 'filter_description' ] );
		add_filter( 'rank_math/frontend/canonical', [ $this, 'filter_canonical' ] );
		add_filter( 'rank_math/frontend/robots', [ $this, 'filter_rank_math_robots' ] );
		add_filter( 'rank_math/opengraph/facebook/og_title', [ $this, 'filter_title' ] );
		add_filter( 'rank_math/opengraph/facebook/og_description', [ $this, 'filter_description' ] );
		add_filter( 'rank_math/opengraph/facebook/og_url', [ $this, 'filter_canonical' ] );
		add_filter( 'rank_math/json_ld', [ $this, 'filter_rank_math_schema' ], 99 );
	}

	/**
	 * Get the current pretty-URL forum route, excluding shortcode pages.
	 *
	 * @return array|false
	 */
	protected function get_route_data() {
		if ( null !== $this->route_data ) {
			return $this->route_data;
		}

		$this->route_data = false;
		$addon            = Gravity_Ops_Forum_Addon::get_instance();
		if ( ! $addon || $addon->get_plugin_setting( 'enable_rewrites' ) === '0' || is_404() ) {
			return false;
		}

		$request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$request_path = untrailingslashit( (string) wp_parse_url( $request_uri, PHP_URL_PATH ) );
		$base_slug    = sanitize_title( $addon->get_plugin_setting( 'forum_slug' ) ?: 'forum' );
		$base_path    = untrailingslashit( (string) wp_parse_url( home_url( '/' . $base_slug ), PHP_URL_PATH ) );

		if ( '' === $base_path || ( $request_path !== $base_path && ! str_starts_with( $request_path, trailingslashit( $base_path ) ) ) ) {
			return false;
		}

		if ( $request_path === $base_path ) {
			$this->route_data = [ 'type' => 'index' ];
			return $this->route_data;
		}

		$relative = trim( substr( $request_path, strlen( $base_path ) ), '/' );
		$parts    = explode( '/', $relative );
		if ( 'profile' === $parts[0] ) {
			$this->route_data = [ 'type' => 'profile' ];
			return $this->route_data;
		}
		if ( 'logout' === $parts[0] ) {
			return false;
		}
		if ( 'user' === $parts[0] && isset( $parts[1] ) && ctype_digit( $parts[1] ) ) {
			$this->route_data = [
				'type'    => 'user',
				'user_id' => absint( $parts[1] ),
			];
			return $this->route_data;
		}

		$forum = $this->repository->get_forum_by_slug( sanitize_title( $parts[0] ) );
		if ( ! $forum ) {
			return false;
		}

		$topic_id         = isset( $parts[1] ) ? absint( $parts[1] ) : 0;
		$this->route_data = [
			'type'       => $topic_id ? 'topic' : 'forum',
			'forum'      => $forum,
			'forum_slug' => (string) $forum['slug'],
			'topic_id'   => $topic_id,
			'topic'      => $topic_id ? $this->repository->get_topic( $topic_id ) : null,
		];

		return $this->route_data;
	}

	/**
	 * Build the title, description, and canonical URL for this forum route.
	 *
	 * @param array $route The route data.
	 * @return array
	 */
	protected function get_seo_data( $route ) {
		$addon     = Gravity_Ops_Forum_Addon::get_instance();
		$site_name = get_bloginfo( 'name' );

		if ( 'profile' === $route['type'] ) {
			$title       = is_user_logged_in() ? 'My Profile' : 'Login';
			$description = 'Log in or manage your forum profile.';
			$canonical   = $addon->get_forum_url( 'profile' );
		} elseif ( 'user' === $route['type'] ) {
			$name        = $addon->get_user_display_name( $route['user_id'] );
			$title       = $name . ' - Forum Profile';
			$description = 'Forum topics and replies by ' . $name . '.';
			$canonical   = $addon->get_public_profile_url( $route['user_id'] );
		} elseif ( 'index' === $route['type'] ) {
			$title       = $addon->get_plugin_setting( 'forum_title' ) ?: 'Forum Hub';
			$description = $addon->get_plugin_setting( 'hub_description' ) ?: 'Browse the latest conversations in ' . $title . '.';
			$canonical   = $addon->get_forum_url();
		} else {
			$forum       = $route['forum'];
			$forum_title = (string) ( $forum['name'] ?? '' );
			$description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) ( $forum['description'] ?? '' ) ) ) );
			$canonical   = $addon->get_forum_url( 'forum', [ 'forum_slug' => $route['forum_slug'] ] );

			if ( 'topic' === $route['type'] ) {
				$topic_title = ! empty( $route['topic'] ) ? $addon->get_topic_title( $route['topic'] ) : 'Discussion';
				$title       = $topic_title . ' - ' . $forum_title;
				$canonical   = $addon->get_forum_url(
					'topic',
					[
						'forum_slug' => $route['forum_slug'],
						'topic_id'   => $route['topic_id'],
					]
				);
				$description = $this->get_topic_description( $route, $topic_title );
			} else {
				$title = $forum_title;
				if ( '' === $description ) {
					$description = 'Browse topics in ' . $forum_title . '.';
				}
			}
		}

		return [
			'title'       => $title . ' | ' . $site_name,
			'description' => wp_trim_words( $description, 32, '...' ),
			'canonical'   => $canonical,
		];
	}

	/**
	 * Get a short description from a topic body.
	 *
	 * @param array  $route       The route data.
	 * @param string $topic_title The topic title fallback.
	 * @return string
	 */
	protected function get_topic_description( $route, $topic_title ) {
		if ( empty( $route['topic'] ) || ! is_array( $route['topic'] ) ) {
			return $topic_title;
		}

		$addon      = Gravity_Ops_Forum_Addon::get_instance();
		$assignment = $addon->get_assignment_for_entry( $route['topic'], (int) $route['forum']['id'], 'topic' );
		if ( ! $assignment ) {
			$assignment = $addon->get_assigned_form( 'topic', (int) $route['forum']['id'] );
		}

		$content_field = $assignment['meta']['content_field'] ?? 0;
		$content       = $content_field ? (string) ( $route['topic'][ $content_field ] ?? '' ) : '';
		$content       = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $content ) ) ) );

		return '' !== $content ? $content : $topic_title;
	}

	/**
	 * Check whether a forum is publicly visible to anonymous visitors.
	 *
	 * @param array $forum The forum data.
	 * @return bool
	 */
	protected function is_forum_public( $forum ) {
		if ( 'active' !== ( $forum['status'] ?? 'active' ) ) {
			return false;
		}

		return gravityops_forum_can( 'view', (int) $forum['id'], new WP_User( 0 ) );
	}

	/**
	 * Determine whether this route is indexable by search engines.
	 *
	 * @param array $route The route data.
	 * @return bool
	 */
	protected function is_route_indexable( $route ) {
		if ( 'profile' === $route['type'] || is_404() ) {
			return false;
		}

		if ( 'index' === $route['type'] ) {
			return ! empty( $this->get_public_forums() );
		}

		if ( 'user' === $route['type'] ) {
			return $this->has_public_posts( $route['user_id'] );
		}

		if ( empty( $route['forum'] ) || ! $this->is_forum_public( $route['forum'] ) ) {
			return false;
		}

		return 'topic' !== $route['type'] || ! empty( $route['topic'] );
	}

	/**
	 * Whether a member has topics or replies in forums anonymous visitors can view.
	 *
	 * @param int $user_id The user ID.
	 * @return bool
	 */
	protected function has_public_posts( $user_id ) {
		$addon  = Gravity_Ops_Forum_Addon::get_instance();
		$counts = $addon->count_public_profile_posts( $user_id, array_map( 'intval', wp_list_pluck( $this->get_public_forums(), 'id' ) ) );

		return $counts['topics'] + $counts['replies'] > 0;
	}

	/**
	 * Get active forums anonymous visitors can view.
	 *
	 * @return array
	 */
	protected function get_public_forums() {
		$forums = [];
		foreach ( $this->repository->get_forums() as $forum ) {
			if ( $this->is_forum_public( $forum ) ) {
				$forums[] = $forum;
			}
		}

		return $forums;
	}

	/**
	 * Replace the WordPress document title for forum routes.
	 *
	 * @param string $title The document title.
	 * @return string
	 */
	public function filter_document_title( $title ) {
		return $this->filter_title( $title );
	}

	/**
	 * Filter the SEO title.
	 *
	 * @param string $title The current title.
	 * @return string
	 */
	public function filter_title( $title ) {
		$route = $this->get_route_data();
		return $route ? $this->get_seo_data( $route )['title'] : $title;
	}

	/**
	 * Filter the SEO description.
	 *
	 * @param string $description The current description.
	 * @return string
	 */
	public function filter_description( $description ) {
		$route = $this->get_route_data();
		return $route ? $this->get_seo_data( $route )['description'] : $description;
	}

	/**
	 * Filter the canonical URL.
	 *
	 * @param string $canonical The current canonical URL.
	 * @return string
	 */
	public function filter_canonical( $canonical ) {
		$route = $this->get_route_data();
		return $route ? $this->get_seo_data( $route )['canonical'] : $canonical;
	}

	/**
	 * Add noindex to forum routes that are not publicly readable.
	 *
	 * @param array $robots The WordPress robots directives.
	 * @return array
	 */
	public function filter_wp_robots( $robots ) {
		if ( ! is_array( $robots ) ) {
			return $robots;
		}

		$route = $this->get_route_data();
		if ( $route && ! $this->is_route_indexable( $route ) ) {
			$robots['noindex'] = true;
			unset( $robots['index'] );
		}

		return $robots;
	}

	/**
	 * Replace Yoast robots so the blog-home directives do not win.
	 *
	 * @param string|array $robots The Yoast robots directives.
	 * @return string|array
	 */
	public function filter_yoast_robots( $robots ) {
		$route = $this->get_route_data();
		if ( ! $route ) {
			return $robots;
		}

		$indexable = $this->is_route_indexable( $route );
		if ( is_array( $robots ) ) {
			$robots['index']  = $indexable ? 'index' : 'noindex';
			$robots['follow'] = 'follow';
			return $robots;
		}

		return $indexable ? 'index, follow' : 'noindex, follow';
	}

	/**
	 * Replace Rank Math robots so the blog-home directives do not win.
	 *
	 * @param array $robots The Rank Math robots directives.
	 * @return array
	 */
	public function filter_rank_math_robots( $robots ) {
		if ( ! is_array( $robots ) ) {
			return $robots;
		}

		$route = $this->get_route_data();
		if ( $route ) {
			$robots['index']  = $this->is_route_indexable( $route ) ? 'index' : 'noindex';
			$robots['follow'] = 'follow';
		}

		return $robots;
	}

	/**
	 * Suppress the default Yoast schema graph on forum rewrite routes.
	 *
	 * @param bool $enabled Whether Yoast schema output is enabled.
	 * @return bool
	 */
	public function filter_yoast_schema( $enabled ) {
		return $this->get_route_data() ? false : $enabled;
	}

	/**
	 * Suppress the default Rank Math schema graph on forum rewrite routes.
	 *
	 * @param array $data The Rank Math schema data.
	 * @return array
	 */
	public function filter_rank_math_schema( $data ) {
		return $this->get_route_data() ? [] : $data;
	}

	/**
	 * Output a canonical link and description when no SEO plugin is active.
	 */
	public function output_fallback_meta() {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return;
		}

		$route = $this->get_route_data();
		if ( ! $route ) {
			return;
		}

		$seo = $this->get_seo_data( $route );
		echo '<link rel="canonical" href="' . esc_url( $seo['canonical'] ) . '" />' . "\n";
		echo '<meta name="description" content="' . esc_attr( $seo['description'] ) . '" />' . "\n";
	}

	/**
	 * Output DiscussionForumPosting schema on public topic pages.
	 */
	public function output_topic_schema() {
		$route = $this->get_route_data();
		if ( ! $route || 'topic' !== $route['type'] || empty( $route['topic'] ) || ! $this->is_route_indexable( $route ) ) {
			return;
		}

		$addon      = Gravity_Ops_Forum_Addon::get_instance();
		$topic      = $route['topic'];
		$title      = $addon->get_topic_title( $topic );
		$seo        = $this->get_seo_data( $route );
		$author_id  = (int) ( $topic['created_by'] ?? 0 );
		$author_url = $addon->get_public_profile_url( $author_id );
		$schema     = [
			'@context'         => 'https://schema.org',
			'@type'            => 'DiscussionForumPosting',
			'headline'         => $title,
			'articleBody'      => $this->get_topic_description( $route, $title ),
			'url'              => $seo['canonical'],
			'mainEntityOfPage' => [
				'@type' => 'WebPage',
				'@id'   => $seo['canonical'],
			],
			'author'           => [
				'@type' => 'Person',
				'name'  => $addon->get_user_display_name( $author_id ),
			],
		];
		if ( '' !== $author_url ) {
			$schema['author']['url'] = $author_url;
		}

		if ( ! empty( $topic['date_created'] ) ) {
			$schema['datePublished'] = mysql2date( DATE_W3C, $topic['date_created'], false );
		}
		if ( ! empty( $topic['date_updated'] ) ) {
			$schema['dateModified'] = mysql2date( DATE_W3C, $topic['date_updated'], false );
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD is encoded with the hex flags WordPress uses for safe script output.
	}

	/**
	 * Register this provider with Yoast SEO.
	 *
	 * @param array $providers The registered sitemap providers.
	 * @return array
	 */
	public function register_yoast_sitemap_provider( $providers ) {
		if ( ! is_array( $providers ) ) {
			$providers = [];
		}
		$providers[] = Gravity_Ops_Forum_Sitemap_Provider::for_yoast( $this );
		return $providers;
	}

	/**
	 * Register this provider with Rank Math.
	 *
	 * @param array $providers The registered sitemap providers.
	 * @return array
	 */
	public function register_rank_math_sitemap_provider( $providers ) {
		if ( ! is_array( $providers ) ) {
			$providers = [];
		}
		$providers['gofrm'] = Gravity_Ops_Forum_Sitemap_Provider::for_rank_math( $this );
		return $providers;
	}

	/**
	 * Get public forum, topic, and member profile URLs for the sitemap.
	 *
	 * @return array
	 */
	public function get_sitemap_entries() {
		if ( null !== $this->sitemap_entries ) {
			return $this->sitemap_entries;
		}

		$this->sitemap_entries = [];
		$addon                 = Gravity_Ops_Forum_Addon::get_instance();
		$authors               = [];
		foreach ( $this->get_public_forums() as $forum ) {
			$this->sitemap_entries[] = [
				'loc'     => $addon->get_forum_url( 'forum', [ 'forum_slug' => $forum['slug'] ] ),
				'lastmod' => gmdate( DATE_W3C ),
				'mod'     => gmdate( 'Y-m-d' ),
			];

			$topic_count = $this->repository->count_topics( (int) $forum['id'] );
			if ( $topic_count < 1 ) {
				continue;
			}

			$topics = $this->repository->get_topics(
				(int) $forum['id'],
				[
					'per_page' => $topic_count,
					'page'     => 1,
				]
			);
			foreach ( $topics as $topic ) {
				$modified  = $topic['date_updated'] ?? ( $topic['date_created'] ?? '' );
				$author_id = (int) ( $topic['created_by'] ?? 0 );
				if ( $author_id && ( ! isset( $authors[ $author_id ] ) || $modified > $authors[ $author_id ] ) ) {
					$authors[ $author_id ] = $modified;
				}
				$this->sitemap_entries[] = [
					'loc'     => $addon->get_forum_url(
						'topic',
						[
							'forum_slug' => $forum['slug'],
							'topic_id'   => $topic['id'],
						]
					),
					'lastmod' => $modified ? mysql2date( DATE_W3C, $modified, false ) : gmdate( DATE_W3C ),
					'mod'     => $modified ? mysql2date( 'Y-m-d', $modified, false ) : gmdate( 'Y-m-d' ),
				];
			}
		}

		// Profiles of members who started a public topic. Reply-only members are found through author links.
		foreach ( $authors as $author_id => $modified ) {
			$url = $addon->get_public_profile_url( $author_id );
			if ( '' === $url ) {
				continue;
			}

			$this->sitemap_entries[] = [
				'loc'     => $url,
				'lastmod' => $modified ? mysql2date( DATE_W3C, $modified, false ) : gmdate( DATE_W3C ),
				'mod'     => $modified ? mysql2date( 'Y-m-d', $modified, false ) : gmdate( 'Y-m-d' ),
			];
		}

		return $this->sitemap_entries;
	}
}
