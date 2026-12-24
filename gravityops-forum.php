<?php

/**
 * Plugin Name: GravityOps Forum - Lite
 * Description: Turn Gravity Forms forms and entries into a fully functional forum.
 * Version: 1.3.8
 * Author: BrightLeaf Digital
 * Author URI: https://brightleafdigital.io/
 * License: GPL-2.0+
 * Requires PHP: 8.0
 * Text Domain: gravityops-forum
 *
 */
use GOFRM\GravityOps\Core\SuiteCore\BootGuard;
use GOFRM\GravityOps\Core\SuiteCore\SuiteCore;
// If this file is called directly, abort.
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
define( 'GRAVITYOPS_FORUM_VERSION', '1.3.8' );
define( 'GRAVITYOPS_FORUM_PATH', plugin_dir_path( __FILE__ ) );
define( 'GRAVITYOPS_FORUM_BASENAME', plugin_basename( __FILE__ ) );
define( 'GRAVITYOPS_FORUM_PREFIX', 'gofrm_' );
if ( !function_exists( 'fs_dynamic_init' ) ) {
    require_once __DIR__ . '/vendor/freemius/wordpress-sdk/start.php';
    // Mark the SDK's start file as loaded so the Composer autoloader does not include it again.
    // A closure, not a named function: the free and premium builds load this same file, and a
    // named function declared by both would fatal before the SDK can hand over between them.
    (static function () {
        $autoload_files = __DIR__ . '/vendor/composer/autoload_files.php';
        if ( !file_exists( $autoload_files ) ) {
            return;
        }
        $freemius_start = str_replace( '\\', '/', __DIR__ . '/vendor/freemius/wordpress-sdk/start.php' );
        foreach ( require $autoload_files as $identifier => $file ) {
            if ( str_replace( '\\', '/', $file ) === $freemius_start ) {
                $GLOBALS['__composer_autoload_files'][$identifier] = true;
                return;
            }
        }
    })();
}
if ( function_exists( 'gofrm_fs' ) ) {
    gofrm_fs()->set_basename( false, __FILE__ );
} elseif ( !function_exists( 'gofrm_fs' ) ) {
    /**
     * Create a helper function for easy SDK access.
     */
    function gofrm_fs() {
        global $gofrm_fs;
        if ( !isset( $gofrm_fs ) ) {
            // Include Freemius SDK.
            // SDK is auto-loaded through Composer
            $gofrm_fs = fs_dynamic_init( [
                'id'                             => '26590',
                'slug'                           => 'gravityops-forum',
                'type'                           => 'plugin',
                'public_key'                     => 'pk_5b7fc72b86d22ea2a0e95a8b00af1',
                'is_premium'                     => false,
                'has_addons'                     => false,
                'has_paid_plans'                 => true,
                'is_org_compliant'               => true,
                'trial'                          => [
                    'days'               => 14,
                    'is_require_payment' => false,
                ],
                'menu'                           => [
                    'slug'        => 'gravityops-forum',
                    'contact'     => false,
                    'support'     => false,
                    'account'     => false,
                    'affiliation' => false,
                    'pricing'     => false,
                ],
                'has_affiliation'                => 'selected',
                'navigation'                     => 'tabs',
                'bundle_license_auto_activation' => true,
                'is_live'                        => true,
            ] );
        }
        return $gofrm_fs;
    }

    // Init Freemius.
    gofrm_fs();
    // Signal that SDK was initiated.
    do_action( 'gofrm_fs_loaded' );
    if ( !file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
        // Nothing below loads without the autoloader, the GravityOps core included, so stop here and say why.
        error_log( 'GravityOps Forum did not start: vendor/autoload.php is missing. Reinstall the plugin.' );
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- A plugin that cannot load must not fail silently.
        add_action( ( is_network_admin() ? 'network_admin_notices' : 'admin_notices' ), static function () {
            if ( current_user_can( 'activate_plugins' ) ) {
                echo '<div class="notice notice-error"><p><strong>GravityOps Forum</strong> could not start: its vendor/autoload.php file is missing. Reinstall the plugin.</p></div>';
            }
        } );
        return;
    }
    require_once __DIR__ . '/vendor/autoload.php';
    if ( file_exists( __DIR__ . '/vendor/GOFRM/autoload.php' ) ) {
        require_once __DIR__ . '/vendor/GOFRM/autoload.php';
    }
    /**
     * Register with SuiteCore early so the latest provider can be selected.
     */
    add_action( 'plugins_loaded', function () {
        if ( file_exists( __DIR__ . '/vendor/GOFRM/gravityops/core/assets/' ) ) {
            $assets_base_url = plugins_url( 'vendor/GOFRM/gravityops/core/assets/', __FILE__ );
        } else {
            $assets_base_url = plugins_url( 'vendor/gravityops/core/assets/', __FILE__ );
        }
        // Use ::class, not a string literal — Strauss rewrites the `use` import but
        // (as of 0.29.0) no longer prefixes class names inside string literals.
        if ( class_exists( SuiteCore::class ) ) {
            SuiteCore::register( [
                'assets_base_url' => $assets_base_url,
            ] );
        }
    }, 1 );
    add_action( 'admin_notices', function () {
        if ( is_admin() && current_user_can( 'activate_plugins' ) && !class_exists( 'GFForms' ) ) {
            echo '<div class="notice notice-warning"><p>GravityOps Forum requires Gravity Forms. Please install and activate Gravity Forms to use this plugin.</p></div>';
        }
    } );
    /**
     * Register Gravity Forms Addon
     */
    add_action( 'gform_loaded', function () {
        // Run through BootGuard, a failure here costs this plugin only, never the whole site.
        $bootstrap = static function () {
            if ( !method_exists( 'GFForms', 'include_addon_framework' ) ) {
                return;
            }
            GFForms::include_addon_framework();
            GFForms::include_feed_addon_framework();
            require_once GRAVITYOPS_FORUM_PATH . 'includes/interface-gravity-ops-forum-repository.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-visitor-text.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-addon.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-entry-repository.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-router.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-shortcodes.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-permissions.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-sitemap-provider.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-seo.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-nav-menu.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/interface-gravity-ops-forum-import-source.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-import-source-bbpress.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-import-source-wxr.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-import-source-wpforo.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-importer.php';
            require_once GRAVITYOPS_FORUM_PATH . 'includes/class-gravity-ops-forum-import-tools.php';
            GFAddOn::register( 'Gravity_Ops_Forum_Addon' );
        };
        if ( class_exists( BootGuard::class ) ) {
            BootGuard::run( 'GravityOps Forum', $bootstrap );
        } else {
            $bootstrap();
        }
    }, 5 );
    /**
     * Returns the instance of the Gravity_Ops_Forum_Addon class.
     *
     * @return Gravity_Ops_Forum_Addon|null
     */
    function gravityops_forum() {
        if ( class_exists( 'Gravity_Ops_Forum_Addon' ) ) {
            return Gravity_Ops_Forum_Addon::get_instance();
        }
        return null;
    }

    /**
     * Helper function for forum capability checks.
     *
     * @param string           $action   The action (view, post, reply, moderate).
     * @param int              $forum_id The forum ID.
     * @param int|WP_User|null $user     Optional. The user to check. Defaults to current user.
     * @return bool
     */
    function gravityops_forum_can(  $action, $forum_id = 0, $user = null  ) {
        $addon = gravityops_forum();
        if ( !$addon ) {
            return false;
        }
        // The permissions class is initialized in the addon.
        $permissions = $addon->get_permissions();
        if ( !$permissions ) {
            return false;
        }
        return $permissions->user_can( $action, $forum_id, $user );
    }

    // Ensure rewrite rules are flushed after activation to register forum routes.
    register_activation_hook( __FILE__, function () {
        if ( get_option( GRAVITYOPS_FORUM_PREFIX . 'flush_rewrite' ) ) {
            update_option( GRAVITYOPS_FORUM_PREFIX . 'flush_rewrite', 1 );
        } else {
            add_option( GRAVITYOPS_FORUM_PREFIX . 'flush_rewrite', 1 );
        }
    } );
}