<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Shortcodes
 *
 * Handles registration and rendering of forum shortcodes.
 */
class Gravity_Ops_Forum_Shortcodes {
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
        $this->init_shortcodes();
    }

    /**
     * Register shortcodes.
     */
    protected function init_shortcodes() {
        add_shortcode( Gravity_Ops_Forum_Addon::PREFIX . 'index', [$this, 'render_index'] );
        add_shortcode( Gravity_Ops_Forum_Addon::PREFIX . 'forum', [$this, 'render_forum'] );
        add_shortcode( Gravity_Ops_Forum_Addon::PREFIX . 'topic', [$this, 'render_topic'] );
        add_shortcode( Gravity_Ops_Forum_Addon::PREFIX . 'profile', [$this, 'render_profile'] );
    }

    /**
     * [gofrm_index] shortcode callback.
     */
    public function render_index() {
        $view = $this->get_current_view();
        // Fallback handling: If we are not in index view, but this is the only forum shortcode on the page, handle the view.
        if ( 'index' !== $view ) {
            if ( !$this->page_has_shortcode( $view ) ) {
                switch ( $view ) {
                    case 'profile':
                        return $this->render_profile();
                    case 'topic':
                        return $this->render_topic();
                    case 'forum':
                        return $this->render_forum();
                }
            }
            return '';
        }
        $boards = $this->repository->get_forum_tree( 0 );
        // Get all boards. Used in template.
        ob_start();
        $GLOBALS[Gravity_Ops_Forum_Addon::PREFIX . 'is_shortcode'] = true;
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        // Load template
        $template_path = '';
        if ( !$template_path ) {
            $template_path = GRAVITYOPS_FORUM_PATH . 'templates/archive-forum.php';
        }
        if ( file_exists( $template_path ) ) {
            include $template_path;
        }
        unset($GLOBALS[Gravity_Ops_Forum_Addon::PREFIX . 'is_shortcode']);
        return Gravity_Ops_Forum_Visitor_Text::protect_html( (string) ob_get_clean() );
    }

    /**
     * [gofrm_forum] shortcode callback.
     *
     * @param array $atts Shortcode attributes.
     * @return string Rendered forum content or an error message if the forum is not found or cannot be accessed.
     */
    public function render_forum( $atts = [] ) {
        $atts = shortcode_atts( [
            'slug' => '',
            'id'   => '',
        ], $atts );
        // Try to get forum slug from attributes, then from query var, then from URL parameter.
        $forum_slug = $atts['slug'];
        if ( !$forum_slug ) {
            $forum_slug = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        }
        if ( !$forum_slug && isset( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'forum'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $forum_slug = sanitize_text_field( wp_unslash( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'forum'] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        $view = $this->get_current_view();
        // Fallback handling: If we are in topic view, but no [gofrm_topic] shortcode exists on this page, render the topic.
        if ( 'topic' === $view && !$this->page_has_shortcode( 'topic' ) ) {
            return $this->render_topic();
        }
        // Only render if forum param/attribute is present.
        if ( !$forum_slug && !$atts['id'] || 'forum' !== $view && empty( $atts['slug'] ) && empty( $atts['id'] ) ) {
            if ( $this->is_on_dedicated_page( 'forum' ) ) {
                return $this->render_no_selection_message( 'forum' );
            }
            return '';
        }
        // Set the query var so templates can use it.
        if ( $forum_slug ) {
            set_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum', $forum_slug );
        }
        $forum_id = (int) $atts['id'];
        if ( !$forum_id && $forum_slug ) {
            $forum = $this->repository->get_forum_by_slug( $forum_slug );
            if ( $forum ) {
                $forum_id = $forum['id'];
            }
        } elseif ( $forum_id && !$forum_slug ) {
            $forum = $this->repository->get_forum_by_id( $forum_id );
            if ( $forum ) {
                $forum_slug = $forum['slug'];
                set_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum', $forum_slug );
            }
        }
        if ( !$forum_id ) {
            return 'Forum not found.';
        }
        // Check permissions.
        if ( function_exists( 'gravityops_forum_can' ) && !gravityops_forum_can( 'view', $forum_id ) ) {
            if ( is_user_logged_in() ) {
                return 'You do not have permission to view this forum.';
            }
        }
        // Handle tag parameter from URL.
        $tag = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'tag' );
        if ( !$tag && isset( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'tag'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $tag = sanitize_text_field( wp_unslash( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'tag'] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            set_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'tag', $tag );
        }
        $current_page = max( 1, absint( get_query_var( 'paged' ) ), absint( rgget( 'paged' ) ) );
        $topics_per_page = (int) ($forum['topics_per_page'] ?? 20);
        $topics = $this->repository->get_topics( $forum_id, [
            'tag'      => $tag,
            'page'     => $current_page,
            'per_page' => $topics_per_page,
        ] );
        // Used in template.
        $total_topics = $this->repository->count_topics( $forum_id, [
            'tag' => $tag,
        ] );
        ob_start();
        $GLOBALS[Gravity_Ops_Forum_Addon::PREFIX . 'is_shortcode'] = true;
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $template_path = '';
        if ( !$template_path ) {
            $template_path = GRAVITYOPS_FORUM_PATH . 'templates/single-forum.php';
        }
        if ( file_exists( $template_path ) ) {
            include $template_path;
        }
        unset($GLOBALS[Gravity_Ops_Forum_Addon::PREFIX . 'is_shortcode']);
        return Gravity_Ops_Forum_Visitor_Text::protect_html( (string) ob_get_clean() );
    }

    /**
     * Renders a single topic view based on the provided attributes.
     *
     * @param array $atts Shortcode attributes.
     * @return string Returns the rendered HTML for the topic, or an appropriate error message if the topic cannot be loaded.
     */
    public function render_topic( $atts = [] ) {
        $atts = shortcode_atts( [
            'id' => '',
        ], $atts );
        // Try to get topic ID from attributes, then from query var, then from URL parameter.
        $topic_id = (int) $atts['id'];
        if ( !$topic_id ) {
            $topic_id = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' );
        }
        if ( !$topic_id && isset( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'topic'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $topic_id = absint( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'topic'] );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        $view = $this->get_current_view();
        // Only render if topic param/attribute is present.
        if ( !$topic_id || 'topic' !== $view && empty( $atts['id'] ) ) {
            if ( $this->is_on_dedicated_page( 'topic' ) ) {
                return $this->render_no_selection_message( 'topic' );
            }
            return '';
        }
        // Set the query var so templates can use it.
        set_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic', $topic_id );
        // Also handle forum slug from URL parameter if not present.
        $forum_slug = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
        if ( !$forum_slug && isset( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'forum'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $forum_slug = sanitize_text_field( wp_unslash( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'forum'] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            set_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum', $forum_slug );
        }
        $topic = $this->repository->get_topic( $topic_id );
        if ( !$topic ) {
            return 'Topic not found.';
        }
        $forum_id = gform_get_meta( $topic['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
        // If forum slug is missing from URL, get it from the topic's forum.
        if ( !$forum_slug && $forum_id ) {
            $forum = $this->repository->get_forum_by_id( $forum_id );
            if ( $forum ) {
                $forum_slug = $forum['slug'];
                set_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum', $forum_slug );
            }
        }
        if ( function_exists( 'gravityops_forum_can' ) && !gravityops_forum_can( 'view', $forum_id ) ) {
            if ( is_user_logged_in() ) {
                return 'You do not have permission to view this topic.';
            }
        }
        $forum_posts = $this->repository->get_posts( $topic_id );
        // used in template.
        ob_start();
        $GLOBALS[Gravity_Ops_Forum_Addon::PREFIX . 'is_shortcode'] = true;
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
        $template_path = '';
        if ( !$template_path ) {
            $template_path = GRAVITYOPS_FORUM_PATH . 'templates/single-topic.php';
        }
        if ( file_exists( $template_path ) ) {
            include $template_path;
        }
        unset($GLOBALS[Gravity_Ops_Forum_Addon::PREFIX . 'is_shortcode']);
        return Gravity_Ops_Forum_Visitor_Text::protect_html( (string) ob_get_clean() );
    }

    /**
     * [gofrm_profile] shortcode callback.
     *
     * @return string
     */
    public function render_profile() {
        // Only render if profile param is present OR we are on the dedicated profile page.
        if ( !$this->has_profile_param() && !$this->is_on_dedicated_page( 'profile' ) ) {
            return '';
        }
        $user_id = get_current_user_id();
        $topics = [];
        $forum_posts = [];
        $topic_count = 0;
        $reply_count = 0;
        if ( $user_id ) {
            $topics = $this->repository->get_user_topics( $user_id, [
                'per_page' => 5,
            ] );
            // Used in template.
            $forum_posts = $this->repository->get_user_posts( $user_id, [
                'per_page' => 5,
            ] );
            // Used in template.
            $topic_count = $this->repository->count_user_topics( $user_id );
            // Used in template.
            $reply_count = $this->repository->count_user_posts( $user_id );
            // Used in template.
        }
        ob_start();
        $template_path = '';
        if ( !$template_path ) {
            $template_path = GRAVITYOPS_FORUM_PATH . 'templates/profile.php';
        }
        if ( file_exists( $template_path ) ) {
            include $template_path;
        }
        return Gravity_Ops_Forum_Visitor_Text::protect_html( (string) ob_get_clean() );
    }

    /**
     * Check if forum parameter is present.
     *
     * @return bool
     */
    protected function has_forum_param() {
        return !empty( get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' ) ) || !empty( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'forum'] );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }

    /**
     * Check if topic parameter is present.
     *
     * @return bool
     */
    protected function has_topic_param() {
        return !empty( get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' ) ) || !empty( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'topic'] );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }

    /**
     * Check if profile parameter is present.
     *
     * @return bool
     */
    protected function has_profile_param() {
        return !empty( get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'profile' ) ) || !empty( $_GET[Gravity_Ops_Forum_Addon::PREFIX . 'profile'] );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }

    /**
     * Get the current forum view type based on parameters.
     *
     * @return string 'profile', 'topic', 'forum', or 'index'.
     */
    protected function get_current_view() {
        if ( $this->has_profile_param() ) {
            return 'profile';
        }
        if ( $this->has_topic_param() ) {
            return 'topic';
        }
        if ( $this->has_forum_param() ) {
            return 'forum';
        }
        return 'index';
    }

    /**
     * Check if the current page has a specific forum shortcode.
     *
     * @param string $type The shortcode type ('index', 'forum', 'topic', 'profile').
     * @return bool
     */
    protected function page_has_shortcode( $type ) {
        $post_id = get_the_ID();
        if ( !$post_id ) {
            return false;
        }
        $content = get_post_field( 'post_content', $post_id );
        return has_shortcode( $content, Gravity_Ops_Forum_Addon::PREFIX . $type );
    }

    /**
     * Check if the current page is the dedicated page for a specific forum view.
     *
     * @param string $type The view type ('index', 'forum', 'topic', 'profile').
     * @return bool
     */
    protected function is_on_dedicated_page( $type ) {
        $post_id = get_the_ID();
        if ( !$post_id ) {
            return false;
        }
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $target_page_id = (int) $addon->get_plugin_setting( "forum_{$type}_page_id" );
        if ( !$target_page_id ) {
            $target_page_id = $addon->get_discovered_page_id( $type );
        }
        return $post_id === $target_page_id;
    }

    /**
     * Render a message when a shortcode is accessed without required parameters on its dedicated page.
     *
     * @param string $type The shortcode type ('forum' or 'topic').
     * @return string
     */
    protected function render_no_selection_message( $type ) {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $index_url = $addon->get_forum_url();
        $label = ( 'forum' === $type ? 'forum' : 'topic' );
        ob_start();
        ?>
        <div class="gravityops-forum-no-selection" style="padding: 20px; border: 1px solid #eee; background: #f9f9f9; text-align: center;">
            <p><?php 
        echo esc_html( sprintf( 'No %s selected. Please browse the forum index to find content.', $label ) );
        ?></p>
            <a href="<?php 
        echo esc_url( $index_url );
        ?>" class="button">← Back to Forum Index</a>
        </div>
		<?php 
        return ob_get_clean();
    }

}
