<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Router
 *
 * Handles forum URLs and routing to templates.
 */
class Gravity_Ops_Forum_Router {
    /**
     * The repository instance.
     *
     * @var Gravity_Ops_Forum_Repository
     */
    protected $repository;

    /**
     * Constructor.
     *
     * @param Gravity_Ops_Forum_Repository $repository The repository instance.
     */
    public function __construct( $repository ) {
        $this->repository = $repository;
        // Register query vars as early as possible.
        add_filter( 'query_vars', [$this, 'add_query_vars'] );
        $this->init_hooks();
    }

    /**
     * Register hooks.
     */
    protected function init_hooks() {
        add_action( 'init', [$this, 'register_rewrite_rules'], 20 );
        add_action( 'template_redirect', [$this, 'prepare_route'], 0 );
        add_action( 'template_redirect', [$this, 'canonicalize_query_urls'], 1 );
        add_action( 'template_redirect', [$this, 'handle_logout'], 5 );
        add_action( 'template_redirect', [$this, 'handle_inherited_access'], 10 );
        add_filter( 'template_include', [$this, 'route_templates'], 99 );
        add_filter( 'redirect_canonical', [$this, 'filter_canonical_redirect'] );
    }

    /**
     * Whether this request uses a forum rewrite template.
     *
     * @return bool
     */
    protected function is_forum_route() {
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() ) {
            return false;
        }
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        return $addon->get_plugin_setting( 'enable_rewrites' ) !== '0' && (in_array( get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'page' ), ['index', 'profile', 'user'], true ) || get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' ) || get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' ));
    }

    /**
     * Resolve virtual forum pages and send their status before any theme output.
     */
    public function prepare_route() {
        if ( !$this->is_forum_route() ) {
            return;
        }
        global $wp_query;
        $wp_query->is_home = false;
        $wp_query->is_archive = false;
        $wp_query->is_posts_page = false;
        $wp_query->is_page = false;
        $wp_query->is_singular = false;
        $wp_query->is_404 = false;
        $wp_query->posts = [];
        $wp_query->post_count = 0;
        $wp_query->queried_object = null;
        $wp_query->queried_object_id = 0;
        $forum_slug = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        $topic_id = absint( get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' ) );
        $not_found = false;
        if ( $forum_slug || $topic_id ) {
            // A topic-only URL (?gofrm_topic=) names no forum, so use the topic's own forum, as the topic template does.
            $forum = ( $forum_slug ? $this->repository->get_forum_by_slug( $forum_slug ) : $this->repository->get_forum_by_id( (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' ) ) );
            $not_found = !$forum || !gravityops_forum_can( 'view', (int) $forum['id'] );
            if ( !$not_found && get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' ) ) {
                $topic = $this->repository->get_topic( $topic_id );
                $topic_forum_id = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
                $not_found = !$topic || $topic_forum_id !== (int) $forum['id'];
                // A topic moved to another forum keeps working at its old address.
                if ( $topic && $not_found ) {
                    $this->maybe_redirect_moved_topic( $topic_id, $topic_forum_id );
                }
            }
        } elseif ( 'user' === get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'page' ) ) {
            $not_found = !$this->public_profile_exists( absint( get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'user' ) ) );
        }
        if ( $not_found ) {
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();
        } else {
            status_header( 200 );
            if ( 'profile' === get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'page' ) ) {
                nocache_headers();
            }
        }
    }

    /**
     * Send a link to a topic's old forum to the forum the topic is in now, when the visitor can view it.
     *
     * @param int $topic_id The topic ID.
     * @param int $forum_id The topic's current forum ID.
     * @return void Exits after redirecting.
     */
    private function maybe_redirect_moved_topic( $topic_id, $forum_id ) {
        $forum = ( $forum_id ? $this->repository->get_forum_by_id( $forum_id ) : null );
        if ( !$forum || !gravityops_forum_can( 'view', $forum_id ) ) {
            return;
        }
        $url = Gravity_Ops_Forum_Addon::get_instance()->get_forum_url( 'topic', [
            'forum_slug' => $forum['slug'],
            'topic_id'   => $topic_id,
        ] );
        wp_safe_redirect( $url, 301 );
        exit;
    }

    /**
     * Whether a member's public profile can be shown to the current visitor.
     *
     * Members with no topics or replies the visitor can see get a 404, so the route does not list every account.
     *
     * @param int $user_id The user ID.
     * @return bool
     */
    protected function public_profile_exists( $user_id ) {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        if ( '' === $addon->get_public_profile_url( $user_id ) ) {
            return false;
        }
        $counts = $addon->count_public_profile_posts( $user_id, $addon->get_viewable_forum_ids() );
        return $counts['topics'] + $counts['replies'] > 0;
    }

    /**
     * Keep WordPress from guessing a blog or post URL for a virtual forum page.
     *
     * @param string|false $redirect The proposed canonical redirect.
     * @return string|false
     */
    public function filter_canonical_redirect( $redirect ) {
        return ( $this->is_forum_route() ? false : $redirect );
    }

    /**
     * Add forum query variables to WordPress.
     *
     * @param array $vars The current query variables.
     * @return array
     */
    public function add_query_vars( $vars ) {
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'forum';
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'topic';
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'page';
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'tag';
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'logout';
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'profile_path';
        $vars[] = Gravity_Ops_Forum_Addon::PREFIX . 'user';
        return $vars;
    }

    /**
     * Register custom rewrite rules.
     */
    public function register_rewrite_rules() {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        // Sanitize and normalize the base slug to avoid regex/URL issues.
        $raw_slug = $addon->get_plugin_setting( 'forum_slug' );
        $forum_slug = sanitize_title( ( $raw_slug ?: 'forum' ) );
        $enable_rewrites = $addon->get_plugin_setting( 'enable_rewrites' ) !== '0';
        // If the forum slug or enable setting changed, persist and flush once (soft flush).
        $stored_slug = get_option( Gravity_Ops_Forum_Addon::PREFIX . 'current_forum_slug' );
        $stored_enabled = get_option( Gravity_Ops_Forum_Addon::PREFIX . 'rewrites_enabled' );
        $current_enabled = ( $enable_rewrites ? '1' : '0' );
        // A route added in an update is missing from the stored rules until they are flushed.
        $user_pattern = '^' . $forum_slug . '/user/([0-9]+)/?$';
        $stored_rules = get_option( 'rewrite_rules' );
        $missing_rule = $enable_rewrites && is_array( $stored_rules ) && !isset( $stored_rules[$user_pattern] );
        if ( $stored_slug !== $forum_slug || $stored_enabled !== $current_enabled || $missing_rule ) {
            update_option( Gravity_Ops_Forum_Addon::PREFIX . 'current_forum_slug', $forum_slug );
            update_option( Gravity_Ops_Forum_Addon::PREFIX . 'rewrites_enabled', $current_enabled );
            flush_rewrite_rules( false );
        }
        if ( $enable_rewrites ) {
            // Specific patterns should be added first.
            add_rewrite_rule( '^' . $forum_slug . '/profile(?:/(.*))?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'page=profile&' . Gravity_Ops_Forum_Addon::PREFIX . 'profile_path=$matches[1]', 'top' );
            add_rewrite_rule( '^' . $forum_slug . '/logout/?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'logout=1', 'top' );
            add_rewrite_rule( $user_pattern, 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'page=user&' . Gravity_Ops_Forum_Addon::PREFIX . 'user=$matches[1]', 'top' );
            // Generic patterns should be added last so they are lower priority when using 'top'.
            add_rewrite_rule( '^' . $forum_slug . '/([^/]+)/([^/]+)/?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'forum=$matches[1]&' . Gravity_Ops_Forum_Addon::PREFIX . 'topic=$matches[2]', 'top' );
            add_rewrite_rule( '^' . $forum_slug . '/([^/]+)/?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'forum=$matches[1]', 'top' );
            add_rewrite_rule( '^' . $forum_slug . '/?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'page=index', 'top' );
        }
        // Handle activation-triggered flush.
        if ( get_option( Gravity_Ops_Forum_Addon::PREFIX . 'flush_rewrite' ) ) {
            delete_option( Gravity_Ops_Forum_Addon::PREFIX . 'flush_rewrite' );
            flush_rewrite_rules();
        }
    }

    /**
     * Handle forum logout.
     */
    public function handle_logout() {
        $gofrm_logout = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'logout' );
        $gofrm_forum = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        if ( $gofrm_logout || 'logout' === $gofrm_forum ) {
            $addon = Gravity_Ops_Forum_Addon::get_instance();
            if ( !isset( $_GET['_wpnonce'] ) || !wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'gofrm_logout' ) ) {
                wp_die( 'Security check failed.' );
            }
            wp_logout();
            wp_safe_redirect( add_query_arg( 'gofrm_notice', 'logged_out', $addon->get_forum_url() ) );
            exit;
        }
    }

    /**
     * Redirect legacy query-string forum URLs to their canonical URLs.
     *
     * Pretty routes set rewrite query vars, not $_GET, so they do not redirect to themselves.
     */
    public function canonicalize_query_urls() {
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
            return;
        }
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared as a request method, not stored.
        $request_method = ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '' );
        $forum_key = Gravity_Ops_Forum_Addon::PREFIX . 'forum';
        $profile_key = Gravity_Ops_Forum_Addon::PREFIX . 'profile';
        if ( $addon->get_plugin_setting( 'enable_rewrites' ) === '0' || !in_array( $request_method, ['GET', 'HEAD'], true ) ) {
            return;
        }
        if ( isset( $_GET[$profile_key] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Canonicalizing a navigation URL.
            $url = $addon->get_forum_url( 'profile' );
            $redirect = rgget( 'gofrm_redirect' );
            if ( is_string( $redirect ) && '' !== $redirect ) {
                $url = add_query_arg( 'gofrm_redirect', wp_validate_redirect( wp_unslash( $redirect ), $url ), $url );
            }
            wp_safe_redirect( $url, 301 );
            exit;
        }
        if ( empty( $_GET[$forum_key] ) || !is_string( $_GET[$forum_key] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Canonicalizing a navigation URL.
            return;
        }
        $forum_slug = sanitize_title( wp_unslash( $_GET[$forum_key] ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $forum = $this->repository->get_forum_by_slug( $forum_slug );
        if ( !$forum ) {
            return;
        }
        $topic_key = Gravity_Ops_Forum_Addon::PREFIX . 'topic';
        $topic_id = absint( wp_unslash( $_GET[$topic_key] ?? 0 ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $url = ( $topic_id ? $addon->get_forum_url( 'topic', [
            'forum_slug' => $forum_slug,
            'topic_id'   => $topic_id,
        ] ) : $addon->get_forum_url( 'forum', [
            'forum_slug' => $forum_slug,
        ] ) );
        $kept = [];
        foreach ( ['tag', 'notice', 'paged'] as $suffix ) {
            $key = ( 'paged' === $suffix ? 'paged' : Gravity_Ops_Forum_Addon::PREFIX . $suffix );
            if ( !isset( $_GET[$key] ) || !is_scalar( $_GET[$key] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                continue;
            }
            $kept[$key] = sanitize_text_field( wp_unslash( $_GET[$key] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        }
        if ( !empty( $kept ) ) {
            $url = add_query_arg( $kept, $url );
        }
        if ( $this->urls_match( $this->current_request_url(), $url ) ) {
            return;
        }
        wp_safe_redirect( $url, 301 );
        exit;
    }

    /**
     * Build the current request URL without relying on home_url() path prefixing.
     *
     * @return string
     */
    protected function current_request_url() {
        $request_uri = ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/' );
        $host = ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' );
        if ( '' === $host ) {
            return home_url( $request_uri );
        }
        return set_url_scheme( 'https://' . $host . $request_uri );
    }

    /**
     * Compare two URLs after normalizing trailing slashes and query order.
     *
     * @param string $left  The current URL.
     * @param string $right The target URL.
     * @return bool
     */
    protected function urls_match( $left, $right ) {
        return $this->normalize_url_for_compare( $left ) === $this->normalize_url_for_compare( $right );
    }

    /**
     * Normalize a URL for canonical comparison.
     *
     * @param string $url The URL to normalize.
     * @return string
     */
    protected function normalize_url_for_compare( $url ) {
        $parts = wp_parse_url( (string) $url );
        if ( !is_array( $parts ) ) {
            return '';
        }
        $query = [];
        if ( !empty( $parts['query'] ) ) {
            parse_str( $parts['query'], $query );
        }
        ksort( $query );
        return untrailingslashit( (string) ($parts['path'] ?? '') ) . '?' . http_build_query( $query );
    }

    /**
     * Route to forum templates based on the query.
     *
     * @param string $template The current template path.
     * @return string
     */
    public function route_templates( $template ) {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $enable_rewrites = $addon->get_plugin_setting( 'enable_rewrites' ) !== '0';
        // Only hijack templates if rewrites are on.
        // When rewrites are off, shortcodes handle the rendering within the theme's page template.
        if ( !$enable_rewrites ) {
            return $template;
        }
        $gofrm_page = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'page' );
        $gofrm_forum = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        $gofrm_topic = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' );
        if ( 'profile' === $gofrm_page ) {
            $new_template = '';
            if ( !$new_template ) {
                $new_template = GRAVITYOPS_FORUM_PATH . 'templates/profile.php';
            }
            if ( file_exists( $new_template ) ) {
                return $new_template;
            }
        }
        if ( 'user' === $gofrm_page ) {
            $new_template = '';
            if ( !$new_template ) {
                $new_template = GRAVITYOPS_FORUM_PATH . 'templates/public-profile.php';
            }
            if ( file_exists( $new_template ) ) {
                return $new_template;
            }
        }
        if ( 'index' === $gofrm_page ) {
            $new_template = '';
            if ( !$new_template ) {
                $new_template = GRAVITYOPS_FORUM_PATH . 'templates/archive-forum.php';
            }
            if ( file_exists( $new_template ) ) {
                return $new_template;
            }
        }
        if ( !empty( $gofrm_topic ) ) {
            $new_template = '';
            if ( !$new_template ) {
                $new_template = GRAVITYOPS_FORUM_PATH . 'templates/single-topic.php';
            }
            if ( file_exists( $new_template ) ) {
                return $new_template;
            }
        }
        if ( !empty( $gofrm_forum ) ) {
            $new_template = '';
            if ( !$new_template ) {
                $new_template = GRAVITYOPS_FORUM_PATH . 'templates/single-forum.php';
            }
            if ( file_exists( $new_template ) ) {
                return $new_template;
            }
        }
        return $template;
    }

    /**
     * Handle permission inheritance for child pages of forum-related pages.
     */
    public function handle_inherited_access() {
        if ( is_admin() || !is_singular( 'page' ) || is_feed() || is_preview() ) {
            return;
        }
        $gofrm_page = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'page' );
        $gofrm_forum = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        $gofrm_topic = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' );
        if ( $gofrm_page || $gofrm_forum || $gofrm_topic ) {
            return;
        }
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $bypass_strict = apply_filters( 'gofrm_inherit_access_bypass_strict_mode', true );
        if ( $bypass_strict && $addon->get_plugin_setting( 'enable_rewrites' ) === '1' && $addon->get_plugin_setting( 'strict_pretty_urls' ) === '1' ) {
            return;
        }
        if ( !apply_filters( 'gofrm_inherit_access_enabled', true ) ) {
            return;
        }
        $post = get_queried_object();
        if ( !$post || empty( $post->post_parent ) ) {
            return;
        }
        $ancestors = get_post_ancestors( $post->ID );
        if ( empty( $ancestors ) ) {
            return;
        }
        $forum_pages = $this->get_forum_page_ids();
        /**
         * Filter to manually add forum ancestors.
         *
         * @param bool $is_ancestor Whether the current page is a forum ancestor.
         * @param int  $post_id     The current post ID.
         */
        $forced_ancestor = apply_filters( 'gofrm_inherit_access_is_forum_ancestor', false, $post->ID );
        $matched_ancestors = array_intersect( $ancestors, $forum_pages );
        if ( empty( $matched_ancestors ) && !$forced_ancestor ) {
            return;
        }
        // Sort matched ancestors by depth (closest first).
        $ancestors_by_depth = array_values( array_intersect( $ancestors, $matched_ancestors ) );
        $use_first_match = apply_filters( 'gofrm_inherit_access_use_first_match', false );
        $is_allowed = true;
        // Resolve forum ID if possible from query vars.
        $forum_slug = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        $forum_id = 0;
        if ( $forum_slug ) {
            $forum = $this->repository->get_forum_by_slug( $forum_slug );
            $forum_id = ( $forum ? (int) $forum['id'] : 0 );
        }
        if ( $use_first_match ) {
            $is_allowed = $this->check_page_access( $ancestors_by_depth[0] ?? 0, $forum_id );
        } else {
            // Strongest match (most restrictive).
            // If we have a forced ancestor, check access for it.
            if ( $forced_ancestor && !$this->check_page_access( 0, $forum_id ) ) {
                $is_allowed = false;
            }
            // Then check all real ancestors. Access is denied if any of them fails.
            if ( $is_allowed ) {
                foreach ( $ancestors_by_depth as $ancestor_id ) {
                    if ( !$this->check_page_access( $ancestor_id, $forum_id ) ) {
                        $is_allowed = false;
                        break;
                    }
                }
            }
        }
        if ( !$is_allowed ) {
            $this->handle_access_denied();
        }
    }

    /**
     * Get all IDs of pages mapped to forum shortcodes or settings.
     *
     * @return int[]
     */
    protected function get_forum_page_ids() {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $ids = [];
        $shortcodes = [
            'index',
            'forum',
            'topic',
            'profile'
        ];
        foreach ( $shortcodes as $type ) {
            $ids[] = (int) $addon->get_plugin_setting( "forum_{$type}_page_id" );
            $ids[] = $addon->get_discovered_page_id( $type );
        }
        return array_filter( array_unique( $ids ) );
    }

    /**
     * Check if the current user can access a specific page based on its forum role.
     *
     * @param int $page_id  The page ID.
     * @param int $forum_id Optional. The forum ID.
     * @return bool
     */
    protected function check_page_access( $page_id, $forum_id = 0 ) {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $is_profile = $page_id && ((int) $addon->get_plugin_setting( 'forum_profile_page_id' ) === $page_id || $addon->get_discovered_page_id( 'profile' ) === $page_id);
        if ( $is_profile ) {
            return is_user_logged_in();
        }
        // Fallback to conservative "Requires Login" or capability check.
        return gravityops_forum_can( 'view', $forum_id );
    }

    /**
     * Handle access denied by redirecting to login or index.
     */
    protected function handle_access_denied() {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        if ( !is_user_logged_in() ) {
            $login_url = apply_filters( 'gofrm_inherit_access_login_url', $addon->get_forum_url( 'profile' ) );
            // Safely get the current full URL including query string.
            $request_uri = ( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/' );
            $current_url = set_url_scheme( 'https://' . (( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' )) . $request_uri );
            // Add the current URL as a redirect parameter so users can return here after login.
            $redirect = add_query_arg( 'gofrm_redirect', rawurlencode( $current_url ), $login_url );
            wp_safe_redirect( $redirect );
            exit;
        }
        $denied_url = apply_filters( 'gofrm_inherit_access_denied_url', $addon->get_forum_url() );
        $denied_url = add_query_arg( 'gofrm_notice', 'permission_denied', $denied_url );
        wp_safe_redirect( $denied_url );
        exit;
    }

}
