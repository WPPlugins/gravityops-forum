<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use Automatic_Upgrader_Skin;
use GFCommon;
use GOFRM\GravityOps\Core\SuiteCore\InstalledPlugins;
use GOFRM\GravityOps\Core\SuiteCore\SuiteCore;
use Plugin_Upgrader;
use Throwable;
use GOFRM\GravityOps\Core\SuiteCore\Updates\FreemiusUpdateProvider;
use GOFRM\GravityOps\Core\SuiteCore\Updates\UpdateProviderRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class SuiteMenu
 *
 * Provides functionalities to manage a custom GravityOps menu in the WordPress admin area.
 * Includes methods to ensure the menu exists, render its content, and retrieve its icon.
 */
class SuiteMenu {

    /**
     * Slug of the GravityOps parent menu page.
     */
    public const MENU_SLUG = 'gravity_ops';

    /**
     * SuiteCore instance.
     *
     * @var SuiteCore
     */
    private SuiteCore $core;

    /**
     * A boolean indicating whether the assets have been enqueued.
     *
     * @var bool
     */
    private bool $did_enqueue_hook = false;
    /**
     * A boolean indicating whether the admin notices have been registered.
     *
     * @var bool
     */
    private bool $did_notice_hook = false;
    /**
     * A boolean indicating whether the AJAX handlers have been registered.
     *
     * @var bool
     */
    private bool $did_ajax_hook = false;

    /**
     * Track whether the parent GravityOps menu has already been registered.
     * Prevents duplicate add_menu_page() calls and ensures a single owner of the parent page.
     *
     * @var bool
     */
    private bool $did_parent_menu = false;

    /**
     * The resolved capability used for the GravityOps parent menu.
     * Child pages should inherit this automatically.
     *
     * @var string
     */
    private string $parent_capability = '';

    /**
     * Constructor for initializing the class with required dependencies.
     *
     * This method sets up the necessary dependency for the object by injecting the SuiteCore instance.
     *
     * @param SuiteCore $core The core instance of the suite used to initialize the class.
     *
     * @return void
     */
    public function __construct( SuiteCore $core ) {
        $this->core = $core;
    }

    /**
     * Build a single tile's HTML markup.
     *
     * @param array $item Catalog item with state applied.
     * @return string
     */
    private function build_tile_html( array $item ): string {
        ob_start();
        $this->render_tile( $item );
        return (string) ob_get_clean();
    }

    /**
     * Render a single tile's HTML markup.
     *
     * @param array $item Catalog item with state applied.
     * @return void
     */
    private function render_tile( array $item ): void {
        $slug         = (string) ( $item['slug'] ?? '' );
        $is_active    = ! empty( $item['is_active'] );
        $is_installed = ! empty( $item['is_installed'] );
        $has_update   = ! empty( $item['has_update'] );
        $version      = ! empty( $item['version'] ) ? $item['version'] : '';

        // Determine tile URL/target by state.
        $has_shell_page = false;
        if ( ! $is_installed ) {
            $tile_url = $item['marketing_url'] ?? '';
        } elseif ( $is_active ) {
            $has_shell_page = $this->core->shell()->has_page( $slug );
            $admin_path     = $item['admin_path'] ?? '';
            $admin_path     = is_string( $admin_path ) && preg_match( '/^(admin|tools|options-general)\.php\?page=[a-z0-9_-]{1,100}$/D', $admin_path ) ? $admin_path : 'admin.php?page=' . $slug;
            $tile_url       = admin_url( $admin_path );
            $has_shell_page = $has_shell_page || ! empty( $item['admin_path'] );
        } else {
            $tile_url = '';
        }

        $tile_url      = esc_url( $tile_url );
        $state         = $is_active ? 'active' : ( $is_installed ? 'inactive' : 'not-installed' );
        $needs_upgrade = ( $is_active && empty( $has_shell_page ) );
        $icon_url      = $this->resolve_plugin_icon_url( $item );
        $plugin_name   = $item['name'] ?? $slug;
        $has_package   = ! empty( $item['has_package'] );

        $update_file    = ! empty( $item['update_file'] ) ? $item['update_file'] : ( $item['plugin_file_action'] ?? '' );
        $toggle_action  = $is_active ? 'deactivate' : 'activate';
        $toggle_file    = $is_active
            ? ( $item['plugin_file_active'] ?: ( $item['plugin_file_action'] ?? '' ) )
            : ( $item['plugin_file_action'] ?? '' );
        $changelog_file = $item['plugin_file_active'] ?: ( $item['plugin_file_action'] ?? '' );
        ?>
        <div class="gops-tile" data-gops-tile="<?php echo esc_attr( $slug ); ?>" data-gops-state="<?php echo esc_attr( $state ); ?>" data-gops-marketing-url="<?php echo esc_attr( $item['marketing_url'] ?? '' ); ?>" data-gops-needs-upgrade="<?php echo $needs_upgrade ? '1' : '0'; ?>" data-gops-plugin-name="<?php echo esc_attr( $plugin_name ); ?>" data-gops-category="<?php echo esc_attr( $item['category'] ?? '' ); ?>">
            <div class="gops-tile__head">
                <?php if ( $icon_url ) : ?>
                    <img class="gops-tile__iconimg" width="48" height="48" src="<?php echo esc_url( $icon_url ); ?>" data-gops-icon-fallback="<?php echo esc_url( $this->get_icon() ); ?>" alt=""/>
                <?php else : ?>
                    <div class="gops-tile__icon" aria-hidden="true"><?php echo isset( $item['icon_html'] ) ? wp_kses_post( $item['icon_html'] ) : '🔧'; ?></div>
                <?php endif; ?>
                <h3 class="gops-tile__title">
                    <?php if ( $tile_url ) : ?>
                        <a class="gops-tile__link"<?php echo GridRenderer::link_target( $tile_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attribute markup. ?> href="<?php echo esc_url( $tile_url ); ?>"><?php echo esc_html( $plugin_name ); ?></a>
                    <?php else : ?>
                        <span class="gops-tile__link"><?php echo esc_html( $plugin_name ); ?></span>
                    <?php endif; ?>
                </h3>
            </div>
            <p class="gops-tile__desc"><?php echo esc_html( $item['description'] ); ?></p>
            <?php echo wp_kses_post( $this->core->shell()->maybe_render_dashboard_coupon( '', $item ) ); ?>
            <div class="gops-tile__meta">
                <?php if ( 'retired' === ( $item['status'] ?? '' ) ) : ?>
                    <span class="gops-badge">Retired</span>
                <?php endif; ?>
                <?php if ( ! empty( $item['uses_free'] ) ) : ?>
                    <span class="gops-badge">Free</span>
                <?php endif; ?>
                <?php if ( ! empty( $item['license']['label'] ) ) : ?>
                    <span class="gops-badge gops-badge--license<?php echo in_array( $item['license']['status'], [ 'licensed', 'bundle' ], true ) ? ' gops-badge--ok' : ''; ?>" data-gops-license="<?php echo esc_attr( $item['license']['status'] ); ?>"><?php echo esc_html( $item['license']['label'] ); ?></span>
                <?php endif; ?>
                <?php if ( $has_update ) : ?>
                    <span class="gops-badge gops-badge--warn">Update available<?php echo ! empty( $item['new_version'] ) ? ': v' . esc_html( $item['new_version'] ) : ''; ?></span>
                <?php endif; ?>
            </div>

            <div class="gops-tile__actions">
                <div class="gops-tile__action-group">
                    <?php if ( $version ) : ?>
                        <span class="gops-tile__version">v<?php echo esc_html( $version ); ?></span>
                    <?php endif; ?>
                    <span class="gops-badge<?php echo $is_active ? ' gops-badge--ok' : ' gops-badge--warn'; ?>">
                        <?php echo $is_active ? 'Active' : ( $is_installed ? 'Inactive' : 'Not Installed' ); ?>
                    </span>

                    <?php if ( 'coming-soon' === ( $item['status'] ?? '' ) ) : ?>
                        <span class="gops-badge">Coming soon</span>
                    <?php elseif ( $is_installed ) : ?>
                        <?php if ( $has_update && current_user_can( 'update_plugins' ) && ! empty( $update_file ) ) : ?>
                            <?php if ( ! empty( $item['update_requires_license'] ) && ! empty( $item['update_activation_url'] ) ) : ?>
                                <span class="gops-update-notice">Activate your license to get updates.</span>
                                <a class="button button-primary"<?php echo GridRenderer::link_target( $item['update_activation_url'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attribute markup. ?> href="<?php echo esc_url( $item['update_activation_url'] ); ?>">Activate License</a>
                            <?php elseif ( ! empty( $item['update_requires_license'] ) ) : ?>
                                <span class="gops-update-notice">Upgrade your plan or renew your license to install this update.</span>
                                <a class="button button-primary"<?php echo GridRenderer::link_target( $item['update_upgrade_url'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attribute markup. ?> href="<?php echo esc_url( $item['update_upgrade_url'] ); ?>">Upgrade to Update</a>
                            <?php elseif ( $has_package ) : ?>
                                <button class="button button-primary gops-action-button" type="button" data-gops-action="update" data-gops-plugin-file="<?php echo esc_attr( $update_file ); ?>" data-gops-slug="<?php echo esc_attr( $slug ); ?>">Update Now</button>
                            <?php elseif ( ! $is_active && ! empty( $item['premium_file'] ) && $item['premium_file'] === $update_file ) : ?>
                                <span class="gops-update-notice">Activate to update</span>
                            <?php else : ?>
                                <span class="gops-update-notice"><?php echo esc_html( $this->pending_update_notice( $item ) ); ?></span>
                            <?php endif; ?>
                            <button class="gops-link gops-changelog-link" type="button" data-gops-action="changelog" data-gops-plugin-file="<?php echo esc_attr( $changelog_file ); ?>" data-gops-slug="<?php echo esc_attr( $slug ); ?>">See what's new</button>
                        <?php elseif ( $has_update && ! current_user_can( 'update_plugins' ) ) : ?>
                            <span class="gops-update-notice">You don't have permission to update plugins. Ask an administrator to install this update.</span>
                        <?php endif; ?>

                        <?php if ( current_user_can( 'activate_plugins' ) && ! empty( $toggle_file ) ) : ?>
                            <button class="button<?php echo $is_active ? '' : ' button-primary'; ?> gops-action-button" type="button" data-gops-action="<?php echo esc_attr( $toggle_action ); ?>" data-gops-plugin-file="<?php echo esc_attr( $toggle_file ); ?>" data-gops-slug="<?php echo esc_attr( $slug ); ?>"><?php echo $is_active ? 'Deactivate' : 'Activate'; ?></button>
                        <?php endif; ?>
                    <?php else : ?>
                        <?php if ( ! empty( $item['is_free'] ) && ! empty( $item['download_url'] ) ) : ?>
                            <a class="button button-primary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $item['download_url'] ); ?>">Download Now</a>
                        <?php elseif ( ! empty( $item['purchase_url'] ) ) : ?>
                            <a class="button button-primary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $item['purchase_url'] ); ?>">Buy</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ( ! empty( $item['license']['url'] ) || ! empty( $item['marketing_url'] ) ) : ?>
                <div class="gops-tile__links">
                    <?php if ( ! empty( $item['license']['url'] ) ) : ?>
                        <a class="gops-link gops-tile__license-link"<?php echo GridRenderer::link_target( $item['license']['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attribute markup. ?> href="<?php echo esc_url( $item['license']['url'] ); ?>"><?php echo esc_html( $item['license']['link'] ); ?></a>
                    <?php endif; ?>
                    <?php if ( ! empty( $item['marketing_url'] ) ) : ?>
                        <a class="gops-link gops-tile__learn-more" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $item['marketing_url'] ); ?>">Learn More →</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

	/**
	 * Ensures the top-level GravityOps menu exists in the WordPress admin.
	 *
	 * This method checks if the 'gravity_ops' menu already exists. If not, it calculates
	 * the correct position (avoiding conflicts) and registers the menu page.
	 *
	 * Capability selection mirrors Gravity Forms core and add-ons behavior:
	 * - If the current user has `gform_full_access`, use that.
	 * - Otherwise, use the minimal GF capability returned by GFCommon::current_user_can_which( GFCommon::all_caps() ).
	 * - Fallbacks to `manage_options` if GF is unavailable.
	 *
	 * @param string $capability Optional explicit capability to use. If empty, the method will resolve one dynamically.
	 *
	 * @return void
	 */
	public function ensure_parent_menu( $capability = '' ) {
        global $menu;

        $menu_slug = self::MENU_SLUG;

        // Internal idempotency guard — if we've already added the parent once this request, bail.
        if ( $this->did_parent_menu ) {
            return;
		}

        // If another plugin in the suite has already created the menu, we don't need to do anything.
        if ( ! empty( $menu ) && in_array( $menu_slug, array_column( $menu, 2 ), true ) ) {
            return;
		}

        // Resolve capability if not provided by caller.
        if ( empty( $capability ) ) {
            $has_full_access = function_exists( 'current_user_can' ) && current_user_can( 'gform_full_access' );

            // Default minimal capability if GF isn't available.
            $min_cap = 'manage_options';

            // Resolve minimal GF cap when GFCommon is available.
            if ( class_exists( '\\GFCommon' ) ) {
                // Methods exist in supported GF versions.
                if ( method_exists( '\\GFCommon', 'current_user_can_which' ) && method_exists( '\\GFCommon', 'all_caps' ) ) {
                    $maybe_cap = GFCommon::current_user_can_which( GFCommon::all_caps() );
                    if ( ! empty( $maybe_cap ) ) {
                        $min_cap = $maybe_cap;
                    } else {
                        $min_cap = 'gform_full_access';
                    }
                } else {
                    $min_cap = 'gform_full_access';
                }
            }

            $capability = $has_full_access ? 'gform_full_access' : $min_cap;
		}

        /**
         * Filter the capability required to view the GravityOps parent menu.
         *
         * @param string $capability Resolved capability slug.
         */
        // Store for child pages to inherit automatically.
        $this->parent_capability = $capability;

        // Find a free position in the menu, starting at 16.10
        $number        = 10;
        $menu_position = '16.' . $number;
        while ( isset( $menu[ $menu_position ] ) ) {
            $number       += 10;
            $menu_position = '16.' . $number;
		}

        /**
         * Filter the menu position for the GravityOps parent menu.
         *
         * @param string $menu_position The calculated (string) menu position.
         */
        // Capture the hook suffix so we can process POST before any output using load-$hook.
        $hook = add_menu_page(
            'GravityOps',
            'GravityOps',
            $capability,
            $menu_slug,
            [ $this, 'render_dashboard_page' ],
            $this->get_icon(),
            $menu_position
        );

        // Handle activate/deactivate POST early (pre-output) to allow safe redirects.
        if ( $hook ) {
            add_action( 'load-' . $hook, [ $this, 'maybe_handle_plugin_toggle' ] );
		}

        // Mark parent as registered to avoid duplicate add_menu_page calls in mixed environments.
        $this->did_parent_menu = true;

        // Ensure assets are enqueued at the proper time and only on our screen.
        if ( ! $this->did_enqueue_hook ) {
            add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
            $this->did_enqueue_hook = true;
		}

        // Register admin notices renderer (error/success messages from actions below).
        if ( ! $this->did_notice_hook ) {
            add_action( 'admin_notices', [ $this, 'render_admin_notices' ] );
            $this->did_notice_hook = true;
		}
    }

    /**
     * Returns the capability used by the GravityOps parent menu.
     * If not yet determined, returns a safe default of 'manage_options'.
     *
     * @return string
     */
    public function get_parent_capability() {
        return ! empty( $this->parent_capability ) ? $this->parent_capability : 'manage_options';
    }

	/**
	 * Renders the content for the main GravityOps dashboard page.
	 * This is the list of other plugins in the suite.
	 *
	 * @return void
	 */
	public function render_dashboard_page() {
        // Build tiles from the catalog.
        $items = $this->core->catalog()->all();

        // Gather WP plugin data.
        $installed_plugins = InstalledPlugins::all();

        // Use cached update data for the initial load to speed up the page.
        // A background AJAX refresh will follow.
        $update_transient = get_site_transient( 'update_plugins' );
        $update_response  = ( is_object( $update_transient ) && isset( $update_transient->response ) && is_array( $update_transient->response ) ) ? $update_transient->response : [];

        // Annotate catalog items with runtime state (supports premium/free variant pairs).
        [ $items, $updates_count, $updatable_count ] = $this->hydrate_items_with_state( $items, $installed_plugins, $update_response );

        // Filtering.
        $filter   = isset( $_GET['gops_filter'] ) ? sanitize_key( wp_unslash( $_GET['gops_filter'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $filtered = array_values(
            array_filter(
                $items,
                function ( $item ) use ( $filter ) {
                    return $this->matches_filter( $item, $filter );
                }
            )
        );

        $suite          = $this->core->catalog()->suite();
        $catalog_status = $this->core->catalog()->status();
        // Nothing is downloaded until an administrator chooses to load the catalog.
        $needs_consent = ! $items && ! $this->core->catalog()->automatic_refresh_allowed();
        $base_url      = menu_page_url( 'gravity_ops', false );
        $filters       = [
            'all'           => 'All',
            'updates'       => 'Updates',
            'active'        => 'Activated',
            'installed'     => 'Installed',
            'not-installed' => 'Not Installed',
        ];

        ?>
        <div class="wrap gops-admin" data-gops-refresh="<?php echo $needs_consent ? '0' : '1'; ?>" data-gops-nonce="<?php echo esc_attr( wp_create_nonce( 'gops_admin' ) ); ?>" data-gops-ajax="<?php echo esc_attr( admin_url( 'admin-ajax.php' ) ); ?>" data-gops-core-version="<?= esc_attr( SuiteCore::VERSION ); ?>">
            <div class="gops-header-wrapper">
                <img class="gops-header-icon" src="<?php echo esc_url( $this->get_icon() ); ?>" alt="" width="80" height="80" />
                <header class="gops-header">
                    <div class="gops-header__left">
                        <a class="gops-logo-chip" href="<?php echo esc_url( admin_url( 'admin.php?page=gravity_ops' ) ); ?>">GravityOps</a>
                        <div class="gops-headings">
                            <h1 class="gops-title">Run Your Business on WordPress</h1>
                            <p class="gops-subtitle">All your GravityOps tools in one place.</p>
                        </div>
                    </div>
                    <div class="gops-header__right">
                        <?php if ( ! empty( $suite['links']['join_community'] ) ) : ?>
                            <a class="button button-primary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $suite['links']['join_community'] ); ?>">Join Community</a>
                        <?php endif; ?>
                    </div>
                </header>
                <div class="gops-header-loader" style="display:none;"><span class="gops-spinner"></span> Checking for updates...</div>
            </div>
            <div class="gops-notices" aria-live="polite"></div>
            <?php if ( $needs_consent ) : ?>
                <?php $this->render_catalog_consent( (string) ( $catalog_status['host'] ?? '' ) ); ?>
        </div>
                <?php return; ?>
            <?php endif; ?>
            <?php if ( 'fresh' !== $catalog_status['state'] && ( current_user_can( 'manage_options' ) || current_user_can( 'activate_plugins' ) || current_user_can( 'update_plugins' ) ) ) : ?>
                <div class="notice notice-warning is-dismissible" data-gops-catalog-notice>
                    <p><?php echo 'absent' === $catalog_status['state'] ? 'The product catalog is unavailable. Your plugin settings remain available.' : 'Showing the last available product catalog.'; ?>
                    <button class="button" type="button" data-gops-action="refresh-catalog">Retry catalog refresh</button></p>
                </div>
            <?php endif; ?>

            <nav class="gops-tabs">
                <?php
                foreach ( $filters as $id => $label ) :
                    if ( 'updates' === $id && 0 === $updates_count ) {
                        continue; // Hidden when no updates are available.
                    }
                    $href  = add_query_arg( 'gops_filter', $id, $base_url );
                    $class = ( $filter === $id ) ? 'gops-tab is-active' : 'gops-tab';
                    ?>
                    <a class="<?php echo esc_attr( $class ); ?>" data-gops-tab="<?php echo esc_attr( $id ); ?>" href="<?php echo esc_url( $href ); ?>">
                        <?php echo esc_html( $label ); ?>
                        <?php if ( 'updates' === $id && $updates_count > 0 ) : ?>
                            <span class="gops-tab__badge" data-gops-updates-count="<?php echo absint( $updates_count ); ?>"><?php echo absint( $updates_count ); ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if ( array_filter( array_column( array_column( $items, 'license' ), 'url' ) ) ) : ?>
                <p class="gops-license-help">
                    New license or upgraded to the GravityOps bundle? Use <strong>Change license</strong> on any plugin below and enter the new key.
                    A bundle key is applied to every active GravityOps plugin that has no license yet; a plugin that still shows <strong>Licensed</strong> keeps its own key until you change it there too.
                </p>
            <?php endif; ?>

            <?php if ( 'all' === $filter && current_user_can( 'update_plugins' ) ) : ?>
                <div class="gops-actions"<?php echo $updatable_count > 0 ? '' : ' style="display:none;"'; ?>>
                    <button class="button button-primary gops-action-button gops-update-all" type="button" data-gops-action="update-all">
                        <?php echo esc_html( 'Update All (' . absint( $updatable_count ) . ')' ); ?>
                    </button>
                </div>
            <?php endif; ?>

            <section class="gops-content" data-gops-empty<?php echo $filtered ? ' hidden' : ''; ?>>
                <div class="gops-card"><p>No plugins match this filter.</p></div>
            </section>
            <div class="gops-catalog-groups">
                <?php foreach ( $suite['categories'] ?? [] as $category ) : ?>
                    <?php
                    $group = array_filter(
                        $filtered,
                        static function ( $item ) use ( $category ) {
							return $item['category'] === $category['id'];
						}
                        );
					?>
                    <section class="gops-catalog-group" data-gops-category-group="<?php echo esc_attr( $category['id'] ); ?>"<?php echo $group ? '' : ' hidden'; ?>>
                        <h2 class="gops-catalog-group__title"><?php echo esc_html( $category['label'] ); ?></h2>
                        <div class="gops-grid">
                            <?php foreach ( $group as $item ) : ?>
                                <?php echo $this->build_tile_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by the escaped tile renderer. ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
            <?php if ( $this->core->catalog()->has_consent() && $this->core->catalog()->consent_required() && ( current_user_can( 'manage_options' ) || current_user_can( 'activate_plugins' ) || current_user_can( 'update_plugins' ) ) ) : ?>
                <p class="gops-catalog-consent"><button class="button-link" type="button" data-gops-action="revoke-catalog">Stop loading the product catalog</button></p>
            <?php endif; ?>
            <div class="gops-modal" id="gops-changelog-modal" aria-hidden="true" style="display:none;">
                <div class="gops-modal__backdrop" data-gops-modal-close></div>
                <div class="gops-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="gops-changelog-title">
                    <div class="gops-modal__header">
                        <h2 id="gops-changelog-title" class="gops-modal__title">What's new</h2>
                        <button type="button" class="gops-modal__close" data-gops-modal-close aria-label="Close">×</button>
                    </div>
                    <div class="gops-modal__body">
                        <div class="gops-modal__content"></div>
                    </div>
                    <div class="gops-modal__footer">
                        <a class="gops-link gops-modal__full-link" target="_blank" rel="noopener noreferrer" href="#">Full changelog -&gt;</a>
                    </div>
                </div>
            </div>

        </div>
                <?php
    }

    /**
     * Helper to get a plugin's icon URL by its slug.
     *
     * @param string $slug Plugin slug as defined in the suite registry.
     * @return string Icon URL or empty string.
     */
    public function get_plugin_icon_url( $slug ) {
        $item = $this->core->catalog()->find( (string) $slug );
        return $item ? $this->resolve_plugin_icon_url( $item ) : '';
    }

    /**
     * Resolve a plugin icon URL from common asset locations, with filter override.
     *
     * @param array $item Catalog item containing at least 'slug' and file path hints.
     * @return string Icon URL or empty string if none found.
     */
    public function resolve_plugin_icon_url( $item ) {
        return is_array( $item ) && ! empty( $item['icon_url'] ) ? $item['icon_url'] : $this->get_icon();
    }

    /**
     * Hydrate catalog items with runtime state and count updates.
     *
     * @param array $items Catalog items.
     * @param array $installed_plugins Installed plugins data.
     * @param array $update_response Update transient response data.
     *
     * @return array{0:array,1:int}
     */
    private function hydrate_items_with_state( array $items, array $installed_plugins, array $update_response ): array {
        $updates_count   = 0;
        $updatable_count = 0;
        foreach ( $items as $key => $item ) {
            $items[ $key ] = $this->apply_plugin_state( $item, $installed_plugins, $update_response, $updates_count );
            $upgrade_url   = $this->get_update_upgrade_url( $item, $items[ $key ]['update_file'] ?? '' );

            $items[ $key ]['update_requires_license'] = '' !== $upgrade_url;
            $items[ $key ]['update_upgrade_url']      = $upgrade_url;
            $items[ $key ]['update_activation_url']   = '' !== $upgrade_url ? $this->get_update_activation_url( $items[ $key ]['update_file'] ?? '' ) : '';
            if ( '' !== $upgrade_url ) {
                $items[ $key ]['has_package'] = false;
            }
            $items[ $key ]['license'] = $this->get_license_state( $items[ $key ] );

            if ( ! empty( $items[ $key ]['has_update'] ) && ! empty( $items[ $key ]['has_package'] ) ) {
                ++$updatable_count;
            }
        }

        return [ $items, $updates_count, $updatable_count ];
    }

    /**
     * Return the purchase URL when an active premium plugin cannot download updates.
     *
     * @param array  $item Catalog item.
     * @param string $plugin_file Plugin file being updated.
     * @return string Purchase URL, or an empty string when no license restriction is known.
     */
    private function get_update_upgrade_url( $item, $plugin_file ): string {
        if ( ! is_array( $item ) || empty( $plugin_file ) || ( $item['premium_file'] ?? '' ) !== $plugin_file || ! is_plugin_active( $plugin_file ) ) {
            return '';
        }

        $fs = ( new FreemiusUpdateProvider() )->instance( $plugin_file, InstalledPlugins::all() );
        if ( ! is_object( $fs ) || ! method_exists( $fs, 'has_any_active_valid_license' ) || ! method_exists( $fs, 'is_trial' ) ) {
            return '';
        }

        try {
            if ( $fs->has_any_active_valid_license() ) {
                return '';
            }

            // Match the SDK's premium download eligibility, including paid-plan trials.
            if ( $fs->is_trial() && method_exists( $fs, 'get_trial_plan' ) ) {
                $trial_plan = $fs->get_trial_plan();
                if ( is_object( $trial_plan ) && method_exists( $trial_plan, 'is_free' ) && ! $trial_plan->is_free() ) {
                    return '';
                }
            }

            if ( method_exists( $fs, 'get_upgrade_url' ) ) {
                $upgrade_url = $fs->get_upgrade_url();
                if ( is_string( $upgrade_url ) && '' !== $upgrade_url ) {
                    return $upgrade_url;
                }
            }

            return admin_url( 'admin.php?page=' . ( $item['slug'] ?? '' ) . '-pricing' );
        } catch ( Throwable $error ) {
            unset( $error );
            return '';
        }
    }

    /**
     * Return the license activation URL when a premium plugin without a valid license was never activated on this site.
     *
     * Only meaningful after get_update_upgrade_url() found a license restriction.
     *
     * @param string $plugin_file Plugin file being updated.
     * @return string Activation URL, or an empty string when the site is registered or the SDK cannot tell.
     */
    private function get_update_activation_url( $plugin_file ): string {
        if ( empty( $plugin_file ) ) {
            return '';
        }

        $fs = ( new FreemiusUpdateProvider() )->instance( $plugin_file, InstalledPlugins::all() );
        if ( ! is_object( $fs ) || ! method_exists( $fs, 'is_registered' ) || ! method_exists( $fs, 'get_activation_url' ) ) {
            return '';
        }

        try {
            if ( $fs->is_registered() ) {
                return '';
            }
            $activation_url = $fs->get_activation_url();
            return is_string( $activation_url ) ? $activation_url : '';
        } catch ( Throwable $error ) {
            unset( $error );
            return '';
        }
    }

    /**
     * Describe an active plugin's Freemius license, and where to change it.
     *
     * The link goes to the plugin's Freemius account page, whose Change License button takes any key,
     * a GravityOps bundle key included. Before the site is connected it goes to the activation screen.
     *
     * @param array $item Hydrated catalog item.
     * @return array{status:string,label:string,url:string,link:string} Empty strings when the plugin is not active, is the free variant, or has no paid plan.
     */
    private function get_license_state( $item ): array {
        $none = [
            'status' => '',
            'label'  => '',
            'url'    => '',
            'link'   => '',
        ];
        if ( ! is_array( $item ) || empty( $item['is_active'] ) || ! empty( $item['uses_free'] ) || empty( $item['plugin_file_active'] ) || ! current_user_can( 'activate_plugins' ) ) {
            return $none;
        }

        $fs = ( new FreemiusUpdateProvider() )->instance( $item['plugin_file_active'], InstalledPlugins::all() );
        foreach ( [ 'has_paid_plan', 'is_registered', 'has_any_active_valid_license', 'is_trial', 'get_account_url', 'get_activation_url' ] as $method ) {
            if ( ! is_object( $fs ) || ! method_exists( $fs, $method ) ) {
                return $none;
            }
        }

        try {
            if ( ! $fs->has_paid_plan() ) {
                return $none;
            }
            if ( ! $fs->is_registered() ) {
                $url = $fs->get_activation_url();
                return [
                    'status' => 'none',
                    'label'  => 'No license',
                    'url'    => is_string( $url ) ? $url : '',
                    'link'   => 'Enter license key',
                ];
            }

            $url = $fs->get_account_url();
            $url = is_string( $url ) ? $url : '';
            if ( $fs->has_any_active_valid_license() ) {
                $is_bundle = method_exists( $fs, 'is_activated_with_bundle_license' ) && $fs->is_activated_with_bundle_license();
                return [
                    'status' => $is_bundle ? 'bundle' : 'licensed',
                    'label'  => $is_bundle ? 'Bundle license' : 'Licensed',
                    'url'    => $url,
                    'link'   => 'Change license',
                ];
            }

            return [
                'status' => $fs->is_trial() ? 'trial' : 'none',
                'label'  => $fs->is_trial() ? 'Trial' : 'No license',
                'url'    => $url,
                'link'   => 'Enter license key',
            ];
        } catch ( Throwable $error ) {
            unset( $error );
            return $none;
        }
    }

    /**
     * Explain why a known update has no package to install yet.
     *
     * @param array $item Hydrated catalog item.
     * @return string
     */
    private function pending_update_notice( array $item ): string {
        // Suite plugins update from WordPress.org or Freemius; there is no self-hosted provider.
        if ( 'wordpress-org' === ( $item['update_provider'] ?? '' ) ) {
            return "WordPress.org hasn't released this update yet. Check again later.";
        }

        return "Freemius hasn't released this update yet. Check again later.";
    }

    /**
     * Renders the bundled suite overview shown until an administrator chooses to load the catalog.
     *
     * @param string $host Catalog service host, from the locally configured endpoint.
     *
     * @return void
     */
    private function render_catalog_consent( $host ) {
        $can_load = current_user_can( 'manage_options' ) || current_user_can( 'activate_plugins' ) || current_user_can( 'update_plugins' );
        $source   = '' !== $host ? $host : 'BrightLeaf Digital';
        ?>
        <section class="gops-content">
            <div class="gops-card">
                <h2>The GravityOps suite</h2>
                <p>GravityOps is a family of add-ons by BrightLeaf Digital that extend Gravity Forms and GravityView: AI feeds, scheduling and recurring submissions, email and messaging, search, charts, Kanban boards, workflow steps, integrations and more. Each plugin's settings live under this GravityOps menu.</p>
                <p>Load the product catalog to see GravityOps plugins, updates, news and offers, and to install or activate plugins from this page. Loading it downloads the catalog, its content and product icons from <?= esc_html( $source ); ?>. No personal data or site content is sent; like any web request, it reveals your server's IP address. Once loaded, the catalog is kept up to date in the background.</p>
                <?php if ( $can_load ) : ?>
                    <p><button class="button button-primary" type="button" data-gops-action="load-catalog">Load product catalog</button></p>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }

    /**
     * Refresh update data for active plugins (Freemius or WP.org) before reading the transient.
     *
     * @param array $items Catalog items.
     *
     * @return array Update response array from the update transient.
     */
    private function refresh_updates_for_active_plugins( array $items ): array {
        $installed_plugins = InstalledPlugins::all();
        $expired           = $this->expire_lagging_wporg_updates( $items, $installed_plugins );
        ( new UpdateProviderRegistry() )->refresh( $items, $installed_plugins );
        if ( $expired ) {
            $this->finish_wporg_requery( $expired );
        }
        $updates = get_site_transient( 'update_plugins' );
        return is_object( $updates ) && isset( $updates->response ) && is_array( $updates->response ) ? $updates->response : [];
    }

    /**
     * Drop our WordPress.org plugins' cached update data when the catalog lists a newer release.
     *
     * WordPress.org holds a new release for a few hours during automated review, so the update
     * cache can predate it by up to 12 hours. Removing a plugin's checked version makes the next
     * wp_update_plugins() call query WordPress.org again. Each plugin is re-queried once per
     * catalog version, network-wide, so dashboard loads never repeat it.
     *
     * @param array $items Catalog items.
     * @param array $installed_plugins Installed plugins data.
     *
     * @return array Removed cache entries keyed by plugin file, for restoring if the query fails.
     */
    private function expire_lagging_wporg_updates( array $items, array $installed_plugins ): array {
        $transient = get_site_transient( 'update_plugins' );
        if ( ! is_object( $transient ) ) {
            return []; // Without a cache, WordPress queries anyway.
        }
        $response  = isset( $transient->response ) && is_array( $transient->response ) ? $transient->response : [];
        $attempted = get_site_transient( 'gravityops_wporg_requery_v1' );
        $attempted = is_array( $attempted ) ? $attempted : [];
        $expired   = [];

        foreach ( $items as $item ) {
            if ( ! is_array( $item ) || ! in_array( $item['status'] ?? '', [ 'published', 'retired' ], true ) ) {
                continue;
            }
            $count = 0;
            $state = $this->apply_plugin_state( $item, $installed_plugins, $response, $count );
            $file  = $state['update_file'];
            if ( ! $state['has_update'] || $state['has_package'] || 'wordpress-org' !== $state['update_provider'] || ( $attempted[ $file ] ?? '' ) === $state['new_version'] ) {
                continue;
            }

            $attempted[ $file ] = $state['new_version'];
            foreach ( [ 'checked', 'response', 'no_update' ] as $key ) {
                if ( isset( $transient->$key ) && is_array( $transient->$key ) && array_key_exists( $file, $transient->$key ) ) {
                    $expired[ $file ][ $key ] = $transient->{$key}[ $file ];
                    unset( $transient->{$key}[ $file ] );
                }
            }
            $expired[ $file ] = $expired[ $file ] ?? [];
        }

        if ( $expired ) {
            set_site_transient( 'gravityops_wporg_requery_v1', $attempted, WEEK_IN_SECONDS );
            set_site_transient( 'update_plugins', $transient );
        }

        return $expired;
    }

    /**
     * Make sure WordPress re-queried the expired plugins, and put their old data back if it could not.
     *
     * A failed query leaves no checked version, which would make WordPress retry on every later
     * update check instead of waiting for its normal schedule.
     *
     * @param array $expired Removed cache entries keyed by plugin file.
     *
     * @return void
     */
    private function finish_wporg_requery( array $expired ): void {
        // A no-op when a provider already re-queried during this request.
        wp_update_plugins();

        $transient = get_site_transient( 'update_plugins' );
        if ( ! is_object( $transient ) ) {
            return;
        }

        $restored = false;
        foreach ( $expired as $file => $entries ) {
            if ( isset( $transient->checked[ $file ] ) ) {
                continue;
            }
            foreach ( $entries as $key => $entry ) {
                if ( ! isset( $transient->$key ) || ! is_array( $transient->$key ) ) {
                    $transient->$key = [];
                }
                $transient->{$key}[ $file ] = $entry;
                $restored                   = true;
            }
        }

        if ( $restored ) {
            set_site_transient( 'update_plugins', $transient );
        }
    }

    /**
     * Remove update entries for specific plugins after updating.
     *
     * @param array<int,string> $plugin_files Plugin files that were updated.
     * @param array             $installed_plugins Installed plugins data.
     *
     * @return void
     */
    private function clear_update_entries( array $plugin_files, array $installed_plugins ): void {
        if ( empty( $plugin_files ) ) {
            return;
        }

        $transient = get_site_transient( 'update_plugins' );
        if ( ! is_object( $transient ) ) {
            return;
        }
        if ( empty( $transient->response ) || ! is_array( $transient->response ) ) {
            $transient->response = [];
        }
        if ( empty( $transient->checked ) || ! is_array( $transient->checked ) ) {
            $transient->checked = [];
        }
        if ( empty( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
            $transient->no_update = [];
        }

        foreach ( $plugin_files as $file ) {
            unset( $transient->response[ $file ] );

            $installed_version = $installed_plugins[ $file ]['Version'] ?? '';
            if ( $installed_version ) {
                $transient->checked[ $file ]   = $installed_version;
                $transient->no_update[ $file ] = (object) [
                    'plugin'      => $file,
                    'slug'        => dirname( $file ),
                    'new_version' => $installed_version,
                    'url'         => '',
                    'package'     => '',
                ];
            }
        }

        $transient->last_checked = time();
        set_site_transient( 'update_plugins', $transient );
    }

    /**
     * Apply runtime state to a catalog item.
     *
     * @param array $item Catalog item.
     * @param array $installed_plugins Installed plugins data.
     * @param array $update_response Update transient response data.
     * @param int   $updates_count Running updates count (by reference).
     *
     * @return array
     */
    private function apply_plugin_state( array $item, array $installed_plugins, array $update_response, int &$updates_count ): array {
        $premium        = $item['premium_file'] ?? '';
        $free           = $item['free_file'] ?? '';
        $has_premium    = $premium && isset( $installed_plugins[ $premium ] );
        $has_free       = $free && isset( $installed_plugins[ $free ] );
        $active_premium = $has_premium && is_plugin_active( $premium );
        $active_free    = $has_free && is_plugin_active( $free );
        $file           = $active_premium ? $premium : ( $active_free ? $free : ( $has_premium ? $premium : ( $has_free ? $free : '' ) ) );
        $active         = $active_premium || $active_free;
        $version        = $file ? ( $installed_plugins[ $file ]['Version'] ?? '' ) : '';
        $update         = $file ? ( $update_response[ $file ] ?? null ) : null;
        $new_version    = is_object( $update ) ? ( $update->new_version ?? '' ) : '';
        $has_update     = $file && is_string( $new_version ) && version_compare( $new_version, $version, '>' );
        $has_package    = $has_update && ! empty( $update->package );
        $latest         = $item['latest_version'] ?? '';
        if ( $file && is_string( $latest ) && '' !== $latest && version_compare( $latest, $version, '>' ) && ( ! $has_update || version_compare( $latest, $new_version, '>' ) ) ) {
            $has_update  = true;
            $new_version = $latest;
            $has_package = false;
        }
        if ( $file === $premium && ! $active_premium ) {
            $has_package = false;
        }
        if ( 'coming-soon' === ( $item['status'] ?? '' ) ) {
            $has_update  = false;
            $has_package = false;
        }
        if ( $has_update ) {
            ++$updates_count;
        }
        $provider = '';
        foreach ( $item['variants'] ?? [] as $variant ) {
            if ( $file && is_array( $variant ) && ( $variant['plugin_file'] ?? '' ) === $file ) {
                $provider = (string) ( $variant['update_provider'] ?? '' );
            }
        }
        return array_merge(
            $item,
            [
				'is_installed'       => ( $has_premium || $has_free ),
				'is_installed_prem'  => $has_premium,
				'is_installed_free'  => $has_free,
				'is_active'          => $active,
				'version'            => $version,
				'has_update'         => $has_update,
				'has_package'        => $has_package,
				'new_version'        => $new_version,
				'update_file'        => $has_update ? $file : '',
				'update_provider'    => $provider,
				'plugin_file_active' => $active ? $file : '',
				'plugin_file_action' => $file,
				'uses_free'          => $file && $file === $free,
			]
            );
    }

    /**
     * Enqueues admin assets for the GravityOps plugin in WordPress.
     *
     * This method ensures that relevant CSS and JS assets are loaded on specific admin pages
     * where the GravityOps functionality is applicable. It checks the current screen context
     * to determine if the assets should be included, avoiding unnecessary asset loading on unrelated pages.
     *
     * @param string $hook The current admin page hook suffix. Used to identify if the current
     *                     page is associated with GravityOps functionality.
     *
     * @return void
     */
    public function enqueue_assets( $hook ) {
        $page                 = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $is_gravityops_screen = ( false !== strpos( (string) $hook, 'gravity_ops' ) ) || ( 'gravity_ops' === $page );
        $is_gf_page           = ( 0 === strpos( $page, 'gf_' ) ) || ( false !== strpos( (string) $hook, 'forms_page_gf' ) );

        // Freemius pages are left to AdminShell, which only styles those owned by a registered plugin.
        $this->core->admin_assets()->enqueue( $is_gravityops_screen, false, $is_gf_page );
    }

    /**
     * Render admin notices for actions taken on the dashboard (activation errors, etc.).
     *
     * @return void
     */
    public function render_admin_notices() {
        $is_gravityops_screen = isset( $_GET['page'] ) && 'gravity_ops' === sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! $is_gravityops_screen ) {
            return;
        }

        $error  = get_transient( 'gops_error' );
        $notice = get_transient( 'gops_notice' );
        if ( $error ) {
            delete_transient( 'gops_error' );
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
        }
        if ( $notice ) {
            delete_transient( 'gops_notice' );
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
        }
    }

    /**
     * Register AJAX handlers for the dashboard.
     *
     * Called only for the provider, so the copy that renders the dashboard also answers it.
     * Each handler exits, so the first callback wins. Copies from older releases register at
     * the default priority from their constructor, so the provider registers earlier to stay
     * ahead of them; otherwise an older copy whose catalog lacks a plugin answers for it.
     *
     * @return void
     */
    public function register_ajax_handlers(): void {
        if ( $this->did_ajax_hook ) {
            return;
        }

        $priority = 5;
        add_action( 'wp_ajax_gops_toggle_plugin', [ $this, 'ajax_toggle_plugin' ], $priority );
        add_action( 'wp_ajax_gops_update_plugin', [ $this, 'ajax_update_plugin' ], $priority );
        add_action( 'wp_ajax_gops_update_all', [ $this, 'ajax_update_all' ], $priority );
        add_action( 'wp_ajax_gops_refresh_updates', [ $this, 'ajax_refresh_updates' ], $priority );
        add_action( 'wp_ajax_gops_check_suite_updates', [ $this, 'ajax_check_suite_updates' ], $priority );
        add_action( 'wp_ajax_gops_get_changelog', [ $this, 'ajax_get_changelog' ], $priority );
        add_action( 'wp_ajax_gops_revoke_catalog', [ $this, 'ajax_revoke_catalog' ], $priority );
        $this->did_ajax_hook = true;
    }

    /**
     * Whether a plugin is activated for the whole network.
     *
     * @param string $plugin_file Plugin basename.
     * @return bool
     */
    private function is_network_active( string $plugin_file ): bool {
        return is_multisite() && is_plugin_active_for_network( $plugin_file );
    }

    /**
     * Restore a plugin's activation after an upgrade.
     *
     * The upgrader can leave an updated plugin inactive (Plugin_Upgrader::upgrade() deactivates it
     * first), which for a network-activated plugin removes the network activation. Re-activating it on the current
     * site only would leave every other site in the network without it.
     *
     * @param string $plugin_file        Plugin basename.
     * @param bool   $was_active         Whether it was active on the current site before.
     * @param bool   $was_network_active Whether it was network-activated before.
     * @return void
     */
    private function restore_activation( string $plugin_file, bool $was_active, bool $was_network_active ): void {
        if ( $was_network_active ) {
            if ( ! is_plugin_active_for_network( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', true, true );
            }
            return;
        }
        if ( $was_active && ! is_plugin_active( $plugin_file ) ) {
            activate_plugin( $plugin_file );
        }
    }

    /**
     * AJAX handler for activating or deactivating a plugin from the dashboard.
     *
     * @return void
     */
    public function ajax_toggle_plugin() {
        check_ajax_referer( 'gops_admin', 'nonce' );

        if ( ! current_user_can( 'activate_plugins' ) ) {
            wp_send_json_error( [ 'message' => 'You do not have permission to activate plugins.' ], 403 );
        }

        $slug        = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
        $action      = sanitize_key( wp_unslash( $_POST['toggle'] ?? '' ) );
        $plugin_file = $this->action_file( $slug );

        if ( empty( $slug ) || empty( $plugin_file ) || ! in_array( $action, [ 'activate', 'deactivate' ], true ) ) {
            wp_send_json_error( [ 'message' => 'Missing or invalid plugin data.' ], 400 );
        }

        if ( ! function_exists( 'activate_plugin' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        // deactivate_plugins() would remove a network activation from every site in the network.
        if ( 'deactivate' === $action && $this->is_network_active( $plugin_file ) ) {
            wp_send_json_error( [ 'message' => 'This plugin is network-activated. Deactivate it from Network Admin → Plugins.' ], 400 );
        }

        ob_start();
        if ( 'activate' === $action ) {
            $result = activate_plugin( $plugin_file );
            $output = ob_get_clean();
            if ( is_wp_error( $result ) ) {
                wp_send_json_error( [ 'message' => $result->get_error_message() ], 500 );
            }
            $message = ! empty( $output ) ? 'Plugin activated (with output).' : 'Plugin activated.';

            $catalog_item = $this->core->catalog()->find( $slug );
            if ( $catalog_item ) {
                $this->refresh_updates_for_active_plugins( [ $catalog_item ] );
            }
        } else {
            deactivate_plugins( $plugin_file );
            ob_end_clean();
            $message = 'Plugin deactivated.';
        }

        $items                                       = $this->core->catalog()->all();
        $installed_plugins                           = InstalledPlugins::all();
        $update_transient                            = get_site_transient( 'update_plugins' );
        $update_response                             = ( is_object( $update_transient ) && isset( $update_transient->response ) && is_array( $update_transient->response ) ) ? $update_transient->response : [];
        [ $items, $updates_count, $updatable_count ] = $this->hydrate_items_with_state( $items, $installed_plugins, $update_response );

        // The action already succeeded; without a tile to redraw, say so instead of failing.
        $item = $this->find_item_by_slug( $items, $slug );
        if ( ! $item ) {
            wp_send_json_success( [ 'message' => $message . ' Reload the page to see its current status.' ] );
        }

        wp_send_json_success(
            [
                'message'         => $message,
                'slug'            => $slug,
                'tile_html'       => $this->build_tile_html( $item ),
                'updates_count'   => $updates_count,
                'updatable_count' => $updatable_count,
            ]
        );
    }

    /**
     * AJAX handler for updating a single plugin.
     *
     * @return void
     */
    public function ajax_update_plugin() {
        check_ajax_referer( 'gops_admin', 'nonce' );

        if ( ! current_user_can( 'update_plugins' ) ) {
            wp_send_json_error( [ 'message' => 'You do not have permission to update plugins.' ], 403 );
        }

        $slug        = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
        $plugin_file = $this->action_file( $slug );

        if ( empty( $slug ) || empty( $plugin_file ) ) {
            wp_send_json_error( [ 'message' => 'Missing plugin data.' ], 400 );
        }

        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $was_active         = is_plugin_active( $plugin_file );
        $was_network_active = $this->is_network_active( $plugin_file );

        $items             = $this->core->catalog()->all();
        $installed_plugins = InstalledPlugins::all();

        foreach ( $items as $item ) {
            $upgrade_url = $this->get_update_upgrade_url( $item, $plugin_file );
            if ( '' !== $upgrade_url ) {
                wp_send_json_error(
                    [
                        'message'     => 'Upgrade your plan or renew your license to install this update.',
                        'upgrade_url' => $upgrade_url,
                    ],
                    403
                );
            }
        }

        $current = get_site_transient( 'update_plugins' );
        if ( ! is_object( $current ) || empty( $current->response[ $plugin_file ] ) ) {
            wp_send_json_error( [ 'message' => 'No update data is available for this plugin.' ], 400 );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';

        // bulk_upgrade() even for one plugin, as core's own update button does: unlike upgrade(),
        // it puts the site in maintenance mode while an active (or multisite) plugin's files are
        // replaced, so no other request can load a half-written copy and fatal.
        $upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
        $results  = $upgrader->bulk_upgrade( [ $plugin_file ], [ 'clear_update_cache' => false ] );
        $result   = is_array( $results ) ? ( $results[ $plugin_file ] ?? null ) : null;

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( [ 'message' => $result->get_error_message() ], 500 );
        }
        // A successful update returns the install details; true means nothing was installed.
        if ( ! is_array( $result ) ) {
            wp_send_json_error( [ 'message' => 'Plugin update failed.' ], 500 );
        }

        $this->restore_activation( $plugin_file, $was_active, $was_network_active );

        wp_clean_plugins_cache();
        InstalledPlugins::flush();
        $installed_plugins = InstalledPlugins::all();
        $this->clear_update_entries( [ $plugin_file ], $installed_plugins );
        $update_transient                            = get_site_transient( 'update_plugins' );
        $update_response                             = ( is_object( $update_transient ) && isset( $update_transient->response ) && is_array( $update_transient->response ) ) ? $update_transient->response : [];
        [ $items, $updates_count, $updatable_count ] = $this->hydrate_items_with_state( $items, $installed_plugins, $update_response );

        // The update already succeeded; without a tile to redraw, say so instead of failing.
        $item = $this->find_item_by_slug( $items, $slug );
        if ( ! $item ) {
            wp_send_json_success( [ 'message' => 'Plugin updated. Reload the page to see its current status.' ] );
        }

        wp_send_json_success(
            [
                'message'         => 'Plugin updated.',
                'slug'            => $slug,
                'tile_html'       => $this->build_tile_html( $item ),
                'updates_count'   => $updates_count,
                'updatable_count' => $updatable_count,
            ]
        );
    }

    /**
     * Split Plugin_Upgrader::bulk_upgrade() results into installed updates and errors.
     *
     * A plugin's result is the install-details array when its update was installed, true when
     * there was nothing to install, a WP_Error when it failed, and false or null when the
     * upgrader stopped without saying why.
     *
     * @param mixed $results           Return value of bulk_upgrade().
     * @param array $installed_plugins get_plugins() from before the update, for plugin names.
     * @return array{0: string[], 1: string[]} Updated plugin files, then error messages.
     */
    private function summarize_bulk_results( $results, array $installed_plugins ): array {
        $updated = [];
        $errors  = [];
        if ( ! is_array( $results ) ) {
            return [ $updated, $errors ];
        }

        foreach ( $results as $file => $res ) {
            if ( is_array( $res ) ) {
                $updated[] = $file;
            } elseif ( is_wp_error( $res ) ) {
                $errors[] = $res->get_error_message();
            } elseif ( true !== $res ) {
                $name     = $installed_plugins[ $file ]['Name'] ?? $file;
                $errors[] = $name . ' could not be updated.';
            }
        }

        return [ $updated, $errors ];
    }

    /**
     * AJAX handler for updating all plugins with updates available.
     *
     * @return void
     */
    public function ajax_update_all() {
        check_ajax_referer( 'gops_admin', 'nonce' );

        if ( ! current_user_can( 'update_plugins' ) ) {
            wp_send_json_error( [ 'message' => 'You do not have permission to update plugins.' ], 403 );
        }

        $items                                       = $this->core->catalog()->all();
        $installed_plugins                           = InstalledPlugins::all();
        $update_transient                            = get_site_transient( 'update_plugins' );
        $update_response                             = ( is_object( $update_transient ) && isset( $update_transient->response ) && is_array( $update_transient->response ) ) ? $update_transient->response : [];
        [ $items, $updates_count, $updatable_count ] = $this->hydrate_items_with_state( $items, $installed_plugins, $update_response );

        $plugins_to_update     = [];
        $active_before         = [];
        $network_active_before = [];
        foreach ( $items as $item ) {
            if ( ! in_array( $item['status'] ?? '', [ 'published', 'retired' ], true ) || empty( $item['has_update'] ) || empty( $item['has_package'] ) ) {
                continue;
            }
            $file = ! empty( $item['update_file'] ) ? $item['update_file'] : ( $item['plugin_file_action'] ?? '' );
            if ( $file ) {
                $plugins_to_update[] = $file;
                if ( is_plugin_active( $file ) ) {
                    $active_before[] = $file;
                }
                if ( $this->is_network_active( $file ) ) {
                    $network_active_before[] = $file;
                }
            }
        }
        $plugins_to_update = array_values( array_unique( $plugins_to_update ) );

        if ( empty( $plugins_to_update ) ) {
            wp_send_json_error( [ 'message' => 'No plugin updates are available.' ], 400 );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';

        $upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
        $result   = $upgrader->bulk_upgrade( $plugins_to_update, [ 'clear_update_cache' => false ] );

        if ( false === $result ) {
            wp_send_json_error( [ 'message' => 'Plugin updates failed.' ], 500 );
        }

        // Reactivate plugins that were active before, network-wide where they were.
        foreach ( array_unique( array_merge( $active_before, $network_active_before ) ) as $file ) {
            $this->restore_activation( $file, in_array( $file, $active_before, true ), in_array( $file, $network_active_before, true ) );
        }

        [ $successful_updates, $errors ] = $this->summarize_bulk_results( $result, $installed_plugins );

        wp_clean_plugins_cache();
        InstalledPlugins::flush();
        $installed_plugins = InstalledPlugins::all();
        if ( ! empty( $successful_updates ) ) {
            $this->clear_update_entries( $successful_updates, $installed_plugins );
        }
        $update_transient                            = get_site_transient( 'update_plugins' );
        $update_response                             = ( is_object( $update_transient ) && isset( $update_transient->response ) && is_array( $update_transient->response ) ) ? $update_transient->response : [];
        [ $items, $updates_count, $updatable_count ] = $this->hydrate_items_with_state( $items, $installed_plugins, $update_response );

        $tiles = [];
        foreach ( $items as $item ) {
            if ( empty( $item['slug'] ) ) {
                continue;
            }
            $tiles[ $item['slug'] ] = $this->build_tile_html( $item );
        }

        $message = empty( $errors ) ? 'Updates complete.' : 'Some updates failed.';

        wp_send_json_success(
            [
                'message'         => $message,
                'tiles'           => $tiles,
                'updates_count'   => $updates_count,
                'updatable_count' => $updatable_count,
                'errors'          => $errors,
            ]
        );
    }

    /**
     * AJAX handler for fetching a plugin changelog.
     *
     * @return void
     */
    public function ajax_get_changelog() {
        check_ajax_referer( 'gops_admin', 'nonce' );
        $this->require_catalog_capability();
        $slug = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
        $item = $this->core->catalog()->find( $slug );
        if ( ! $item ) {
            wp_send_json_error( [ 'message' => 'Plugin not found.' ], 404 );
        }
        $endpoint = $this->core->catalog()->changelog_endpoint( $slug );
        $response = $endpoint ? wp_remote_get(
            $endpoint,
            [
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => 250 * 1024 + 1,
			]
            ) : false;
        $html     = '';
        if ( $response && ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
            $raw  = wp_remote_retrieve_body( $response );
            $body = strlen( $raw ) <= 250 * 1024 ? json_decode( $raw, true ) : null;
            if ( is_array( $body ) && 1 === ( $body['schema_version'] ?? null ) && ( $body['product_id'] ?? '' ) === $item['product_id'] && is_string( $body['html'] ?? null ) ) {
                $html = wp_kses_post( $body['html'] );
            }
        }
        wp_send_json_success(
            [
				'title'     => $item['name'],
				'changelog' => $html ?: 'Changelog not available.',
				'full_url'  => $item['changelog_url'],
			]
            );
    }

    /**
     * AJAX handler for refreshing updates in the background.
     *
     * @return void
     */
    public function ajax_refresh_updates() {
        check_ajax_referer( 'gops_admin', 'nonce' );
        $this->require_catalog_capability();
        $items   = $this->core->catalog()->all();
        $updates = $this->refresh_updates_for_active_plugins( $items );
        wp_send_json_success( $this->refresh_payload( $items, $updates, sanitize_key( wp_unslash( $_POST['gops_filter'] ?? 'all' ) ) ) );
    }

    /**
     * AJAX handler for checking suite updates from a central repository.
     * This handles both active and inactive plugins by querying the changelog endpoint.
     *
     * @return void
     */
    public function ajax_check_suite_updates() {
        check_ajax_referer( 'gops_admin', 'nonce' );
        $this->require_catalog_capability();
        $manual = isset( $_POST['manual'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['manual'] ) );
        if ( $manual ) {
            // An explicit refresh is the administrator choosing to load the catalog.
            $this->core->catalog()->grant_consent();
        }
        $this->core->catalog()->refresh( $manual );
        $updates = get_site_transient( 'update_plugins' );
        wp_send_json_success( $this->refresh_payload( $this->core->catalog()->all(), is_object( $updates ) && isset( $updates->response ) && is_array( $updates->response ) ? $updates->response : [], sanitize_key( wp_unslash( $_POST['gops_filter'] ?? 'all' ) ) ) );
    }

    /**
     * AJAX handler that stops loading the catalog and forgets the downloaded copy.
     *
     * @return void
     */
    public function ajax_revoke_catalog() {
        check_ajax_referer( 'gops_admin', 'nonce' );
        $this->require_catalog_capability();
        if ( ! $this->core->catalog()->revoke_consent() ) {
            wp_send_json_error( [ 'message' => 'The product catalog setting could not be changed.' ], 500 );
        }
        wp_send_json_success( [ 'message' => 'The product catalog will no longer be loaded.' ] );
    }

    /**
     * Require local plugin-management access before catalog AJAX work.
     *
     * @return void
     */
    private function require_catalog_capability() {
        if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'activate_plugins' ) && ! current_user_can( 'update_plugins' ) ) {
            wp_send_json_error( [ 'message' => 'You do not have permission to manage suite plugins.' ], 403 );
        }
    }

    /**
     * Derive an actionable installed basename; browser plugin paths are ignored.
     *
     * @param string $slug Requested product identity.
     * @return string
     */
    private function action_file( $slug ) {
        $item = $this->core->catalog()->find( $slug );
        if ( ! $item || ! in_array( $item['status'] ?? '', [ 'published', 'retired' ], true ) ) {
            return '';
        }
        $count = 0;
        $item  = $this->apply_plugin_state( $item, InstalledPlugins::all(), [], $count );
        return $item['plugin_file_action'];
    }

    /**
     * Compose complete reconciliation metadata from server-side state.
     *
     * @param array  $items Accepted catalog products.
     * @param array  $updates Authoritative local update data.
     * @param string $filter Current dashboard filter.
     * @return array
     */
    private function refresh_payload( $items, $updates, $filter = 'all' ) {
        [ $items, $count, $updatable ] = $this->hydrate_items_with_state( $items, InstalledPlugins::all(), $updates );
        $tiles                         = [];
        $visible                       = [];
        $categories                    = [];
        foreach ( $items as $item ) {
            $tiles[ $item['slug'] ]      = $this->build_tile_html( $item );
            $categories[ $item['slug'] ] = $item['category'];
            if ( $this->matches_filter( $item, $filter ) ) {
                $visible[] = $item['slug'];
            }
        }
        $status = $this->core->catalog()->status();
        $suite  = $this->core->catalog()->suite();
        return [
			'tiles'           => $tiles,
			'ordered_slugs'   => array_keys( $tiles ),
			'visible_slugs'   => $visible,
			'tile_categories' => $categories,
			'categories'      => $suite['categories'] ?? [],
			'revision'        => $status['revision'],
			'catalog_status'  => $status,
			'fresh_catalog'   => 'fresh' === $status['state'],
			'filter'          => $filter,
			'updates_count'   => $count,
			'updatable_count' => $updatable,
		];
    }

    /**
     * Apply the current dashboard filter consistently for render and AJAX.
     *
     * @param array  $item Hydrated product.
     * @param string $filter Active filter.
     * @return bool
     */
    private function matches_filter( $item, $filter ) {
        $matches = [
            'updates'       => ! empty( $item['has_update'] ),
            'active'        => ! empty( $item['is_active'] ),
            'installed'     => ! empty( $item['is_installed'] ) && empty( $item['is_active'] ),
            'not-installed' => empty( $item['is_installed'] ),
        ];
        return $matches[ $filter ] ?? true;
    }

    /**
     * Find a catalog item by slug within a hydrated list.
     *
     * @param array  $items Hydrated catalog items.
     * @param string $slug Item slug.
     *
     * @return array|null
     */
    private function find_item_by_slug( array $items, string $slug ): ?array {
        foreach ( $items as $item ) {
            if ( ( $item['slug'] ?? '' ) === $slug ) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Handle activate/deactivate actions from the dashboard tiles.
     *
     * @return void
     */
    public function maybe_handle_plugin_toggle() {
        $method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
        if ( 'post' !== $method ) {
            return;
        }
        if ( empty( $_POST['gops-action'] ) || empty( $_POST['plugin'] ) || empty( $_POST['gops_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return;
        }
        $action      = sanitize_key( wp_unslash( $_POST['gops-action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $slug        = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $plugin_file = $this->action_file( $slug );
        if ( '' === $plugin_file ) {
            return;
        }
        $nonce = sanitize_text_field( wp_unslash( $_POST['gops_nonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if ( ! wp_verify_nonce( $nonce, 'gops_toggle_' . $plugin_file ) ) {
            return;
        }
        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }

        if ( ! function_exists( 'activate_plugin' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if ( 'activate' === $action ) {
            // Capture unexpected output to avoid noisy screens; WP will still return WP_Error on failure.
            ob_start();
            $result = activate_plugin( $plugin_file );
            $output = ob_get_clean();
            if ( is_wp_error( $result ) ) {
                set_transient( 'gops_error', $result->get_error_message(), 30 );
            } elseif ( ! empty( $output ) ) {
                set_transient( 'gops_notice', 'Plugin activated. Note: the plugin printed output during activation.', 30 ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
            } else {
                set_transient( 'gops_notice', 'Plugin activated.', 30 ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
            }
        } elseif ( 'deactivate' === $action && $this->is_network_active( $plugin_file ) ) {
            // deactivate_plugins() would remove a network activation from every site in the network.
            set_transient( 'gops_error', 'This plugin is network-activated. Deactivate it from Network Admin → Plugins.', 30 );
        } elseif ( 'deactivate' === $action ) {
            ob_start();
            deactivate_plugins( $plugin_file );
            ob_end_clean();
            set_transient( 'gops_notice', 'Plugin deactivated.', 30 ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
        }

        // Redirect back to avoid resubmission.
        $redirect = remove_query_arg( [ 'gops-action', 'plugin', 'gops_nonce' ], wp_get_referer() );
        if ( ! $redirect ) {
            $redirect = admin_url( 'admin.php?page=gravity_ops' );
        }
        wp_safe_redirect( $redirect );
        exit;
    }


    /**
     * Retrieves the icon URL to be used for the GravityOps menu.
     *
     * Resolves the GravityOps menu icon URL from SuiteCore assets.
     * Falls back to a base64-encoded SVG when assets are unavailable.
     *
     * @return string The resolved URL of the GravityOps menu icon, or an empty string if none is found.
     */
	public function get_icon() {
        $base = $this->core->assets_base_url();
        $url  = $base ? trailingslashit( $base ) . 'images/ops-icon.svg' : '';
        return $url ?: $this->get_svg_icon();
    }

    /**
     * Generates a base64-encoded SVG icon.
     *
     * This method returns a base64-encoded string representation of an SVG icon. The SVG is a
     * static XML structure embedded within the method and styled using defined classes and gradients.
     * The returned string can be used as an inline source for displaying the icon in various UI components.
     *
     * @return string A base64-encoded string representation of the SVG icon, prefixed with the appropriate data URI scheme.
     */
    public function get_svg_icon() {
        $svg_xml = '<?xml version="1.0" encoding="utf-8"?><svg height="24" id="Layer_1" viewBox="0 0 300 300" width="24" xmlns="http://www.w3.org/2000/svg" >
<defs>
<style>
	  .cls-1 {
		fill: #fff;
	  }
	  .cls-4 {
		fill: #fff;
	  }
	</style>
<radialGradient cx="-28.79" cy="-50.67" fx="-28.79" fy="-50.67" gradientTransform="translate(.26 .38) scale(1.05)" gradientUnits="userSpaceOnUse" id="radial-gradient" r="433.22">
<stop offset="0" stop-color="#402a56"/>
<stop offset="1" stop-color="#2f2e41"/>
</radialGradient>
</defs>
<g>
<g>
<path class="cls-4" d="M204.44,45.16c-7.84,2.35-15.26,5.96-22.05,10.2,0,0-.02,0-.03.01-15.43,9.64-27.63,22.58-34.25,31.59-9.53,13-27.14,30.42-43.32,13.65-2.65-2.75-4.19-6.14-4.72-9.87-1.88-13.02,8.47-30.17,26.39-38.44,33.79-15.6,95.3-12.35,77.98-7.15Z" fill="black"/>
<path class="cls-1" d="M214.25,50.81c-4.41,2.77-11.39,11-16.43,17.33,0,0,0,0-.01,0-1.67,2.09-3.13,3.98-4.21,5.39-11.02,14.34-31.85,47.1-37.9,60.65-8.26,18.49-36.2,49.52-61.36,35.86-.16-.08-.32-.18-.47-.27-.04-.02-.08-.05-.12-.06-25.34-14.5-19.28-50.67,2.72-74.12-8.81,13.47-6.66,25.45.75,32.32,17.55,16.25,36.77,2.62,47.34-13.87,8.15-12.72,17.71-24.76,28.14-34.82,8.38-8.08,23.51-19.35,32.73-24.2,3.09-1.64,7.15-3.25,8.83-4.2Z" fill="black"/>
<path class="cls-1" d="M221.42,60.81c-.66,1.3-5.48,10.14-10.42,20.46t0,.01c-3.67,7.67-7.41,16.16-9.58,23-4.32,13.6-16.91,56.93-19.49,64.57-4.83,14.29-11.87,24.53-20.51,31.19-.29.23-.58.44-.88.66-9.4,6.88-20.63,9.65-32.99,8.88-15.67-.98-27.53-10.99-31.65-27.29,2.63,5.35,7.76,9.4,16.05,10.18,17.18,1.61,29.48-5.6,37.79-13.93,2.9-2.9,5.31-5.95,7.27-8.81,7.58-11.05,20.74-47.79,28.81-63.68,15.38-30.3,27.18-36.6,35.61-45.22Z" fill="black"/>
<path class="cls-1" d="M223.33,174.26h0c-.01.29-.03.58-.05.87-1.12,21.48-14.24,36.62-31.35,38.34-12.52,1.25-24.18-3-31.41-12.78.29-.21.58-.43.88-.66,3.05,1.98,6.75,3.07,11.19,3.03,22.82-.2,31.59-25.49,32.65-44.19,3.54-62.38,17.03-82.68,18.03-85.08-.29,4.36-4.98,17.58-5.62,30.49-.18,3.55-.23,7-.19,10.35h0c.27,21.03,4.28,38.11,5.6,51.39.28,2.83.36,5.58.27,8.23Z" fill="black"/>
<path class="cls-1" d="M241.9,175.78c-7.01,2.69-13.2,2.1-18.62-.65.02-.29.03-.58.05-.86,2.51.46,5.02.16,7.53-.96,11.48-5.11,7.91-25.36,3.03-36.08-4.65-10.23-7.63-25.56-8.77-44.1,5.25,23.34,16.89,31.95,23.93,41.17,6.73,8.81,16.03,32.6-7.15,41.48Z" fill="black"/>
</g>
</g>
</svg>';

        return sprintf( 'data:image/svg+xml;base64,%s', base64_encode( $svg_xml ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
    }
}
