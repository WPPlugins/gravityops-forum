<?php

use GOFRM\GravityOps\Core\SuiteCore\Abilities\AbilityRegistrar;
use GOFRM\GravityOps\Core\SuiteCore\SuiteCore;
use GOFRM\GravityOps\Core\Traits\SingletonTrait;
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Addon
 *
 * The main Gravity Forms Addon class.
 */
class Gravity_Ops_Forum_Addon extends GFFeedAddOn {
    // phpcs:disable PSR2.Classes.PropertyDeclaration.Underscore
    /**
     * The instance of the repository.
     *
     * @var Gravity_Ops_Forum_Repository
     */
    protected $repository;

    /**
     * The Import tab.
     *
     * @var Gravity_Ops_Forum_Import_Tools|null
     */
    protected $import_tools;

    /**
     * The instance of the permissions class.
     *
     * @var Gravity_Ops_Forum_Permissions
     */
    protected $permissions;

    /**
     * The instance of the subscription manager.
     *
     * @var Gravity_Ops_Forum_Subscriptions
     */
    protected $subscriptions;

    /**
     * The SEO integration.
     *
     * Created before init when a sitemap provider asks for it.
     *
     * @var Gravity_Ops_Forum_SEO
     */
    protected $seo;

    /**
     * The add-on version.
     *
     * @var string
     */
    protected $_version = GRAVITYOPS_FORUM_VERSION;

    /**
     * The minimum Gravity Forms version required for this add-on.
     *
     * @var string
     */
    protected $_min_gravityforms_version = '2.5';

    /**
     * The slug of the add-on.
     *
     * @var string
     */
    protected $_slug = 'gravityops-forum';

    /**
     * The path to the add-on.
     *
     * @var string
     */
    protected $_path = GRAVITYOPS_FORUM_PATH;

    /**
     * The full path to the add-on file.
     *
     * @var string
     */
    protected $_full_path = __FILE__;

    /**
     * The URL of the add-on.
     *
     * @var string
     */
    protected $_url = 'https://brightleafdigital.io/gravityops-forum/';

    /**
     * The title of the add-on.
     *
     * @var string
     */
    protected $_title = 'GravityOps Forum';

    /**
     * The short title of the add-on.
     *
     * @var string
     */
    protected $_short_title = 'GravityOps Forum';

    /**
     * The capabilities required for the add-on.
     *
     * @var array
     */
    protected $_capabilities = ['gravityops_forum_full_access', 'gravityops_forum_moderate'];

    /**
     * Whether this add-on supports multiple feeds per form.
     *
     * @var bool
     */
    protected $_multiple_feeds = true;

    // phpcs:enable PSR2.Classes.PropertyDeclaration.Underscore
    use SingletonTrait;
    /**
     * The prefix used for naming and identifying elements or settings specific to this add-on.
     *
     * @var string
     */
    const PREFIX = GRAVITYOPS_FORUM_PREFIX;

    /**
     * The prefix used for naming and identifying elements or settings specific to this add-on.
     *
     * @var string
     */
    private $prefix = self::PREFIX;

    /**
     * Per-site custom table names, without the blog prefix.
     *
     * @var string[]
     */
    private const SITE_TABLES = [
        'subscription'    => 'gf_forum_subscriptions',
        'board'           => 'gf_forum_board',
        'forum'           => 'gf_forum_forum',
        'access'          => 'gf_forum_access',
        'access_map'      => 'gf_forum_access_map',
        'form_assignment' => 'gf_forum_form_assignment',
    ];

    /**
     * Whether we are currently processing a registration form.
     *
     * @var bool
     */
    public static $is_processing_registration = false;

    /**
     * Used to store processing results from feeds and assignments.
     *
     * @var array
     */
    private $processing_results = [];

    /**
     * The custom-table schema version maybe_upgrade_schema() brings a site up to.
     *
     * 1: access set slug, is_builtin and all_forums, plus the forum topic_access_id column.
     * 2: form assignment feed_id.
     * 3: forum auto_close_days, auto_move_days, auto_move_forum_id and auto_age_from.
     *
     * @var int
     */
    const SCHEMA_VERSION = 3;

    /**
     * The cron hook that closes and moves inactive topics.
     *
     * @var string
     */
    const LIFECYCLE_CRON_HOOK = 'gofrm_topic_lifecycle';

    /**
     * Forum columns that hold a forum's close and move schedule.
     *
     * @var string[]
     */
    const LIFECYCLE_COLUMNS = [
        'auto_close_days',
        'auto_move_days',
        'auto_move_forum_id',
        'auto_age_from'
    ];

    /**
     * The built-in access sets: name, slug and permissions.
     *
     * @var array[]
     */
    const DEFAULT_ACCESS_SETS = [[
        'name' => 'Standard User',
        'slug' => 'standard-user',
        'caps' => [
            'view'     => true,
            'post'     => true,
            'reply'    => true,
            'edit_own' => true,
            'moderate' => false,
        ],
    ], [
        'name' => 'Moderator',
        'slug' => 'moderator',
        'caps' => [
            'view'     => true,
            'post'     => true,
            'reply'    => true,
            'edit_own' => true,
            'moderate' => true,
        ],
    ], [
        'name' => 'Read Only',
        'slug' => 'read-only',
        'caps' => [
            'view'     => true,
            'post'     => false,
            'reply'    => false,
            'edit_own' => false,
            'moderate' => false,
        ],
    ]];

    /**
     * Whether a feed/assignment sync is running, so writes it causes do not start another sync.
     *
     * @var bool
     */
    private $syncing = false;

    /**
     * Icon shown next to the plugin's Gravity Forms settings tab.
     *
     * @return string
     */
    public function get_menu_icon() {
        return ( SuiteCore::instance()->suite_menu()->get_plugin_icon_url( $this->_slug ) ?: parent::get_menu_icon() );
    }

    /**
     * Redirects the Gravity Forms settings tab to this plugin's GravityOps page.
     *
     * Defining this method makes Gravity Forms register the settings tab and its icon
     * ( GFAddOn::has_plugin_settings_page() ); the override forwards the click to the
     * dedicated GravityOps page rather than rendering a settings form here.
     *
     * @return void
     */
    public function plugin_settings_page() {
        wp_safe_redirect( esc_url_raw( admin_url( 'admin.php?page=' . $this->_slug ) ) );
        exit;
    }

    /**
     * Get the instance of the repository.
     *
     * @return Gravity_Ops_Forum_Repository
     */
    public function get_repository() {
        return $this->repository;
    }

    /**
     * Get the Import tab, creating it on first use.
     *
     * @return Gravity_Ops_Forum_Import_Tools
     */
    public function get_import_tools() {
        if ( !$this->import_tools ) {
            $this->import_tools = new Gravity_Ops_Forum_Import_Tools($this->_slug);
        }
        return $this->import_tools;
    }

    /**
     * Get the SEO integration, creating it early enough for sitemap providers.
     *
     * @return Gravity_Ops_Forum_SEO
     */
    public function get_seo() {
        if ( !$this->seo instanceof Gravity_Ops_Forum_SEO ) {
            if ( !$this->repository ) {
                $this->repository = new Gravity_Ops_Forum_Entry_Repository();
            }
            $this->seo = new Gravity_Ops_Forum_SEO($this->repository);
        }
        return $this->seo;
    }

    /**
     * Register the forum sitemap with Yoast.
     *
     * @param array $providers The registered sitemap providers.
     * @return array
     */
    public function register_yoast_sitemap_provider( $providers ) {
        return $this->get_seo()->register_yoast_sitemap_provider( $providers );
    }

    /**
     * Register the forum sitemap with Rank Math.
     *
     * @param array $providers The registered sitemap providers.
     * @return array
     */
    public function register_rank_math_sitemap_provider( $providers ) {
        return $this->get_seo()->register_rank_math_sitemap_provider( $providers );
    }

    /**
     * Get the instance of the permissions class.
     *
     * @return Gravity_Ops_Forum_Permissions
     */
    public function get_permissions() {
        return $this->permissions;
    }

    /**
     * Get the centralized configuration for form types and their mappings.
     *
     * @return array
     */
    public function get_form_config() {
        return [
            'topic'    => [
                'label'          => 'Topic Form',
                'is_global_only' => false,
                'mappings'       => [
                    'title_field'       => [
                        'label'          => 'Title Field',
                        'feed_setting'   => 'topicTitle',
                        'required'       => true,
                        'error_code'     => 'required_title',
                        'preferred_keys' => [],
                    ],
                    'content_field'     => [
                        'label'          => 'Content Field',
                        'feed_setting'   => 'topicContent',
                        'required'       => true,
                        'error_code'     => 'required_content',
                        'preferred_keys' => [],
                    ],
                    'tags_field'        => [
                        'label'          => 'Tags Field',
                        'feed_setting'   => 'topicTags',
                        'required'       => false,
                        'preferred_keys' => [],
                    ],
                    'additional_fields' => [
                        'label'          => 'Additional Fields',
                        'feed_setting'   => 'additional_fields',
                        'required'       => false,
                        'is_multi'       => true,
                        'preferred_keys' => [],
                    ],
                ],
            ],
            'reply'    => [
                'label'          => 'Reply Form',
                'is_global_only' => false,
                'mappings'       => [
                    'content_field'     => [
                        'label'          => 'Content Field',
                        'feed_setting'   => 'replyContent',
                        'required'       => true,
                        'error_code'     => 'required_content',
                        'preferred_keys' => [],
                    ],
                    'additional_fields' => [
                        'label'          => 'Additional Fields',
                        'feed_setting'   => 'additional_fields',
                        'required'       => false,
                        'is_multi'       => true,
                        'preferred_keys' => [],
                    ],
                ],
            ],
            'login'    => [
                'label'          => 'Login Form',
                'is_global_only' => true,
                'mappings'       => [
                    'login_username_field' => [
                        'label'          => 'Username/Email Field',
                        'feed_setting'   => 'loginUsername',
                        'required'       => true,
                        'error_code'     => 'required_username',
                        'preferred_keys' => ['username', 'email'],
                    ],
                    'password_field'       => [
                        'label'          => 'Password Field',
                        'feed_setting'   => 'loginPassword',
                        'required'       => true,
                        'error_code'     => 'required_password',
                        'preferred_keys' => ['password'],
                    ],
                ],
            ],
            'register' => [
                'label'          => 'Registration Form',
                'is_global_only' => true,
                'mappings'       => [
                    'reg_username_field'     => [
                        'label'          => 'Username Field',
                        'feed_setting'   => 'regUsername',
                        'required'       => true,
                        'error_code'     => 'required_username',
                        'preferred_keys' => ['username'],
                    ],
                    'reg_email_field'        => [
                        'label'          => 'Email Field',
                        'feed_setting'   => 'regEmail',
                        'required'       => true,
                        'error_code'     => 'required_email',
                        'preferred_keys' => ['email'],
                    ],
                    'password_field'         => [
                        'label'          => 'Password Field',
                        'feed_setting'   => 'regPassword',
                        'required'       => true,
                        'error_code'     => 'required_password',
                        'preferred_keys' => ['password'],
                    ],
                    'reg_nickname_field'     => [
                        'label'          => 'Nickname Field',
                        'feed_setting'   => 'regNickname',
                        'required'       => false,
                        'preferred_keys' => ['nickname'],
                    ],
                    'reg_display_name_field' => [
                        'label'          => 'Display Name Field',
                        'feed_setting'   => 'regDisplayName',
                        'required'       => false,
                        'preferred_keys' => ['display_name'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Render an admin view from the templates/admin directory.
     *
     * @param string $template_name Template name without .php extension.
     * @param array  $data          Associative array of data to extract for the template.
     */
    public function render_admin_view( $template_name, $data = [] ) {
        $template_path = GRAVITYOPS_FORUM_PATH . 'templates/admin/' . $template_name . '.php';
        if ( !file_exists( $template_path ) ) {
            return;
        }
        extract( $data );
        // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
        include $template_path;
    }

    /**
     * Get the title of a topic based on form settings.
     *
     * @param array $topic The topic entry.
     * @return string
     */
    public function get_topic_title( $topic ) {
        if ( !$topic || !isset( $topic['id'] ) ) {
            return 'Untitled';
        }
        $forum_id = (int) gform_get_meta( $topic['id'], self::PREFIX . 'forum_id' );
        $assignment = $this->get_assignment_for_entry( $topic, $forum_id, 'topic' );
        if ( !$assignment ) {
            $assignment = $this->get_assigned_form( 'topic', $forum_id );
        }
        $field_id = (int) ($assignment['meta']['title_field'] ?? 0);
        if ( $field_id && isset( $topic[$field_id] ) && '' !== $topic[$field_id] ) {
            return $topic[$field_id];
        }
        return 'Untitled';
    }

    /**
     * Get the display name of a user by their ID.
     *
     * @param int $user_id The user ID.
     * @return string
     */
    public function get_user_display_name( $user_id ) {
        if ( !$user_id ) {
            return 'Guest';
        }
        $user = get_userdata( $user_id );
        return ( $user ? $user->display_name : 'Guest' );
    }

    /**
     * Get the URL of a member's public forum profile.
     *
     * Public profiles need custom rewrite rules. The URL is empty when they are off, when
     * the Public Profiles setting is disabled, or when the user does not exist.
     *
     * @param int $user_id The user ID.
     * @return string
     */
    public function get_public_profile_url( $user_id ) {
        $user_id = absint( $user_id );
        $url = '';
        if ( $user_id && $this->get_plugin_setting( 'enable_rewrites' ) !== '0' && $this->get_plugin_setting( 'public_profiles' ) !== '0' && get_userdata( $user_id ) ) {
            $base_slug = ( $this->get_plugin_setting( 'forum_slug' ) ?: 'forum' );
            $url = home_url( '/' . $base_slug . '/user/' . $user_id );
        }
        /**
         * Filter the URL of a member's public forum profile.
         *
         * Return an empty string to leave a member without a linked profile.
         *
         * @param string $url     The profile URL, or an empty string.
         * @param int    $user_id The user ID.
         */
        $url = apply_filters( 'gofrm_public_profile_url', $url, $user_id );
        return ( is_string( $url ) ? $url : '' );
    }

    /**
     * Get a member's escaped display name, linked to their public profile when they have one.
     *
     * @param int $user_id The user ID.
     * @return string
     */
    public function get_user_profile_link_markup( $user_id ) {
        $name = esc_html( $this->get_user_display_name( $user_id ) );
        $url = $this->get_public_profile_url( $user_id );
        return ( '' === $url ? $name : '<a href="' . esc_url( $url ) . '" class="gofrm-author-link">' . $name . '</a>' );
    }

    /**
     * Get the IDs of the forums a viewer can read.
     *
     * A public profile lists only activity in these forums.
     *
     * @param WP_User|null $viewer Optional. The viewer. Defaults to the current user.
     * @return int[]
     */
    public function get_viewable_forum_ids( $viewer = null ) {
        $forum_ids = [];
        foreach ( gravityops_forum()->get_repository()->get_forums() as $forum ) {
            if ( gravityops_forum_can( 'view', (int) $forum['id'], $viewer ) ) {
                $forum_ids[] = (int) $forum['id'];
            }
        }
        return $forum_ids;
    }

    /**
     * Count a member's topics and replies in the given forums.
     *
     * @param int   $user_id   The user ID.
     * @param int[] $forum_ids The forums to count in.
     * @return array {
     *     @type int $topics  Topics started.
     *     @type int $replies Replies posted.
     * }
     */
    public function count_public_profile_posts( $user_id, $forum_ids ) {
        $counts = [
            'topics'  => 0,
            'replies' => 0,
        ];
        if ( !$user_id || empty( $forum_ids ) ) {
            return $counts;
        }
        $repository = gravityops_forum()->get_repository();
        $counts['topics'] = $repository->count_user_topics( $user_id, [
            'forum_id' => $forum_ids,
        ] );
        $counts['replies'] = $repository->count_user_posts( $user_id, [
            'forum_id' => $forum_ids,
        ] );
        return $counts;
    }

    /**
     * Format forum post content while preserving rich-text block markup.
     *
     * The gofrm_format_post_body filter can replace the formatted HTML. Its
     * return value is passed through wp_kses_post() before it is printed.
     *
     * @param string $content The post content.
     * @return string
     */
    public function format_post_body( $content ) {
        $content = wp_kses_post( (string) $content );
        $formatted = ( preg_match( '/<(address|article|aside|blockquote|div|dl|fieldset|figure|footer|form|h[1-6]|header|hr|main|nav|ol|p|pre|section|table|ul)\\b/i', $content ) ? $content : wpautop( $content ) );
        $formatted = apply_filters( 'gofrm_format_post_body', $formatted, $content );
        return ( is_string( $formatted ) ? wp_kses_post( $formatted ) : $content );
    }

    /**
     * Get the forum URL based on routing configuration.
     *
     * @param string $type The URL type: 'index', 'forum', 'topic', or 'profile'.
     * @param array  $args Optional. Arguments for building the URL.
     * @return string The generated URL.
     */
    public function get_forum_url( $type = 'index', $args = [] ) {
        $enable_rewrites = $this->get_plugin_setting( 'enable_rewrites' ) !== '0';
        $strict_pretty_urls = $this->get_plugin_setting( 'strict_pretty_urls' ) === '1';
        $base_slug = ( $this->get_plugin_setting( 'forum_slug' ) ?: 'forum' );
        // Check hierarchy: 1. Manual Override, 2. Discovered Page.
        $target_page_id = 0;
        // If strict pretty URLs are enabled, we usually virtualize the URLs, but if rewrites are disabled,
        // we must fall back to the physical page IDs to avoid broken links.
        if ( !$strict_pretty_urls || !$enable_rewrites ) {
            $target_page_id = (int) $this->get_plugin_setting( "forum_{$type}_page_id" );
            if ( !$target_page_id ) {
                $target_page_id = $this->get_discovered_page_id( $type );
            }
        }
        // Fallback to Index Page if not found.
        if ( !$target_page_id && 'index' !== $type ) {
            $target_page_id = (int) $this->get_plugin_setting( 'forum_index_page_id' );
            if ( !$target_page_id ) {
                $target_page_id = $this->get_discovered_page_id( 'index' );
            }
        }
        $index_page_id = (int) $this->get_plugin_setting( 'forum_index_page_id' );
        if ( !$index_page_id ) {
            $index_page_id = $this->get_discovered_page_id( 'index' );
        }
        $is_index_page = $target_page_id && $target_page_id === $index_page_id;
        if ( $enable_rewrites && 'index' !== $type && ($is_index_page || !$target_page_id) ) {
            // Pretty URLs when rewrites are on and this view has no separate canonical page.
            switch ( $type ) {
                case 'forum':
                    $forum_slug = $args['forum_slug'] ?? '';
                    return home_url( '/' . $base_slug . '/' . $forum_slug );
                case 'topic':
                    $forum_slug = $args['forum_slug'] ?? '';
                    $topic_id = $args['topic_id'] ?? 0;
                    return home_url( '/' . $base_slug . '/' . $forum_slug . '/' . $topic_id );
                case 'profile':
                    return home_url( '/' . $base_slug . '/profile' );
                case 'logout':
                    $url = home_url( '/' . $base_slug . '/logout' );
                    return wp_nonce_url( $url, 'gofrm_logout' );
            }
        }
        // Use query parameters on the target page.
        $base_url = ( $target_page_id ? get_permalink( $target_page_id ) : home_url() );
        switch ( $type ) {
            case 'forum':
                $forum_slug = $args['forum_slug'] ?? '';
                return add_query_arg( self::PREFIX . 'forum', $forum_slug, $base_url );
            case 'topic':
                $forum_slug = $args['forum_slug'] ?? '';
                $topic_id = $args['topic_id'] ?? 0;
                return add_query_arg( [
                    self::PREFIX . 'forum' => $forum_slug,
                    self::PREFIX . 'topic' => $topic_id,
                ], $base_url );
            case 'profile':
                return add_query_arg( self::PREFIX . 'profile', '1', $base_url );
            case 'logout':
                $url = add_query_arg( self::PREFIX . 'logout', '1', $base_url );
                return wp_nonce_url( $url, 'gofrm_logout' );
            case 'index':
            default:
                if ( $enable_rewrites && ($is_index_page || !$target_page_id) ) {
                    return home_url( '/' . $base_slug );
                }
                return $base_url;
        }
    }

    /**
     * Register sitemap providers before Yoast collects them.
     *
     * Yoast runs that collection on after_setup_theme. This add-on's init() is later.
     */
    public function pre_init() {
        parent::pre_init();
        add_filter( 'wpseo_sitemaps_providers', [$this, 'register_yoast_sitemap_provider'] );
        add_filter( 'rank_math/sitemap/providers', [$this, 'register_rank_math_sitemap_provider'] );
    }

    /**
     * Initialize the addon.
     */
    public function init() {
        parent::init();
        // Grant caps to admins.
        add_filter(
            'user_has_cap',
            [$this, 'grant_forum_caps'],
            10,
            3
        );
        // Drop this add-on's tables along with a deleted multisite site.
        add_filter(
            'wpmu_drop_tables',
            [$this, 'add_site_tables_to_drop'],
            10,
            2
        );
        // Initialize the repository. Starting with Entry-based repository for Phase 1.
        if ( !$this->repository ) {
            $this->repository = new Gravity_Ops_Forum_Entry_Repository();
        }
        // Initialize sub-components.
        new Gravity_Ops_Forum_Router($this->repository);
        new Gravity_Ops_Forum_Shortcodes($this->repository);
        $this->get_seo();
        new Gravity_Ops_Forum_Nav_Menu();
        $this->permissions = new Gravity_Ops_Forum_Permissions();
        // Bring existing tables up to date. This runs here, not on a later init hook: init() itself
        // runs on init, and WordPress never runs a lower priority of the hook that is running.
        $this->maybe_upgrade_schema();
        $this->init_hooks();
        add_filter( 'gform_validation', [$this, 'validate_login_registration'] );
        add_filter( 'wp_new_user_notification_email', [$this, 'suppress_new_user_notification_email'] );
        add_filter( 'wp_send_new_user_notification_to_user', [$this, 'suppress_new_user_notification_boolean'] );
        add_action( 'wp_enqueue_scripts', [$this, 'enqueue_assets'] );
        // Import and access abilities, for the REST API and assistants. Loaded only when abilities are requested.
        if ( class_exists( AbilityRegistrar::class ) ) {
            AbilityRegistrar::register( 'gofrm', static function () {
                require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-import-abilities.php';
                require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-access-abilities.php';
                return [new Gravity_Ops_Forum_Import_Abilities(), new Gravity_Ops_Forum_Access_Abilities()];
            } );
        }
    }

    /**
     * Initialize AJAX handlers. Gravity Forms routes admin-ajax.php requests here, not to init_admin().
     */
    public function init_ajax() {
        parent::init_ajax();
        $this->get_import_tools()->register_ajax();
    }

    /**
     * Premium creates Forum feeds from the form's Feeds screen and keeps them in sync with Form
     * Assignments. Free has no feed settings, so it only opens an existing feed.
     *
     * @return bool
     */
    public function can_create_feed() {
        $can_create = (bool) rgget( 'fid' );
        return $can_create;
    }

    /**
     * Show the normal feed list on premium; explain on free that topics come from Form Assignments.
     *
     * @return string|false
     */
    public function feed_list_message() {
        /* @noinspection HtmlUnknownTarget */
        $message = sprintf( 'Feeds are a Premium feature. Topics and replies are created from <a href="%s" target="_blank" rel="noopener noreferrer">Form Assignments</a>.', esc_url( admin_url( 'admin.php?page=' . $this->_slug . '&tab=forms' ) ) );
        return $message;
    }

    /**
     * Feed list row actions. On premium, the delete confirmation says the Form Assignment goes too.
     *
     * @return array
     */
    public function get_action_links() {
        $links = parent::get_action_links();
        return $links;
    }

    /**
     * Reconcile this form's feeds and assignments before the feed list renders.
     *
     * @param array|null $form The form.
     * @return void
     */
    public function feed_list_page( $form = null ) {
        parent::feed_list_page( $form );
    }

    /**
     * Reconcile this form's feeds and assignments before a feed's settings render.
     *
     * @param array $form    The form.
     * @param int   $feed_id The feed ID.
     * @return void
     */
    public function feed_edit_page( $form, $feed_id ) {
        parent::feed_edit_page( $form, $feed_id );
    }

    /**
     * Configures the fields shown on the feed settings page.
     *
     * @return array[]
     */
    public function feed_settings_fields() {
        return [];
    }

    /**
     * Configures the columns to be displayed in the feed list table.
     *
     * @return array
     */
    public function feed_list_columns() {
        return [];
    }

    /**
     * Configures the value to be displayed in the feed list table.
     *
     * @param array  $item The feed object.
     * @param string $column The column key.
     *
     * @return string
     */
    public function get_column_value( $item, $column ) {
        return '';
    }

    /**
     * Saves the feed settings.
     *
     * @param int   $feed_id The unique identifier of the feed.
     * @param int   $form_id The unique identifier of the form.
     * @param array $settings The settings to be saved for the feed.
     *
     * @return int The saved feed ID.
     */
    public function save_feed_settings( $feed_id, $form_id, $settings ) {
        $feed_id = parent::save_feed_settings( $feed_id, $form_id, $settings );
        return $feed_id;
    }

    /**
     * Whether the form type always uses the global assignment context.
     *
     * @param string $form_type The form type.
     * @return bool
     */
    public function is_global_only_form_type( $form_type ) {
        $config = $this->get_form_config();
        return $config[$form_type]['is_global_only'] ?? false;
    }

    /**
     * Normalize entity context for a form type.
     *
     * @param string     $form_type   The form type.
     * @param string     $entity_type The entity type.
     * @param int|string $entity_id   The entity ID.
     * @return array{entity_type:string,entity_id:int}
     */
    private function get_normalized_context_for_form_type( $form_type, $entity_type = '', $entity_id = 0 ) {
        if ( $this->is_global_only_form_type( $form_type ) ) {
            return [
                'entity_type' => 'global',
                'entity_id'   => 0,
            ];
        }
        return [
            'entity_type' => (string) $entity_type,
            'entity_id'   => (int) $entity_id,
        ];
    }

    /**
     * Get the effective feed context for a form type.
     *
     * @param string $form_type The form type.
     * @param array  $feed_meta The feed metadata.
     * @return array{entity_type:string,entity_id:int}
     */
    private function get_expected_feed_context( $form_type, $feed_meta ) {
        return $this->get_normalized_context_for_form_type( $form_type, $feed_meta['entity_type'] ?? '', $feed_meta['entity_id'] ?? 0 );
    }

    /**
     * Normalize a mapping value from assignment or feed settings.
     *
     * @param mixed $value The raw value.
     * @param array $preferred_keys Preferred array keys.
     * @return string
     */
    private function normalize_mapping_value( $value, $preferred_keys = [] ) {
        if ( is_array( $value ) ) {
            foreach ( $preferred_keys as $key ) {
                if ( isset( $value[$key] ) && '' !== (string) $value[$key] ) {
                    return (string) $value[$key];
                }
            }
            foreach ( $value as $item ) {
                if ( is_scalar( $item ) && '' !== trim( (string) $item ) ) {
                    return trim( (string) $item );
                }
            }
            return '';
        }
        return ( is_scalar( $value ) ? trim( (string) $value ) : '' );
    }

    /**
     * Normalize assignment/feed meta so only relevant mappings persist for the form type.
     *
     * @param string $form_type The form type.
     * @param array  $meta      The raw meta.
     * @return array
     */
    private function normalize_assignment_meta_for_form_type( $form_type, $meta ) {
        $config = $this->get_form_config();
        $type_config = $config[$form_type] ?? null;
        $normalized = [];
        foreach ( $config as $c ) {
            foreach ( $c['mappings'] as $key => $m ) {
                if ( !isset( $normalized[$key] ) ) {
                    $normalized[$key] = ( $m['is_multi'] ?? false ? [] : $m['default_value'] ?? '' );
                }
            }
        }
        if ( !$type_config ) {
            return $normalized;
        }
        foreach ( $type_config['mappings'] as $key => $m ) {
            if ( $m['is_multi'] ?? false ) {
                $normalized[$key] = array_values( array_filter( array_map( 'absint', (array) ($meta[$key] ?? []) ) ) );
            } else {
                $normalized[$key] = $this->normalize_mapping_value( $meta[$key] ?? '', $m['preferred_keys'] ?? [] );
                if ( $m['is_setting'] ?? false ) {
                    $normalized[$key] = ( $normalized[$key] ?: $m['default_value'] ?? '' );
                }
            }
        }
        return $normalized;
    }

    /**
     * Get assignments for a form that match the current forum/board/global context.
     *
     * @param int $form_id  The form ID.
     * @param int $forum_id The current forum ID.
     * @return array
     */
    private function get_contextual_assignments_for_form( $form_id, $forum_id ) {
        $assignments = $this->get_form_assignments_by_id( $form_id );
        if ( empty( $assignments ) ) {
            return [];
        }
        $forum = ( $forum_id ? $this->repository->get_forum_by_id( $forum_id ) : null );
        $board_id = ( $forum ? (int) ($forum['board_id'] ?? 0) : 0 );
        $matches = [];
        foreach ( $assignments as $assignment ) {
            if ( 'forum' === ($assignment['entity_type'] ?? '') && (int) ($assignment['entity_id'] ?? 0) === (int) $forum_id ) {
                $matches[] = $assignment;
            }
        }
        if ( $board_id ) {
            foreach ( $assignments as $assignment ) {
                if ( 'board' === ($assignment['entity_type'] ?? '') && (int) ($assignment['entity_id'] ?? 0) === $board_id ) {
                    $matches[] = $assignment;
                }
            }
        }
        foreach ( $assignments as $assignment ) {
            if ( 'global' === ($assignment['entity_type'] ?? '') ) {
                $matches[] = $assignment;
            }
        }
        return $matches;
    }

    /**
     * Get the mapped field IDs for an assignment.
     *
     * @param array $assignment The assignment record.
     * @return int[]
     */
    private function get_assignment_mapped_field_ids( $assignment ) {
        $meta = $assignment['meta'] ?? [];
        $form_type = $assignment['form_type'] ?? '';
        $config = $this->get_form_config();
        $mappings = $config[$form_type]['mappings'] ?? [];
        $ids = [];
        foreach ( $mappings as $key => $m ) {
            if ( !($m['is_setting'] ?? false) && !($m['is_multi'] ?? false) ) {
                $ids[] = (int) ($meta[$key] ?? 0);
            }
        }
        if ( !empty( $meta['additional_fields'] ) ) {
            $ids = array_merge( $ids, array_map( 'absint', (array) $meta['additional_fields'] ) );
        }
        return array_values( array_filter( array_unique( $ids ) ) );
    }

    /**
     * Get a settings field object by its field name.
     *
     * @param string $field_name The legacy field name.
     * @return \Gravity_Forms\Gravity_Forms\Settings\Fields\Base|null
     */
    private function get_settings_field_object_by_name( $field_name ) {
        $renderer = $this->get_settings_renderer();
        if ( !$renderer ) {
            return null;
        }
        foreach ( $renderer->get_fields() as $group ) {
            $nested_key = GFCommon::get_nested_key( $group );
            foreach ( rgar( $group, $nested_key, [] ) as $field_obj ) {
                if ( $field_obj->name === $field_name ) {
                    return $field_obj;
                }
            }
        }
        return null;
    }

    /**
     * Get the feed settings field name map for a form type.
     *
     * @param string $form_type The form type.
     * @return array<string,string>
     */
    private function get_feed_settings_field_name_map( $form_type ) {
        $config = $this->get_form_config();
        $mappings = $config[$form_type]['mappings'] ?? [];
        $map = [];
        foreach ( $mappings as $key => $m ) {
            if ( !($m['is_setting'] ?? false) && !($m['is_multi'] ?? false) ) {
                $map[$key] = $m['feed_setting'];
            }
        }
        return $map;
    }

    /**
     * Get the feed settings field names whose mapped values are duplicated.
     *
     * @param string $form_type The form type.
     * @param array  $meta      The normalized mapping meta.
     * @return string[]
     */
    private function get_duplicate_feed_settings_field_names( $form_type, $meta ) {
        $field_map = $this->get_feed_settings_field_name_map( $form_type );
        $value_to_fields = [];
        foreach ( $field_map as $meta_key => $setting_name ) {
            $value = (string) ($meta[$meta_key] ?? '');
            if ( '' === $value ) {
                continue;
            }
            if ( !isset( $value_to_fields[$value] ) ) {
                $value_to_fields[$value] = [];
            }
            $value_to_fields[$value][] = $setting_name;
        }
        $duplicates = [];
        foreach ( $value_to_fields as $field_names ) {
            if ( count( $field_names ) < 2 ) {
                continue;
            }
            $duplicates = array_merge( $duplicates, $field_names );
        }
        return array_values( array_unique( $duplicates ) );
    }

    /**
     * Get the feed settings fields that should receive a validation error.
     *
     * @param string $validation_result The validation error code.
     * @param string $form_type         The form type.
     * @param array  $meta              The normalized mapping meta.
     * @return string[]
     */
    private function get_feed_settings_error_field_names( $validation_result, $form_type, $meta ) {
        $config = $this->get_form_config();
        $mappings = $config[$form_type]['mappings'] ?? [];
        foreach ( $mappings as $m ) {
            if ( ($m['error_code'] ?? '') === $validation_result ) {
                return [$m['feed_setting']];
            }
        }
        return match ($validation_result) {
            'field_duplicate' => $this->get_duplicate_feed_settings_field_names( $form_type, $meta ),
            'field_additional_overlap' => ['additional_fields'],
            'mapping_inconsistent' => array_values( array_slice( $this->get_feed_settings_field_name_map( $form_type ), 0, 1 ) ),
            default => [],
        };
    }

    /**
     * Validate feed settings during the renderer-based settings postback flow.
     *
     * @param \Gravity_Forms\Gravity_Forms\Settings\Fields\Base $field    The current field object.
     * @param array                                             $settings The posted settings.
     * @return void
     */
    public function validate_feed_settings_renderer( $field, $settings ) {
        $field->do_validation( rgar( $settings, $field->name ) );
        $this->validate_feed_settings_submission( $settings );
    }

    /**
     * Apply feed-settings-specific validation to the submitted settings.
     *
     * @param array $settings The posted settings.
     * @return bool
     */
    private function validate_feed_settings_submission( $settings ) {
        if ( !$this->is_detail_page() ) {
            return true;
        }
        $form_id = absint( rgget( 'id' ) );
        $form_type = $settings['actionType'] ?? '';
        $is_valid = true;
        if ( !$form_type ) {
            return true;
        }
        if ( $this->is_global_only_form_type( $form_type ) ) {
            $raw_entity_type = (string) ($settings['entity_type'] ?? '');
            $raw_entity_id = (int) ($settings['entity_id'] ?? 0);
            if ( 'global' !== $raw_entity_type || 0 !== $raw_entity_id ) {
                $field = $this->get_settings_field_object_by_name( 'entity_type' );
                if ( $field ) {
                    $this->set_field_error( $field, 'Login and registration feeds must use Global Default.' );
                }
                $is_valid = false;
            }
        }
        $config = $this->get_form_config();
        $mappings = $config[$form_type]['mappings'] ?? [];
        $raw_meta = array_map( function ( $m ) use($settings) {
            return $settings[$m['feed_setting']] ?? '';
        }, $mappings );
        $meta = $this->normalize_assignment_meta_for_form_type( $form_type, $raw_meta );
        $context = $this->get_normalized_context_for_form_type( $form_type, $settings['entity_type'] ?? '', $settings['entity_id'] ?? 0 );
        $entity_type = $context['entity_type'];
        $entity_id = $context['entity_id'];
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        $assignment_id = ( $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$table} WHERE entity_type = %s AND entity_id = %d AND form_type = %s AND form_id = %d",
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $entity_type,
            $entity_id,
            $form_type,
            $form_id
        ) ) ?: 0 );
        $validation_result = $this->validate_form_mapping(
            $form_id,
            $form_type,
            $meta,
            (int) $assignment_id
        );
        if ( true === $validation_result ) {
            return $is_valid;
        }
        $message = $this->get_mapping_error_message( $validation_result );
        $field_names = $this->get_feed_settings_error_field_names( $validation_result, $form_type, $meta );
        if ( empty( $field_names ) ) {
            $field_names = ['feedName'];
        }
        foreach ( array_unique( $field_names ) as $field_name ) {
            $field = $this->get_settings_field_object_by_name( $field_name );
            if ( $field ) {
                $this->set_field_error( $field, $message );
            }
        }
        return false;
    }

    /**
     * Get the processed form type for confirmation redirects.
     *
     * Prioritizes successful actions and falls back to any processed action type
     * so failed registration/login flows can still infer the active pane.
     *
     * @param int $form_id The form ID.
     * @return string
     */
    private function get_processed_form_type_for_confirmation( $form_id ) {
        $fallback_action_type = '';
        foreach ( $this->processing_results as $result ) {
            if ( (int) ($result['form_id'] ?? 0) !== (int) $form_id || empty( $result['action_type'] ) ) {
                continue;
            }
            if ( 'success' === ($result['status'] ?? '') ) {
                return $result['action_type'];
            }
            if ( '' === $fallback_action_type ) {
                $fallback_action_type = (string) $result['action_type'];
            }
        }
        return $fallback_action_type;
    }

    /**
     * Deletes a feed.
     *
     * @param int $id The ID of the feed to delete.
     *
     * @return void True if the feed was successfully deleted, false otherwise.
     */
    public function delete_feed( $id ) {
        $feed = $this->get_feed( $id );
        parent::delete_feed( $id );
    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_assets() {
        $should_enqueue = get_query_var( self::PREFIX . 'page' ) || get_query_var( self::PREFIX . 'forum' ) || get_query_var( self::PREFIX . 'topic' ) || !empty( rgget( 'gofrm_notice' ) );
        if ( !$should_enqueue && is_singular() ) {
            $post = get_post();
            if ( $post && str_contains( $post->post_content, self::PREFIX ) ) {
                $should_enqueue = has_shortcode( $post->post_content, self::PREFIX . 'index' ) || has_shortcode( $post->post_content, self::PREFIX . 'forum' ) || has_shortcode( $post->post_content, self::PREFIX . 'topic' ) || has_shortcode( $post->post_content, self::PREFIX . 'profile' );
            }
        }
        if ( !$should_enqueue ) {
            return;
        }
        $css_url = plugins_url( 'assets/css/forum.css', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
        wp_enqueue_style(
            'gravityops-forum',
            $css_url,
            [],
            GRAVITYOPS_FORUM_VERSION
        );
        $js_url = plugins_url( 'assets/js/forum.js', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
        wp_enqueue_script(
            'gravityops-forum',
            $js_url,
            ['jquery'],
            GRAVITYOPS_FORUM_VERSION,
            true
        );
        wp_localize_script( 'gravityops-forum', 'gofrmFrontend', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( self::PREFIX . 'frontend_nonce' ),
        ] );
    }

    /**
     * Initialize admin logic.
     */
    public function init_admin() {
        parent::init_admin();
        add_action( 'admin_enqueue_scripts', [$this, 'admin_enqueue_assets'] );
        add_action( 'admin_notices', [$this, 'display_global_admin_notices'] );
        SuiteCore::instance()->shell()->register_plugin_page( $this->_slug, [
            'title'      => $this->_title,
            'menu_title' => $this->_short_title,
            'docs_path'  => dirname( __DIR__ ) . '/docs',
            'tabs'       => array_merge( [
                'forums'        => [
                    'label'    => 'Forums',
                    'type'     => 'render',
                    'callback' => [$this, 'render_forums_tab'],
                ],
                'forms'         => [
                    'label'    => 'Forms',
                    'type'     => 'render',
                    'callback' => [$this, 'render_forms_tab'],
                ],
                'configuration' => [
                    'label'    => 'Configuration',
                    'type'     => 'render',
                    'callback' => [$this, 'render_configuration_tab'],
                ],
                'access'        => [
                    'label'    => 'Access',
                    'type'     => 'render',
                    'callback' => [$this, 'render_access_tab'],
                ],
                'tools'         => [
                    'label'    => 'Import',
                    'type'     => 'render',
                    'callback' => [$this, 'render_import_tab'],
                ],
                'help'          => [
                    'label' => 'Help',
                    'type'  => 'help',
                ],
            ], $this->get_freemius_tabs() ),
        ] );
        // Review & Survey prompters (suite-standard).
        $param = 'https://wordpress.org/support/plugin/gravityops-forum/reviews/#new-post';
        $review = SuiteCore::instance()->review_prompter( $this->prefix, $this->_title, $param );
        $review->init();
        $review->maybe_show_review_request( $this->get_usage_count(), 10 );
        SuiteCore::instance()->register_survey_product(
            $this->prefix,
            $this->_title,
            $this->_version,
            [$this, 'get_plan_name']
        );
    }

    /**
     * Get the current Freemius plan name.
     *
     * @return string
     */
    public function get_plan_name() : string {
        $plan = gofrm_fs()->get_plan();
        return ( is_object( $plan ) ? $plan->name : (( gofrm_fs()->is_free_plan() ? 'free' : 'unknown' )) );
    }

    /**
     * Filter the AdminShell tabs to hide the Account tab if the user is not registered.
     *
     * @return array
     */
    private function get_freemius_tabs() {
        return SuiteCore::instance()->shell()->freemius_tabs(
            $this->_slug,
            [],
            '',
            true,
            gofrm_fs()
        );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook The current admin page hook.
     */
    public function admin_enqueue_assets( $hook ) {
        if ( str_contains( $hook, $this->_slug ) || rgget( 'page' ) === 'gf_edit_forms' && rgget( 'subview' ) === $this->_slug ) {
            if ( str_contains( $hook, $this->_slug ) ) {
                $forms_js_url = plugins_url( 'assets/js/admin-forms.js', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
                wp_enqueue_script(
                    'gravityops-forum-admin-forms',
                    $forms_js_url,
                    ['jquery'],
                    GRAVITYOPS_FORUM_VERSION,
                    true
                );
                $boards = $this->repository->get_boards();
                $forums = $this->repository->get_forums();
                $boards_data = array_map( function ( $b ) {
                    return [
                        'id'   => $b['id'],
                        'name' => $b['name'],
                    ];
                }, $boards );
                $forums_data = array_map( function ( $f ) {
                    return [
                        'id'   => $f['id'],
                        'name' => $f['name'],
                    ];
                }, $forums );
                $inline_js = 'window.gofrmBoards = ' . wp_json_encode( $boards_data ) . ';' . PHP_EOL;
                $inline_js .= 'window.gofrmForums = ' . wp_json_encode( $forums_data ) . ';';
                wp_add_inline_script( 'gravityops-forum-admin-forms', $inline_js, 'before' );
                $settings_js_url = plugins_url( 'assets/js/admin-settings.js', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
                wp_enqueue_script(
                    'gravityops-forum-admin-settings',
                    $settings_js_url,
                    ['jquery'],
                    GRAVITYOPS_FORUM_VERSION,
                    true
                );
                if ( 'tools' === rgget( 'tab' ) ) {
                    $this->get_import_tools()->enqueue();
                }
            }
            if ( rgget( 'page' ) === 'gf_edit_forms' && rgget( 'subview' ) === $this->_slug ) {
                $feed_js_url = plugins_url( 'assets/js/admin-feed-settings.js', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
                wp_enqueue_script(
                    'gravityops-forum-admin-feed',
                    $feed_js_url,
                    ['jquery'],
                    GRAVITYOPS_FORUM_VERSION,
                    true
                );
            }
            $css_url = plugins_url( 'assets/css/admin.css', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
            wp_enqueue_style(
                'gravityops-forum-admin',
                $css_url,
                [],
                GRAVITYOPS_FORUM_VERSION
            );
        }
        $general_js_url = plugins_url( 'assets/js/admin.js', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' );
        wp_enqueue_script(
            'gravityops-forum-admin',
            $general_js_url,
            ['jquery', 'common'],
            GRAVITYOPS_FORUM_VERSION,
            true
        );
        $config_js = 'window.gofrmConfig = ' . wp_json_encode( $this->get_form_config() ) . ';';
        wp_add_inline_script( 'gravityops-forum-admin', $config_js, 'before' );
        $is_premium = false;
        wp_localize_script( 'gravityops-forum-admin', 'gofrmAdmin', [
            'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
            'action'        => self::PREFIX . 'get_form_fields',
            'dismissAction' => self::PREFIX . 'dismiss_notice',
            'nonce'         => wp_create_nonce( self::PREFIX . 'admin_nonce' ),
            'assignments'   => ( str_contains( $hook, $this->_slug ) ? array_map( function ( $a ) {
                $a['meta'] = ( json_decode( (string) ($a['meta_json'] ?? '{}'), true ) ?: (object) [] );
                unset($a['meta_json']);
                return $a;
            }, $this->get_form_assignments() ) : [] ),
            'isPremium'     => $is_premium,
        ] );
    }

    /**
     * AJAX handler for fetching form fields.
     */
    public function ajax_get_form_fields() {
        check_ajax_referer( self::PREFIX . 'admin_nonce', 'nonce' );
        if ( !current_user_can( 'manage_options' ) && !current_user_can( $this->_capabilities[0] ) ) {
            wp_send_json_error( 'Unauthorized' );
        }
        $form_id = absint( $_GET['form_id'] ?? 0 );
        if ( !$form_id ) {
            wp_send_json_error( 'Missing Form ID' );
        }
        $form = GFAPI::get_form( $form_id );
        $fields = [];
        if ( $form && isset( $form['fields'] ) ) {
            foreach ( $form['fields'] as $field ) {
                $fields[] = [
                    'id'    => $field->id,
                    'label' => $field->label . ' - (' . $field->type . ')',
                ];
            }
        }
        wp_send_json_success( $fields );
    }

    /**
     * AJAX handler for dismissing admin notices.
     */
    public function ajax_dismiss_notice() {
        check_ajax_referer( self::PREFIX . 'admin_nonce', 'nonce' );
        if ( !current_user_can( 'manage_options' ) && !current_user_can( $this->_capabilities[0] ) ) {
            wp_send_json_error( 'Unauthorized' );
        }
        $user_id = get_current_user_id();
        $success = set_transient( self::PREFIX . 'dismissed_global_notice_' . $user_id, 1, MONTH_IN_SECONDS );
        if ( $success ) {
            wp_send_json_success();
        } else {
            wp_send_json_error( 'Failed to set transient' );
        }
    }

    /**
     * AJAX handler for moderating a topic.
     */
    public function ajax_moderate_topic() {
        check_ajax_referer( self::PREFIX . 'frontend_nonce', 'nonce' );
        $topic_id = absint( $_POST['topic_id'] ?? 0 );
        $action = sanitize_text_field( wp_unslash( $_POST['moderate_action'] ?? '' ) );
        if ( !$topic_id || !$action ) {
            wp_send_json_error( 'Invalid request' );
        }
        $forum_id = (int) gform_get_meta( $topic_id, self::PREFIX . 'forum_id' );
        // Require valid forum context.
        if ( $forum_id <= 0 ) {
            wp_send_json_error( 'Invalid forum context' );
        }
        // Ensure the target is actually a topic entity.
        $is_topic = (int) gform_get_meta( $topic_id, self::PREFIX . 'is_topic' );
        if ( 1 !== $is_topic ) {
            wp_send_json_error( 'Invalid target' );
        }
        $is_moderator = gravityops_forum_can( 'moderate', $forum_id );
        $topic = $this->repository->get_topic( $topic_id );
        $is_author = $topic && get_current_user_id() === (int) $topic['created_by'];
        if ( !$is_moderator ) {
            if ( !($is_author && gravityops_forum_can( 'edit_own', $forum_id )) ) {
                wp_send_json_error( 'Unauthorized' );
            }
            if ( 'sticky' === $action ) {
                wp_send_json_error( 'Unauthorized: only moderators can sticky' );
            }
        }
        if ( 'move' === $action ) {
            wp_send_json_error( 'Invalid action' );
        }
        switch ( $action ) {
            case 'lock':
                $is_locked = gform_get_meta( $topic_id, self::PREFIX . 'is_locked' );
                if ( $is_locked && !$is_moderator ) {
                    $locked_by_moderator = gform_get_meta( $topic_id, self::PREFIX . 'locked_by_moderator' );
                    if ( $locked_by_moderator ) {
                        wp_send_json_error( 'This topic was locked by a moderator and cannot be unlocked by the author.' );
                    }
                }
                $this->repository->lock_topic( $topic_id, !$is_locked, $is_moderator );
                // Reopening counts as activity, so inactive-topic schedules count from now.
                if ( $is_locked ) {
                    gform_delete_meta( $topic_id, self::PREFIX . 'auto_locked' );
                    gform_update_meta( $topic_id, self::PREFIX . 'reopened_at', current_time( 'mysql', true ) );
                }
                wp_send_json_success( [
                    'new_label' => ( $is_locked ? 'Lock Topic' : 'Unlock Topic' ),
                    'is_locked' => !$is_locked,
                ] );
            // No break: the JSON responder terminates execution.
            case 'sticky':
                $is_sticky = gform_get_meta( $topic_id, self::PREFIX . 'is_sticky' );
                $this->repository->sticky_topic( $topic_id, !$is_sticky );
                wp_send_json_success( [
                    'new_label' => ( $is_sticky ? 'Sticky Topic' : 'Unsticky Topic' ),
                ] );
            // No break: the JSON responder terminates execution.
            case 'delete':
                $this->repository->soft_delete_entity( $topic_id, 'topic' );
                $forum = $this->repository->get_forum_by_id( $forum_id );
                $redirect = ( $forum ? $this->get_forum_url( 'forum', [
                    'forum_slug' => $forum['slug'],
                ] ) : $this->get_forum_url() );
                wp_send_json_success( [
                    'redirect' => $redirect,
                ] );
            // No break: the JSON responder terminates execution.
            case 'edit':
                $new_content = wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) );
                if ( empty( $new_content ) ) {
                    wp_send_json_error( 'Content cannot be empty' );
                }
                $entry = GFAPI::get_entry( $topic_id );
                $assignment = $this->get_assignment_for_entry( $entry, $forum_id, 'topic' );
                if ( !$assignment ) {
                    $assignment = $this->get_assigned_form( 'topic', $forum_id );
                }
                $content_field_id = $assignment['meta']['content_field'] ?? 0;
                if ( !$content_field_id ) {
                    wp_send_json_error( 'Misconfigured form mapping' );
                }
                $result = $this->repository->update_post_content( $topic_id, $new_content, $content_field_id );
                if ( is_wp_error( $result ) ) {
                    wp_send_json_error( $result->get_error_message() );
                }
                wp_send_json_success( [
                    'content' => $this->format_post_body( $new_content ),
                ] );
            // No break: the JSON responder terminates execution.
            default:
                wp_send_json_error( 'Invalid action' );
        }
    }

    /**
     * AJAX handler for moderating a reply.
     */
    public function ajax_moderate_reply() {
        check_ajax_referer( self::PREFIX . 'frontend_nonce', 'nonce' );
        $reply_id = absint( $_POST['reply_id'] ?? 0 );
        $action = sanitize_text_field( wp_unslash( $_POST['moderate_action'] ?? '' ) );
        if ( !$reply_id || !$action ) {
            wp_send_json_error( 'Invalid request' );
        }
        $forum_id = (int) gform_get_meta( $reply_id, self::PREFIX . 'forum_id' );
        if ( $forum_id <= 0 ) {
            wp_send_json_error( 'Invalid forum context' );
        }
        // Ensure the target is actually a reply. Deleting a topic here would leave its replies behind.
        if ( 1 !== (int) gform_get_meta( $reply_id, self::PREFIX . 'is_post' ) ) {
            wp_send_json_error( 'Invalid target' );
        }
        $is_moderator = gravityops_forum_can( 'moderate', $forum_id );
        $reply = $this->repository->get_post( $reply_id );
        $is_author = $reply && get_current_user_id() === (int) $reply['created_by'];
        if ( !$is_moderator ) {
            if ( !($is_author && gravityops_forum_can( 'edit_own', $forum_id )) ) {
                wp_send_json_error( 'Unauthorized' );
            }
        }
        switch ( $action ) {
            case 'delete':
                $this->repository->soft_delete_entity( $reply_id, 'post' );
                wp_send_json_success( [
                    'message' => 'Reply deleted',
                ] );
            // No break: the JSON responder terminates execution.
            case 'edit':
                $new_content = wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) );
                if ( empty( $new_content ) ) {
                    wp_send_json_error( 'Content cannot be empty' );
                }
                $entry = GFAPI::get_entry( $reply_id );
                $assignment = $this->get_assignment_for_entry( $entry, $forum_id, 'reply' );
                if ( !$assignment ) {
                    $assignment = $this->get_assigned_form( 'reply', $forum_id );
                }
                $content_field_id = $assignment['meta']['content_field'] ?? 0;
                if ( !$content_field_id ) {
                    wp_send_json_error( 'Misconfigured form mapping' );
                }
                $result = $this->repository->update_post_content( $reply_id, $new_content, $content_field_id );
                if ( is_wp_error( $result ) ) {
                    wp_send_json_error( $result->get_error_message() );
                }
                wp_send_json_success( [
                    'content' => $this->format_post_body( $new_content ),
                ] );
            // No break: the JSON responder terminates execution.
            default:
                wp_send_json_error( 'Invalid action' );
        }
    }

    /**
     * Render the forms tab in the GravityOps shell.
     */
    public function render_forms_tab() {
        $this->display_persistent_notices();
        // Link feeds and assignments, and pick up feed changes made outside the Forum (REST, GFAPI).
        $sync_report = null;
        $this->render_admin_view( 'forms', [
            'addon'       => $this,
            'repository'  => $this->repository,
            'assignments' => $this->get_form_assignments(),
            'boards'      => $this->repository->get_boards(),
            'forums'      => $this->repository->get_forums(),
            'sync_report' => $sync_report,
        ] );
    }

    /**
     * Get all form assignments.
     *
     * @return array
     */
    public function get_form_assignments() {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        // Fail-safe if table is not created yet
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            return [];
        }
        return $wpdb->get_results( "SELECT * FROM {$table}", ARRAY_A );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * Save a form assignment. An update keeps the row's feed link.
     *
     * @param array $data The assignment data.
     * @return int The assignment ID, 0 when it could not be saved.
     */
    public function save_form_assignment( $data ) {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        $id = $data['id'] ?? 0;
        $values = [
            'entity_type' => $data['entity_type'],
            'entity_id'   => $data['entity_id'] ?? 0,
            'form_type'   => $data['form_type'],
            'form_id'     => $data['form_id'],
            'meta_json'   => wp_json_encode( $data['meta'] ?? [] ),
        ];
        if ( $id ) {
            $wpdb->update( $table, $values, [
                'id' => $id,
            ] );
            return (int) $id;
        } else {
            $wpdb->insert( $table, $values );
            return $wpdb->insert_id;
        }
    }

    /**
     * Get one form assignment with its decoded meta.
     *
     * @param int $id The assignment ID.
     * @return array|null
     */
    public function get_form_assignment_row( $id ) {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( !is_array( $row ) ) {
            return null;
        }
        $row['meta'] = ( json_decode( (string) $row['meta_json'], true ) ?: [] );
        return $row;
    }

    /**
     * Store the feed an assignment is linked to.
     *
     * @param int $assignment_id The assignment ID.
     * @param int $feed_id       The feed ID, 0 to unlink.
     * @return void
     */
    private function set_form_assignment_feed_id( $assignment_id, $feed_id ) {
        global $wpdb;
        $wpdb->update( $this->get_form_assignment_table_name(), [
            'feed_id' => (int) $feed_id,
        ], [
            'id' => (int) $assignment_id,
        ] );
    }

    /**
     * Delete a form assignment. On premium its linked feed is deleted too.
     *
     * @param int $id The assignment ID.
     * @return bool
     */
    public function delete_form_assignment( $id ) {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        $assignment = $this->get_form_assignment_row( $id );
        $deleted = (bool) $wpdb->delete( $table, [
            'id' => $id,
        ] );
        return $deleted;
    }

    /**
     * Delete a deleted form's assignments. Runs on both tiers; premium also deletes the form's feeds
     * through Gravity Forms, which removes the same rows, so the two orders are both safe.
     *
     * @param int $form_id The deleted form ID.
     * @return void
     */
    public function delete_form_assignments_for_form( $form_id ) {
        $form_id = ( is_scalar( $form_id ) ? absint( $form_id ) : 0 );
        if ( !$form_id ) {
            return;
        }
        global $wpdb;
        $wpdb->delete( $this->get_form_assignment_table_name(), [
            'form_id' => $form_id,
        ] );
    }

    /**
     * Get an assigned form for a specific context, with fallback.
     * Fallback order: Forum -> Board -> Global -> null.
     *
     * @param string $form_type The form type (topic/reply).
     * @param int    $forum_id  The forum ID.
     * @return array|null The assignment record with decoded meta, or null.
     */
    public function get_assigned_form( $form_type, $forum_id = 0 ) {
        $assignments = $this->get_assigned_forms( $form_type, $forum_id );
        return ( !empty( $assignments ) ? $assignments[0] : null );
    }

    /**
     * Get all assigned forms for a specific context, with fallback.
     * Fallback order: Forum -> Board -> Global -> [].
     *
     * @param string $form_type The form type (topic/reply).
     * @param int    $forum_id  The forum ID.
     * @return array An array of assignment records with decoded meta.
     */
    public function get_assigned_forms( $form_type, $forum_id = 0 ) {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        // Fail-safe if table is not created yet
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            return [];
        }
        if ( $this->is_global_only_form_type( $form_type ) ) {
            $forum_id = 0;
        }
        $search_criteria = [];
        if ( $forum_id ) {
            $forum = $this->repository->get_forum_by_id( $forum_id );
            if ( $forum ) {
                $search_criteria[] = [
                    'type' => 'forum',
                    'id'   => $forum_id,
                ];
                if ( !empty( $forum['board_id'] ) ) {
                    $search_criteria[] = [
                        'type' => 'board',
                        'id'   => (int) $forum['board_id'],
                    ];
                }
            }
        }
        $search_criteria[] = [
            'type' => 'global',
            'id'   => 0,
        ];
        foreach ( $search_criteria as $criteria ) {
            $assignments = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$table} WHERE entity_type = %s AND entity_id = %d AND form_type = %s",
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $criteria['type'],
                $criteria['id'],
                $form_type
            ), ARRAY_A );
            if ( !empty( $assignments ) ) {
                $all_assignments = [];
                foreach ( $assignments as $assignment ) {
                    $assignment['meta'] = ( json_decode( (string) $assignment['meta_json'], true ) ?: [] );
                    $all_assignments[] = $assignment;
                }
                if ( !empty( $all_assignments ) ) {
                    return $all_assignments;
                }
            }
        }
        return [];
    }

    /**
     * Get the specific assignment for a form entry.
     *
     * @param array|WP_Error|false $entry     The entry object; anything else yields null.
     * @param int                  $forum_id  The forum ID.
     * @param string               $form_type Optional form type to target.
     * @return array|null The assignment record or null.
     */
    public function get_assignment_for_entry( $entry, $forum_id, $form_type = '' ) {
        if ( !is_array( $entry ) ) {
            return null;
        }
        $form_id = (int) rgar( $entry, 'form_id' );
        $assignments = $this->get_contextual_assignments_for_form( $form_id, $forum_id );
        if ( empty( $assignments ) ) {
            return null;
        }
        foreach ( $assignments as $asgn ) {
            if ( !$form_type || ($asgn['form_type'] ?? '') === $form_type ) {
                return $asgn;
            }
        }
        return null;
    }

    /**
     * Get field label by ID.
     *
     * @param array|int $form     The form object or ID.
     * @param mixed     $field_id The field ID.
     *
     * @return string
     */
    public function get_field_label( $form, $field_id ) {
        if ( empty( $field_id ) ) {
            return '-';
        }
        $field = GFAPI::get_field( $form, $field_id );
        return ( $field ? $field->label : (string) $field_id );
    }

    /**
     * Whether a board or forum exists, whatever its status.
     *
     * @param string $entity_type board or forum.
     * @param int    $entity_id   The ID.
     * @return bool
     */
    private function entity_exists( $entity_type, $entity_id ) {
        global $wpdb;
        $table = ( 'board' === $entity_type ? $this->get_board_table_name() : $this->get_forum_table_name() );
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
        return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $entity_id ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * The message for a validate_form_mapping() error code.
     *
     * @param string $code The error code.
     * @return string
     */
    private function get_mapping_error_message( $code ) {
        return match ($code) {
            'field_duplicate' => 'Field mapping must be unique.',
            'field_additional_overlap' => 'Field cannot be mapped to both a primary field and an additional field.',
            'mapping_inconsistent' => 'Field mapping is inconsistent with other assignments for this form and type.',
            'required_title' => 'Title field is required.',
            'required_content' => 'Content field is required.',
            'required_username' => 'Username/Email field is required.',
            'required_password' => 'Password field is required.',
            'required_email' => 'Email field is required.',
            default => 'Invalid field mapping.',
        };
    }

    /**
     * Validates the form mapping settings.
     *
     * @param int    $form_id       The form ID.
     * @param string $form_type     The form type (topic, reply, login, register).
     * @param array  $meta          The mapping meta.
     * @param int    $assignment_id The assignment ID being edited (if any).
     *
     * @return string|bool True if valid, error code string if invalid.
     */
    public function validate_form_mapping(
        $form_id,
        $form_type,
        $meta,
        $assignment_id = 0
    ) {
        $meta = $this->normalize_assignment_meta_for_form_type( $form_type, $meta );
        $config = $this->get_form_config();
        $mappings = $config[$form_type]['mappings'] ?? [];
        // Requirement checks.
        foreach ( $mappings as $key => $m ) {
            if ( ($m['required'] ?? false) && empty( $meta[$key] ) ) {
                return $m['error_code'] ?? 'invalid_mapping';
            }
        }
        // Field mapping uniqueness validation.
        $fields_to_check = [];
        foreach ( $mappings as $key => $m ) {
            if ( !($m['is_setting'] ?? false) && !($m['is_multi'] ?? false) ) {
                $fields_to_check[] = (string) ($meta[$key] ?? '');
            }
        }
        $fields_to_check = array_filter( $fields_to_check );
        if ( count( $fields_to_check ) !== count( array_unique( $fields_to_check ) ) ) {
            return 'field_duplicate';
        }
        // Check for overlaps with additional fields.
        foreach ( (array) ($meta['additional_fields'] ?? []) as $field_id ) {
            if ( in_array( (string) $field_id, $fields_to_check, true ) ) {
                return 'field_additional_overlap';
            }
        }
        // Consistency check for multiple assignments of the same form/type.
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        $same_type_assignments = $wpdb->get_results( $wpdb->prepare(
            "SELECT meta_json FROM {$table} WHERE form_id = %d AND form_type = %s AND id != %d",
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $form_id,
            $form_type,
            $assignment_id
        ), ARRAY_A );
        foreach ( $same_type_assignments as $existing ) {
            $existing_meta = json_decode( (string) $existing['meta_json'], true );
            if ( $existing_meta && $existing_meta !== $meta ) {
                return 'mapping_inconsistent';
            }
        }
        return true;
    }

    /**
     * Handle saving a form assignment.
     */
    public function handle_save_form_assignment() {
        check_admin_referer( "{$this->prefix}save_form_assignment" );
        if ( !current_user_can( 'manage_options' ) && !current_user_can( $this->_capabilities[0] ) ) {
            wp_die( 'Unauthorized' );
        }
        $id = absint( $_POST['id'] ?? 0 );
        $entity_type = sanitize_text_field( wp_unslash( $_POST['entity_type'] ?? 'global' ) );
        $entity_id = absint( $_POST['entity_id'] ?? 0 );
        $form_type = sanitize_text_field( wp_unslash( $_POST['form_type'] ?? '' ) );
        $form_id = absint( $_POST['form_id'] ?? 0 );
        if ( $this->is_global_only_form_type( $form_type ) ) {
            $entity_type = 'global';
            $entity_id = 0;
        }
        $config = $this->get_form_config();
        $mappings = $config[$form_type]['mappings'] ?? [];
        $raw_meta = [];
        foreach ( $mappings as $key => $m ) {
            if ( $m['is_multi'] ?? false ) {
                $raw_meta[$key] = array_filter( array_map( 'absint', (array) ($_POST[$key] ?? []) ) );
            } else {
                $raw_meta[$key] = sanitize_text_field( wp_unslash( $_POST[$key] ?? '' ) );
            }
        }
        $meta = $this->normalize_assignment_meta_for_form_type( $form_type, $raw_meta );
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        $validation_result = $this->validate_form_mapping(
            $form_id,
            $form_type,
            $meta,
            $id
        );
        if ( true !== $validation_result ) {
            wp_safe_redirect( add_query_arg( [
                'page'    => $this->_slug,
                'tab'     => 'forms',
                'message' => 'assignment_error',
                'error'   => $validation_result,
            ], admin_url( 'admin.php' ) ) );
            exit;
        }
        // Duplicate entity assignment check (same context, same type).
        $duplicate_entity = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$table} WHERE entity_type = %s AND entity_id = %d AND form_type = %s AND id != %d LIMIT 1",
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $entity_type,
            $entity_id,
            $form_type,
            $id
        ) );
        if ( $duplicate_entity ) {
            $allow_duplicate_entity = false;
            if ( !$allow_duplicate_entity ) {
                wp_safe_redirect( add_query_arg( [
                    'page'    => $this->_slug,
                    'tab'     => 'forms',
                    'message' => 'assignment_error',
                    'error'   => 'duplicate_entity_assignment',
                ], admin_url( 'admin.php' ) ) );
                exit;
            }
        }
        // Form assignment type uniqueness validation.
        $existing_type = $wpdb->get_var( $wpdb->prepare( 
            "SELECT form_type FROM {$table} WHERE form_id = %d AND form_type != %s LIMIT 1",
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $form_id,
            $form_type
         ) );
        if ( $existing_type ) {
            $allow_multiple_types = false;
            if ( !$allow_multiple_types ) {
                wp_safe_redirect( add_query_arg( [
                    'page'    => $this->_slug,
                    'tab'     => 'forms',
                    'message' => 'assignment_error',
                    'error'   => 'form_already_assigned',
                    'type'    => $existing_type,
                ], admin_url( 'admin.php' ) ) );
                exit;
            }
        }
        $assignment_id = $this->save_form_assignment( [
            'id'          => $id,
            'entity_type' => $entity_type,
            'entity_id'   => $entity_id,
            'form_type'   => $form_type,
            'form_id'     => $form_id,
            'meta'        => $meta,
        ] );
        wp_safe_redirect( add_query_arg( [
            'page'    => $this->_slug,
            'tab'     => 'forms',
            'message' => 'assignment_saved',
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle deleting a form assignment.
     */
    public function handle_delete_form_assignment() {
        check_admin_referer( "{$this->prefix}delete_form_assignment" );
        if ( !current_user_can( 'manage_options' ) && !current_user_can( $this->_capabilities[0] ) ) {
            wp_die( 'Unauthorized' );
        }
        $id = absint( $_GET['id'] ?? 0 );
        $this->delete_form_assignment( $id );
        wp_safe_redirect( add_query_arg( [
            'page'    => $this->_slug,
            'tab'     => 'forms',
            'message' => 'assignment_deleted',
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Render the forums tab in the GravityOps shell.
     */
    public function render_forums_tab() {
        $this->display_persistent_notices();
        $board_id = ( isset( $_GET['board_id'] ) ? absint( $_GET['board_id'] ) : 0 );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $board_id ) {
            $this->render_forums_list_view( $board_id );
        } else {
            $this->render_boards_list_view();
        }
    }

    /**
     * Render the access tab in the GravityOps shell.
     */
    public function render_access_tab() {
        $this->display_persistent_notices();
        $access_sets = $this->repository->get_access_sets();
        $usage = [];
        foreach ( $access_sets as $set ) {
            $usage[$set['id']] = $this->repository->get_access_set_usage( $set['id'] );
        }
        $role_names = wp_roles()->get_names();
        $role_names['anonymous'] = 'Anonymous (Visitor)';
        // The in-use error passes forum IDs only; names are looked up here, never echoed from the URL.
        $error_forums = [];
        $forum_ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['forums'] ?? '' ) ) ) ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        foreach ( array_slice( $forum_ids, 0, 20 ) as $forum_id ) {
            $forum = $this->repository->get_forum_by_id( $forum_id );
            if ( $forum ) {
                $error_forums[] = $forum;
            }
        }
        $this->render_admin_view( 'access', [
            'access_sets'  => $access_sets,
            'repository'   => $this->repository,
            'usage'        => $usage,
            'role_map'     => $this->repository->get_role_access_map(),
            'role_names'   => $role_names,
            'can_premium'  => $this->can_use_access_premium(),
            'addon_slug'   => $this->_slug,
            'error_forums' => $error_forums,
        ] );
    }

    /**
     * Render the Import tab in the GravityOps shell.
     */
    public function render_import_tab() {
        $this->get_import_tools()->render();
    }

    /**
     * Render the boards list view.
     */
    protected function render_boards_list_view() {
        $boards = $this->repository->get_boards();
        $this->render_admin_view( 'boards', [
            'boards'     => $boards,
            'addon_slug' => $this->_slug,
        ] );
    }

    /**
     * Render the forums list view for a specific board.
     *
     * @param int $board_id The board ID.
     */
    protected function render_forums_list_view( $board_id ) {
        $board = $this->repository->get_board( $board_id );
        $forums = $this->repository->get_forums( $board_id );
        if ( !$board ) {
            $this->render_admin_view( 'error', [
                'message' => 'Board not found.',
            ] );
            return;
        }
        // Premium presets the status of a new forum whose access set has audience keys, and can
        // move inactive topics to a forum on any board.
        $private_status = '';
        $all_forums = [];
        $this->render_admin_view( 'forums', [
            'board'          => (object) $board,
            'forums'         => $forums,
            'access_sets'    => $this->repository->get_access_sets(),
            'addon_slug'     => $this->_slug,
            'private_status' => $private_status,
            'all_forums'     => $all_forums,
        ] );
    }

    /**
     * Render the configuration tab in the GravityOps shell.
     */
    public function render_configuration_tab() {
        $this->display_persistent_notices();
        $this->render_admin_view( 'settings', [
            'addon' => $this,
        ] );
    }

    /**
     * Initialize hooks.
     */
    protected function init_hooks() {
        add_action(
            'gform_entry_created',
            [$this, 'after_submission'],
            10,
            2
        );
        add_filter(
            'gform_confirmation',
            [$this, 'change_confirmation'],
            10,
            3
        );
        add_filter( 'gform_pre_render', [$this, 'filter_unmapped_fields'] );
        add_filter( 'gform_pre_validation', [$this, 'filter_unmapped_fields'] );
        add_filter( 'gform_pre_submission_filter', [$this, 'filter_unmapped_fields'] );
        add_filter( 'gform_admin_pre_render', [$this, 'filter_unmapped_fields'] );
        // Admin actions
        add_action( 'admin_post_' . self::PREFIX . 'save_board', [$this, 'handle_save_board'] );
        add_action( 'admin_post_' . self::PREFIX . 'save_forum', [$this, 'handle_save_forum'] );
        add_action( 'admin_post_' . self::PREFIX . 'delete_board', [$this, 'handle_delete_board'] );
        add_action( 'admin_post_' . self::PREFIX . 'delete_forum', [$this, 'handle_delete_forum'] );
        add_action( 'admin_post_' . self::PREFIX . 'create_default_access', [$this, 'handle_create_default_access'] );
        add_action( 'admin_post_' . self::PREFIX . 'map_role', [$this, 'handle_map_role'] );
        add_action( 'admin_post_' . self::PREFIX . 'unmap_role', [$this, 'handle_unmap_role'] );
        add_action( 'admin_post_' . self::PREFIX . 'save_access_set', [$this, 'handle_save_access_set'] );
        add_action( 'admin_post_' . self::PREFIX . 'delete_access_set', [$this, 'handle_delete_access_set'] );
        add_action( 'admin_post_' . self::PREFIX . 'save_configuration', [$this, 'handle_save_configuration'] );
        add_action( 'admin_post_' . self::PREFIX . 'save_form_assignment', [$this, 'handle_save_form_assignment'] );
        add_action( 'admin_post_' . self::PREFIX . 'delete_form_assignment', [$this, 'handle_delete_form_assignment'] );
        // Assignments of a deleted form go with it, on both tiers.
        add_action( 'gform_after_delete_form', [$this, 'delete_form_assignments_for_form'] );
        add_action( 'wp_ajax_' . self::PREFIX . 'dismiss_notice', [$this, 'ajax_dismiss_notice'] );
        add_action( 'wp_ajax_' . self::PREFIX . 'get_form_fields', [$this, 'ajax_get_form_fields'] );
        add_action( 'wp_ajax_' . self::PREFIX . 'moderate_topic', [$this, 'ajax_moderate_topic'] );
        add_action( 'wp_ajax_' . self::PREFIX . 'moderate_reply', [$this, 'ajax_moderate_reply'] );
        // Discovery Engine
        add_action(
            'save_post',
            [$this, 'update_shortcode_map_on_save'],
            10,
            2
        );
        add_action( 'template_redirect', [$this, 'handle_profile_settings_save'] );
    }

    /**
     * Grant forum capabilities to administrators automatically.
     *
     * @param array $allcaps Array of all capabilities for the user.
     * @param array $caps    The capabilities being checked.
     * @param array $args    Optional arguments passed to the filter (capability, user ID, etc).
     * @return array Updated capabilities array.
     * @noinspection PhpUnusedParameterInspection Required positional arguments supplied by the registered WordPress/Gravity Forms hook.
     */
    public function grant_forum_caps( $allcaps, $caps, $args ) {
        $user_id = (int) ($args[1] ?? 0);
        if ( !$user_id ) {
            return $allcaps;
        }
        if ( !empty( $allcaps['manage_options'] ) ) {
            foreach ( $this->_capabilities as $cap ) {
                $allcaps[$cap] = true;
            }
            return $allcaps;
        }
        static $checking = [];
        if ( isset( $checking[$user_id] ) ) {
            return $allcaps;
        }
        $checking[$user_id] = true;
        $is_admin = is_super_admin( $user_id );
        unset($checking[$user_id]);
        if ( $is_admin ) {
            foreach ( $this->_capabilities as $cap ) {
                $allcaps[$cap] = true;
            }
        }
        return $allcaps;
    }

    /**
     * Handle saving the configuration.
     */
    public function handle_save_configuration() {
        check_admin_referer( "{$this->prefix}save_configuration" );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $forum_slug = sanitize_title( wp_unslash( $_POST['forum_slug'] ?? 'forum' ) );
        $enable_rewrites = ( isset( $_POST['enable_rewrites'] ) ? '1' : '0' );
        $forum_index_page_id = ( isset( $_POST['forum_index_page_id'] ) ? absint( $_POST['forum_index_page_id'] ) : 0 );
        $forum_forum_page_id = ( isset( $_POST['forum_forum_page_id'] ) ? absint( $_POST['forum_forum_page_id'] ) : 0 );
        $forum_topic_page_id = ( isset( $_POST['forum_topic_page_id'] ) ? absint( $_POST['forum_topic_page_id'] ) : 0 );
        $forum_profile_page_id = ( isset( $_POST['forum_profile_page_id'] ) ? absint( $_POST['forum_profile_page_id'] ) : 0 );
        $strict_pretty_urls = ( isset( $_POST['strict_pretty_urls'] ) ? '1' : '0' );
        $forum_title = sanitize_text_field( wp_unslash( $_POST['forum_title'] ?? 'Forum Hub' ) );
        $hub_description = sanitize_textarea_field( wp_unslash( $_POST['hub_description'] ?? '' ) );
        $show_avatars = ( isset( $_POST['show_avatars'] ) ? '1' : '0' );
        $public_profiles = ( isset( $_POST['public_profiles'] ) ? '1' : '0' );
        $settings = [
            'forum_slug'            => $forum_slug,
            'enable_rewrites'       => $enable_rewrites,
            'strict_pretty_urls'    => $strict_pretty_urls,
            'forum_index_page_id'   => $forum_index_page_id,
            'forum_forum_page_id'   => $forum_forum_page_id,
            'forum_topic_page_id'   => $forum_topic_page_id,
            'forum_profile_page_id' => $forum_profile_page_id,
            'forum_title'           => $forum_title,
            'hub_description'       => $hub_description,
            'show_avatars'          => $show_avatars,
            'public_profiles'       => $public_profiles,
        ];
        $this->update_plugin_settings( $settings );
        wp_safe_redirect( add_query_arg( [
            'page'    => $this->_slug,
            'tab'     => 'configuration',
            'message' => 'settings_saved',
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle saving profile settings.
     */
    public function handle_profile_settings_save() {
        if ( !isset( $_POST['gofrm_save_settings'] ) ) {
            return;
        }
        check_admin_referer( 'gofrm_save_profile_settings', 'gofrm_profile_nonce' );
        $user_id = get_current_user_id();
        if ( !$user_id ) {
            return;
        }
        $show_avatar = ( isset( $_POST['gofrm_show_avatar'] ) ? '1' : '0' );
        update_user_meta( $user_id, '_gofrm_show_avatar', $show_avatar );
        wp_safe_redirect( $this->get_forum_url( 'profile' ) );
        exit;
    }

    /**
     * Check if avatars should be shown for a user.
     *
     * @param int $user_id The user ID.
     * @return bool
     */
    public function should_show_avatar( $user_id ) {
        if ( $this->get_plugin_setting( 'show_avatars' ) === '0' ) {
            return false;
        }
        $show_own_avatar = get_user_meta( $user_id, '_gofrm_show_avatar', true );
        if ( '0' === $show_own_avatar ) {
            return false;
        }
        return true;
    }

    /**
     * Get the generic forum avatar markup.
     *
     * @return string
     */
    public function get_generic_avatar_markup() {
        return '<div class="gofrm-generic-avatar"><svg fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>';
    }

    /**
     * Get the avatar markup for a user with a guaranteed generic fallback.
     *
     * @param int $user_id The user ID.
     * @param int $size    Avatar size in pixels.
     * @return string
     */
    public function get_user_avatar_markup( $user_id, $size = 80 ) {
        if ( !$this->should_show_avatar( $user_id ) ) {
            return $this->get_generic_avatar_markup();
        }
        $avatar = get_avatar( $user_id, (int) $size );
        if ( !is_string( $avatar ) || '' === trim( $avatar ) ) {
            return $this->get_generic_avatar_markup();
        }
        return $avatar;
    }

    /**
     * Updates the shortcode map for a given post.
     *
     * @param int     $post_id The post ID.
     * @param WP_Post $post    The post object.
     */
    public function update_shortcode_map_on_save( $post_id, $post ) {
        if ( wp_is_post_revision( $post_id ) || 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
            return;
        }
        $shortcodes = [
            'index',
            'forum',
            'topic',
            'profile'
        ];
        $map = get_option( self::PREFIX . 'shortcode_map', [] );
        $changed = false;
        foreach ( $shortcodes as $type ) {
            $tag = self::PREFIX . $type;
            if ( has_shortcode( $post->post_content, $tag ) ) {
                if ( !isset( $map[$type] ) || (int) $map[$type] !== $post_id ) {
                    $map[$type] = $post_id;
                    $changed = true;
                }
            } elseif ( isset( $map[$type] ) && (int) $map[$type] === $post_id ) {
                // Shortcode removed from this page.
                unset($map[$type]);
                $changed = true;
            }
        }
        if ( $changed ) {
            update_option( self::PREFIX . 'shortcode_map', $map );
        }
    }

    /**
     * Returns the discovered page ID for a specific shortcode type.
     *
     * @param string $type The shortcode type ('index', 'forum', 'topic', 'profile').
     * @return int The page ID, or 0 if not found.
     */
    public function get_discovered_page_id( $type ) {
        $map = get_option( self::PREFIX . 'shortcode_map', [] );
        return (int) ($map[$type] ?? 0);
    }

    /**
     * Handle creating default access sets.
     */
    public function handle_create_default_access() {
        check_admin_referer( "{$this->prefix}create_default_access" );
        if ( !current_user_can( $this->_capabilities[0] ) && !current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $this->maybe_create_default_access_sets();
        wp_safe_redirect( add_query_arg( [
            'page' => $this->_slug,
            'tab'  => 'access',
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle mapping a role to an access set.
     */
    public function handle_map_role() {
        check_admin_referer( "{$this->prefix}map_role" );
        if ( !$this->current_user_can_manage_access() ) {
            wp_die( 'Unauthorized' );
        }
        $wp_role = sanitize_text_field( wp_unslash( $_POST['wp_role'] ?? '' ) );
        $access_id = absint( $_POST['access_id'] ?? '' );
        $result = $this->repository->map_role_to_access( $wp_role, $access_id );
        $this->redirect_to_access_tab( ( is_wp_error( $result ) ? $this->get_access_error_args( $result ) : [
            'message' => 'role_mapped',
        ] ) );
    }

    /**
     * Handle removing a role's access set mapping.
     */
    public function handle_unmap_role() {
        check_admin_referer( "{$this->prefix}unmap_role" );
        if ( !$this->current_user_can_manage_access() ) {
            wp_die( 'Unauthorized' );
        }
        $wp_role = sanitize_text_field( wp_unslash( $_POST['wp_role'] ?? '' ) );
        $this->repository->unmap_role( $wp_role );
        $this->redirect_to_access_tab( [
            'message' => 'role_unmapped',
        ] );
    }

    /**
     * Handle creating or editing an access set.
     */
    public function handle_save_access_set() {
        check_admin_referer( "{$this->prefix}save_access_set" );
        if ( !$this->current_user_can_manage_access() ) {
            wp_die( 'Unauthorized' );
        }
        $posted = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['perm'] ?? [] ) );
        $data = [
            'id'          => absint( $_POST['id'] ?? 0 ),
            'name'        => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
            'slug'        => sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) ),
            'permissions' => [],
        ];
        foreach ( Gravity_Ops_Forum_Permissions::BUILTIN_CAPS as $cap ) {
            $data['permissions'][$cap] = !empty( $posted[$cap] );
        }
        $result = $this->repository->save_access_set( $data, [
            'allow_premium' => $this->can_use_access_premium(),
        ] );
        $this->redirect_to_access_tab( ( is_wp_error( $result ) ? $this->get_access_error_args( $result ) : [
            'message' => 'access_set_saved',
        ] ) );
    }

    /**
     * Handle deleting an access set.
     */
    public function handle_delete_access_set() {
        check_admin_referer( "{$this->prefix}delete_access_set" );
        if ( !$this->current_user_can_manage_access() ) {
            wp_die( 'Unauthorized' );
        }
        $result = $this->repository->delete_access_set( absint( $_POST['id'] ?? 0 ) );
        $this->redirect_to_access_tab( ( is_wp_error( $result ) ? $this->get_access_error_args( $result ) : [
            'message' => 'access_set_deleted',
        ] ) );
    }

    /**
     * Whether the current user may manage access sets and role mappings (the Access tab check).
     *
     * @return bool
     */
    public function current_user_can_manage_access() {
        return current_user_can( $this->_capabilities[0] ) || current_user_can( 'manage_options' );
    }

    /**
     * Whether audience keys and "Applies to all forums" may be edited on this site.
     *
     * @return bool
     */
    public function can_use_access_premium() {
        $allowed = false;
        return $allowed;
    }

    /**
     * The status for new private audience forums: private (listed to members), or hidden.
     *
     * @param array $context The ability input, or an empty array for the admin UI.
     * @return string private or hidden.
     */
    public function get_private_forum_status( $context = [] ) {
        /**
         * Filters the status of new private audience forums.
         *
         * @param string $status  private (listed to members who can view it) or hidden (reached by link only).
         * @param array  $context The ability input, or an empty array for the admin UI preset.
         */
        $status = apply_filters( 'gofrm_private_forum_status', 'private', $context );
        return ( in_array( $status, ['private', 'hidden'], true ) ? $status : 'private' );
    }

    /**
     * Query arguments for an Access tab error notice.
     *
     * @param WP_Error $error The error.
     * @return array
     */
    private function get_access_error_args( $error ) {
        $args = [
            'message' => 'access_error',
            'error'   => $error->get_error_code(),
        ];
        $data = $error->get_error_data();
        if ( is_array( $data ) && !empty( $data['forums'] ) ) {
            $args['forums'] = implode( ',', array_unique( array_map( 'absint', wp_list_pluck( $data['forums'], 'id' ) ) ) );
        }
        return $args;
    }

    /**
     * Redirect back to the Access tab.
     *
     * @param array $args Extra query arguments.
     * @return void
     */
    private function redirect_to_access_tab( $args = [] ) {
        wp_safe_redirect( add_query_arg( array_merge( [
            'page' => $this->_slug,
            'tab'  => 'access',
        ], $args ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle saving a board.
     */
    public function handle_save_board() {
        check_admin_referer( "{$this->prefix}save_board" );
        if ( !current_user_can( $this->_capabilities[0] ) && !current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $id = absint( $_POST['id'] ?? 0 );
        $name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
        $slug = sanitize_title( wp_unslash( ( isset( $_POST['slug'] ) && $_POST['slug'] ? $_POST['slug'] : $name ) ) );
        $description = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
        $status = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'active' ) );
        $slug = $this->get_unique_slug( $slug, $this->get_board_table_name(), $id );
        $this->repository->save_board( [
            'id'          => $id,
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description,
            'status'      => $status,
        ] );
        wp_safe_redirect( add_query_arg( [
            'page' => $this->_slug,
            'tab'  => 'forums',
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle deleting a board.
     */
    public function handle_delete_board() {
        check_admin_referer( "{$this->prefix}delete_board" );
        if ( !current_user_can( $this->_capabilities[0] ) && !current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $id = absint( $_GET['id'] ?? '' );
        $this->repository->delete_board( $id );
        wp_safe_redirect( add_query_arg( [
            'page' => $this->_slug,
            'tab'  => 'forums',
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle saving a forum.
     */
    public function handle_save_forum() {
        check_admin_referer( "{$this->prefix}save_forum" );
        if ( !current_user_can( $this->_capabilities[0] ) && !current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $id = absint( $_POST['id'] ?? 0 );
        $board_id = absint( $_POST['board_id'] ?? '' );
        $parent_id = 0;
        $name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
        $slug = sanitize_title( wp_unslash( ( isset( $_POST['slug'] ) && $_POST['slug'] ? $_POST['slug'] : $name ) ) );
        $description = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
        $access_id = absint( $_POST['access_id'] ?? '' );
        $topic_access_id = absint( $_POST['topic_access_id'] ?? 0 );
        $status = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'active' ) );
        $topics_per_page = absint( $_POST['topics_per_page'] ?? 20 );
        $slug = $this->get_unique_slug( $slug, $this->get_forum_table_name(), $id );
        $forum_data = [
            'id'              => $id,
            'board_id'        => $board_id,
            'parent_id'       => $parent_id,
            'name'            => $name,
            'slug'            => $slug,
            'description'     => $description,
            'access_id'       => $access_id,
            'topic_access_id' => $topic_access_id,
            'status'          => $status,
            'topics_per_page' => $topics_per_page,
        ];
        $this->repository->save_forum( $forum_data );
        wp_safe_redirect( add_query_arg( [
            'page'     => $this->_slug,
            'tab'      => 'forums',
            'board_id' => $board_id,
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Get a unique slug for a board or forum.
     *
     * @param string $slug  The proposed slug.
     * @param string $table The table name.
     * @param int    $id    The current item ID (if editing).
     * @return string The unique slug.
     */
    public function get_unique_slug( $slug, $table, $id = 0 ) {
        global $wpdb;
        if ( empty( $slug ) ) {
            $slug = 'unnamed';
        }
        $original_slug = $slug;
        $suffix = 1;
        while ( true ) {
            $query = $wpdb->prepare( "SELECT id FROM {$table} WHERE slug = %s", $slug );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            // phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Prepared above.
            $existing_id = (int) $wpdb->get_var( $query );
            // phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
            if ( !$existing_id || $existing_id === $id ) {
                break;
            }
            $slug = $original_slug . '-' . $suffix;
            ++$suffix;
        }
        return $slug;
    }

    /**
     * Handle deleting a forum.
     */
    public function handle_delete_forum() {
        check_admin_referer( "{$this->prefix}delete_forum" );
        if ( !current_user_can( $this->_capabilities[0] ) && !current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $id = absint( $_GET['id'] ?? '' );
        $board_id = absint( $_GET['board_id'] ?? '' );
        $this->repository->delete_forum( $id );
        wp_safe_redirect( add_query_arg( [
            'page'     => $this->_slug,
            'tab'      => 'forums',
            'board_id' => $board_id,
        ], admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Filters the form fields to hide those that are not mapped for the current forum/topic.
     *
     * @param array $form The Gravity Form object.
     * @return array
     */
    public function filter_unmapped_fields( $form ) {
        if ( is_admin() && !defined( 'DOING_AJAX' ) ) {
            return $form;
        }
        $form = $this->maybe_populate_profile_fields( $form );
        // Determine the context.
        $forum_id = 0;
        $topic_id = (int) get_query_var( self::PREFIX . 'topic' );
        $forum_slug = get_query_var( self::PREFIX . 'forum' );
        if ( !$topic_id && isset( $_GET[self::PREFIX . 'topic'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $topic_id = absint( $_GET[self::PREFIX . 'topic'] );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        if ( !$forum_slug && isset( $_GET[self::PREFIX . 'forum'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $forum_slug = sanitize_text_field( wp_unslash( $_GET[self::PREFIX . 'forum'] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        if ( $topic_id ) {
            $forum_id = (int) gform_get_meta( $topic_id, self::PREFIX . 'forum_id' );
        } elseif ( $forum_slug ) {
            $forum = $this->repository->get_forum_by_slug( $forum_slug );
            if ( $forum ) {
                $forum_id = (int) $forum['id'];
            }
        }
        if ( !$forum_id ) {
            return $form;
        }
        $assignments = $this->get_contextual_assignments_for_form( (int) $form['id'], $forum_id );
        if ( empty( $assignments ) ) {
            return $form;
        }
        $mapped_ids = [];
        foreach ( $assignments as $assignment ) {
            $mapped_ids = array_merge( $mapped_ids, $this->get_assignment_mapped_field_ids( $assignment ) );
        }
        $mapped_ids = array_filter( array_unique( $mapped_ids ) );
        foreach ( $form['fields'] as $field ) {
            // Never hide these types.
            if ( in_array( $field->type, [
                'html',
                'section',
                'page',
                'hidden',
                'captcha'
            ], true ) ) {
                continue;
            }
            // Don't hide if it's mapped.
            if ( in_array( (int) $field->id, $mapped_ids, true ) ) {
                continue;
            }
            // Hide it.
            $field->visibility = 'hidden';
        }
        unset($field);
        return $form;
    }

    /**
     * Add the form settings tab. Hide it if there are no feeds.
     *
     * @param array $tabs    The tabs.
     * @param int   $form_id The form ID.
     * @return array
     */
    public function add_form_settings_menu( $tabs, $form_id ) {
        return $tabs;
    }

    /**
     * Populate profile fields if we are on the profile page and the form is a registration form.
     *
     * @param array $form The Gravity Form object.
     * @return array
     */
    protected function maybe_populate_profile_fields( $form ) {
        $assignments = $this->get_form_assignments_by_type( (int) $form['id'], 'register' );
        $assignment = ( !empty( $assignments ) ? $assignments[0] : null );
        if ( !$assignment || !is_user_logged_in() ) {
            return $form;
        }
        if ( !apply_filters( 'gofrm_enable_profile_editing', true ) ) {
            return $form;
        }
        $user = wp_get_current_user();
        $meta = $assignment['meta'] ?? [];
        $fields_to_populate = [
            'reg_username_field'     => $user->user_login,
            'reg_email_field'        => $user->user_email,
            'reg_nickname_field'     => $user->nickname,
            'reg_display_name_field' => $user->display_name,
        ];
        foreach ( $form['fields'] as $field ) {
            foreach ( $fields_to_populate as $meta_key => $value ) {
                if ( isset( $meta[$meta_key] ) && (string) $field->id === (string) $meta[$meta_key] ) {
                    // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
                    $field->defaultValue = GFCommon::encode_merge_tag( $value );
                    // Gravity Forms replaces merge tags in default values.
                    if ( 'reg_username_field' === $meta_key ) {
                        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
                        $field->cssClass .= ' gofrm-readonly';
                        // Gravity Forms doesn't have a simple 'readonly' property that works on all fields via object.
                        // We'll handle it via JS or by filtering the field content if needed.
                    }
                }
            }
        }
        unset($field);
        return $form;
    }

    /**
     * Handle forum entity creation after form submission.
     *
     * @param array $entry The entry data.
     * @param array $form  The form data.
     */
    public function after_submission( $entry, $form ) {
        // Always try to capture request-based context for later (e.g. workflow steps)
        $this->repository->maybe_capture_request_context( $entry, $form );
        // Check if this form is assigned to any forum context.
        $assignments = $this->get_form_assignments_by_id( (int) $form['id'] );
        if ( empty( $assignments ) ) {
            return;
        }
        foreach ( $assignments as $assignment ) {
            $form_type = $assignment['form_type'];
            $result = $this->process_entity_creation(
                $form_type,
                $entry,
                $form,
                $assignment
            );
            $this->processing_results[] = [
                'assignment_id' => (int) ($assignment['id'] ?? 0),
                'form_id'       => (int) ($form['id'] ?? 0),
                'action_type'   => $form_type,
                'name'          => 'Assignment',
                'status'        => ( is_wp_error( $result ) ? 'failed' : 'success' ),
                'error'         => ( is_wp_error( $result ) ? $result->get_error_message() : '' ),
                'error_code'    => ( is_wp_error( $result ) ? (string) $result->get_error_code() : '' ),
            ];
        }
        $this->maybe_add_processing_summary_note( $entry, $form );
    }

    /**
     * Register custom notification events.
     *
     * @param array $events The existing events.
     * @param array $form   The form object.
     * @return array
     */
    public function notification_events( $events, $form ) {
        return $events;
    }

    /**
     * Shared logic for processing entity creation from both assignments and feeds.
     *
     * @param string $action_type The type of action (topic, reply, login, register).
     * @param array  $entry       The entry object.
     * @param array  $form        The form object.
     * @param array  $meta        The metadata (from feed or assignment).
     * @return int|bool|WP_Error
     */
    protected function process_entity_creation(
        $action_type,
        $entry,
        $form,
        $meta = []
    ) {
        if ( 'topic' === $action_type ) {
            return $this->repository->create_topic_from_entry( $entry, $form, $meta );
        } elseif ( 'reply' === $action_type ) {
            return $this->repository->create_post_from_entry( $entry, $form, $meta );
        } elseif ( $this->is_global_only_form_type( $action_type ) ) {
            // Convert feed meta to assignment structure if needed.
            $assignment = $meta;
            if ( isset( $meta['actionType'] ) ) {
                $assignment = $this->convert_meta_to_assignment( (int) ($form['id'] ?? 0), $action_type, $meta );
            }
            if ( 'login' === $action_type ) {
                return $this->handle_login( $entry, $assignment );
            }
            return $this->handle_registration( $entry, $assignment );
        }
        return new WP_Error('invalid_action_type', 'Invalid action type');
    }

    /**
     * Standard process_feed method for compatibility with Gravity Flow and delayed processing.
     *
     * @param array $feed  The feed object.
     * @param array $entry The entry object.
     * @param array $form  The form object.
     * @return bool|WP_Error
     */
    public function process_feed( $feed, $entry, $form ) {
        if ( !is_array( $feed ) || !is_array( $entry ) || !is_array( $form ) ) {
            return new WP_Error('invalid_feed_data', 'Invalid forum feed data.');
        }
        return false;
    }

    /**
     * Add a single note summarizing processing outcomes for the current form.
     *
     * @param array $entry                     The entry object.
     * @param array $form                      The form object.
     * @param bool  $always_add_note           Whether to always add a note, even with no failures.
     * @param bool  $include_premium_feed_gaps Whether to include skipped/delayed premium feed states.
     * @param bool  $is_workflow               Whether this is a workflow step.
     * @return void
     */
    private function maybe_add_processing_summary_note(
        $entry,
        $form,
        $always_add_note = false,
        $include_premium_feed_gaps = false,
        $is_workflow = false
    ) {
        $form_id = (int) ($form['id'] ?? 0);
        if ( !$form_id ) {
            return;
        }
        $notes = [];
        $has_failed_result = false;
        $has_skipped_state = false;
        foreach ( $this->processing_results as $result ) {
            if ( (int) ($result['form_id'] ?? 0) !== $form_id ) {
                continue;
            }
            $status = ( 'success' === ($result['status'] ?? '') ? 'Processed' : 'Failed' );
            $error = ( !empty( $result['error'] ) ? ' (' . $result['error'] . ')' : '' );
            $name = $result['name'] ?? 'Unnamed Processing';
            $notes[] = "{$name}: {$status}{$error}";
            if ( 'failed' === ($result['status'] ?? '') ) {
                $has_failed_result = true;
            }
        }
        if ( $include_premium_feed_gaps ) {
            $feeds = $this->get_feeds( $form_id );
            foreach ( $feeds as $feed ) {
                if ( !$feed['is_active'] ) {
                    continue;
                }
                $feed_id = $feed['id'];
                $found = false;
                foreach ( $this->processing_results as $result ) {
                    if ( (int) ($result['form_id'] ?? 0) === $form_id && (string) ($result['feed_id'] ?? '') === (string) $feed_id ) {
                        $found = true;
                        break;
                    }
                }
                if ( $found ) {
                    continue;
                }
                $name = $feed['meta']['feedName'] ?? 'Unnamed Feed';
                if ( !$this->is_feed_condition_met( $feed, $form, $entry ) ) {
                    $notes[] = "{$name}: Skipped (Condition not met)";
                } else {
                    $notes[] = "{$name}: Delayed (Workflow Pending)";
                }
                $has_skipped_state = true;
            }
        }
        if ( empty( $notes ) ) {
            return;
        }
        if ( !$always_add_note && !$has_failed_result && !$has_skipped_state ) {
            return;
        }
        if ( $is_workflow ) {
            $note_type = 'gravityflow';
        } else {
            $note_type = 'user';
            // default value
        }
        GFAPI::add_note(
            $entry['id'],
            0,
            'GravityOps Forum',
            "Feed Processing Summary:\n" . implode( "\n", $notes ),
            $note_type
        );
    }

    /**
     * Handles profile update for logged-in users.
     *
     * @param array $entry The form entry data.
     * @param array $assignment The assignment metadata.
     */
    protected function handle_profile_update( $entry, $assignment ) {
        $user_id = get_current_user_id();
        $meta = $assignment['meta'];
        if ( !$user_id ) {
            return new WP_Error('not_logged_in', 'You must be logged in to update your profile.');
        }
        $user_data = [
            'ID' => (string) $user_id,
        ];
        if ( isset( $meta['reg_email_field'] ) ) {
            $user_data['user_email'] = rgar( $entry, (string) $meta['reg_email_field'] );
        }
        if ( isset( $meta['reg_nickname_field'] ) ) {
            $user_data['nickname'] = rgar( $entry, (string) $meta['reg_nickname_field'] );
        }
        if ( isset( $meta['reg_display_name_field'] ) ) {
            $user_data['display_name'] = rgar( $entry, (string) $meta['reg_display_name_field'] );
        }
        $password = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['password_field'] ?? '') ) );
        if ( $password ) {
            $user_data['user_pass'] = $password;
        }
        $result = wp_update_user( $user_data );
        return ( is_wp_error( $result ) ? $result : true );
    }

    /**
     * Change confirmation to a redirect for forum forms.
     *
     * @param mixed $confirmation The confirmation message or array.
     * @param array $form         The form data.
     * @param array $entry        The entry data.
     *
     * @return mixed
     */
    public function change_confirmation( $confirmation, $form, $entry ) {
        if ( !is_array( $form ) || !is_array( $entry ) ) {
            return $confirmation;
        }
        $form_id = (int) rgar( $form, 'id' );
        $processed_form_type = $this->get_processed_form_type_for_confirmation( $form_id );
        $assignment = null;
        foreach ( $this->processing_results as $result ) {
            if ( (int) rgar( $result, 'form_id' ) === $form_id && rgar( $result, 'action_type' ) === $processed_form_type && is_array( rgar( $result, 'assignment' ) ) ) {
                $assignment = rgar( $result, 'assignment' );
                break;
            }
        }
        if ( !$assignment ) {
            $assignment = $this->get_form_assignment_by_id( $form_id, $processed_form_type );
        }
        if ( !$assignment ) {
            return $confirmation;
        }
        $any_success = false;
        $any_failed = false;
        $first_error = '';
        $first_error_code = '';
        foreach ( $this->processing_results as $res ) {
            if ( (int) ($res['form_id'] ?? 0) !== $form_id ) {
                continue;
            }
            $status = $res['status'] ?? '';
            if ( 'success' === $status ) {
                $any_success = true;
            } elseif ( 'failed' === $status ) {
                $any_failed = true;
                $first_error = ( $first_error ?: (string) ($res['error'] ?? '') );
                $first_error_code = ( $first_error_code ?: (string) ($res['error_code'] ?? '') );
            }
        }
        $resolved_form_type = ( $processed_form_type ?: $assignment['form_type'] ?? '' );
        $notice = '';
        if ( $any_success ) {
            $is_skipped = false;
        } elseif ( $any_failed ) {
            $notice = 'failed';
            $is_skipped = false;
        } else {
            $is_skipped = false;
        }
        $entry_id = rgar( $entry, 'id' );
        $default_url = home_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) );
        $fallback_url = wp_validate_redirect( (string) wp_get_referer(), $default_url );
        $fallback_url = wp_sanitize_redirect( $fallback_url );
        // 1. Explicit redirect requested via param.
        $raw_redirect = sanitize_text_field( wp_unslash( $_GET['gofrm_redirect'] ?? '' ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( '' !== $raw_redirect ) {
            $url = wp_validate_redirect( $raw_redirect, $fallback_url );
            $url = wp_sanitize_redirect( $url );
            if ( $notice ) {
                $notice_args = [
                    'gofrm_notice' => $notice,
                    'gofrm_eid'    => $entry_id,
                ];
                if ( in_array( $resolved_form_type, ['login', 'register'], true ) ) {
                    $notice_args['gofrm_auth'] = $resolved_form_type;
                }
                $url = add_query_arg( $notice_args, $url );
                if ( $first_error ) {
                    $url = add_query_arg( [
                        'gofrm_err' => $first_error,
                    ], $url );
                }
                if ( $first_error_code ) {
                    $url = add_query_arg( [
                        'gofrm_err_code' => $first_error_code,
                    ], $url );
                }
            } elseif ( $is_skipped ) {
                $url = add_query_arg( [
                    'gofrm_notice' => 'skipped',
                    'gofrm_eid'    => $entry_id,
                ], $url );
            }
            return [
                'redirect' => $url,
            ];
        }
        // 2. Success: Redirect to the new content (topics/replies).
        if ( !$notice && !$is_skipped && $entry_id ) {
            $forum_id = gform_get_meta( $entry_id, self::PREFIX . 'forum_id' );
            if ( 'topic' === $resolved_form_type && $forum_id ) {
                $forum = $this->repository->get_forum_by_id( $forum_id );
                if ( $forum ) {
                    return [
                        'redirect' => $this->get_forum_url( 'topic', [
                            'forum_slug' => $forum['slug'],
                            'topic_id'   => $entry_id,
                        ] ),
                    ];
                }
            } elseif ( 'reply' === $resolved_form_type ) {
                $topic_id = gform_get_meta( $entry_id, self::PREFIX . 'topic_id' );
                if ( $topic_id ) {
                    $forum = $this->repository->get_forum_by_id( $forum_id );
                    if ( $forum ) {
                        $url = $this->get_forum_url( 'topic', [
                            'forum_slug' => $forum['slug'],
                            'topic_id'   => $topic_id,
                        ] );
                        return [
                            'redirect' => $url . '#gofrm-post-' . $entry_id,
                        ];
                    }
                }
            }
        }
        // 3. Fallback/Failed/Skipped: Redirect to referrer.
        $url = remove_query_arg( [
            'gofrm_notice',
            'gofrm_eid',
            'gofrm_err',
            'gofrm_err_code',
            'gofrm_auth'
        ], $fallback_url );
        if ( $notice ) {
            $notice_args = [
                'gofrm_notice' => $notice,
                'gofrm_eid'    => $entry_id,
            ];
            if ( in_array( $resolved_form_type, ['login', 'register'], true ) ) {
                $notice_args['gofrm_auth'] = $resolved_form_type;
            }
            $url = add_query_arg( $notice_args, $url );
            if ( $first_error ) {
                $url = add_query_arg( [
                    'gofrm_err' => $first_error,
                ], $url );
            }
            if ( $first_error_code ) {
                $url = add_query_arg( [
                    'gofrm_err_code' => $first_error_code,
                ], $url );
            }
        } elseif ( $is_skipped ) {
            $url = add_query_arg( [
                'gofrm_notice' => 'skipped',
                'gofrm_eid'    => $entry_id,
            ], $url );
        }
        return [
            'redirect' => $url,
        ];
    }

    /**
     * Render forum notices if present in the URL.
     *
     * @return void
     */
    public function render_notices() {
        $notice = sanitize_text_field( wp_unslash( $_GET['gofrm_notice'] ?? '' ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( !$notice ) {
            return;
        }
        $message = '';
        $type = 'info';
        switch ( $notice ) {
            case 'failed':
                $error = sanitize_text_field( wp_unslash( $_GET['gofrm_err'] ?? '' ) );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $error_code = sanitize_key( wp_unslash( $_GET['gofrm_err_code'] ?? '' ) );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $entry_id = absint( wp_unslash( $_GET['gofrm_eid'] ?? 0 ) );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $context = [
                    'raw_error'  => $error,
                    'error_code' => $error_code,
                    'entry_id'   => $entry_id,
                    'notice'     => $notice,
                ];
                $message = apply_filters( 'gofrm_failed_notice_message', 'We could not complete your request. Please try again.', $context );
                $type = apply_filters( 'gofrm_failed_notice_type', 'error', $context );
                if ( !is_string( $type ) || '' === trim( $type ) ) {
                    $type = 'error';
                }
                $type = sanitize_html_class( $type );
                if ( '' === $type ) {
                    $type = 'error';
                }
                break;
            case 'skipped':
                $message = 'Your submission was received but did not meet the criteria to be posted immediately. Our moderators will review it shortly.';
                $entry_id = absint( wp_unslash( $_GET['gofrm_eid'] ?? 0 ) );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $entry = ( $entry_id ? GFAPI::get_entry( $entry_id ) : null );
                $form = ( $entry ? GFAPI::get_form( $entry['form_id'] ) : null );
                $message = apply_filters(
                    'gofrm_skipped_feed_message',
                    $message,
                    $form,
                    $entry
                );
                $type = 'warning';
                break;
            case 'permission_denied':
                $message = 'You do not have permission to view this content.';
                $type = 'error';
                break;
            case 'logged_out':
                $message = 'You are now logged out.';
                break;
        }
        if ( !is_string( $message ) || '' === trim( $message ) ) {
            return;
        }
        printf( '<div class="gofrm-notice gofrm-notice-%s is-dismissible" data-auto-dismiss="30000">
				<p>%s</p>
				<button type="button" class="gofrm-notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button>
			</div>', esc_attr( $type ), wp_kses_post( $message ) );
    }

    /**
     * Get form assignment by form ID.
     *
     * @param int    $form_id   The form ID.
     * @param string $form_type Optional form type to target.
     * @return array|null
     */
    public function get_form_assignment_by_id( $form_id, $form_type = '' ) {
        $assignments = ( $form_type ? $this->get_form_assignments_by_type( $form_id, $form_type ) : $this->get_form_assignments_by_id( $form_id ) );
        return ( !empty( $assignments ) ? $assignments[0] : null );
    }

    /**
     * Get all form assignments for a specific form ID.
     *
     * @param int $form_id The form ID.
     * @return array
     */
    public function get_form_assignments_by_id( $form_id ) {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        // Fail-safe if table is not created yet
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            return [];
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE form_id = %d", $form_id ), ARRAY_A );
        if ( !empty( $rows ) ) {
            foreach ( $rows as &$row ) {
                $row['meta'] = ( json_decode( (string) $row['meta_json'], true ) ?: [] );
            }
        }
        return $rows;
    }

    /**
     * Get form assignments by form ID and type.
     *
     * @param int          $form_id   The form ID.
     * @param string|array $form_type The action type.
     *
     * @return array
     */
    public function get_form_assignments_by_type( $form_id, $form_type ) {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        // Fail-safe if table is not created yet.
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            return [];
        }
        $types = ( is_array( $form_type ) ? $form_type : [$form_type] );
        $placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE form_id = %d AND form_type IN ({$placeholders})", array_merge( [$form_id], $types ) ), ARRAY_A );
        if ( !empty( $rows ) ) {
            foreach ( $rows as &$row ) {
                $row['meta'] = ( json_decode( (string) $row['meta_json'], true ) ?: [] );
            }
        }
        return $rows;
    }

    /**
     * Convert feed meta to assignment structure.
     *
     * @param int    $form_id     The form ID.
     * @param string $action_type The action type.
     * @param array  $meta        The feed meta.
     *
     * @return array
     */
    public function convert_meta_to_assignment( $form_id, $action_type, $meta ) {
        $context = $this->get_normalized_context_for_form_type( $action_type, $meta['entity_type'] ?? 'global', $meta['entity_id'] ?? 0 );
        $config = $this->get_form_config();
        $mappings = $config[$action_type]['mappings'] ?? [];
        $raw_meta = array_map( function ( $m ) use($meta) {
            return $meta[$m['feed_setting']] ?? '';
        }, $mappings );
        $assignment_meta = $this->normalize_assignment_meta_for_form_type( $action_type, $raw_meta );
        return [
            'form_id'     => (int) $form_id,
            'form_type'   => $action_type,
            'entity_type' => $context['entity_type'],
            'entity_id'   => $context['entity_id'],
            'meta'        => $assignment_meta,
        ];
    }

    /**
     * Build a safe login validation message and expose details through a filter.
     *
     * @param WP_Error $user_error The authentication error object.
     * @param array    $form       The form object.
     * @param array    $assignment The assignment configuration.
     * @return string
     */
    private function get_login_validation_message( $user_error, $form, $assignment ) {
        $error_code = (string) $user_error->get_error_code();
        $raw_error = $user_error->get_error_message();
        $default_message = ( in_array( $error_code, [
            'invalid_username',
            'invalid_email',
            'incorrect_password',
            'invalidcombo'
        ], true ) ? 'Invalid username/email or password.' : 'Unable to sign in. Please check your details and try again.' );
        $message = apply_filters( 'gofrm_login_validation_message', $default_message, [
            'raw_error'  => $raw_error,
            'error_code' => $error_code,
            'form_id'    => (int) ($form['id'] ?? 0),
            'assignment' => $assignment,
        ] );
        if ( !is_string( $message ) || '' === trim( $message ) ) {
            return $default_message;
        }
        return $message;
    }

    /**
     * Validate login or registration form submissions.
     *
     * @param array $validation_result The validation result.
     * @return array
     */
    public function validate_login_registration( $validation_result ) {
        $form = $validation_result['form'];
        $assignments = $this->get_form_assignments_by_type( (int) $form['id'], ['login', 'register'] );
        if ( empty( $assignments ) ) {
            return $validation_result;
        }
        foreach ( $assignments as $assignment ) {
            $meta = $assignment['meta'];
            if ( 'login' === $assignment['form_type'] ) {
                $username = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['login_username_field'] ?? '') ) );
                $password = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['password_field'] ?? '') ) );
                if ( empty( $username ) || empty( $password ) ) {
                    continue;
                }
                $user = wp_authenticate( $username, $password );
                if ( is_wp_error( $user ) ) {
                    $validation_result['is_valid'] = false;
                    $validation_message = $this->get_login_validation_message( $user, $form, $assignment );
                    foreach ( $form['fields'] as $field ) {
                        if ( (string) $field->id === (string) $meta['login_username_field'] ) {
                            $field->failed_validation = true;
                            $field->validation_message = $validation_message;
                            break;
                        }
                    }
                }
            } else {
                $username = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['reg_username_field'] ?? '') ) );
                $email = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['reg_email_field'] ?? '') ) );
                if ( empty( $username ) || empty( $email ) ) {
                    continue;
                }
                if ( username_exists( $username ) ) {
                    $existing_user = get_user_by( 'login', $username );
                    $is_profile = is_user_logged_in() && apply_filters( 'gofrm_enable_profile_editing', true );
                    if ( !$is_profile || $existing_user && wp_get_current_user()->ID !== $existing_user->ID ) {
                        $validation_result['is_valid'] = false;
                        foreach ( $form['fields'] as $field ) {
                            if ( (string) $field->id === (string) $meta['reg_username_field'] ) {
                                $field->failed_validation = true;
                                $field->validation_message = 'This username is already taken.';
                                break;
                            }
                        }
                    }
                }
                if ( email_exists( $email ) ) {
                    $existing_user = get_user_by( 'email', $email );
                    $is_profile = is_user_logged_in() && apply_filters( 'gofrm_enable_profile_editing', true );
                    if ( !$is_profile || $existing_user && wp_get_current_user()->ID !== $existing_user->ID ) {
                        $validation_result['is_valid'] = false;
                        foreach ( $form['fields'] as $field ) {
                            if ( (string) $field->id === (string) $meta['reg_email_field'] ) {
                                $field->failed_validation = true;
                                $field->validation_message = 'This email address is already registered.';
                                break;
                            }
                        }
                    }
                }
            }
        }
        $validation_result['form'] = $form;
        return $validation_result;
    }

    /**
     * Handles user login based on form entry and assignment configuration.
     *
     * @param array $entry The entry data submitted via the form.
     * @param array $assignment The assignment configuration, containing meta information for login fields.
     *
     * @return WP_Error|true
     */
    protected function handle_login( $entry, $assignment ) {
        $meta = $assignment['meta'];
        $username = rgar( $entry, (string) ($meta['login_username_field'] ?? '') );
        $password = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['password_field'] ?? '') ) );
        if ( !$username || !$password ) {
            return new WP_Error('missing_login_credentials', 'Missing username or password field mapping.');
        }
        $creds = [
            'user_login'    => $username,
            'user_password' => $password,
            'remember'      => true,
        ];
        $user = wp_signon( $creds, is_ssl() );
        return ( is_wp_error( $user ) ? $user : true );
    }

    /**
     * Handles user registration based on the provided entry data and assignment metadata.
     *
     * @param array $entry The form entry data submitted by the user.
     * @param array $assignment The assignment metadata, including user registration settings and field mappings.
     *
     * @return int|true|WP_Error
     */
    protected function handle_registration( $entry, $assignment ) {
        $meta = $assignment['meta'];
        $username = rgar( $entry, (string) ($meta['reg_username_field'] ?? '') );
        $email = rgar( $entry, (string) ($meta['reg_email_field'] ?? '') );
        $password = rgpost( 'input_' . str_replace( '.', '_', (string) ($meta['password_field'] ?? '') ) );
        $nickname = rgar( $entry, (string) ($meta['reg_nickname_field'] ?? '') );
        $display_name = rgar( $entry, (string) ($meta['reg_display_name_field'] ?? '') );
        if ( !$username || !$email || !$password ) {
            return new WP_Error('missing_registration_fields', 'Missing registration field mapping.');
        }
        if ( is_user_logged_in() && apply_filters( 'gofrm_enable_profile_editing', true ) ) {
            return $this->handle_profile_update( $entry, $assignment );
        }
        self::$is_processing_registration = true;
        $user_id = wp_insert_user( [
            'user_login'   => $username,
            'user_email'   => $email,
            'user_pass'    => $password,
            'nickname'     => $nickname,
            'display_name' => $display_name,
            'role'         => 'subscriber',
        ] );
        self::$is_processing_registration = false;
        if ( is_wp_error( $user_id ) ) {
            return $user_id;
        }
        clean_user_cache( $user_id );
        wp_clear_auth_cookie();
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true );
        $user = get_user_by( 'id', $user_id );
        if ( $user instanceof WP_User ) {
            do_action( 'wp_login', $user->user_login, $user );
        }
        return true;
    }

    /**
     * Optionally suppresses the new user notification email.
     *
     * @param array $wp_new_user_notification_email The email data to be sent for the new user notification.
     *
     * @return array The potentially modified email data.
     */
    public function suppress_new_user_notification_email( $wp_new_user_notification_email ) {
        // If we are currently processing a registration form, we suppress this.
        if ( self::$is_processing_registration ) {
            return [
                'to'      => '',
                'subject' => '',
                'message' => '',
                'headers' => '',
            ];
        }
        return $wp_new_user_notification_email;
    }

    /**
     * Suppress the new user notification boolean for WP 6.1+.
     *
     * @param bool $send Whether to send the email.
     * @return bool
     */
    public function suppress_new_user_notification_boolean( $send ) {
        if ( self::$is_processing_registration ) {
            return false;
        }
        return $send;
    }

    /**
     * Define the database tables for the forum.
     *
     * @return array
     */
    public function database_config() {
        return [
            'tables' => [
                $this->get_board_table_name()           => [
                    'name'        => $this->get_board_table_name(),
                    'columns'     => [
                        [
                            'name'              => 'id',
                            'type'              => 'bigint(20) unsigned',
                            'is_auto_increment' => true,
                        ],
                        [
                            'name'        => 'name',
                            'type'        => 'varchar(255)',
                            'is_nullable' => false,
                        ],
                        [
                            'name'        => 'slug',
                            'type'        => 'varchar(255)',
                            'is_nullable' => false,
                        ],
                        [
                            'name' => 'description',
                            'type' => 'text',
                        ],
                        [
                            'name'    => 'status',
                            'type'    => 'varchar(50)',
                            'default' => 'active',
                        ],
                        [
                            'name' => 'created_at',
                            'type' => 'datetime',
                        ]
                    ],
                    'primary_key' => 'id',
                    'keys'        => [[
                        'name' => 'slug',
                        'type' => 'unique',
                    ]],
                ],
                $this->get_forum_table_name()           => [
                    'name'        => $this->get_forum_table_name(),
                    'columns'     => [
                        [
                            'name'              => 'id',
                            'type'              => 'bigint(20) unsigned',
                            'is_auto_increment' => true,
                        ],
                        [
                            'name'        => 'board_id',
                            'type'        => 'bigint(20) unsigned',
                            'is_nullable' => false,
                        ],
                        [
                            'name'    => 'parent_id',
                            'type'    => 'bigint(20) unsigned',
                            'default' => 0,
                        ],
                        [
                            'name'        => 'name',
                            'type'        => 'varchar(255)',
                            'is_nullable' => false,
                        ],
                        [
                            'name'        => 'slug',
                            'type'        => 'varchar(255)',
                            'is_nullable' => false,
                        ],
                        [
                            'name' => 'description',
                            'type' => 'text',
                        ],
                        [
                            'name'    => 'sort_order',
                            'type'    => 'int(11)',
                            'default' => 0,
                        ],
                        [
                            'name'    => 'layout',
                            'type'    => 'varchar(50)',
                            'default' => 'extended',
                        ],
                        [
                            'name'    => 'access_id',
                            'type'    => 'bigint(20) unsigned',
                            'default' => 0,
                        ],
                        [
                            'name'    => 'topic_access_id',
                            'type'    => 'bigint(20) unsigned',
                            'default' => 0,
                        ],
                        [
                            'name'    => 'status',
                            'type'    => 'varchar(50)',
                            'default' => 'active',
                        ],
                        [
                            'name'    => 'topics_per_page',
                            'type'    => 'int(11)',
                            'default' => 20,
                        ],
                        [
                            'name'    => 'auto_close_days',
                            'type'    => 'int(11)',
                            'default' => 0,
                        ],
                        [
                            'name'    => 'auto_move_days',
                            'type'    => 'int(11)',
                            'default' => 0,
                        ],
                        [
                            'name'    => 'auto_move_forum_id',
                            'type'    => 'bigint(20) unsigned',
                            'default' => 0,
                        ],
                        [
                            'name'    => 'auto_age_from',
                            'type'    => 'varchar(20)',
                            'default' => 'activity',
                        ]
                    ],
                    'primary_key' => 'id',
                    'keys'        => [[
                        'name' => 'board_id',
                    ], [
                        'name' => 'parent_id',
                    ], [
                        'name' => 'slug',
                    ]],
                ],
                $this->get_access_table_name()          => [
                    'name'        => $this->get_access_table_name(),
                    'columns'     => [
                        [
                            'name'              => 'id',
                            'type'              => 'bigint(20) unsigned',
                            'is_auto_increment' => true,
                        ],
                        [
                            'name'        => 'name',
                            'type'        => 'varchar(255)',
                            'is_nullable' => false,
                        ],
                        [
                            'name' => 'caps_json',
                            'type' => 'text',
                        ],
                        [
                            'name' => 'slug',
                            'type' => 'varchar(100)',
                        ],
                        [
                            'name'        => 'is_builtin',
                            'type'        => 'tinyint(1)',
                            'is_nullable' => false,
                            'default'     => 0,
                        ],
                        [
                            'name'        => 'all_forums',
                            'type'        => 'tinyint(1)',
                            'is_nullable' => false,
                            'default'     => 0,
                        ]
                    ],
                    'primary_key' => 'id',
                    'keys'        => [[
                        'name' => 'slug',
                        'type' => 'unique',
                    ]],
                ],
                $this->get_access_map_table_name()      => [
                    'name'        => $this->get_access_map_table_name(),
                    'columns'     => [[
                        'name'              => 'id',
                        'type'              => 'bigint(20) unsigned',
                        'is_auto_increment' => true,
                    ], [
                        'name'        => 'access_id',
                        'type'        => 'bigint(20) unsigned',
                        'is_nullable' => false,
                    ], [
                        'name'        => 'wp_role',
                        'type'        => 'varchar(50)',
                        'is_nullable' => false,
                    ]],
                    'primary_key' => 'id',
                    'keys'        => [[
                        'name' => 'access_id',
                    ], [
                        'name' => 'wp_role',
                    ]],
                ],
                $this->get_form_assignment_table_name() => [
                    'name'        => $this->get_form_assignment_table_name(),
                    'columns'     => [
                        [
                            'name'              => 'id',
                            'type'              => 'bigint(20) unsigned',
                            'is_auto_increment' => true,
                        ],
                        [
                            'name'        => 'entity_type',
                            'type'        => 'varchar(20)',
                            'is_nullable' => false,
                        ],
                        [
                            'name'    => 'entity_id',
                            'type'    => 'bigint(20) unsigned',
                            'default' => 0,
                        ],
                        [
                            'name'        => 'form_type',
                            'type'        => 'varchar(20)',
                            'is_nullable' => false,
                        ],
                        [
                            'name'        => 'form_id',
                            'type'        => 'bigint(20) unsigned',
                            'is_nullable' => false,
                        ],
                        [
                            'name' => 'meta_json',
                            'type' => 'text',
                        ],
                        [
                            'name'        => 'feed_id',
                            'type'        => 'bigint(20) unsigned',
                            'is_nullable' => false,
                            'default'     => 0,
                        ]
                    ],
                    'primary_key' => 'id',
                    'keys'        => [
                        [
                            'name' => 'entity_type',
                        ],
                        [
                            'name' => 'entity_id',
                        ],
                        [
                            'name' => 'feed_id',
                        ],
                        [
                            'name' => 'entity_assignment_form',
                            'type' => 'unique_entity_assignment_form',
                        ]
                    ],
                ],
                $this->get_subscription_table_name()    => [
                    'name'        => $this->get_subscription_table_name(),
                    'columns'     => [
                        [
                            'name'              => 'id',
                            'type'              => 'bigint(20) unsigned',
                            'is_auto_increment' => true,
                        ],
                        [
                            'name'        => 'user_id',
                            'type'        => 'bigint(20) unsigned',
                            'is_nullable' => false,
                        ],
                        [
                            'name'        => 'entity_id',
                            'type'        => 'bigint(20) unsigned',
                            'is_nullable' => false,
                        ],
                        [
                            'name'        => 'entity_type',
                            'type'        => 'varchar(20)',
                            'is_nullable' => false,
                        ],
                        [
                            'name' => 'created_at',
                            'type' => 'datetime',
                        ]
                    ],
                    'primary_key' => 'id',
                    'keys'        => [
                        [
                            'name' => 'user_id',
                        ],
                        [
                            'name' => 'entity_type',
                        ],
                        [
                            'name' => 'entity_id',
                        ],
                        [
                            'name'    => 'entity',
                            'columns' => ['entity_type', 'entity_id'],
                        ]
                    ],
                ],
            ],
        ];
    }

    /**
     * Get the subscription table name.
     *
     * @return string
     */
    public function get_subscription_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::SITE_TABLES['subscription'];
    }

    /**
     * Get the board table name.
     *
     * @return string
     */
    public function get_board_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::SITE_TABLES['board'];
    }

    /**
     * Get configuration errors.
     *
     * @return array
     */
    public function get_configuration_errors() {
        $errors = [];
        // 1. Form Mappings.
        $global_topic = $this->get_assigned_form( 'topic' );
        if ( !$global_topic || 'global' !== ($global_topic['entity_type'] ?? '') ) {
            $errors[] = [
                'id'      => 'no_global_topic_form',
                'message' => 'No global <strong>Topic Form</strong> mapped. Forums without specific topic forms will not be able to accept new topics.',
                'tab'     => 'forms',
            ];
        }
        $global_reply = $this->get_assigned_form( 'reply' );
        if ( !$global_reply || 'global' !== ($global_reply['entity_type'] ?? '') ) {
            $errors[] = [
                'id'      => 'no_global_reply_form',
                'message' => 'No global <strong>Reply Form</strong> mapped. Topics without specific reply forms will not be able to accept replies.',
                'tab'     => 'forms',
            ];
        }
        $global_login = $this->get_assigned_form( 'login' );
        if ( !$global_login ) {
            $errors[] = [
                'id'      => 'no_login_form',
                'message' => 'No <strong>Login Form</strong> mapped. Users will not be able to log in via the forum interface.',
                'tab'     => 'forms',
            ];
        }
        $global_register = $this->get_assigned_form( 'register' );
        if ( !$global_register ) {
            $errors[] = [
                'id'      => 'no_registration_form',
                'message' => 'No <strong>Registration Form</strong> mapped. New users will not be able to register via the forum interface.',
                'tab'     => 'forms',
            ];
        }
        // 2. Forum/Board Structure.
        $forums = $this->repository->get_forums();
        foreach ( $forums as $forum ) {
            if ( empty( $forum['board_id'] ) ) {
                $errors[] = [
                    'id'      => 'forum_no_board_' . $forum['id'],
                    'message' => sprintf( 'Forum "<strong>%s</strong>" is not assigned to any board and may not be visible.', esc_html( $forum['name'] ) ),
                    'tab'     => 'forums',
                ];
            }
            // Check if this forum has forms if globals are missing.
            if ( !$global_topic ) {
                $forum_topic = $this->get_assigned_form( 'topic', $forum['id'] );
                if ( !$forum_topic || 'forum' !== $forum_topic['entity_type'] && 'board' !== $forum_topic['entity_type'] ) {
                    $errors[] = [
                        'id'      => 'forum_no_topic_form_' . $forum['id'],
                        'message' => sprintf( 'No Topic Form mapped for forum "<strong>%s</strong>" and no global topic form exists.', esc_html( $forum['name'] ) ),
                        'tab'     => 'forms',
                    ];
                }
            }
            if ( !$global_reply ) {
                $forum_reply = $this->get_assigned_form( 'reply', $forum['id'] );
                if ( !$forum_reply || 'forum' !== $forum_reply['entity_type'] && 'board' !== $forum_reply['entity_type'] ) {
                    $errors[] = [
                        'id'      => 'forum_no_reply_form_' . $forum['id'],
                        'message' => sprintf( 'No Reply Form mapped for forum "<strong>%s</strong>" and no global reply form exists.', esc_html( $forum['name'] ) ),
                        'tab'     => 'forms',
                    ];
                }
            }
        }
        // 3. URL Settings.
        $enable_rewrites = $this->get_plugin_setting( 'enable_rewrites' ) !== '0';
        if ( !$enable_rewrites ) {
            // Rewrites disabled, check if shortcodes exist.
            $has_shortcode = false;
            foreach ( [
                'index',
                'forum',
                'topic',
                'profile'
            ] as $type ) {
                if ( $this->get_discovered_page_id( $type ) || $this->get_plugin_setting( "forum_{$type}_page_id" ) ) {
                    $has_shortcode = true;
                    break;
                }
            }
            if ( !$has_shortcode ) {
                $errors[] = [
                    'id'      => 'no_shortcodes_detected',
                    'message' => 'Custom Rewrites are disabled, and no pages with forum shortcodes have been detected. The forum will not be accessible.',
                    'tab'     => 'settings',
                ];
            }
        }
        return $errors;
    }

    /**
     * Display a global admin notice for configuration errors.
     */
    public function display_global_admin_notices() {
        if ( !current_user_can( 'manage_options' ) && !current_user_can( $this->_capabilities[0] ) ) {
            return;
        }
        // Do not display the global notice on the plugin's own menu pages where persistent notices are shown.
        $current_page = ( isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( $this->_slug === $current_page ) {
            return;
        }
        $errors = $this->get_configuration_errors();
        if ( empty( $errors ) ) {
            return;
        }
        $user_id = get_current_user_id();
        if ( get_transient( self::PREFIX . 'dismissed_global_notice_' . $user_id ) ) {
            return;
        }
        $settings_url = add_query_arg( [
            'page' => $this->_slug,
        ], admin_url( 'admin.php' ) );
        echo '<div class="notice notice-error is-dismissible gofrm-global-notice" data-notice-id="global_errors">';
        echo '<p><strong>GravityOps Forum:</strong> Several configuration issues were detected that may prevent the forum from functioning correctly. <a href="' . esc_url( $settings_url ) . '">Go to settings to review and fix them.</a></p>';
        echo '</div>';
    }

    /**
     * Display persistent notices at the top of the plugin menu pages.
     */
    public function display_persistent_notices() {
        $errors = $this->get_configuration_errors();
        if ( empty( $errors ) ) {
            return;
        }
        echo '<div class="notice notice-warning" style="margin-top: 20px;">';
        echo '<p><strong>GravityOps Forum Configuration Warnings:</strong></p>';
        echo '<ul>';
        foreach ( $errors as $error ) {
            $url = add_query_arg( [
                'page' => $this->_slug,
                'tab'  => $error['tab'],
            ], admin_url( 'admin.php' ) );
            echo '<li>' . wp_kses_post( $error['message'] ) . ' <a href="' . esc_url( $url ) . '">Fix this</a></li>';
        }
        echo '</ul>';
        echo '</div>';
    }

    /**
     * Get the forum table name.
     *
     * @return string
     */
    public function get_forum_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::SITE_TABLES['forum'];
    }

    /**
     * Get the access table name.
     *
     * @return string
     */
    public function get_access_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::SITE_TABLES['access'];
    }

    /**
     * Get the access map table name.
     *
     * @return string
     */
    public function get_access_map_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::SITE_TABLES['access_map'];
    }

    /**
     * Get the form assignment table name.
     *
     * @return string
     */
    public function get_form_assignment_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::SITE_TABLES['form_assignment'];
    }

    /**
     * Create default access sets if none exist.
     */
    public function maybe_create_default_access_sets() {
        global $wpdb;
        $table = $this->get_access_table_name();
        // Ensure table exists before inserting defaults.
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            return;
        }
        $existing = $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( (int) $existing > 0 ) {
            return;
        }
        // Tables older than schema 1 have no slug or is_builtin yet; the upgrade backfills them.
        $has_slug = $this->column_exists( $table, 'slug' );
        foreach ( self::DEFAULT_ACCESS_SETS as $default ) {
            $set = [
                'name'      => $default['name'],
                'caps_json' => wp_json_encode( $default['caps'] ),
            ];
            if ( $has_slug ) {
                $set['slug'] = $default['slug'];
                $set['is_builtin'] = 1;
            }
            $wpdb->insert( $table, $set );
        }
    }

    /**
     * Create/upgrade custom tables defined in database_config().
     * Uses dbDelta for safe creates.
     */
    private function maybe_create_tables() {
        global $wpdb;
        $config = $this->database_config();
        if ( empty( $config['tables'] ) || !is_array( $config['tables'] ) ) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset_collate = $wpdb->get_charset_collate();
        foreach ( $config['tables'] as $table_name => $table ) {
            $columns_sql = [];
            $primary = ( isset( $table['primary_key'] ) ? trim( (string) $table['primary_key'] ) : '' );
            $keys = ( isset( $table['keys'] ) && is_array( $table['keys'] ) ? $table['keys'] : [] );
            foreach ( (array) ($table['columns'] ?? []) as $col ) {
                $name = ( isset( $col['name'] ) ? sanitize_key( $col['name'] ) : '' );
                $type = ( isset( $col['type'] ) ? (string) $col['type'] : 'text' );
                $null = !array_key_exists( 'is_nullable', $col ) || $col['is_nullable'];
                $ai = !empty( $col['is_auto_increment'] );
                $default = ( array_key_exists( 'default', $col ) ? $col['default'] : null );
                if ( '' === $name ) {
                    continue;
                }
                $line = "`{$name}` {$type}";
                $line .= ( $ai ? ' NOT NULL AUTO_INCREMENT' : (( $null ? ' NULL' : ' NOT NULL' )) );
                if ( null !== $default ) {
                    $line .= ( is_numeric( $default ) ? ' DEFAULT ' . $default : " DEFAULT '" . esc_sql( (string) $default ) . "'" );
                }
                $columns_sql[] = $line;
            }
            if ( $primary ) {
                $columns_sql[] = "PRIMARY KEY (`{$primary}`)";
            }
            foreach ( $keys as $k ) {
                $kname = sanitize_key( (string) ($k['name'] ?? '') );
                if ( '' === $kname ) {
                    continue;
                }
                $ktype = strtolower( (string) ($k['type'] ?? '') );
                $kcols = ( isset( $k['columns'] ) ? (array) $k['columns'] : [$kname] );
                $cols_str = '`' . implode( '`, `', array_map( 'sanitize_key', $kcols ) ) . '`';
                if ( 'unique' === $ktype ) {
                    $columns_sql[] = "UNIQUE KEY `{$kname}` ({$cols_str})";
                } elseif ( 'unique_entity_assignment' === $ktype ) {
                    $columns_sql[] = "UNIQUE KEY `{$kname}` (`entity_type`, `entity_id`, `form_type`)";
                } elseif ( 'unique_entity_assignment_form' === $ktype ) {
                    $columns_sql[] = "UNIQUE KEY `{$kname}` (`entity_type`, `entity_id`, `form_type`, `form_id`)";
                } else {
                    $columns_sql[] = "KEY `{$kname}` ({$cols_str})";
                }
            }
            $sql = "CREATE TABLE {$table_name} (\n" . implode( ",\n", $columns_sql ) . "\n) {$charset_collate};";
            dbDelta( $sql );
        }
    }

    /**
     * Add the topic access column for existing installations without a version bump.
     *
     * Runs as part of schema step 1 in maybe_upgrade_schema().
     *
     * @return bool Whether the column exists.
     */
    public function ensure_topic_access_column() {
        global $wpdb;
        if ( '1' === get_option( self::PREFIX . 'topic_access_schema' ) ) {
            return true;
        }
        $table = $this->get_forum_table_name();
        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
        if ( $table_exists !== $table ) {
            return false;
        }
        $column = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} WHERE Field = %s", 'topic_access_id' ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( !$column && false === $wpdb->query( "ALTER TABLE {$table} ADD topic_access_id bigint(20) unsigned NOT NULL DEFAULT 0" ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.SchemaChange
            return false;
        }
        update_option( self::PREFIX . 'topic_access_schema', '1', false );
        return true;
    }

    /**
     * Bring existing custom tables up to SCHEMA_VERSION, one step at a time.
     *
     * The schema version is independent of the plugin version, so this runs on the first request
     * after a deploy, not only when the version changes. Each step records its version only after
     * it succeeded, so a failed step is retried on the next request.
     *
     * @return void
     */
    public function maybe_upgrade_schema() {
        global $wpdb;
        $current = (int) get_option( self::PREFIX . 'schema_version', 0 );
        if ( $current >= self::SCHEMA_VERSION ) {
            return;
        }
        // A fresh install creates current tables in upgrade(); nothing to bring up to date yet.
        $table = $this->get_access_table_name();
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
            return;
        }
        if ( !$this->acquire_lock( 'schema_lock' ) ) {
            return;
        }
        try {
            if ( $current < 1 ) {
                if ( !$this->ensure_topic_access_column() || !$this->upgrade_schema_access_sets() ) {
                    return;
                }
                update_option( self::PREFIX . 'schema_version', 1 );
            }
            if ( $current < 2 ) {
                if ( !$this->upgrade_schema_feed_links() ) {
                    return;
                }
                update_option( self::PREFIX . 'schema_version', 2 );
            }
            if ( $current < 3 ) {
                if ( !$this->upgrade_schema_topic_lifecycle() ) {
                    return;
                }
                update_option( self::PREFIX . 'schema_version', 3 );
            }
        } finally {
            delete_option( self::PREFIX . 'schema_lock' );
        }
    }

    /**
     * Schema step 1: access set slug, is_builtin and all_forums, with backfill.
     *
     * @return bool Whether the step completed.
     */
    private function upgrade_schema_access_sets() {
        global $wpdb;
        $table = $this->get_access_table_name();
        $columns = [
            'slug'       => 'varchar(100) NULL',
            'is_builtin' => 'tinyint(1) NOT NULL DEFAULT 0',
            'all_forums' => 'tinyint(1) NOT NULL DEFAULT 0',
        ];
        foreach ( $columns as $column => $definition ) {
            if ( !$this->add_column_if_missing( $table, $column, $definition ) ) {
                return false;
            }
        }
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
        $rows = $wpdb->get_results( "SELECT id, name, caps_json FROM {$table} WHERE slug IS NULL OR slug = '' ORDER BY id ASC", ARRAY_A );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $defaults = array_column( self::DEFAULT_ACCESS_SETS, 'caps', 'name' );
        foreach ( (array) $rows as $row ) {
            $caps = json_decode( (string) $row['caps_json'], true );
            $caps = ( is_array( $caps ) ? $caps : [] );
            $is_builtin = isset( $defaults[$row['name']] );
            foreach ( $defaults[$row['name']] ?? [] as $cap => $enabled ) {
                $is_builtin = $is_builtin && !empty( $caps[$cap] ) === $enabled;
            }
            $values = [
                'slug'       => $this->repository->get_unique_access_set_slug( (string) $row['name'], (int) $row['id'] ),
                'is_builtin' => ( $is_builtin ? 1 : 0 ),
            ];
            if ( false === $wpdb->update( $table, $values, [
                'id' => (int) $row['id'],
            ] ) ) {
                return false;
            }
        }
        return $this->add_index_if_missing( $table, 'slug', 'UNIQUE KEY `slug` (`slug`)' );
    }

    /**
     * Schema step 2: form assignment feed_id, linked to the one feed that matches each assignment.
     *
     * Runs on both tiers and only fills feed_id. A target with two or more feeds stays unlinked for
     * premium's reconciliation to report.
     *
     * @return bool Whether the step completed.
     */
    private function upgrade_schema_feed_links() {
        global $wpdb;
        $table = $this->get_form_assignment_table_name();
        if ( !$this->add_column_if_missing( $table, 'feed_id', 'bigint(20) unsigned NOT NULL DEFAULT 0' ) || !$this->add_index_if_missing( $table, 'feed_id', 'KEY `feed_id` (`feed_id`)' ) ) {
            return false;
        }
        $feeds_by_target = [];
        foreach ( $this->get_feeds() as $feed ) {
            $form_type = (string) ($feed['meta']['actionType'] ?? '');
            if ( '' === $form_type ) {
                continue;
            }
            $context = $this->get_expected_feed_context( $form_type, $feed['meta'] ?? [] );
            $key = implode( '|', [
                (int) $feed['form_id'],
                $form_type,
                $context['entity_type'],
                $context['entity_id']
            ] );
            $feeds_by_target[$key][] = (int) $feed['id'];
        }
        foreach ( $feeds_by_target as $key => $feed_ids ) {
            if ( 1 !== count( $feed_ids ) ) {
                continue;
            }
            list( $form_id, $form_type, $entity_type, $entity_id ) = explode( '|', $key );
            $where = [
                'form_id'     => (int) $form_id,
                'form_type'   => $form_type,
                'entity_type' => $entity_type,
                'entity_id'   => (int) $entity_id,
                'feed_id'     => 0,
            ];
            if ( false === $wpdb->update( $table, [
                'feed_id' => $feed_ids[0],
            ], $where ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Schema step 3: the forum columns for closing and moving inactive topics.
     *
     * @return bool Whether the step completed.
     */
    private function upgrade_schema_topic_lifecycle() {
        $table = $this->get_forum_table_name();
        return $this->add_column_if_missing( $table, 'auto_close_days', 'int(11) NOT NULL DEFAULT 0' ) && $this->add_column_if_missing( $table, 'auto_move_days', 'int(11) NOT NULL DEFAULT 0' ) && $this->add_column_if_missing( $table, 'auto_move_forum_id', 'bigint(20) unsigned NOT NULL DEFAULT 0' ) && $this->add_column_if_missing( $table, 'auto_age_from', "varchar(20) NOT NULL DEFAULT 'activity'" );
    }

    /**
     * Whether a table has a column.
     *
     * @param string $table  The table name.
     * @param string $column The column name.
     * @return bool
     */
    private function column_exists( $table, $column ) {
        global $wpdb;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
        return (bool) $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} WHERE Field = %s", $column ) );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * Add a column unless it exists.
     *
     * @param string $table      The table name.
     * @param string $column     The column name.
     * @param string $definition The column definition.
     * @return bool Whether the column exists afterwards.
     */
    private function add_column_if_missing( $table, $column, $definition ) {
        global $wpdb;
        if ( $this->column_exists( $table, $column ) ) {
            return true;
        }
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Fixed table, column and definition from this class.
        return false !== $wpdb->query( "ALTER TABLE {$table} ADD `{$column}` {$definition}" );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
    }

    /**
     * Add an index unless one with that name exists.
     *
     * @param string $table      The table name.
     * @param string $index      The index name.
     * @param string $definition The index definition, such as KEY `name` (`column`).
     * @return bool Whether the index exists afterwards.
     */
    private function add_index_if_missing( $table, $index, $definition ) {
        global $wpdb;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Fixed table, index and definition from this class.
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW INDEX FROM {$table} WHERE Key_name = %s", $index ) ) ) {
            return true;
        }
        return false !== $wpdb->query( "ALTER TABLE {$table} ADD {$definition}" );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
    }

    /**
     * Take a short lock held in an option, so two requests do not run the same upgrade at once.
     * A lock older than a minute is treated as abandoned.
     *
     * @param string $name The option name without the plugin prefix.
     * @return bool Whether the lock was taken. The caller deletes the option when done.
     */
    private function acquire_lock( $name ) {
        $option = self::PREFIX . $name;
        if ( add_option(
            $option,
            time(),
            '',
            false
        ) ) {
            return true;
        }
        if ( (int) get_option( $option, 0 ) > time() - MINUTE_IN_SECONDS ) {
            return false;
        }
        delete_option( $option );
        return add_option(
            $option,
            time(),
            '',
            false
        );
    }

    /**
     * Handle DB upgrades when the add-on version changes.
     *
     * @param string $previous_version The previously installed version.
     */
    public function upgrade( $previous_version ) {
        // Gravity Forms passes null on a fresh install.
        if ( version_compare( (string) $previous_version, $this->_version, '<' ) ) {
            global $wpdb;
            $access_table = $this->get_access_table_name();
            $is_fresh = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $access_table ) ) ) !== $access_table;
            $this->maybe_create_tables();
            $this->maybe_create_default_access_sets();
            // Tables created just now already have the current schema. Existing tables are brought up
            // to date, with backfill, by maybe_upgrade_schema().
            if ( $is_fresh && $this->column_exists( $access_table, 'slug' ) && false === get_option( self::PREFIX . 'schema_version' ) ) {
                update_option( self::PREFIX . 'schema_version', self::SCHEMA_VERSION );
            }
        }
    }

    /**
     * Adds this add-on's per-site tables to the list WordPress drops when a multisite site is deleted.
     *
     * @param string[] $tables  Table names WordPress will drop.
     * @param int      $site_id ID of the site being deleted.
     * @return string[]
     */
    public function add_site_tables_to_drop( $tables, $site_id ) {
        if ( !is_array( $tables ) ) {
            return $tables;
        }
        global $wpdb;
        $blog_prefix = $wpdb->get_blog_prefix( (int) $site_id );
        foreach ( self::SITE_TABLES as $table ) {
            $tables[] = $blog_prefix . $table;
        }
        return $tables;
    }

    /**
     * Uninstall cleanup: drop custom tables, delete options and clear forum entry meta.
     */
    public function uninstall() {
        // GravityOps data shared by every suite plugin (catalog, update recorder, cron health)
        // goes with the last one. The guard covers an older bundled core.
        if ( method_exists( SuiteCore::class, 'uninstall' ) ) {
            SuiteCore::uninstall( GRAVITYOPS_FORUM_BASENAME );
        }
        parent::uninstall();
        global $wpdb;
        // Roles created by gofrm/create-private-forum mean nothing without the Forum. Users keep the
        // role slug, which then grants nothing.
        foreach ( (array) get_option( "{$this->prefix}created_roles", [] ) as $role ) {
            if ( is_string( $role ) && '' !== $role ) {
                remove_role( sanitize_key( $role ) );
            }
        }
        delete_option( "{$this->prefix}created_roles" );
        // Drop custom tables.
        $tables = [
            $this->get_subscription_table_name(),
            $this->get_form_assignment_table_name(),
            $this->get_access_map_table_name(),
            $this->get_access_table_name(),
            $this->get_forum_table_name(),
            $this->get_board_table_name()
        ];
        foreach ( $tables as $t ) {
            $wpdb->query( "DROP TABLE IF EXISTS {$t}" );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }
        // Delete plugin options.
        delete_option( "{$this->prefix}current_forum_slug" );
        delete_option( "{$this->prefix}rewrites_enabled" );
        delete_option( "{$this->prefix}flush_rewrite" );
        delete_option( "{$this->prefix}rating_asked" );
        delete_option( "{$this->prefix}review_started_at" );
        delete_option( "{$this->prefix}topic_access_schema" );
        delete_option( "{$this->prefix}schema_version" );
        delete_option( "{$this->prefix}schema_lock" );
        delete_option( "{$this->prefix}feed_sync_version" );
        delete_option( "{$this->prefix}feed_sync_lock" );
        delete_option( "{$this->prefix}feed_missing" );
        delete_option( "{$this->prefix}lifecycle_lock" );
        delete_option( "{$this->prefix}shortcode_map" );
        // Dismissed notices are one transient per user.
        $notice = $wpdb->esc_like( "{$this->prefix}dismissed_global_notice_" ) . '%';
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_' ) . $notice, $wpdb->esc_like( '_transient_timeout_' ) . $notice ) );
        // User meta is shared by every site of a network, and another site may still use the Forum.
        if ( !is_multisite() ) {
            delete_metadata(
                'user',
                0,
                '_gofrm_show_avatar',
                '',
                true
            );
        }
        wp_clear_scheduled_hook( self::LIFECYCLE_CRON_HOOK );
        wp_clear_scheduled_hook( self::LIFECYCLE_CRON_HOOK, ['continue'] );
        delete_option( Gravity_Ops_Forum_Importer::JOB_OPTION );
        delete_option( Gravity_Ops_Forum_Importer::FORUM_MAP_OPTION );
        Gravity_Ops_Forum_Import_Source_Wxr::delete_dir();
        // Best-effort cleanup of forum entry meta keys.
        $meta_table = $wpdb->prefix . 'gf_entry_meta';
        $keys = [
            "{$this->prefix}forum_id",
            "{$this->prefix}is_topic",
            "{$this->prefix}reply_count",
            "{$this->prefix}last_post_at",
            "{$this->prefix}is_locked",
            "{$this->prefix}locked_by_moderator",
            "{$this->prefix}auto_locked",
            "{$this->prefix}reopened_at",
            "{$this->prefix}is_sticky",
            "{$this->prefix}topic_id",
            "{$this->prefix}is_post",
            "{$this->prefix}is_reply",
            "{$this->prefix}tag",
            "{$this->prefix}view_count",
            Gravity_Ops_Forum_Importer::SOURCE_META
        ];
        $placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$meta_table} WHERE meta_key IN ({$placeholders})", $keys ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        return true;
    }

    /**
     * Returns a simple usage proxy for review prompts.
     * Counts total active topic entries across mapped Topic forms.
     */
    private function get_usage_count() : int {
        if ( !class_exists( 'GFAPI' ) ) {
            return 0;
        }
        $assignments = $this->get_form_assignments();
        $topic_forms = [];
        foreach ( $assignments as $asgn ) {
            if ( 'topic' === $asgn['form_type'] ) {
                $topic_forms[] = (int) $asgn['form_id'];
            }
        }
        $topic_forms = array_unique( $topic_forms );
        $total = 0;
        foreach ( $topic_forms as $form_id ) {
            $count = GFAPI::count_entries( $form_id, [
                'status' => 'active',
            ] );
            if ( !is_wp_error( $count ) ) {
                $total += $count;
            }
        }
        return $total;
    }

}
