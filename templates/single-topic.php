<?php

/**
 * Template for Single Topic (Thread View)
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
?>
<div class="gravityops-forum-topic">
    <?php 
$gravity_ops_forum_repository = gravityops_forum()->get_repository();
if ( !isset( $topic ) ) {
    $topic_id = get_query_var( GRAVITYOPS_FORUM_PREFIX . 'topic' );
    $topic = $gravity_ops_forum_repository->get_topic( $topic_id );
    $forum_posts = $gravity_ops_forum_repository->get_posts( $topic_id );
}
// The router sends the status before output; shortcodes retain the page response.
if ( empty( $topic ) ) {
    echo '<p>Topic not found.</p>';
    if ( !$is_shortcode ) {
        echo '</main></div>';
        get_footer();
    } else {
        echo '</div>';
    }
    return;
}
$forum_id = (int) gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'forum_id' );
// Ensure the forum exists and matches the topic.
$forum_slug = get_query_var( GRAVITYOPS_FORUM_PREFIX . 'forum' );
if ( $forum_slug ) {
    $forum = $gravity_ops_forum_repository->get_forum_by_slug( $forum_slug );
} else {
    $forum = $gravity_ops_forum_repository->get_forum_by_id( $forum_id );
    if ( $forum ) {
        $forum_slug = $forum['slug'];
    }
}
if ( !$forum || (int) $forum['id'] !== $forum_id ) {
    echo '<p>Topic not found in this forum.</p>';
    if ( !$is_shortcode ) {
        echo '</main></div>';
        get_footer();
    } else {
        echo '</div>';
    }
    return;
}
$addon = Gravity_Ops_Forum_Addon::get_instance();
if ( !gravityops_forum_can( 'view', $forum_id ) ) {
    $addon->render_notices();
    if ( !is_user_logged_in() ) {
        include GRAVITYOPS_FORUM_PATH . 'templates/account-block.php';
    } else {
        echo '<p>You do not have permission to view this forum.</p>';
    }
    if ( !$is_shortcode ) {
        echo '</main></div>';
        get_footer();
    } else {
        echo '</div>';
    }
    return;
}
$forum_posts = $forum_posts ?? [];
$addon->render_notices();
$topic_title = $addon->get_topic_title( $topic );
// Increment view count.
$view_count = (int) gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'view_count' );
gform_update_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'view_count', $view_count + 1 );
?>
    <div class="gofrm-breadcrumb">
        <a href="<?php 
echo esc_url( home_url() );
?>">Home</a>
        <span class="sep">›</span>
        <a href="<?php 
echo esc_url( $addon->get_forum_url() );
?>">Forums</a>
        <span class="sep">›</span>
        <a href="<?php 
echo esc_url( $addon->get_forum_url( 'forum', [
    'forum_slug' => $forum_slug,
] ) );
?>"><?php 
echo esc_html( $forum['name'] );
?></a>
        <span class="sep">›</span>
        <span><?php 
echo esc_html( $topic_title );
?></span>
    </div>

    <div class="gofrm-header">
        <h1><?php 
echo esc_html( $topic_title );
?></h1>
        <div class="gofrm-actions">
            <?php 
?>

            <a href="<?php 
echo esc_url( $addon->get_forum_url( 'profile' ) );
?>" class="gofrm-button-primary"><?php 
echo ( is_user_logged_in() ? 'My Profile' : 'Login' );
?></a>

			<?php 
?>

            <?php 
if ( is_user_logged_in() ) {
    ?>
                <a href="<?php 
    echo esc_url( $addon->get_forum_url( 'logout' ) );
    ?>" class="gofrm-button-secondary">Logout</a>
            <?php 
}
?>
        </div>
    </div>

    <?php 
$forum_id = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'forum_id' );
if ( gravityops_forum_can( 'moderate', $forum_id ) ) {
    $is_locked = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'is_locked' );
    $is_sticky = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'is_sticky' );
    ?>
        <div class="gofrm-moderation-controls">
            <strong>Moderation:</strong>
            <button class="button gofrm-moderate-topic" data-action="lock" data-topic-id="<?php 
    echo esc_attr( $topic['id'] );
    ?>">
			    <?php 
    echo ( $is_locked ? esc_html( 'Unlock Topic' ) : esc_html( 'Lock Topic' ) );
    ?>
            </button>
            <button class="button gofrm-moderate-topic" data-action="sticky" data-topic-id="<?php 
    echo esc_attr( $topic['id'] );
    ?>">
			    <?php 
    echo ( $is_sticky ? esc_html( 'Unsticky Topic' ) : esc_html( 'Sticky Topic' ) );
    ?>
            </button>
            <button class="button gofrm-moderate-topic gofrm-button-delete" data-action="delete" data-topic-id="<?php 
    echo esc_attr( $topic['id'] );
    ?>">
                Delete Topic
            </button>
            <button class="button gofrm-edit-post" data-type="topic" data-id="<?php 
    echo esc_attr( $topic['id'] );
    ?>">
                Edit Topic
            </button>
            <?php 
    ?>
        </div>
    <?php 
}
?>

    <?php 
if ( is_user_logged_in() && get_current_user_id() === (int) $topic['created_by'] && !gravityops_forum_can( 'moderate', $forum_id ) ) {
    $is_locked = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'is_locked' );
    $locked_by_moderator = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'locked_by_moderator' );
    ?>
        <div class="gofrm-author-controls">
		    <?php 
    if ( !$is_locked || !$locked_by_moderator ) {
        ?>
                <button class="button gofrm-moderate-topic" data-action="lock" data-topic-id="<?php 
        echo esc_attr( $topic['id'] );
        ?>">
				    <?php 
        echo ( $is_locked ? esc_html( 'Unlock My Topic' ) : esc_html( 'Lock My Topic' ) );
        ?>
                </button>
		    <?php 
    }
    ?>
            <button class="button gofrm-moderate-topic gofrm-button-delete" data-action="delete" data-topic-id="<?php 
    echo esc_attr( $topic['id'] );
    ?>">
                Delete My Topic
            </button>
            <?php 
    if ( gravityops_forum_can( 'edit_own', $forum_id ) ) {
        ?>
                <button class="button gofrm-edit-post" data-type="topic" data-id="<?php 
        echo esc_attr( $topic['id'] );
        ?>">
                    Edit My Topic
                </button>
            <?php 
    }
    ?>
        </div>
    <?php 
}
?>

    <?php 
$tags = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'tag' );
if ( $tags ) {
    $tag_array = array_map( 'trim', explode( ',', $tags ) );
    ?>
        <div class="gofrm-topic-tags">
            <strong>Tags:</strong>
            <?php 
    foreach ( $tag_array as $tag_name ) {
        ?>
                <?php 
        $forum_url = $addon->get_forum_url( 'forum', [
            'forum_slug' => $forum_slug,
        ] );
        $tag_url = add_query_arg( GRAVITYOPS_FORUM_PREFIX . 'tag', $tag_name, $forum_url );
        ?>
                <a href="<?php 
        echo esc_url( $tag_url );
        ?>" class="gofrm-tag"><?php 
        echo esc_html( $tag_name );
        ?></a>
            <?php 
    }
    ?>
        </div>
    <?php 
}
?>

	    <div class="gofrm-post gofrm-post--topic">
	        <div class="gofrm-post-meta">
	            <span>By <?php 
echo esc_html( $addon->get_user_display_name( $topic['created_by'] ) );
?> on <?php 
echo esc_html( $topic['date_created'] );
?></span>
	        </div>
	        <div class="gofrm-post-body">
	            <div class="gofrm-post-author">
	                <div class="gofrm-author-avatar">
	                    <?php 
echo wp_kses_post( $addon->get_user_avatar_markup( $topic['created_by'] ) );
?>
	                </div>
	                <div class="gofrm-author-name">
	                    <?php 
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper escapes the name and URL.
echo $addon->get_user_profile_link_markup( $topic['created_by'] );
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
	                </div>
	            </div>
	            <div class="gofrm-post-content">
                <div class="gofrm-post-content-inner">
                    <?php 
$forum_id = (int) gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'forum_id' );
$assignment = $addon->get_assignment_for_entry( $topic, $forum_id );
if ( !$assignment ) {
    $assignment = $addon->get_assigned_form( 'topic', $forum_id );
}
$content_field_id = $assignment['meta']['content_field'] ?? 0;
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper runs wp_kses_post().
echo $addon->format_post_body( $topic[$content_field_id] ?? '' );
?>
                </div>
                <div class="gofrm-post-content-raw gofrm-hidden">
                    <?php 
echo esc_textarea( $topic[$content_field_id] ?? '' );
?>
                </div>
            </div>
        </div>
    </div>

    <?php 
if ( !empty( $forum_posts ) ) {
    ?>
        <div class="gofrm-replies">
            <h2>Replies</h2>
            <?php 
    foreach ( $forum_posts as $forum_post ) {
        ?>
                <div class="gofrm-post gofrm-post--reply" id="gofrm-post-<?php 
        echo (int) $forum_post['id'];
        ?>">
                    <div class="gofrm-post-meta gofrm-flex-between">
                        <span>By <?php 
        echo esc_html( $addon->get_user_display_name( $forum_post['created_by'] ) );
        ?> on <?php 
        echo esc_html( $forum_post['date_created'] );
        ?></span>
                        <?php 
        if ( gravityops_forum_can( 'moderate', $forum_id ) || is_user_logged_in() && get_current_user_id() === (int) $forum_post['created_by'] && gravityops_forum_can( 'edit_own', $forum_id ) ) {
            ?>
                            <div class="gofrm-post-actions">
                                <button class="button gofrm-edit-post" data-type="reply" data-id="<?php 
            echo esc_attr( $forum_post['id'] );
            ?>">
                                    Edit
                                </button>
                                <button class="button gofrm-moderate-reply gofrm-button-delete" data-action="delete" data-reply-id="<?php 
            echo esc_attr( $forum_post['id'] );
            ?>">
                                    Delete
                                </button>
                            </div>
                        <?php 
        }
        ?>
	                    </div>
	                    <div class="gofrm-post-body">
	                        <div class="gofrm-post-author">
	                            <div class="gofrm-author-avatar">
	                                <?php 
        echo wp_kses_post( $addon->get_user_avatar_markup( $forum_post['created_by'], 80 ) );
        ?>
	                            </div>
	                            <div class="gofrm-author-name">
	                                <?php 
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper escapes the name and URL.
        echo $addon->get_user_profile_link_markup( $forum_post['created_by'] );
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
        ?>
	                            </div>
	                        </div>
	                        <div class="gofrm-post-content">
                            <div class="gofrm-post-content-inner">
                                <?php 
        $reply_assignment = $addon->get_assignment_for_entry( $forum_post, $forum_id );
        if ( !$reply_assignment ) {
            $reply_assignment = $addon->get_assigned_form( 'reply', $forum_id );
        }
        $reply_content_field_id = $reply_assignment['meta']['content_field'] ?? 0;
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper runs wp_kses_post().
        echo $addon->format_post_body( $forum_post[$reply_content_field_id] ?? '' );
        ?>
                            </div>
                            <div class="gofrm-post-content-raw gofrm-hidden">
                                <?php 
        echo esc_textarea( $forum_post[$reply_content_field_id] ?? '' );
        ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
    }
    ?>
        </div>
    <?php 
}
?>

    <div class="gofrm-reply-form">
        <h3>Leave a Reply</h3>
        <?php 
$is_locked = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'is_locked' );
$is_moderator = function_exists( 'gravityops_forum_can' ) && gravityops_forum_can( 'moderate', $forum_id );
$hide_form = $is_locked && !$is_moderator;
?>
        <div class="gofrm-locked-message <?php 
echo ( $is_locked ? '' : 'gofrm-hidden' );
?>">
            <p><strong>This topic is locked. No more replies are allowed.</strong></p>
        </div>
        <?php 
if ( $is_locked && $is_moderator ) {
    ?>
            <p class="gofrm-moderator-notice">You can reply because you are a moderator.</p>
        <?php 
}
?>
        <div class="gofrm-form-wrapper <?php 
echo ( $hide_form ? 'gofrm-hidden' : '' );
?>">
			<?php 
if ( function_exists( 'gravityops_forum_can' ) && !gravityops_forum_can( 'reply', $forum_id ) ) {
    if ( !is_user_logged_in() ) {
        echo '<p><strong>Log in or create an account to reply.</strong></p>';
        echo '<button id="gofrm-show-login" class="gofrm-button-primary">Log In to Reply</button>';
        echo '<div id="gofrm-login-block-wrapper" style="display:none; margin-top: 20px;">';
        include GRAVITYOPS_FORUM_PATH . 'templates/account-block.php';
        echo '</div>';
    } else {
        echo '<p>You do not have permission to reply in this forum.</p>';
    }
} else {
    $reply_assignments = $addon->get_assigned_forms( 'reply', $forum_id );
    if ( !empty( $reply_assignments ) ) {
        // Pass current topic id to the form so a Hidden field with parameter name 'gofrm_topic_id' can be populated.
        foreach ( $reply_assignments as $reply_asgn ) {
            gravity_form( $reply_asgn['form_id'], false, false );
        }
    } elseif ( $addon->current_user_can_manage_access() ) {
        echo '<p>No active form is configured for replies. You see this because you are an administrator.</p>';
    } else {
        echo '<p>Posting has been disabled temporarily.</p>';
    }
}
?>
        </div>
    </div>
</div>
<?php 
if ( !$is_shortcode ) {
    echo '</main></div>';
    get_footer();
}