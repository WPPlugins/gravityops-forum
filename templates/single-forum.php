<?php

/**
 * Template for Single Forum (Topic List)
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
<div class="gravityops-forum-single">
	<?php 
$forum_slug = $forum_slug ?? get_query_var( GRAVITYOPS_FORUM_PREFIX . 'forum' );
$forum_tag = $forum_tag ?? get_query_var( GRAVITYOPS_FORUM_PREFIX . 'tag' );
$current_page = ( isset( $current_page ) ? max( 1, (int) $current_page ) : max( 1, absint( get_query_var( 'paged' ) ), absint( rgget( 'paged' ) ) ) );
if ( !isset( $forum ) || !isset( $topics ) || !isset( $total_topics ) ) {
    $gravity_ops_forum_repository = gravityops_forum()->get_repository();
    $forum = $forum ?? $gravity_ops_forum_repository->get_forum_by_slug( $forum_slug );
    if ( !isset( $topics_per_page ) ) {
        $topics_per_page = (int) ($forum['topics_per_page'] ?? 20);
    }
    if ( $forum ) {
        $topics = $topics ?? $gravity_ops_forum_repository->get_topics( $forum['id'], [
            'tag'      => $forum_tag,
            'page'     => $current_page,
            'per_page' => $topics_per_page,
        ] );
        $total_topics = $total_topics ?? $gravity_ops_forum_repository->count_topics( $forum['id'], [
            'tag' => $forum_tag,
        ] );
    } else {
        $topics = [];
        $total_topics = 0;
    }
} elseif ( !isset( $topics_per_page ) ) {
    $topics_per_page = (int) ($forum['topics_per_page'] ?? 20);
}
$topics = ( is_array( $topics ) ? $topics : [] );
$forum = $forum ?? [];
$total_topics = $total_topics ?? 0;
$addon = Gravity_Ops_Forum_Addon::get_instance();
$addon->render_notices();
// The router sends the status before output; shortcodes retain the page response.
if ( empty( $forum ) ) {
    echo '<p>Forum not found.</p>';
    if ( !$is_shortcode ) {
        echo '</main></div>';
        get_footer();
    } else {
        echo '</div>';
    }
    return;
}
if ( !gravityops_forum_can( 'view', (int) $forum['id'] ) ) {
    if ( !is_user_logged_in() ) {
        $forum_id = (int) $forum['id'];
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
$forum_slug = $forum['slug'] ?? get_query_var( GRAVITYOPS_FORUM_PREFIX . 'forum' );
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
		<span><?php 
echo esc_html( $forum['name'] );
?></span>
	</div>

    <div class="gofrm-header">
        <h1><?php 
echo esc_html( $forum['name'] );
?></h1>
        <div class="gofrm-actions">
            <?php 
if ( gravityops_forum_can( 'post', (int) $forum['id'] ) ) {
    ?>
                <button class="gofrm-button-primary gofrm-button-new-topic">Add Topic</button>
            <?php 
} elseif ( !is_user_logged_in() ) {
    ?>
                <button class="gofrm-button-primary gofrm-button-new-topic" onclick="jQuery('#gofrm-guest-account-block').toggle();">Log In to Post</button>
            <?php 
}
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
if ( !empty( $forum['description'] ) ) {
    ?>
        <p class="gofrm-forum-description"><?php 
    echo esc_html( $forum['description'] );
    ?></p>
    <?php 
}
?>

    <?php 
if ( !is_user_logged_in() && !gravityops_forum_can( 'post', (int) $forum['id'] ) ) {
    ?>
        <div id="gofrm-guest-account-block" class="gops-card" style="display:none; margin-bottom:20px;">
            <?php 
    $forum_id = (int) $forum['id'];
    include GRAVITYOPS_FORUM_PATH . 'templates/account-block.php';
    ?>
        </div>
    <?php 
}
?>

    <?php 
if ( gravityops_forum_can( 'post', (int) $forum['id'] ) ) {
    ?>
        <div id="gofrm-new-topic-form" class="gofrm-hidden-form">
            <?php 
    $assignments = $addon->get_assigned_forms( 'topic', (int) $forum['id'] );
    if ( !empty( $assignments ) ) {
        foreach ( $assignments as $assignment ) {
            gravity_form( $assignment['form_id'], false, false );
        }
    } else {
        $caps = $addon->get_permissions();
        if ( current_user_can( 'manage_options' ) || !empty( $caps ) && current_user_can( $caps[0] ) ) {
            echo '<p>No active form is configured for this forum. You see this because you are an administrator.</p>';
        } else {
            echo '<p>Posting has been disabled temporarily.</p>';
        }
    }
    ?>
        </div>
    <?php 
}
?>

    <?php 
if ( empty( $topics ) ) {
    ?>
        <p>No topics found in this forum.</p>
    <?php 
} else {
    ?>
        <table class="gofrm-topic-list">
            <thead>
                <tr>
                    <th>Topic Title</th>
                    <th class="gofrm-stats-cell">Posts</th>
                    <th class="gofrm-stats-cell">Views</th>
                </tr>
            </thead>
            <tbody>
                <?php 
    $topic_ids = wp_list_pluck( $topics, 'id' );
    $reply_counts = gravityops_forum()->get_repository()->get_topic_reply_counts( $topic_ids );
    ?>
                <?php 
    foreach ( $topics as $topic ) {
        ?>
                    <?php 
        // Resolve the mapped title field for this topic's form.
        $topic_title = $addon->get_topic_title( $topic );
        $topic_url = $addon->get_forum_url( 'topic', [
            'forum_slug' => $forum_slug,
            'topic_id'   => $topic['id'],
        ] );
        $is_sticky = (bool) gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'is_sticky' );
        $is_locked = (bool) gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'is_locked' );
        $reply_count = $reply_counts[$topic['id']] ?? 0;
        $view_count = ( (int) gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'view_count' ) ?: 0 );
        ?>
                    <tr class="gofrm-topic-item <?php 
        echo ( $is_sticky ? 'gofrm-topic-sticky' : '' );
        ?>">
                        <td>
                            <div class="gofrm-topic-main">
                                <a href="<?php 
        echo esc_url( $topic_url );
        ?>" class="gofrm-topic-title">
                                    <?php 
        if ( $is_sticky ) {
            ?>
                                        <span class="gofrm-icon-sticky" title="Sticky">📌</span>
                                    <?php 
        }
        ?>
                                    <?php 
        if ( $is_locked ) {
            ?>
                                        <span class="gofrm-icon-locked" title="Locked">🔒</span>
                                    <?php 
        }
        ?>
                                    <?php 
        echo esc_html( $topic_title );
        ?>
                                </a>
                                <div class="gofrm-topic-meta">
                                    By <?php 
        echo $addon->get_user_profile_link_markup( $topic['created_by'] );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The helper escapes the name and URL.
        ?>
                                    , <?php 
        echo esc_html( human_time_diff( strtotime( $topic['date_created'] ), time() ) );
        ?> ago
                                </div>
                            </div>
                        </td>
                        <td class="gofrm-stats-cell">
                            <span class="gofrm-stats-value"><?php 
        echo (int) ($reply_count + 1);
        // +1 for the topic itself
        ?></span>
                            <span class="gofrm-stats-label"><?php 
        echo ( 1 === (int) ($reply_count + 1) ? 'Post' : 'Posts' );
        ?></span>
                        </td>
                        <td class="gofrm-stats-cell">
                            <span class="gofrm-stats-value"><?php 
        echo (int) $view_count;
        ?></span>
                            <span class="gofrm-stats-label"><?php 
        echo ( 1 === (int) $view_count ? 'View' : 'Views' );
        ?></span>
                        </td>
                    </tr>
                <?php 
    }
    ?>
            </tbody>
        </table>
    <?php 
}
?>

	<?php 
if ( !empty( $topics ) && $total_topics > $topics_per_page ) {
    ?>
		<div class="gofrm-pagination">
			<?php 
    $pagination_base = remove_query_arg( 'paged' );
    echo wp_kses_post( paginate_links( [
        'base'      => add_query_arg( 'paged', '%#%', $pagination_base ),
        'format'    => '',
        'current'   => $current_page,
        'total'     => (int) ceil( $total_topics / $topics_per_page ),
        'type'      => 'list',
        'prev_next' => true,
        'prev_text' => 'Previous',
        'next_text' => 'Next',
        'mid_size'  => 1,
        'end_size'  => 1,
    ] ) );
    ?>
		</div>
	<?php 
}
?>

    <?php 
$stats = gravityops_forum()->get_repository()->get_forum_stats();
?>
    <div class="gofrm-forum-info">
        <h3>Forum Information</h3>
        <div class="gofrm-stats-grid">
            <div class="gofrm-stat-item">
                <span class="gofrm-stats-value"><?php 
echo (int) $stats['forums'];
?></span>
                <span class="gofrm-stats-label"><?php 
echo ( 1 === (int) $stats['forums'] ? 'Forum' : 'Forums' );
?></span>
            </div>
            <div class="gofrm-stat-item">
                <span class="gofrm-stats-value"><?php 
echo (int) $stats['topics'];
?></span>
                <span class="gofrm-stats-label"><?php 
echo ( 1 === (int) $stats['topics'] ? 'Topic' : 'Topics' );
?></span>
            </div>
            <div class="gofrm-stat-item">
                <span class="gofrm-stats-value"><?php 
echo (int) $stats['posts'];
?></span>
                <span class="gofrm-stats-label"><?php 
echo ( 1 === (int) $stats['posts'] ? 'Post' : 'Posts' );
?></span>
            </div>
            <div class="gofrm-stat-item">
                <span class="gofrm-stats-value"><?php 
echo (int) $stats['users'];
?></span>
                <span class="gofrm-stats-label"><?php 
echo ( 1 === (int) $stats['users'] ? 'Member' : 'Members' );
?></span>
            </div>
        </div>
    </div>
</div>
<?php 
if ( !$is_shortcode ) {
    echo '</main></div>';
    get_footer();
}