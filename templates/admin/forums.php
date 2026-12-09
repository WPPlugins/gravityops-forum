<?php

/**
 * Template for Forums List in Admin
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/** Board. @var object $board */
/** Forums. @var array $forums */
/** Access sets. @var array $access_sets */
/** Slug. @var string $addon_slug */
/** Status preset for forums whose access set has audience keys, '' for none. @var string $private_status */
/** Every forum, with id and label, for moving inactive topics (Premium). @var array $all_forums */
// Sets with audience keys say so, so the effect of choosing one is visible.
$access_labels = [];
foreach ( $access_sets as $access_set ) {
    $access_labels[$access_set['id']] = $access_set['name'] . (( $access_set['audience_keys'] ? ' (private: ' . implode( ', ', $access_set['audience_keys'] ) . ')' : '' ));
}
?>
<div class="gops-card">
    <div style="margin-bottom:20px;">
        <a href="<?php 
echo esc_url( admin_url( 'admin.php?page=' . $addon_slug . '&tab=forums' ) );
?>">← Back to Boards</a>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h2 class="gops-title" style="margin:0;">Forums in Board: <?php 
echo esc_html( $board->name );
?></h2>
        <button class="button button-primary gofrm-toggle-target" data-target="#gofrm-add-forum-form">Add Forum</button>
    </div>

    <!-- Add Forum Form -->
    <div id="gofrm-add-forum-form" class="gops-card gofrm-admin-hidden-form">
        <form method="post" action="<?php 
echo esc_url( admin_url( 'admin-post.php' ) );
?>">
            <input type="hidden" name="action" value="<?php 
echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_forum' );
?>" />
            <input type="hidden" name="board_id" value="<?php 
echo esc_attr( $board->id );
?>" />
			<?php 
wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_forum' );
?>
            <div style="margin-bottom:10px;">
                <label for="gofrm_forum_name">Name:</label><br>
                <input id="gofrm_forum_name" type="text" name="name" required style="width:100%;" />
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_forum_slug">Slug:</label><br>
                <input id="gofrm_forum_slug" type="text" name="slug" style="width:100%;" />
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_forum_description">Description:</label><br>
                <textarea id="gofrm_forum_description" name="description" style="width:100%;"></textarea>
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_access_id">Access Set:</label><br>
                <select id="gofrm_access_id" name="access_id">
					<?php 
foreach ( $access_sets as $set ) {
    $set = (object) $set;
    ?>
                        <option value="<?php 
    echo esc_attr( $set->id );
    ?>"<?php 
    echo ( $private_status && $set->audience_keys ? ' data-gofrm-private-status="' . esc_attr( $private_status ) . '"' : '' );
    ?>><?php 
    echo esc_html( $access_labels[$set->id] );
    ?></option>
					<?php 
}
?>
                </select>
                <p class="description">Access sets define the minimum requirements to enter this forum. Users with an equivalent or higher access set (mapped to their role in the "Access" tab) will be able to access this forum using their own permissions.</p>
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_topic_access_id">Start Topics Access Set:</label><br>
                <select id="gofrm_topic_access_id" name="topic_access_id">
                    <option value="0">Same as Forum Access</option>
                    <?php 
foreach ( $access_sets as $set ) {
    $set = (object) $set;
    ?>
                        <option value="<?php 
    echo esc_attr( $set->id );
    ?>"><?php 
    echo esc_html( $access_labels[$set->id] );
    ?></option>
                    <?php 
}
?>
                </select>
                <p class="description">Optional extra floor for starting topics. Users must still meet the forum access set. Choose a higher set, such as Moderator, so members can reply but cannot start topics. Leave this as "Same as Forum Access" to keep the existing permissions.</p>
            </div>
            <?php 
?>
            <div style="margin-bottom:10px;">
                <label for="gofrm_forum_status">Status:</label><br>
                <select id="gofrm_forum_status" name="status">
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                    <option value="private">Private</option>
                    <option value="hidden">Hidden</option>
                </select>
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_forum_topics_per_page">Topics Per Page:</label><br>
                <input id="gofrm_forum_topics_per_page" type="number" name="topics_per_page" value="20" min="1" step="1" style="width:25%;"/>
            </div>
            <?php 
?>
            <button type="submit" class="button button-primary">Save Forum</button>
            <button type="button" class="button gofrm-toggle-target" data-target="#gofrm-add-forum-form">Cancel</button>
        </form>
    </div>

	<?php 
if ( empty( $forums ) ) {
    ?>
        <p>No forums found in this board.</p>
	<?php 
} else {
    ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
            <tr>
                <th style="width:50px;">ID</th>
                <th>Name</th>
                <th>Slug</th>
                <th>Status</th>
                <th>Shortcode</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
			<?php 
    foreach ( $forums as $forum ) {
        $forum = (object) $forum;
        ?>
                <tr>
                    <td><?php 
        echo (int) $forum->id;
        ?></td>
                    <td>
                        <strong><?php 
        echo esc_html( $forum->name );
        ?></strong>
                        <div id="gofrm-edit-forum-<?php 
        echo (int) $forum->id;
        ?>" class="gops-card gofrm-admin-hidden-form" style="background:#f0f0f0;">
                            <form method="post" action="<?php 
        echo esc_url( admin_url( 'admin-post.php' ) );
        ?>">
                                <input type="hidden" name="action" value="<?php 
        echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_forum' );
        ?>" />
                                <input type="hidden" name="id" value="<?php 
        echo (int) $forum->id;
        ?>" />
                                <input type="hidden" name="board_id" value="<?php 
        echo (int) $board->id;
        ?>" />
                                <?php 
        wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_forum' );
        ?>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_forum_name_<?php 
        echo (int) $forum->id;
        ?>">Name:</label><br>
                                    <input id="gofrm_edit_forum_name_<?php 
        echo (int) $forum->id;
        ?>" type="text" name="name" value="<?php 
        echo esc_attr( $forum->name );
        ?>" required style="width:100%;" />
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_forum_slug_<?php 
        echo (int) $forum->id;
        ?>">Slug:</label><br>
                                    <input id="gofrm_edit_forum_slug_<?php 
        echo (int) $forum->id;
        ?>" type="text" name="slug" value="<?php 
        echo esc_attr( $forum->slug );
        ?>" style="width:100%;" />
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_forum_description_<?php 
        echo (int) $forum->id;
        ?>">Description:</label><br>
                                    <textarea id="gofrm_edit_forum_description_<?php 
        echo (int) $forum->id;
        ?>" name="description" style="width:100%;"><?php 
        echo esc_textarea( $forum->description ?? '' );
        ?></textarea>
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_access_id_<?php 
        echo (int) $forum->id;
        ?>">Access Set:</label><br>
                                    <select id="gofrm_edit_access_id_<?php 
        echo (int) $forum->id;
        ?>" name="access_id">
                                        <?php 
        foreach ( $access_sets as $set ) {
            $set = (object) $set;
            ?>
                                            <option value="<?php 
            echo esc_attr( $set->id );
            ?>" <?php 
            selected( $forum->access_id, $set->id );
            ?>><?php 
            echo esc_html( $access_labels[$set->id] );
            ?></option>
                                        <?php 
        }
        ?>
                                    </select>
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_topic_access_id_<?php 
        echo (int) $forum->id;
        ?>">Start Topics Access Set:</label><br>
                                    <select id="gofrm_edit_topic_access_id_<?php 
        echo (int) $forum->id;
        ?>" name="topic_access_id">
                                        <option value="0" <?php 
        selected( $forum->topic_access_id ?? 0, 0 );
        ?>>Same as Forum Access</option>
                                        <?php 
        foreach ( $access_sets as $set ) {
            $set = (object) $set;
            ?>
                                            <option value="<?php 
            echo esc_attr( $set->id );
            ?>" <?php 
            selected( $forum->topic_access_id ?? 0, $set->id );
            ?>><?php 
            echo esc_html( $access_labels[$set->id] );
            ?></option>
                                        <?php 
        }
        ?>
                                    </select>
                                    <p class="description">Optional extra floor for starting topics. Reply access stays on the forum access set. Choose a higher set, such as Moderator, when only staff should start topics.</p>
                                </div>
                                <?php 
        ?>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_forum_status_<?php 
        echo (int) $forum->id;
        ?>">Status:</label><br>
                                    <select id="gofrm_edit_forum_status_<?php 
        echo (int) $forum->id;
        ?>" name="status">
                                        <option value="active" <?php 
        selected( $forum->status ?? 'active', 'active' );
        ?>>Active</option>
                                        <option value="draft" <?php 
        selected( $forum->status ?? 'active', 'draft' );
        ?>>Draft</option>
                                        <option value="private" <?php 
        selected( $forum->status ?? 'active', 'private' );
        ?>>Private</option>
                                        <option value="hidden" <?php 
        selected( $forum->status ?? 'active', 'hidden' );
        ?>>Hidden</option>
                                    </select>
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_edit_forum_topics_per_page_<?php 
        echo (int) $forum->id;
        ?>">Topics Per Page:</label><br>
                                    <input id="gofrm_edit_forum_topics_per_page_<?php 
        echo (int) $forum->id;
        ?>" type="number" name="topics_per_page" value="<?php 
        echo esc_attr( $forum->topics_per_page ?? 20 );
        ?>" min="1" step="1" style="width:25%;"/>
                                </div>
                                <?php 
        ?>
                                <button type="submit" class="button button-primary">Update Forum</button>
                                <button type="button" class="button gofrm-toggle-target" data-target="#gofrm-edit-forum-<?php 
        echo (int) $forum->id;
        ?>">Cancel</button>
                            </form>
                        </div>
                    </td>
                    <td><?php 
        echo esc_html( $forum->slug );
        ?></td>
                    <td><?php 
        echo esc_html( ucfirst( $forum->status ?? 'active' ) );
        ?></td>
                    <td><code class="gofrm-copy-shortcode" title="Click to copy" style="cursor: pointer;">[gofrm_forum id="<?php 
        echo (int) $forum->id;
        ?>"]</code></td>
                    <td>
                        <a href="javascript:void(0);" class="gofrm-toggle-target" data-target="#gofrm-edit-forum-<?php 
        echo (int) $forum->id;
        ?>">Edit</a> |
                        <a href="javascript:void(0);" class="gofrm-toggle-target" data-target="#gofrm-topics-<?php 
        echo (int) $forum->id;
        ?>">Topics</a> |
                        <a href="<?php 
        echo esc_url( Gravity_Ops_Forum_Addon::get_instance()->get_forum_url( 'forum', [
            'forum_slug' => $forum->slug,
        ] ) );
        ?>" target="_blank">View</a> |
                        <a href="<?php 
        echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . Gravity_Ops_Forum_Addon::PREFIX . 'delete_forum&id=' . $forum->id . '&board_id=' . $board->id ), Gravity_Ops_Forum_Addon::PREFIX . 'delete_forum' ) );
        ?>"
                            style="color:red;"
                            onclick="return confirm('Are you sure?');">Delete</a>

                        <div id="gofrm-topics-<?php 
        echo (int) $forum->id;
        ?>" class="gops-card gofrm-admin-hidden-form" style="margin-top:10px; font-size: 0.9em;">
                            <strong>Topics in this Forum:</strong>
                            <?php 
        $forum_topics = gravityops_forum()->get_repository()->get_topics( $forum->id, [
            'per_page' => $forum->topics_per_page ?? 20,
        ] );
        if ( empty( $forum_topics ) ) {
            ?>
                                <p>No topics yet.</p>
                            <?php 
        } else {
            ?>
                                <table class="wp-list-table widefat fixed striped" style="margin-top:10px;">
                                    <thead>
                                        <tr>
                                            <th style="width:50px;">ID</th>
                                            <th>Topic Name</th>
                                            <th>Shortcode</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
            foreach ( $forum_topics as $t ) {
                ?>
                                            <tr>
                                                <td><?php 
                echo (int) $t['id'];
                ?></td>
                                                <td><?php 
                echo esc_html( Gravity_Ops_Forum_Addon::get_instance()->get_topic_title( $t ) );
                ?></td>
                                                <td>
                                                    <code class="gofrm-copy-shortcode" title="Click to copy" style="cursor: pointer;">[gofrm_topic id="<?php 
                echo (int) $t['id'];
                ?>"]</code> |
                                                    <a href="
                                                    <?php 
                echo esc_url( Gravity_Ops_Forum_Addon::get_instance()->get_forum_url( 'topic', [
                    'forum_slug' => $forum->slug,
                    'topic_id'   => $t['id'],
                ] ) );
                ?>
                                                                " target="_blank">View</a>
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
                        </div>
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
</div>
