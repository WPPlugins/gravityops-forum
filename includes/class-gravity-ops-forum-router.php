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
        add_action( 'template_redirect', [$this, 'handle_logout'], 5 );
        add_action( 'template_redirect', [$this, 'handle_inherited_access'], 10 );
        add_filter( 'template_include', [$this, 'route_templates'], 99 );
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
        if ( $stored_slug !== $forum_slug || $stored_enabled !== $current_enabled ) {
            update_option( Gravity_Ops_Forum_Addon::PREFIX . 'current_forum_slug', $forum_slug );
            update_option( Gravity_Ops_Forum_Addon::PREFIX . 'rewrites_enabled', $current_enabled );
            flush_rewrite_rules( false );
        }
        if ( $enable_rewrites ) {
            // Specific patterns should be added first.
            add_rewrite_rule( '^' . $forum_slug . '/profile(?:/(.*))?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'page=profile&' . Gravity_Ops_Forum_Addon::PREFIX . 'profile_path=$matches[1]', 'top' );
            add_rewrite_rule( '^' . $forum_slug . '/logout/?$', 'index.php?' . Gravity_Ops_Forum_Addon::PREFIX . 'logout=1', 'top' );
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
            wp_safe_redirect( $addon->get_forum_url() );
            exit;
        }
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
            $current_url = set_url_scheme( 'http://' . (( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '' )) . $request_uri );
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
