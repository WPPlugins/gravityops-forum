<?php
/**
 * Template for Boards List in Admin
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Boards. @var array $boards */
/** Slug. @var string $addon_slug */
?>
<div class="gops-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h2 class="gops-title" style="margin:0;">Boards</h2>
        <button class="button button-primary gofrm-toggle-target" data-target="#gofrm-add-board-form">Add Board</button>
    </div>

    <!-- Add Board Form -->
    <div id="gofrm-add-board-form" class="gops-card gofrm-admin-hidden-form">
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_board' ); ?>" />
			<?php wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_board' ); ?>
            <div style="margin-bottom:10px;">
                <label for="gofrm_add_board_name">Name:</label><br>
                <input id="gofrm_add_board_name" type="text" name="name" required style="width:100%;" />
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_add_board_slug">Slug:</label><br>
                <input id="gofrm_add_board_slug" type="text" name="slug" style="width:100%;" />
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_add_board_description">Description:</label><br>
                <textarea id="gofrm_add_board_description" name="description" style="width:100%;"></textarea>
            </div>
            <div style="margin-bottom:10px;">
                <label for="gofrm_add_board_status">Status:</label><br>
                <select id="gofrm_add_board_status" name="status">
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                    <option value="private">Private</option>
                    <option value="hidden">Hidden</option>
                </select>
            </div>
            <button type="submit" class="button button-primary">Save Board</button>
            <button type="button" class="button gofrm-toggle-target" data-target="#gofrm-add-board-form">Cancel</button>
        </form>
    </div>

	<?php if ( empty( $boards ) ) : ?>
        <p>No boards found. Create your first board to start organizing forums.</p>
	<?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
            <tr>
                <th style="width:50px;">ID</th>
                <th>Name</th>
                <th>Slug</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
			<?php
            foreach ( $boards as $board ) :
				$board = (object) $board;
				?>
                <tr>
                    <td><?php echo (int) $board->id; ?></td>
                    <td>
                        <strong><?php echo esc_html( $board->name ); ?></strong>
                        <div id="gofrm-edit-board-<?php echo (int) $board->id; ?>" class="gops-card gofrm-admin-hidden-form" style="background:#f0f0f0;">
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <input type="hidden" name="action" value="<?php echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_board' ); ?>" />
                                <input type="hidden" name="id" value="<?php echo (int) $board->id; ?>" />
                                <?php wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_board' ); ?>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_board_name_<?php echo (int) $board->id; ?>">Name:</label><br>
                                    <input id="gofrm_board_name_<?php echo (int) $board->id; ?>" type="text" name="name" value="<?php echo esc_attr( $board->name ); ?>" required style="width:100%;" />
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_board_slug_<?php echo (int) $board->id; ?>">Slug:</label><br>
                                    <input id="gofrm_board_slug_<?php echo (int) $board->id; ?>" type="text" name="slug" value="<?php echo esc_attr( $board->slug ); ?>" style="width:100%;" />
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_board_description_<?php echo (int) $board->id; ?>">Description:</label><br>
                                    <textarea id="gofrm_board_description_<?php echo (int) $board->id; ?>" name="description" style="width:100%;"><?php echo esc_textarea( $board->description ?? '' ); ?></textarea>
                                </div>
                                <div style="margin-bottom:10px;">
                                    <label for="gofrm_board_status_<?php echo (int) $board->id; ?>">Status:</label><br>
                                    <select id="gofrm_board_status_<?php echo (int) $board->id; ?>" name="status">
                                        <option value="active" <?php selected( $board->status ?? 'active', 'active' ); ?>>Active</option>
                                        <option value="draft" <?php selected( $board->status ?? 'active', 'draft' ); ?>>Draft</option>
                                        <option value="private" <?php selected( $board->status ?? 'active', 'private' ); ?>>Private</option>
                                        <option value="hidden" <?php selected( $board->status ?? 'active', 'hidden' ); ?>>Hidden</option>
                                    </select>
                                </div>
                                <button type="submit" class="button button-primary">Update Board</button>
                                <button type="button" class="button gofrm-toggle-target" data-target="#gofrm-edit-board-<?php echo (int) $board->id; ?>">Cancel</button>
                            </form>
                        </div>
                    </td>
                    <td><?php echo esc_html( $board->slug ); ?></td>
                    <td><?php echo esc_html( ucfirst( $board->status ?? 'active' ) ); ?></td>
                    <td>
                        <a href="<?php echo esc_url( add_query_arg( [ 'board_id' => $board->id ], admin_url( 'admin.php?page=' . $addon_slug . '&tab=forums' ) ) ); ?>">Manage Forums</a> |
                        <a href="javascript:void(0);" class="gofrm-toggle-target" data-target="#gofrm-edit-board-<?php echo (int) $board->id; ?>">Edit</a> |
                        <a href="<?php echo esc_url( Gravity_Ops_Forum_Addon::get_instance()->get_forum_url() ); ?>" target="_blank">View</a> |
                        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . Gravity_Ops_Forum_Addon::PREFIX . 'delete_board&id=' . $board->id ), Gravity_Ops_Forum_Addon::PREFIX . 'delete_board' ) ); ?>"
                            style="color:red;"
                            onclick="return confirm('Are you sure? This will delete all forums in this board.');">Delete</a>
                    </td>
                </tr>
			<?php endforeach; ?>
            </tbody>
        </table>
	<?php endif; ?>
</div>
