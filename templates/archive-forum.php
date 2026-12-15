<?php

/**
 * Template for Forum Archive (Index)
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
<div class="gravityops-forum-archive">
    <?php 
$addon = Gravity_Ops_Forum_Addon::get_instance();
$addon->render_notices();
$forum_title = ( $addon->get_plugin_setting( 'forum_title' ) ?: 'Forum Hub' );
?>
    <div class="gofrm-breadcrumb">
        <a href="<?php 
echo esc_url( home_url() );
?>">Home</a>
        <span class="sep">›</span>
        <span>Forums</span>
    </div>

    <div class="gofrm-header">
        <h1><?php 
echo esc_html( $forum_title );
?></h1>
        <div class="gofrm-actions">
            <a href="<?php 
echo esc_url( $addon->get_forum_url( 'profile' ) );
?>" class="gofrm-button-primary"><?php 
echo ( is_user_logged_in() ? 'My Profile' : 'Login' );
?></a>
            <?php 
if ( is_user_logged_in() ) {
    ?>
                <a href="<?php 
    echo esc_url( $addon->get_forum_url( 'logout' ) );
    ?>" class="gofrm-button-secondary" style="margin-left: 5px;">Logout</a>
            <?php 
}
?>
        </div>
    </div>

    <?php 
$boards = $boards ?? gravityops_forum()->get_repository()->get_forum_tree( 0 );
$topic_counts = gravityops_forum()->get_repository()->get_forum_topic_counts();
// N+1 fix: prefetch all forums and group by board_id and parent_id.
$forums_by_board = [];
$forums_by_parent = [];
$all_forums = gravityops_forum()->get_repository()->get_forums();
foreach ( $all_forums as $f ) {
    if ( !gravityops_forum_can( 'view', (int) $f['id'] ) ) {
        continue;
    }
    $bid = (int) ($f['board_id'] ?? 0);
    $pid = (int) ($f['parent_id'] ?? 0);
    if ( !isset( $forums_by_board[$bid] ) ) {
        $forums_by_board[$bid] = [];
    }
    if ( 0 === $pid ) {
        $forums_by_board[$bid][] = $f;
    } else {
        if ( !isset( $forums_by_parent[$pid] ) ) {
            $forums_by_parent[$pid] = [];
        }
        $forums_by_parent[$pid][] = $f;
    }
}
if ( !empty( $boards ) ) {
    $boards = array_filter( $boards, function ( $board ) use($forums_by_board) {
        return !empty( $forums_by_board[(int) $board['id']] );
    } );
}
if ( !function_exists( 'gofrm_render_forum_tree' ) ) {
    /**
     * Renders a hierarchical list of forums and their associated metadata.
     *
     * @param array  $forums An array of forums to render. Each element should represent a forum with its metadata.
     * @param array  $forums_by_parent An associative array where keys are parent forum IDs and values are arrays of child forums.
     * @param array  $topic_counts An associative array mapping forum IDs to the number of topics within each forum.
     * @param object $addon An object providing utility methods, such as generating forum URLs.
     * @param int    $depth The current depth of the forum tree. Defaults to 0 for top-level forums.
     *
     * @return void
     */
    function gofrm_render_forum_tree(
        $forums,
        $forums_by_parent,
        $topic_counts,
        $addon,
        $depth = 0
    ) {
        if ( empty( $forums ) ) {
            return;
        }
        ?>
            <ul class="gofrm-forum-list <?php 
        echo ( $depth > 0 ? 'gofrm-sub-forum-list' : '' );
        ?>">
                <?php 
        foreach ( $forums as $forum ) {
            ?>
                    <li class="gofrm-forum-item <?php 
            echo ( $depth > 0 ? 'gofrm-sub-forum-item' : '' );
            ?>">
                        <div class="gofrm-forum-icon">
                            <svg fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.477 2 2 6.477 2 12c0 1.821.484 3.53 1.331 5.003L2.051 21.949a.5.5 0 0 0 .624.624l4.946-1.28A9.957 9.957 0 0 0 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm0 18c-1.474 0-2.85-.32-4.086-.893a.5.5 0 0 0-.441.015l-3.32.859.859-3.32a.5.5 0 0 0 .015-.441A7.957 7.957 0 0 1 4 12c0-4.418 3.582-8 8-8s8 3.582 8 8-3.582 8-8 8z"/></svg>
                        </div>
                        <div class="gofrm-forum-content">
                            <div class="gofrm-forum-header">
                                <a href="<?php 
            echo esc_url( $addon->get_forum_url( 'forum', [
                'forum_slug' => $forum['slug'],
            ] ) );
            ?>">
                                    <?php 
            echo esc_html( $forum['name'] );
            ?>
                                </a>
                                <span class="gofrm-topic-count">
                                    <?php 
            $topic_count = (int) ($topic_counts[(int) $forum['id']] ?? 0);
            echo esc_html( $topic_count . (( 1 === $topic_count ? ' topic' : ' topics' )) );
            ?>
                                </span>
                            </div>
                            <p><?php 
            echo esc_html( $forum['description'] ?? '' );
            ?></p>
                            <?php 
            ?>
                        </div>
                    </li>
                <?php 
        }
        ?>
            </ul>
            <?php 
    }

}
if ( empty( $boards ) ) {
    ?>
        <p>No forums found.</p>
    <?php 
} else {
    ?>
        <?php 
    foreach ( $boards as $board ) {
        ?>
            <div class="gofrm-board-section">
                <h2 class="gofrm-board-title"><?php 
        echo esc_html( $board['name'] );
        ?></h2>
                <?php 
        if ( !empty( $board['description'] ) ) {
            ?>
                    <p class="gofrm-board-description"><?php 
            echo esc_html( $board['description'] );
            ?></p>
                <?php 
        }
        ?>
                <?php 
        $top_level_forums = $forums_by_board[(int) $board['id']] ?? [];
        gofrm_render_forum_tree(
            $top_level_forums,
            $forums_by_parent,
            $topic_counts,
            $addon
        );
        ?>
            </div>
        <?php 
    }
    ?>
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