<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use GFAPI;
use GFAddOn;
use GFCommon;
use GOFRM\GravityOps\Core\SuiteCore\SuiteCore;
use WP_Error;
use ReflectionObject;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * GravityOps AdminShell (root library version)
 *
 * Centralizes a branded header + pill tabs for all GravityOps plugins while
 * keeping the left admin menu clean (submenus removed after registration).
 */
class AdminShell {

    /**
     * SuiteCore instance.
     *
     * @var SuiteCore
     */
    private SuiteCore $core;

    /**
     * Tracks whether the shell has already booted (registered hooks).
     *
     * @var bool
     */
    private bool $did_boot = false;

    /**
     * An array of registered plugin pages.
     *
     * @var array<string,array>
     */
    private array $pages = [];

    /**
     * Extra admin page slugs that should be treated as shell pages.
     *
     * @var array<int,string>
     */
    private array $extra_shell_pages = [];

    /**
     * Current help tab catalog slug while rendering a page.
     *
     * @var string
     */
    private string $current_help_slug = '';

    // Note: We render the header inside the page callback to control vertical order
    // and then relocate notices via JS. No special wrapper tracking is needed.

    /**
     * Initialize the class by setting up WordPress actions related to admin menus and assets.
     *
     * @param SuiteCore $core SuiteCore instance.
     *
     * @return void
     */
    public function __construct( SuiteCore $core ) {
        $this->core = $core;
    }

    /**
     * Check if a plugin page with the given slug has been registered in the shell.
     *
     * Works across namespaces/copies via the shared instance filter.
     *
     * @param string $slug Page slug.
     * @return bool True if the page exists.
     */
    public function has_page( $slug ) {
        return isset( $this->pages[ $slug ] );
    }

    /**
     * Freemius slugs of the registered plugin pages, normalized to lowercase with hyphens.
     *
     * @return array<int, string>
     */
    public function freemius_slugs() {
        $slugs = [];
        foreach ( $this->pages as $slug => $args ) {
            $fs_slug = is_string( $args['freemius_slug'] ?? null ) && '' !== $args['freemius_slug'] ? $args['freemius_slug'] : (string) $slug;
            $slugs[] = str_replace( '_', '-', strtolower( $fs_slug ) );
        }
        return array_values( array_unique( $slugs ) );
    }

    /**
     * Read a registered page capability for screen-scoped actions.
     *
     * @param string $slug Registered page identifier.
     * @return string
     */
    public function page_capability( $slug ) {
        $capability = is_string( $slug ) && isset( $this->pages[ $slug ] ) ? ( $this->pages[ $slug ]['capability'] ?? 'manage_options' ) : '';
        return is_string( $capability ) ? $capability : '';
    }

    /**
     * Preserve supported older shells' page registrations at provider handover.
     *
     * Older releases expose no registration export API. Read only the two known
     * internal registration arrays during this compatibility bridge.
     *
     * @param object $previous Previous shell instance.
     * @return void
     */
    public function inherit_registrations( $previous ) {
        if ( ! is_object( $previous ) || $previous === $this ) {
            return;
        }
        $reflection = new ReflectionObject( $previous );
        foreach ( [ 'pages', 'extra_shell_pages' ] as $name ) {
            if ( ! $reflection->hasProperty( $name ) ) {
                continue;
            }
            $property = $reflection->getProperty( $name );
            // Needed before PHP 8.1, deprecated since 8.5.
            if ( PHP_VERSION_ID < 80100 ) {
                $property->setAccessible( true );
            }
            $registrations = $property->getValue( $previous );
            if ( ! is_array( $registrations ) ) {
                continue;
            }
            if ( 'pages' === $name ) {
                foreach ( $registrations as $slug => $args ) {
                    if ( ! isset( $this->pages[ $slug ] ) ) {
                        $this->register_plugin_page( $slug, $args );
                    }
                }
            } else {
                foreach ( $registrations as $slug ) {
                    if ( is_string( $slug ) ) {
                        $this->register_shell_page( $slug );
                    }
                }
            }
        }
    }

    /**
     * Build standard Freemius link tabs for a given plugin slug.
     *
     * Convention: pages are "{plugin_slug}-account", "{plugin_slug}-affiliation", "{plugin_slug}-pricing".
     *
     * Usage:
     *   $tabs = array_merge(
     *       [ 'overview' => [ 'label' => 'Overview', 'type' => 'render', 'callback' => ... ] ],
     *       SuiteCore::instance()->shell()->freemius_tabs( 'plugin-slug' )
     *   );
     *
     * @param string               $plugin_slug Base plugin slug used for admin pages.
     * @param array<string,string> $labels Optional custom labels for the three tabs: [ 'account' => 'Account', 'affiliation' => 'Affiliation', 'pricing' => 'Pricing' ].
     * @param string               $freemius_slug Optional Freemius base slug override.
     * @param bool                 $show_freemius_affiliation Whether to show the affiliation tab. Defaults to true.
     * @param object|null          $freemius Freemius SDK instance used to enforce registration and white-label policy.
     *
     * @return array<string,array<string,string>> Tabs config array suitable to merge with register_plugin_page() tabs.
     */
    public function freemius_tabs( $plugin_slug, $labels = [], $freemius_slug = '', $show_freemius_affiliation = true, $freemius = null ) {
        $default_labels = [
            'account'     => 'Account',
            'affiliation' => 'Affiliation',
            'pricing'     => 'Pricing',
        ];
        $labels         = array_merge( $default_labels, $labels );
        // Allow the Freemius base slug to be overridden/mapped for cases where the AdminShell page slug
        // differs from the SDK menu slug (e.g., hyphenated vs underscored).
        $fs_slug = $freemius_slug ?: $plugin_slug;

        $tabs = [
			'account' => [
				'label' => $labels['account'],
				'type'  => 'link',
				'url'   => admin_url( 'admin.php?page=' . $fs_slug . '-account' ),
			],
			'pricing' => [
				'label' => $labels['pricing'],
				'type'  => 'link',
				'url'   => admin_url( 'admin.php?page=' . $fs_slug . '-pricing' ),
			],
        ];

        if ( $show_freemius_affiliation ) {
            $tabs['affiliation'] = [
				'label' => $labels['affiliation'],
				'type'  => 'link',
				'url'   => admin_url( 'admin.php?page=' . $fs_slug . '-affiliation' ),
            ];
        } else {
            $tabs['affiliation'] = [
				'label'    => 'Affiliation',
				'type'     => 'link',
				'url'      => $this->core->catalog()->suite()['links']['affiliate'] ?? '',
                'external' => true,
            ];
        }

        if ( is_object( $freemius ) ) {
            $this->remove_freemius_tabs_capture( $freemius );

            if ( method_exists( $freemius, 'is_registered' ) && ! $freemius->is_registered() ) {
                unset( $tabs['account'] );
            }

            $is_whitelabeled = method_exists( $freemius, 'is_whitelabeled' ) && $freemius->is_whitelabeled();
            $is_agency       = method_exists( $freemius, 'is_plan_or_trial' ) && $freemius->is_plan_or_trial( 'agency' );
            if ( $is_whitelabeled || $is_agency ) {
                unset( $tabs['pricing'], $tabs['affiliation'] );
            }
        }

        return array_filter(
            $tabs,
            static function ( $tab ) {
				return ! empty( $tab['url'] );
			}
            );
    }

    /**
     * Stop Freemius from capturing and injecting its own settings-page tabs.
     *
     * Suite plugins use `navigation => tabs`, which makes Freemius look up the plugin's admin menu
     * entry to recognise the settings page. Suite pages are registered without a visible menu item,
     * so that lookup fails and Freemius raises "Trying to access array offset on false" warnings
     * on settings and Account page loads. The capture never matched for the same reason, and the
     * suite hides Freemius's native tabs and renders its own, so removing these hooks changes
     * nothing the user sees.
     *
     * @param object $freemius Freemius SDK instance.
     *
     * @return void
     */
    private function remove_freemius_tabs_capture( $freemius ) {
        remove_action( 'admin_footer', [ $freemius, '_tabs_capture' ] );
        remove_action( 'admin_footer', [ $freemius, '_add_freemius_tabs' ], 11 );
        remove_action( 'admin_enqueue_scripts', [ $freemius, '_store_tabs_styles' ], 9999999 );
    }

    /**
     * Render the legacy shared Feeds tab API through the configurable table renderer.
     *
     * Existing consumers may keep their current positional call unchanged. New consumers that
     * need extra columns or filters should call render_feeds_table().
     *
     * @param array  $feeds_and_forms    Array of [ 'feed' => array, 'form' => array ] rows.
     * @param string $gf_subview_slug    Gravity Forms settings subview slug.
     * @param string $plugin_short_title Short plugin title used for the table heading.
     * @param string $toggle_action      Admin-post action and nonce prefix for feed toggles.
     * @param array  $workflow_steps     Optional Gravity Flow steps.
     *
     * @return void
     */
    public function render_feeds_list( $feeds_and_forms, $gf_subview_slug, $plugin_short_title, $toggle_action, $workflow_steps = [] ) {
        $return_url = 'admin.php?page=' . $gf_subview_slug . '&tab=feeds';

        $this->render_feeds_table(
            $feeds_and_forms,
            [
                'gf_subview_slug' => $gf_subview_slug,
                'plugin_title'    => $plugin_short_title,
                'toggle_action'   => $toggle_action,
                'return_url'      => $return_url,
            ]
        );

        if ( ! empty( $workflow_steps ) ) {
            $this->render_workflow_steps_table( $workflow_steps, $toggle_action, $return_url );
        }
    }

    /**
     * Render a searchable feed inventory with shared links, status, and AJAX toggle controls.
     *
     * The optional row_callback receives the feed, form, and prebuilt shared cells. It may return
     * either a cell list or [ 'cells' => [...], 'filters' => [ 'key' => 'value' ] ].
     *
     * @param array $feeds_and_forms Array of [ 'feed' => array, 'form' => array ] rows.
     * @param array $config          Renderer configuration, optionally including workflow_steps.
     *
     * @return void
     */
    public function render_feeds_table( $feeds_and_forms, $config = [] ) {
        $feeds_and_forms = is_array( $feeds_and_forms ) ? $feeds_and_forms : [];
        $config          = is_array( $config ) ? $config : [];
        $gf_subview_slug = $config['gf_subview_slug'] ?? '';
        $plugin_title    = isset( $config['plugin_title'] ) ? (string) $config['plugin_title'] : '';
        $toggle_action   = isset( $config['toggle_action'] ) ? sanitize_key( (string) $config['toggle_action'] ) : '';
        $return_url      = isset( $config['return_url'] ) ? (string) $config['return_url'] : '';
        $capability      = isset( $config['capability'] ) ? sanitize_key( (string) $config['capability'] ) : $this->core->suite_menu()->get_parent_capability();
        $row_callback    = isset( $config['row_callback'] ) && is_callable( $config['row_callback'] ) ? $config['row_callback'] : null;
        $rows            = [];

        foreach ( $feeds_and_forms as $feed_and_form ) {
            if ( ! is_array( $feed_and_form ) || ! is_array( $feed_and_form['feed'] ?? null ) ) {
                continue;
            }

            $feed      = $feed_and_form['feed'];
            $form      = is_array( $feed_and_form['form'] ?? null ) ? $feed_and_form['form'] : [];
            $feed_id   = absint( $feed['id'] ?? 0 );
            $form_id   = absint( $form['id'] ?? ( $feed['form_id'] ?? 0 ) );
            $feed_name = sanitize_text_field( (string) ( $feed['meta']['feedName'] ?? ( 'Feed #' . $feed_id ) ) );
            $form_name = sanitize_text_field( (string) ( $form['title'] ?? 'Form unavailable' ) );
            $active    = ! empty( $feed['is_active'] );
            if ( is_string( $gf_subview_slug ) ) {
                $subview = $gf_subview_slug;
            } elseif ( is_callable( $gf_subview_slug ) ) {
                $subview = call_user_func( $gf_subview_slug, $feed, $form );
            } else {
                $subview = '';
            }
            // Gravity Forms compares the subview against the add-on slug case-sensitively, so the
            // case has to survive sanitization. sanitize_key() lowercases and would send an add-on
            // with a mixed-case slug to a subview no callback is registered for — a blank page.
            $subview   = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $subview );
            $feed_slug = sanitize_key( (string) ( $feed['addon_slug'] ?? $subview ) );
            $edit_feed = add_query_arg(
                [
                    'page'    => 'gf_edit_forms',
                    'view'    => 'settings',
                    'subview' => $subview,
                    'fid'     => $feed_id,
                    'id'      => $form_id,
                ],
                admin_url( 'admin.php' )
            );
            $edit_form = add_query_arg(
                [
                    'page' => 'gf_edit_forms',
                    'id'   => $form_id,
                ],
                admin_url( 'admin.php' )
            );
            $context   = [
                'feed'        => $feed,
                'form'        => $form,
                'feed_cell'   => [ 'html' => '<a class="gops-link" target="_blank" rel="noopener noreferrer" href="' . esc_url( $edit_feed ) . '"><strong>' . esc_html( $feed_name ) . '</strong></a>' ],
                'form_cell'   => [ 'html' => '<a class="gops-link" target="_blank" rel="noopener noreferrer" href="' . esc_url( $edit_form ) . '">' . esc_html( $form_name ) . '</a>' ],
                'status_cell' => [ 'html' => '<span class="gops-feed-status">' . GridRenderer::badge( $active ? 'Active' : 'Inactive', $active ? 'ok' : 'warn' ) . '</span>' ],
                'action_cell' => [ 'html' => $this->feed_toggle_form( $feed_id, $feed_slug, $active, $toggle_action, $return_url, $capability ) ],
            ];
            $row       = $row_callback ? call_user_func( $row_callback, $context ) : [
                $context['feed_cell'],
                $context['form_cell'],
                $context['status_cell'],
                $context['action_cell'],
            ];

            if ( is_array( $row ) ) {
                $rows[] = $row;
            }
        }

        $title   = isset( $config['title'] ) ? (string) $config['title'] : trim( $plugin_title . ' Feeds' );
        $columns = isset( $config['columns'] ) && is_array( $config['columns'] ) ? $config['columns'] : [ 'Feed', 'Form', 'Status', 'Action' ];
        $filters = isset( $config['filters'] ) && is_array( $config['filters'] ) ? $config['filters'] : [];
        if ( ! array_key_exists( 'search', $filters ) ) {
            $filters['search'] = [
                'label'       => 'Search feeds',
                'placeholder' => 'Search feeds',
            ];
        }
        if ( ! isset( $filters['no_results'] ) ) {
            $filters['no_results'] = 'No feeds match the current filters.';
        }

        $empty = isset( $config['empty'] ) && is_array( $config['empty'] ) ? $config['empty'] : [
            'title'   => 'No feeds yet',
            'message' => 'Create one from a form’s settings.',
        ];

        GridRenderer::table(
            [
                'title'      => $title,
                'intro'      => isset( $config['intro'] ) ? (string) $config['intro'] : 'Open a feed to edit its settings, or change its active status here.',
                'columns'    => $columns,
                'rows'       => $rows,
                'filters'    => $filters,
                'item_label' => isset( $config['item_label'] ) ? (string) $config['item_label'] : 'feed',
                'empty'      => $empty,
            ]
        );

        if ( ! empty( $config['workflow_steps'] ) && is_array( $config['workflow_steps'] ) ) {
            $this->render_workflow_steps_table( $config['workflow_steps'], $toggle_action, $return_url );
        }
    }

    /**
     * Render optional Gravity Flow steps beneath a plugin's feed inventory.
     *
     * @param array  $workflow_steps Workflow step/form pairs.
     * @param string $toggle_action  Parent plugin feed-toggle action.
     * @param string $return_url     Feed tab return URL.
     *
     * @return void
     */
    private function render_workflow_steps_table( $workflow_steps, $toggle_action, $return_url ) {
        $workflow_toggle_action = str_replace( '_toggle_feed', '_toggle_workflow_step', $toggle_action );
        if ( $workflow_toggle_action === $toggle_action ) {
            $workflow_toggle_action = 'gravityops_toggle_workflow_step';
        }

        $items = [];
        foreach ( $workflow_steps as $item ) {
            if ( ! is_array( $item ) || ! is_array( $item['step'] ?? null ) ) {
                continue;
            }
            $step               = $item['step'];
            $step['meta']       = [ 'feedName' => $step['step_label'] ?? ( 'Step #' . ( $step['id'] ?? 0 ) ) ];
            $step['addon_slug'] = 'gravityflow';
            $items[]            = [
                'feed' => $step,
                'form' => is_array( $item['form'] ?? null ) ? $item['form'] : [],
            ];
        }

        $this->render_feeds_table(
            $items,
            [
                'gf_subview_slug' => 'gravityflow',
                'title'           => 'Workflow Steps',
                'intro'           => 'Open a workflow step to edit its settings, or change its active status here.',
                'toggle_action'   => $workflow_toggle_action,
                'return_url'      => $return_url,
                'item_label'      => 'workflow step',
                'empty'           => [
                    'title'   => 'No workflow steps yet',
                    'message' => 'Create one from a form’s workflow settings.',
                ],
            ]
        );
    }

    /**
     * Processes the feed toggle action for a Gravity Forms add-on feed.
     * Validates the request, checks permissions, and toggles the activation state of the feed.
     *
     * @param string       $action_prefix Prefix used for nonce generation and verification.
     * @param string       $return_url   URL to redirect to after processing the toggle action.
     * @param string|array $feed_slugs  Optional allowed Gravity Forms add-on slug(s).
     * @param string       $capability  Optional capability override.
     *
     * @return void
     */
    public function process_feed_toggle( $action_prefix, $return_url, $feed_slugs = [], $capability = '' ) {
        $method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
        if ( 'post' !== $method ) {
            wp_safe_redirect( admin_url( $return_url ) );
            exit;
        }

        $fid             = isset( $_POST['feed_id'] ) ? absint( wp_unslash( $_POST['feed_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified below with wp_verify_nonce() before anything changes.
        $post_return_url = isset( $_POST['return_url'] ) ? sanitize_text_field( wp_unslash( $_POST['return_url'] ) ) : '';
        if ( ! empty( $post_return_url ) ) {
            $return_url = $post_return_url;
        }

        $nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['_wpnonce'] ) ) : '';
        if ( ! $fid || ! wp_verify_nonce( $nonce, $action_prefix . '_' . $fid ) ) {
            wp_safe_redirect( admin_url( $return_url ) );
            exit;
        }

        $capability = $capability ? sanitize_key( (string) $capability ) : $this->core->suite_menu()->get_parent_capability();
        if ( ! $this->can_manage_feeds( $capability ) ) {
            wp_safe_redirect( admin_url( $return_url ) );
            exit;
        }

        $this->toggle_feed_state( $fid, $feed_slugs );

        wp_safe_redirect( admin_url( $return_url ) );
        exit;
    }

    /**
     * Toggle a feed for the shared AJAX feed-table control.
     *
     * @return void
     */
    public function ajax_toggle_feed() {
        $feed_id    = isset( $_POST['feed_id'] ) ? absint( wp_unslash( $_POST['feed_id'] ) ) : 0;
        $feed_slug  = isset( $_POST['gops_feed_slug'] ) ? sanitize_key( wp_unslash( $_POST['gops_feed_slug'] ) ) : '';
        $capability = isset( $_POST['gops_capability'] ) ? sanitize_key( wp_unslash( $_POST['gops_capability'] ) ) : '';
        $nonce      = isset( $_POST['_gops_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_gops_ajax_nonce'] ) ) : '';

        if (
            ! $feed_id
            || '' === $feed_slug
            || '' === $capability
            || ! wp_verify_nonce( $nonce, $this->feed_toggle_ajax_nonce_action( $feed_id, $feed_slug, $capability ) )
        ) {
            wp_send_json_error( [ 'message' => 'Security check failed. Refresh and try again.' ], 403 );
        }

        if ( ! $this->can_manage_feeds( $capability ) ) {
            wp_send_json_error( [ 'message' => 'You do not have permission to manage this feed.' ], 403 );
        }

        $active = $this->toggle_feed_state( $feed_id, $feed_slug );
        if ( is_wp_error( $active ) ) {
            wp_send_json_error( [ 'message' => $active->get_error_message() ], 400 );
        }

        wp_send_json_success(
            [
                'active'       => $active,
                'action_label' => $active ? 'Deactivate' : 'Activate',
                'status_label' => $active ? 'Active' : 'Inactive',
            ]
        );
    }

    /**
     * Build a shared feed activation form with an admin-post fallback.
     *
     * @param int    $feed_id      Gravity Forms feed ID.
     * @param string $feed_slug    Gravity Forms add-on slug.
     * @param bool   $active       Current active state.
     * @param string $toggle_action Admin-post fallback action.
     * @param string $return_url   Feed tab return URL.
     * @param string $capability   Capability required to toggle the feed.
     *
     * @return string
     */
    private function feed_toggle_form( $feed_id, $feed_slug, $active, $toggle_action, $return_url, $capability ) {
        if ( ! $feed_id || '' === $feed_slug || '' === $toggle_action ) {
            return '';
        }

        $label = $active ? 'Deactivate' : 'Activate';
        $class = $active ? 'button' : 'button button-primary';
        $html  = '<form class="gops-feed-toggle" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-gops-ajax-url="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-gops-ajax-action="gops_toggle_feed">';
        $html .= '<input type="hidden" name="action" value="' . esc_attr( $toggle_action ) . '">';
        $html .= '<input type="hidden" name="return_url" value="' . esc_attr( $return_url ) . '">';
        $html .= '<input type="hidden" name="feed_id" value="' . esc_attr( (string) $feed_id ) . '">';
        $html .= '<input type="hidden" name="gops_feed_slug" value="' . esc_attr( $feed_slug ) . '">';
        $html .= '<input type="hidden" name="gops_capability" value="' . esc_attr( $capability ) . '">';
        $html .= '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( $toggle_action . '_' . $feed_id ) ) . '">';
        $html .= '<input type="hidden" name="' . esc_attr( SuiteCore::AJAX_VERSION_PARAM ) . '" value="' . esc_attr( SuiteCore::VERSION ) . '">';
        $html .= '<input type="hidden" name="_gops_ajax_nonce" value="' . esc_attr( wp_create_nonce( $this->feed_toggle_ajax_nonce_action( $feed_id, $feed_slug, $capability ) ) ) . '">';
        $html .= '<button class="' . esc_attr( $class ) . '" type="submit">' . esc_html( $label ) . '</button>';
        $html .= '</form>';

        return $html;
    }

    /**
     * Return the nonce action that binds an AJAX toggle to its feed and capability.
     *
     * @param int    $feed_id    Gravity Forms feed ID.
     * @param string $feed_slug  Gravity Forms add-on slug.
     * @param string $capability Capability required to toggle the feed.
     *
     * @return string
     */
    private function feed_toggle_ajax_nonce_action( $feed_id, $feed_slug, $capability ) {
        return 'gops_toggle_feed_' . $feed_id . '_' . $feed_slug . '_' . $capability;
    }

    /**
     * Check the capability protecting a shared feed toggle.
     *
     * @param string $capability Capability name.
     *
     * @return bool
     */
    private function can_manage_feeds( $capability ) {
        if ( 'gform_full_access' === $capability ) {
            return current_user_can( $capability );
        }

        if (
            str_starts_with( $capability, 'gravityforms_' )
            && class_exists( GFCommon::class )
            && method_exists( GFCommon::class, 'current_user_can_any' )
        ) {
            return GFCommon::current_user_can_any( [ $capability ] );
        }

        return current_user_can( $capability );
    }

    /**
     * Toggle a Gravity Forms feed through the public API.
     *
     * @param int          $feed_id     Gravity Forms feed ID.
     * @param string|array $feed_slugs  Optional allowed add-on slug(s).
     *
     * @return bool|WP_Error New active state or an error.
     */
    private function toggle_feed_state( $feed_id, $feed_slugs = [] ) {
        if ( ! class_exists( GFAPI::class ) ) {
            return new WP_Error( 'gops_feed_api_unavailable', 'Gravity Forms is unavailable.' );
        }

        $feed = GFAPI::get_feed( $feed_id );
        if ( is_wp_error( $feed ) || ! is_array( $feed ) ) {
            return new WP_Error( 'gops_feed_not_found', 'The selected feed could not be found.' );
        }

        $feed_slugs = array_filter( array_map( 'sanitize_key', (array) $feed_slugs ) );
        if ( ! empty( $feed_slugs ) && ! in_array( sanitize_key( (string) ( $feed['addon_slug'] ?? '' ) ), $feed_slugs, true ) ) {
            return new WP_Error( 'gops_feed_not_found', 'The selected feed could not be found.' );
        }

        $active = empty( $feed['is_active'] );
        $addon  = GFAddOn::get_addon_by_slug( (string) ( $feed['addon_slug'] ?? '' ) );
        if ( ! $addon || ! is_callable( [ $addon, 'update_feed_active' ] ) ) {
            return new WP_Error( 'gops_feed_addon_unavailable', 'The feed add-on is unavailable.' );
        }
        // Use the same public lifecycle as the native Gravity Forms feed toggle.
        $result = $addon->update_feed_active( $feed_id, $active );
        if ( is_wp_error( $result ) || false === $result ) {
            return is_wp_error( $result ) ? $result : new WP_Error( 'gops_feed_toggle_failed', 'The feed state could not be saved.' );
        }

        return $active;
    }

    /**
     * Helper to fetch workflow steps for specific types across all forms.
     *
     * @param string|array $step_types The step type(s) to filter by (e.g. 'iawgf_update_task' or ['type1', 'type2']).
     * @return array Array of items, each having 'step' (array) and 'form' (array).
     */
    public function get_workflow_steps_by_type( $step_types ) {
        if ( ! function_exists( 'gravity_flow' ) || ! class_exists( 'GFAPI' ) ) {
            return [];
        }

        $step_types = (array) $step_types;

        global $wpdb;
        $table_name = $wpdb->prefix . 'gf_addon_feed';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        // Check if table exists
        $has_table = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name;
        if ( ! $has_table ) {
            return [];
        }

        // Workflow steps in Gravity Flow are stored as feeds for the 'gravityflow' addon.
        $results = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table_name WHERE addon_slug = %s", 'gravityflow' ), ARRAY_A );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        if ( empty( $results ) ) {
            return [];
        }

        $steps = [];
        foreach ( $results as $row ) {
            $meta = json_decode( (string) $row['meta'], true );
            if ( ! is_array( $meta ) ) {
                continue;
            }

            $current_type = $meta['step_type'] ?? '';
            if ( in_array( $current_type, $step_types, true ) ) {
                $form_id = isset( $row['form_id'] ) ? (int) $row['form_id'] : 0;
                if ( ! $form_id ) {
                    continue;
                }
                $form = GFAPI::get_form( $form_id );
                if ( $form ) {
                    $steps[] = [
                        'step' => [
                            'id'         => $row['id'],
                            'form_id'    => $row['form_id'],
                            'is_active'  => $row['is_active'],
                            'step_label' => $meta['step_name'] ?? ( 'Step #' . $row['id'] ),
                        ],
                        'form' => $form,
                    ];
                }
            }
        }

        return $steps;
    }

    /**
     * Render a standard Help tab card.
     *
     * Legacy callers may still pass a link array; user-defined PHP methods allow
     * extra arguments, and this method intentionally ignores them.
     *
     * @return void
     */
    public function render_help_tab() {
        $links = $this->build_help_links();

        echo '<div class="gops-card">';
        echo '<h2 class="gops-title" style="margin:0 0 8px;">Help</h2>';
        echo '<ul style="margin:0; padding-left:18px; line-height:1.7;">';
        foreach ( $links as $label => $url ) {
            if ( empty( $url ) ) {
                continue;
            }
            echo '<li><a class="gops-link" target="_blank" rel="noopener noreferrer" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
        }
        echo '</ul>';
        echo '<div style="margin-top: 20px;">';
        echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=gravity_ops_support' ) ) . '">Grant Support Access</a>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Build standard help links for the current plugin page.
     *
     * @return array<string,string>
     */
    private function build_help_links() {
        $suite      = $this->core->catalog()->suite();
        $navigation = $suite['links'] ?? [];
        $links      = [
            'Docs'                   => $navigation['docs'] ?? '',
            'Ask the community'      => $navigation['community_forum'] ?? '',
            'Open a support request' => $navigation['support'] ?? '',
            'Join the community'     => $navigation['join_community'] ?? '',
        ];

        $slug = $this->current_help_slug;
        if ( '' === $slug && isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $slug = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }

        $item = $this->core->catalog()->find( $slug );
        if ( $item && ! empty( $item['community_url'] ) ) {
            $links['Ask the community'] = $item['community_url'];
        }
        if ( ! $item || empty( $item['marketing_url'] ) ) {
            return $links;
        }

        return array_merge(
            [
				'Learn More' => (string) $item['marketing_url'],
            ],
            $links
        );
    }

    /**
     * Show coupons on the GravityOps dashboard for plugins that aren't installed as premium.
     *
     * @param string $content Existing content.
     * @param array  $item    Plugin registry item.
     * @return string
     */
    public function maybe_render_dashboard_coupon( $content, $item ) {
        // Free products do not advertise premium promotions.
        if ( ! empty( $item['is_free'] ) ) {
            return $content;
        }

        // If premium version is installed, don't show coupon.
        if ( ! empty( $item['is_installed_prem'] ) ) {
            return $content;
        }

        $promotion = $item['promotion'] ?? null;
        $coupon    = is_array( $promotion ) && ! empty( $promotion['enabled'] ) ? $promotion['code'] : '';

        if ( $coupon ) {
            $content .= '<div class="gops-tile-coupon" style="margin-top:10px; font-size: 0.7em; color: #2271b1; font-weight: 500;">';
            $content .= '<p><small>' . esc_html( $promotion['message'] ) . '</small></p>';
            $content .= '<p><small>Use coupon code <code><small>' . esc_html( $coupon ) . '</small></code> at checkout.</small></p>';
            $content .= '</div>';
        }

        return $content;
    }

    /**
     * Register a plugin page to be rendered under the GravityOps parent menu.
     *
     * Pages are hidden from the menu by default and reached from the dashboard tiles. Pass
     * `show_in_menu => true` to also list the page as a visible GravityOps submenu item,
     * labelled with `menu_title`.
     *
     * @param string $slug Unique slug for the submenu page.
     * @param array  $args Page configuration.
     */
    public function register_plugin_page( $slug, $args ) {
        if ( ! is_string( $slug ) || '' === $slug || ! is_array( $args ) ) {
            return;
        }
        $defaults = [
            'slug'          => $slug,
            'title'         => $slug,
            'menu_title'    => $slug,
            'capability'    => 'manage_options',
            'subtitle'      => '',
            'links'         => [],
            'tabs'          => [], // array id => [ 'label' => '', 'type' => 'render|link|help', 'callback' => callable, 'url' => '' ]
            'render'        => null, // callable to render the whole page content (used if no tabs)
            'freemius_slug' => '',
            'hide_header'   => false,
            'help'          => false,
            'docs_path'     => '',
            'docs_after'    => '',
            'show_in_menu'  => false,
        ];
        $merged   = array_merge( $defaults, $args );
        if ( empty( $merged['freemius_slug'] ) ) {
            $merged['freemius_slug'] = $slug;
        }
        if ( ! is_array( $merged['tabs'] ) ) {
            $merged['tabs'] = [];
        }
        $this->maybe_add_docs_tab( $merged );
        if ( ! empty( $merged['help'] ) && empty( $merged['tabs']['help'] ) ) {
            $merged['tabs']['help'] = [
				'label' => 'Help',
				'type'  => 'help',
            ];
        } elseif ( isset( $merged['tabs']['help'] ) && true === $merged['tabs']['help'] ) {
            $merged['tabs']['help'] = [
				'label' => 'Help',
				'type'  => 'help',
            ];
        }
        $this->pages[ $slug ] = $merged;
    }

    /**
     * Add a runtime Markdown docs tab when a docs directory is registered.
     *
     * Docs appear immediately before Help by default, or at the end when no Help tab exists.
     * An explicit docs_after value overrides the default placement.
     *
     * @param array $args Page configuration, passed by reference.
     * @return void
     */
    private function maybe_add_docs_tab( array &$args ): void {
        $docs_path = is_string( $args['docs_path'] ?? '' ) ? untrailingslashit( $args['docs_path'] ) : '';
        if ( '' === $docs_path || ! is_dir( $docs_path ) || isset( $args['tabs']['docs'] ) ) {
            return;
        }

        $capability = is_string( $args['capability'] ?? '' ) ? $args['capability'] : 'manage_options';
        $page_slug  = is_string( $args['slug'] ?? '' ) ? $args['slug'] : '';

        $docs_tab = [
            'label'    => 'Docs',
            'type'     => 'render',
            'callback' => static function () use ( $docs_path, $page_slug, $capability ): void {
                ( new DocsRenderer( $docs_path, $page_slug, $capability ) )->render();
            },
        ];

        $tabs          = $args['tabs'];
        $docs_after    = is_string( $args['docs_after'] ?? '' ) ? $args['docs_after'] : '';
        $ordered_tabs  = [];
        $inserted_docs = false;
        foreach ( $tabs as $id => $tab ) {
            if ( ! $inserted_docs && '' === $docs_after && 'help' === $id ) {
                $ordered_tabs['docs'] = $docs_tab;
                $inserted_docs        = true;
            }

            $ordered_tabs[ $id ] = $tab;
            if ( $docs_after === $id ) {
                $ordered_tabs['docs'] = $docs_tab;
                $inserted_docs        = true;
            }
        }

        if ( ! $inserted_docs ) {
            $ordered_tabs['docs'] = $docs_tab;
        }

        $args['tabs'] = $ordered_tabs;
    }

    /**
     * Register an admin page slug that should be treated as a shell page for assets.
     *
     * @param string $slug Page slug.
     * @return void
     */
    public function register_shell_page( string $slug ): void {
        $slug = sanitize_key( $slug );
        if ( '' === $slug ) {
            return;
        }
        if ( ! in_array( $slug, $this->extra_shell_pages, true ) ) {
            $this->extra_shell_pages[] = $slug;
        }
    }

    /**
     * Add the submenu pages under the shared GravityOps parent.
     */
    public function register_menus() {
        $this->core->suite_menu()->ensure_parent_menu();

        foreach ( $this->pages as $slug => $args ) {
            // Child pages automatically inherit the parent menu capability unless explicitly provided.
            // Ensure parent is registered and capability resolved.
            $this->core->suite_menu()->ensure_parent_menu();
            $cap = $this->core->suite_menu()->get_parent_capability();
            if ( ! empty( $args['capability'] ) && is_string( $args['capability'] ) ) {
                // Respect an explicit capability if provided by the caller.
                $cap = $args['capability'];
            }

            $hook = add_submenu_page(
                empty( $args['show_in_menu'] ) ? null : SuiteMenu::MENU_SLUG,
                $args['title'] ?? $slug,
                $args['menu_title'] ?? ( $args['title'] ?? $slug ),
                $cap,
                $slug,
                function () use ( $slug, $args ) {
                    $this->render_page( $slug, $args );
                }
            );

            if ( $hook && empty( $args['show_in_menu'] ) ) {
                $page_title = (string) ( $args['title'] ?? $slug );
                add_action(
                    'load-' . $hook,
                    static function () use ( $page_title ) {
                        self::set_hidden_page_title( $page_title );
                    }
                );
            }
        }
    }

    /**
     * Give a hidden admin page the title WordPress cannot find for it.
     *
     * A page registered without a parent has no menu entry, so get_admin_page_title() leaves
     * the global title null. admin-header.php then passes null to strip_tags(), which raises a
     * deprecation notice on PHP 8.1+, and the browser tab shows no page name.
     *
     * @param string $page_title Page title.
     *
     * @return void
     */
    private static function set_hidden_page_title( $page_title ) {
        global $title;

        if ( empty( $title ) ) {
            $title = $page_title; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress reads this global to title the admin screen; it is empty for hidden pages.
        }
    }

    /**
     * Enqueue scoped assets only on our pages (and optionally Freemius pages).
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_assets( $hook ) {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        $pages_lower_case = array_change_key_case( $this->pages );
        $is_shell_page    = isset( $pages_lower_case[ $page ] ) || 'toplevel_page_gravity_ops' === $hook;
        if ( ! $is_shell_page && ! empty( $this->extra_shell_pages ) && in_array( $page, $this->extra_shell_pages, true ) ) {
            $is_shell_page = true;
        }

        // Optionally style Freemius pages in-place, but only those belonging to a registered plugin.
        // Every Freemius-powered plugin uses the same page suffixes, so the suffix alone is not ours.
        $style_freemius = $this->core->config()->style_freemius_screens();
        $freemius_slug  = '';
        if ( $style_freemius && ! $is_shell_page && ! empty( $page ) ) {
            $freemius_slug = $this->get_freemius_page_owner( $page );
        }
        $is_freemius = '' !== $freemius_slug;

        $is_gf_page = ( 0 === strpos( $page, 'gf_' ) ) || ( false !== strpos( (string) $hook, 'forms_page_gf' ) );

        $this->core->admin_assets()->enqueue( $is_shell_page, $is_freemius, $is_gf_page );

        // We only need the JS config on our shell pages or Freemius pages where we inject tabs.
        if ( ! $is_shell_page && ! $is_freemius ) {
            return;
        }

        // Identify the plugin and pass its config to JS
        $config       = null;
        $current_slug = '';

        if ( $is_freemius ) {
            $current_slug = $freemius_slug;
        } elseif ( $is_shell_page && isset( $this->pages[ $page ] ) ) {
            $current_slug = $page;
        }

        if ( $current_slug && isset( $this->pages[ $current_slug ] ) ) {
            $args     = $this->pages[ $current_slug ];
            $tabs     = [];
            $base_url = admin_url( 'admin.php?page=' . $current_slug );

            foreach ( ( $args['tabs'] ?? [] ) as $id => $tab ) {
                $tabs[] = [
                    'id'    => $id,
                    'label' => $tab['label'] ?? $id,
                    'url'   => ( ( $tab['type'] ?? 'render' ) === 'link' ) ? ( $tab['url'] ?? '#' ) : add_query_arg( 'tab', $id, $base_url ),
                ];
            }

            $config = [
				'slug'  => $current_slug,
				'title' => $args['title'] ?? '',
				'tabs'  => $tabs,
			];
        }

        if ( $config && wp_script_is( 'gravityops-admin', 'registered' ) ) {
            wp_localize_script( 'gravityops-admin', 'gops_admin_config', $config );
        }
    }

    /**
     * Find the registered shell page whose Freemius account, pricing or affiliation page is being viewed.
     *
     * @param string $page Current admin page slug.
     *
     * @return string The owning shell page slug, or an empty string when the page is not one of ours.
     */
    private function get_freemius_page_owner( $page ) {
        $normalized_page = str_replace( '_', '-', $page );
        $suffixes        = [ '-account', '-pricing', '-affiliation' ];

        foreach ( $this->pages as $slug => $args ) {
            $fs_slug = $args['freemius_slug'] ?? $slug;
            $bases   = [
				str_replace( '_', '-', strtolower( $fs_slug ) ),
				str_replace( '_', '-', strtolower( $slug ) ),
            ];

            $valid_targets = array_merge(
                    ...array_map( fn( $b ) => array_map( fn( $s ) => $b . $s, $suffixes ), $bases )
            );

            if ( in_array( $normalized_page, $valid_targets, true ) ) {
                return $slug;
            }
        }

        return '';
    }

    /**
     * Boot the chosen provider (register side‑effect hooks). Called once.
     *
     * @return void
     */
    public function boot() {
        if ( $this->did_boot ) {
            return;
        }
        // Defer adding menus until after all plugins have registered.
        add_action( 'admin_menu', [ $this, 'register_menus' ], 99 );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_gops_load_doc', [ $this, 'ajax_load_doc' ] );
        add_action( 'wp_ajax_gops_toggle_feed', [ $this, 'ajax_toggle_feed' ] );
        $this->newsletter()->boot();
        ( new CampaignNotice( $this->core, $this ) )->boot();

        // Initialize TrustedLogin on all page loads (for auth redirects and background tasks).
        $this->core->trusted_login();

        // Register the shared Support page.
        $this->register_support_page();

        $this->did_boot = true;
    }

    /**
     * Load a single Markdown docs article for a registered shell page.
     *
     * @return void
     */
    public function ajax_load_doc(): void {
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'gops_admin' ) ) {
            wp_send_json_error( [ 'message' => 'Security check failed. Refresh and try again.' ], 403 );
        }

        $page  = isset( $_POST['page'] ) ? sanitize_key( wp_unslash( $_POST['page'] ) ) : '';
        $doc   = isset( $_POST['doc'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['doc'] ) ) : '';
        $token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['token'] ) ) : '';

        $context = $this->get_docs_ajax_context( $token, $page );
        if ( empty( $doc ) || empty( $context['docs_path'] ) ) {
            wp_send_json_error( [ 'message' => 'The requested doc could not be found.' ], 404 );
        }

        if ( ! current_user_can( $context['capability'] ) ) {
            wp_send_json_error( [ 'message' => 'You do not have permission to view this documentation.' ], 403 );
        }

        $docs_path = $context['docs_path'];
        if ( ! is_dir( $docs_path ) ) {
            wp_send_json_error( [ 'message' => 'Documentation is not available for this plugin.' ], 404 );
        }

        $article = ( new DocsRenderer( $docs_path ) )->get_article( $doc );
        if ( empty( $article ) ) {
            wp_send_json_error( [ 'message' => 'The requested doc could not be loaded.' ], 404 );
        }

        wp_send_json_success( $article );
    }

    /**
     * Resolve docs AJAX context from a render-time token, with page registry fallback.
     *
     * @param string $token Docs access token.
     * @param string $page Page slug.
     * @return array{docs_path:string,capability:string}
     */
    private function get_docs_ajax_context( string $token, string $page ): array {
        if ( '' !== $token ) {
            $stored = get_transient( 'gops_docs_' . $token );
            if ( is_array( $stored ) && ! empty( $stored['docs_path'] ) ) {
                return [
                    'docs_path'  => is_string( $stored['docs_path'] ) ? $stored['docs_path'] : '',
                    'capability' => is_string( $stored['capability'] ?? '' ) ? $stored['capability'] : 'manage_options',
                ];
            }
        }

        if ( '' !== $page && ! empty( $this->pages[ $page ] ) ) {
            $args = $this->pages[ $page ];
            return [
                'docs_path'  => is_string( $args['docs_path'] ?? '' ) ? $args['docs_path'] : '',
                'capability' => is_string( $args['capability'] ?? '' ) ? $args['capability'] : 'manage_options',
            ];
        }

        return [
            'docs_path'  => '',
            'capability' => 'manage_options',
        ];
    }

    /**
     * Register the shared Support page under the GravityOps menu.
     *
     * @return void
     */
    private function register_support_page() {
        $this->register_plugin_page(
            'gravity_ops_support',
            [
                'title'       => 'Grant Support Access',
                'menu_title'  => 'Support Access',
                'capability'  => $this->core->suite_menu()->get_parent_capability(),
                'hide_header' => true,
                'render'      => [ $this, 'render_support_page' ],
            ]
        );
    }

    /**
     * Get the newsletter panel service without registering hooks.
     *
     * @return NewsletterPanel
     */
    private function newsletter() {
        return new NewsletterPanel( $this->core, $this );
    }

    /**
     * Render local-only catalog diagnostics beside support access.
     *
     * @return void
     */
    public function render_support_page() {
        if ( current_user_can( 'manage_options' ) || current_user_can( 'activate_plugins' ) || current_user_can( 'update_plugins' ) ) {
            $status = $this->core->catalog()->status();
            GridRenderer::table(
                [
					'title'   => 'Catalog status',
					'columns' => [ 'Property', 'Value' ],
					'rows'    => [
						[ 'Endpoint host', $status['host'] ],
						[ 'State', $status['state'] ],
						[ 'Signature', $status['signature_state'] ],
						[ 'Signing key version', null === $status['signing_key_version'] ? 'Unavailable' : (string) $status['signing_key_version'] ],
						[ 'Signature valid until', $status['signature_expires_at'] ? gmdate( 'Y-m-d H:i:s', $status['signature_expires_at'] ) . ' UTC' : 'Unavailable' ],
						[ 'Revision', $status['revision'] ],
						[ 'Cache age (seconds)', null === $status['age'] ? 'Unavailable' : (string) $status['age'] ],
						[ 'Last success', ! empty( $status['last_success'] ) ? gmdate( 'Y-m-d H:i:s', $status['last_success'] ) . ' UTC' : 'Never' ],
						[ 'Last failure', ! empty( $status['last_failure'] ) ? gmdate( 'Y-m-d H:i:s', $status['last_failure'] ) . ' UTC' : 'Never' ],
						[ 'Last error', $status['error_code'] ?? '' ],
					],
				]
                );
            echo '<button type="button" class="button" data-gops-action="refresh-catalog">Refresh catalog</button>';
        }
        $this->core->trusted_login()->render_support_screen();
    }

    /**
     * Render the complete page including header, pills, and tab content.
     *
     * @param string $slug Page slug.
     * @param array  $args Page config.
     */
    public function render_page( $slug, $args ) {
        if ( ! current_user_can( $args['capability'] ?? 'manage_options' ) ) {
            return;
        }

        $tabs   = is_array( $args['tabs'] ?? [] ) ? $args['tabs'] : [];
        $active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( empty( $active ) || ! isset( $tabs[ $active ] ) ) {
            $active = array_key_first( $tabs );
        }

        $base_url    = menu_page_url( $slug, false );
        $hide_header = ! empty( $args['hide_header'] );

        // Always render full wrapper + header here; notices will be relocated via JS beneath the header.
        echo '<div class="wrap gops-admin' . ( $hide_header ? ' gops-hide-header' : '' ) . '" data-gops-nonce="' . esc_attr( wp_create_nonce( 'gops_admin' ) ) . '" data-gops-ajax="' . esc_attr( admin_url( 'admin-ajax.php' ) ) . '" data-gops-core-version="' . esc_attr( SuiteCore::VERSION ) . '">';
        if ( ! $hide_header ) {
            $this->render_header_only( $args );
        }
        // Dedicated notices container prevents margin-collapsing into the header
        echo '<div class="gops-notices" aria-live="polite"></div>';
        ( new CampaignNotice( $this->core, $this ) )->render( $slug );
        $this->newsletter()->render( $slug );

        if ( ! empty( $tabs ) ) {
            echo '<nav class="gops-tabs">';
            foreach ( $tabs as $id => $tab ) {
                $visible = ! isset( $tab['visible'] ) || $tab['visible'];
                if ( ! $visible ) {
                    continue;
                }
                $label     = $tab['label'] ?? ucfirst( $id );
                $is_active = ( $active === $id );
                $tab_type  = $tab['type'] ?? 'render';
                $href      = ( 'link' === $tab_type ) ? ( $tab['url'] ?? '#' ) : add_query_arg( 'tab', $id, $base_url );

                echo '<a class="gops-tab' . ( $is_active ? ' is-active' : '' ) . '"' . GridRenderer::link_target( $href ) . ' href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link_target() returns fixed attribute markup.
            }
            echo '</nav>';
        }

        echo '<section class="gops-content">';
        if ( ! empty( $tabs ) && isset( $tabs[ $active ] ) ) {
            $tab  = $tabs[ $active ];
            $type = $tab['type'] ?? 'render';
            if ( 'help' === $type ) {
                $previous_help_slug      = $this->current_help_slug;
                $this->current_help_slug = $tab['slug'] ?? ( $args['slug'] ?? $slug );
                $this->render_help_tab();
                $this->current_help_slug = $previous_help_slug;
            } elseif ( 'render' === $type && isset( $tab['callback'] ) && is_callable( $tab['callback'] ) ) {
                call_user_func( $tab['callback'] );
            }
        } elseif ( isset( $args['render'] ) && is_callable( $args['render'] ) ) {
            call_user_func( $args['render'] );
        }
        echo '</section>';

        echo '</div>';
    }

    /**
     * Output only the branded header (no wrapper open/close, no tabs).
     *
     * @param array $args Page config.
     *
     * @return void
     */
    public function render_header_only( $args ) {
        $icon_url = '';
        if ( ! empty( $args['slug'] ) ) {
            $item = $this->core->catalog()->find( (string) $args['slug'] );
            if ( $item ) {
                $icon_url = $this->core->suite_menu()->resolve_plugin_icon_url( $item );
            }
        }
        ?>
        <div class="gops-header-wrapper">
            <?php if ( $icon_url ) : ?>
                <img class="gops-header-icon" src="<?php echo esc_url( $icon_url ); ?>" alt="" width="80" height="80" />
            <?php endif; ?>
            <header class="gops-header">
                <div class="gops-header__left">
                    <a class="gops-logo-chip" href="<?php echo esc_url( admin_url( 'admin.php?page=gravity_ops' ) ); ?>">GravityOps</a>
                    <div class="gops-headings">
                        <h1 class="gops-title"><?php echo esc_html( $args['title'] ?? '' ); ?></h1>
                        <?php if ( ! empty( $args['subtitle'] ) ) : ?>
                            <p class="gops-subtitle"><?php echo esc_html( $args['subtitle'] ); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ( ! empty( $args['links'] ) && is_array( $args['links'] ) ) : ?>
                    <div class="gops-header__right">
                        <?php foreach ( $args['links'] as $label => $url ) : ?>
                            <?php
                            if ( ! is_string( $url ) || '' === trim( $url ) ) {
								continue; }
							?>
                            <a class="gops-link" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </header>
        </div>
        <?php
    }

    // Previous in_admin_header header injection removed in favor of rendering within page callback
    // and relocating notices via JS for consistent vertical ordering.

    /**
     * Resolve assets URLs from the registered assets base URL.
     *
     * @return array{css:string,menu_css:string,js:string,base_url:string}
     */
    public function resolve_assets_urls() {
        $base_url = $this->core->assets_base_url();
        if ( '' === $base_url ) {
            return [
				'css'      => '',
				'menu_css' => '',
				'js'       => '',
				'base_url' => '',
			];
        }

        $base_url = trailingslashit( $base_url );
        return [
			'css'      => $base_url . 'css/admin.css',
			'menu_css' => $base_url . 'css/menu.css',
			'js'       => $base_url . 'js/admin.js',
			'base_url' => $base_url,
		];
    }
}
