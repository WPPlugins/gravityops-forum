<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Permissions
 *
 * Handles capability checks and permission mapping for the forum.
 */
class Gravity_Ops_Forum_Permissions {
    /**
     * The permissions every access set has. Any other truthy key in an access set is an audience key.
     *
     * @var string[]
     */
    const BUILTIN_CAPS = [
        'view',
        'post',
        'reply',
        'edit_own',
        'moderate'
    ];

    /**
     * Constructor.
     */
    public function __construct() {
        // Register any necessary filters or hooks.
    }

    /**
     * Check if the current user can perform an action.
     *
     * @param string $action   The action (view, post, reply, edit_own, moderate).
     * @param int    $forum_id The forum ID.
     * @return bool
     */
    public function current_user_can( $action, $forum_id = 0 ) {
        return $this->user_can( $action, $forum_id, wp_get_current_user() );
    }

    /**
     * Check if a specific user can perform an action.
     *
     * @param string           $action   The action (view, post, reply, edit_own, moderate).
     * @param int              $forum_id The forum ID.
     * @param int|WP_User|null $user     The user to check. Defaults to current.
     * @return bool
     */
    public function user_can( $action, $forum_id = 0, $user = null ) {
        if ( !$user ) {
            $user = wp_get_current_user();
        } elseif ( is_numeric( $user ) ) {
            $user = get_userdata( $user );
        }
        $can = $this->evaluate( $action, $forum_id, $user );
        /**
         * Filters whether a user may perform a forum action.
         *
         * @param bool               $can      Whether the user may perform the action.
         * @param string             $action   The action (view, post, reply, edit_own, moderate).
         * @param int                $forum_id The forum ID, or 0 without a forum context.
         * @param WP_User|false|null $user     The user checked.
         */
        return (bool) apply_filters(
            'gofrm_user_can',
            $can,
            $action,
            $forum_id,
            $user
        );
    }

    /**
     * Decide whether a resolved user may perform an action.
     *
     * @param string             $action   The action (view, post, reply, edit_own, moderate).
     * @param int                $forum_id The forum ID.
     * @param WP_User|false|null $user     The user to check.
     * @return bool
     */
    private function evaluate( $action, $forum_id, $user ) {
        if ( $user instanceof WP_User && user_can( $user, 'manage_options' ) ) {
            return true;
        }
        if ( !$forum_id ) {
            // Fail closed for sensitive actions when no forum context is provided.
            if ( in_array( $action, ['moderate', 'post', 'reply'], true ) ) {
                return false;
            }
            return $user instanceof WP_User && $user->exists();
        }
        $repository = gravityops_forum()->get_repository();
        // 1. Get the forum and its access_id.
        $forum = $repository->get_forum_by_id( $forum_id );
        if ( !$forum ) {
            return false;
        }
        $status = $forum['status'] ?? 'active';
        // Draft is strictly admin-only.
        if ( 'draft' === $status ) {
            return false;
        }
        // Check parent board status for cascading restrictions.
        if ( !empty( $forum['board_id'] ) ) {
            $board = $repository->get_board( (int) $forum['board_id'] );
            $board_status = $board['status'] ?? 'active';
            // If board is draft, everything inside it is admin-only.
            if ( 'draft' === $board_status ) {
                return false;
            }
            // If board is private or hidden, users must be logged in to see anything inside it.
            if ( in_array( $board_status, ['private', 'hidden'], true ) && (!$user instanceof WP_User || !$user->exists()) ) {
                return false;
            }
        }
        // Private and Hidden require login.
        if ( in_array( $status, ['private', 'hidden'], true ) && (!$user instanceof WP_User || !$user->exists()) ) {
            return false;
        }
        if ( !isset( $forum['access_id'] ) || !$forum['access_id'] ) {
            // Fail safe: If no access set is defined, only admins (checked above) have access.
            return false;
        }
        $forum_access_id = (int) $forum['access_id'];
        // 2. Get the capabilities for the forum's access set.
        $forum_access_set = $repository->get_access_set( $forum_access_id );
        if ( !$forum_access_set ) {
            return false;
        }
        $forum_caps = ( json_decode( (string) $forum_access_set['caps_json'], true ) ?: [] );
        // Starting a topic can require a higher access set than viewing or replying.
        // The user must still meet the forum floor, plus every capability in the topic set.
        if ( 'post' === $action && !empty( $forum['topic_access_id'] ) ) {
            $topic_access_set = $repository->get_access_set( (int) $forum['topic_access_id'] );
            $topic_caps = ( $topic_access_set ? json_decode( (string) $topic_access_set['caps_json'], true ) : [] );
            if ( is_array( $topic_caps ) ) {
                foreach ( $topic_caps as $cap => $required ) {
                    if ( $required ) {
                        $forum_caps[$cap] = 1;
                    }
                }
            }
        }
        // 3. Get user roles and their mapped access sets.
        if ( !$user instanceof WP_User || !$user->exists() ) {
            $roles = ['anonymous'];
        } else {
            $roles = $user->roles;
        }
        $user_access_sets = $repository->get_user_access_sets( $roles );
        if ( empty( $user_access_sets ) ) {
            return false;
        }
        foreach ( $user_access_sets as $user_set ) {
            $user_caps = ( json_decode( (string) $user_set['caps_json'], true ) ?: [] );
            // Check if this user access set has the requested action.
            if ( empty( $user_caps[$action] ) ) {
                continue;
            }
            // A set that applies to all forums is checked on the built-in permissions only, so it
            // passes forums whose access sets carry audience keys it lacks.
            $required_caps = $forum_caps;
            // Check if user set is a superset of forum set (Hierarchical Access).
            // If a forum requires a capability (e.g., 'view'), the user's set must have it.
            $is_superset = true;
            foreach ( $required_caps as $cap => $required ) {
                if ( $required && empty( $user_caps[$cap] ) ) {
                    $is_superset = false;
                    break;
                }
            }
            if ( $is_superset ) {
                return true;
            }
        }
        return false;
    }

}
