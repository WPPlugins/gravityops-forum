<?php

/**
 * Template for User Forum Profile
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$is_shortcode = !empty( $GLOBALS[GRAVITYOPS_FORUM_PREFIX . 'is_shortcode'] );
if ( !$is_shortcode ) {
    get_header();
    echo '<div id="primary" class="content-area"><main id="main" class="site-main">';
}
$user = wp_get_current_user();
$addon = Gravity_Ops_Forum_Addon::get_instance();
if ( !is_user_logged_in() ) {
    status_header( 401 );
    $addon->render_notices();
    include GRAVITYOPS_FORUM_PATH . 'templates/account-block.php';
    if ( !$is_shortcode ) {
        echo '</main></div>';
        get_footer();
    } else {
        echo '</div>';
    }
    return;
}
$profile_path = get_query_var( GRAVITYOPS_FORUM_PREFIX . 'profile_path' );
?>
<div class="gravityops-forum-profile">
    <?php 
$addon->render_notices();
?>
    <div class="gofrm-breadcrumb">
        <a href="<?php 
echo esc_url( home_url() );
?>">Home</a>
        <span class="sep">›</span>
        <a href="<?php 
echo esc_url( $addon->get_forum_url( 'index' ) );
?>">Forums</a>
        <span class="sep">›</span>
        <span><?php 
echo ( is_user_logged_in() ? 'My Profile' : 'Login' );
?></span>
    </div>

    <div class="gofrm-header">
        <h1><?php 
echo ( is_user_logged_in() ? 'My Profile' : 'Login' );
?></h1>
        <div class="gofrm-actions">
            <?php 
if ( is_user_logged_in() ) {
    ?>
                <?php 
    if ( apply_filters( 'gofrm_enable_profile_editing', true ) ) {
        ?>
                    <a href="#" class="gofrm-button-secondary gofrm-toggle-target" data-target="#gofrm-profile-edit-container">Edit Profile</a>
                <?php 
    }
    ?>
                <a href="<?php 
    echo esc_url( $addon->get_forum_url( 'logout' ) );
    ?>" class="gofrm-button-secondary">Logout</a>
            <?php 
}
?>
        </div>
    </div>

	    <div class="gofrm-profile-header">
	        <div class="gofrm-profile-cover"></div>
	        <div class="gofrm-profile-info">
	            <div class="gofrm-profile-avatar">
	                <?php 
echo wp_kses_post( $addon->get_user_avatar_markup( $user->ID, 120 ) );
?>
	            </div>
	            <div class="gofrm-profile-details">
	                <div class="gofrm-profile-name"><?php 
echo esc_html( $user->display_name );
?></div>
	                <div class="gofrm-profile-meta">
	                    @<?php 
echo esc_html( $user->user_login );
?>
	                </div>
	            </div>
	        </div>

        <?php 
if ( apply_filters( 'gofrm_enable_profile_editing', true ) ) {
    ?>
            <div id="gofrm-profile-edit-container" class="gofrm-form-wrapper" style="display:none; padding: 20px; border-top: 1px solid #eee;">
                <h3>Edit Profile</h3>
                <?php 
    $reg_asgn = $addon->get_assigned_form( 'register' );
    if ( $reg_asgn ) {
        gravity_form(
            $reg_asgn['form_id'],
            false,
            false,
            false,
            [],
            true
        );
    } else {
        echo '<p>Profile editing is currently unavailable.</p>';
    }
    ?>
            </div>
        <?php 
}
?>
        
        <?php 
$repository = gravityops_forum()->get_repository();
$user_id = $user->ID;
$topics = $topics ?? $repository->get_user_topics( $user_id, [
    'per_page' => 5,
] );
$forum_posts = $forum_posts ?? $repository->get_user_posts( $user_id, [
    'per_page' => 5,
] );
$topic_count = $topic_count ?? $repository->count_user_topics( $user_id );
$reply_count = $reply_count ?? $repository->count_user_posts( $user_id );
?>
        
        <div class="gofrm-profile-stats-grid">
            <div class="gofrm-stat-card">
                <span class="gofrm-stats-value"><?php 
echo (int) $topic_count;
?></span>
                <span class="gofrm-stats-label">Topics Started</span>
            </div>
            <div class="gofrm-stat-card">
                <span class="gofrm-stats-value"><?php 
echo (int) $reply_count;
?></span>
                <span class="gofrm-stats-label">Total Replies</span>
            </div>
            <div class="gofrm-stat-card">
                <span class="gofrm-stats-value"><?php 
echo (int) ($topic_count + $reply_count);
?></span>
                <span class="gofrm-stats-label">Total Posts</span>
            </div>
        </div>
    </div>

    <div class="gofrm-profile-sections">
        <?php 
if ( $profile_path ) {
    ?>
            <div class="gofrm-profile-section">
                <?php 
    do_action( 'gofrm_profile_subpage_' . sanitize_key( $profile_path ), $profile_path );
    ?>
                <?php 
    do_action( 'gofrm_profile_subpage', $profile_path );
    ?>
            </div>
        <?php 
} else {
    ?>
            <div class="gofrm-profile-section">
                <h2>My Recent Topics</h2>
            <?php 
    if ( empty( $topics ) ) {
        ?>
                <p>You haven't started any topics yet.</p>
            <?php 
    } else {
        ?>
                <ul class="gofrm-profile-list">
                    <?php 
        foreach ( $topics as $topic ) {
            $label = '';
            $date = $topic['date_created'];
            $show_forum = true;
            include GRAVITYOPS_FORUM_PATH . 'templates/profile-item.php';
        }
        ?>
                </ul>
            <?php 
    }
    ?>
        </div>

        <div class="gofrm-profile-section">
            <h2>My Recent Replies</h2>
            <?php 
    if ( empty( $forum_posts ) ) {
        ?>
                <p>You haven't posted any replies yet.</p>
            <?php 
    } else {
        ?>
                <ul class="gofrm-profile-list">
                    <?php 
        foreach ( $forum_posts as $forum_post ) {
            $topic_id = gform_get_meta( $forum_post['id'], GRAVITYOPS_FORUM_PREFIX . 'topic_id' );
            $topic = gravityops_forum()->get_repository()->get_topic( $topic_id );
            if ( !$topic ) {
                continue;
            }
            $label = 'Replied to ';
            $date = $forum_post['date_created'];
            $show_forum = false;
            include GRAVITYOPS_FORUM_PATH . 'templates/profile-item.php';
        }
        ?>
                </ul>
            <?php 
    }
    ?>
        </div>

			<?php 
    ?>

			<?php 
    if ( $addon->get_plugin_setting( 'show_avatars' ) !== '0' ) {
        ?>
            <div class="gofrm-profile-section gofrm-profile-settings">
                <h2>Forum Settings</h2>
                <form method="post" action="">
                    <?php 
        wp_nonce_field( 'gofrm_save_profile_settings', 'gofrm_profile_nonce' );
        ?>
                    <div class="gofrm-form-field">
                        <label>
                            <?php 
        $show_own_avatar = get_user_meta( $user->ID, '_gofrm_show_avatar', true );
        // Default to '1' if not set
        if ( '' === $show_own_avatar ) {
            $show_own_avatar = '1';
        }
        ?>
                            <input type="checkbox" name="gofrm_show_avatar" value="1" <?php 
        checked( $show_own_avatar, '1' );
        ?>>
                            Show my avatar in the forum
                        </label>
                    </div>
                    <div class="gofrm-form-actions" style="margin-top: 1rem;">
                        <button type="submit" name="gofrm_save_settings" class="button gofrm-button-primary">Save Settings</button>
                    </div>
                </form>
            </div>
        <?php 
    }
    ?>
        <?php 
}
?>
    </div>
</div>
<?php 
if ( !$is_shortcode ) {
    echo '</main></div>';
    get_footer();
}