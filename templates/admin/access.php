<?php

/**
 * Template for Access Tab in Admin
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Access Sets, normalized by the repository.
 *
 * @var array $access_sets
 */
/**
 * Forum Repository
 *
 * @var Gravity_Ops_Forum_Repository $repository
 */
/** Usage per set ID: forums and roles. @var array $usage */
/** Role => access set ID. @var array $role_map */
/** Role => display name, including anonymous. @var array $role_names */
/** Whether audience keys and the all-forums flag are editable. @var bool $can_premium */
/** Slug. @var string $addon_slug */
/** Forums named by an in-use error. @var array $error_forums */
$message = sanitize_key( wp_unslash( $_GET['message'] ?? '' ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$error_code = sanitize_key( wp_unslash( $_GET['error'] ?? '' ) );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$success_messages = [
    'access_set_saved'   => 'Access set saved.',
    'access_set_deleted' => 'Access set deleted.',
    'role_mapped'        => 'Role mapped.',
    'role_unmapped'      => 'Role unmapped.',
];
$error_messages = [
    'gofrm_access_name_required'        => 'Enter a name of 1 to 100 characters.',
    'gofrm_access_name_taken'           => 'Another access set already uses that name.',
    'gofrm_access_slug_taken'           => 'Another access set already uses that slug.',
    'gofrm_access_slug_locked'          => 'The slug of a built-in access set cannot be changed.',
    'gofrm_access_invalid_permission'   => 'Unknown permission.',
    'gofrm_access_invalid_key'          => 'Audience keys must be 3 to 63 lowercase letters, digits or underscores, start with a letter, and must not be a built-in permission or start with gofrm_.',
    'gofrm_access_too_many_keys'        => 'An access set can have at most ' . Gravity_Ops_Forum_Entry_Repository::MAX_AUDIENCE_KEYS . ' audience keys.',
    'gofrm_access_all_forums_anonymous' => '"Applies to all forums" cannot be used by a set mapped to visitors (Anonymous). Map visitors to another set first.',
    'gofrm_premium_required'            => 'Audience keys and "Applies to all forums" need GravityOps Forum Premium.',
    'gofrm_access_builtin'              => 'Built-in access sets cannot be deleted.',
    'gofrm_access_in_use'               => 'This access set is still used by forums. Choose another access set for them first.',
    'gofrm_access_not_found'            => 'That access set does not exist.',
    'gofrm_access_role_required'        => 'Choose a role.',
];
$permission_labels = [
    'view'     => 'View',
    'post'     => 'Start topics',
    'reply'    => 'Reply',
    'edit_own' => 'Edit own posts',
    'moderate' => 'Moderate',
];
$forums_tab_url = admin_url( 'admin.php?page=' . $addon_slug . '&tab=forums' );
/**
 * Render the add/edit form of an access set.
 *
 * @param array|null $set The set, or null to add one.
 */
$render_set_form = function ( $set ) use($permission_labels, $usage, $role_names) {
    $id = ( $set ? (int) $set['id'] : 0 );
    $prefix = 'gofrm_access_set_' . (( $id ?: 'new' ));
    $is_builtin = $set && $set['is_builtin'];
    $set_usage = $usage[$id] ?? [
        'forums' => [],
        'roles'  => [],
    ];
    ?>
	<form method="post" action="<?php 
    echo esc_url( admin_url( 'admin-post.php' ) );
    ?>">
		<input type="hidden" name="action" value="<?php 
    echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_access_set' );
    ?>" />
		<input type="hidden" name="id" value="<?php 
    echo esc_attr( $id );
    ?>" />
		<?php 
    wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_access_set' );
    ?>

		<?php 
    if ( $is_builtin ) {
        ?>
			<div class="gofrm-access-set-warning">
				<p>
					<?php 
        $role_list = array_map( fn( $role_slug ) => $role_names[$role_slug] ?? $role_slug, $set_usage['roles'] );
        echo esc_html( sprintf(
            'This is a built-in set. Changes apply to %d %s%s.',
            count( array_unique( array_column( $set_usage['forums'], 'id' ) ) ),
            ( 1 === count( array_unique( array_column( $set_usage['forums'], 'id' ) ) ) ? 'forum' : 'forums' ),
            ( $role_list ? ' and roles ' . implode( ', ', $role_list ) : '' )
        ) );
        ?>
				</p>
			</div>
		<?php 
    }
    ?>

		<div class="gofrm-access-set-field">
			<label for="<?php 
    echo esc_attr( $prefix . '_name' );
    ?>">Name:</label><br>
			<input id="<?php 
    echo esc_attr( $prefix . '_name' );
    ?>" type="text" name="name" maxlength="100" required value="<?php 
    echo esc_attr( $set['name'] ?? '' );
    ?>" class="regular-text" />
		</div>
		<div class="gofrm-access-set-field">
			<label for="<?php 
    echo esc_attr( $prefix . '_slug' );
    ?>">Slug:</label><br>
			<input id="<?php 
    echo esc_attr( $prefix . '_slug' );
    ?>" type="text" name="slug" maxlength="100" value="<?php 
    echo esc_attr( $set['slug'] ?? '' );
    ?>" class="regular-text" <?php 
    echo ( $is_builtin ? 'readonly' : '' );
    ?> />
			<p class="description"><?php 
    echo ( $is_builtin ? 'Built-in sets keep their slug.' : 'Optional. A stable identifier for abilities and integrations; defaults from the name.' );
    ?></p>
		</div>
		<fieldset class="gofrm-access-set-field">
			<legend>Permissions:</legend>
			<?php 
    foreach ( $permission_labels as $cap => $label ) {
        ?>
				<label class="gofrm-access-set-permission">
					<input type="checkbox" name="perm[<?php 
        echo esc_attr( $cap );
        ?>]" value="1" <?php 
        checked( !empty( $set['permissions'][$cap] ) );
        ?> />
					<?php 
        echo esc_html( $label );
        ?>
				</label>
			<?php 
    }
    ?>
			<p class="description">A set without View is useful as a forum's "Start Topics" floor.</p>
		</fieldset>

		<?php 
    ?>

		<button type="submit" class="button button-primary"><?php 
    echo ( $id ? 'Update Access Set' : 'Add Access Set' );
    ?></button>
		<button type="button" class="button gofrm-toggle-target" data-target="#gofrm-<?php 
    echo esc_attr( ( $id ? 'edit-access-set-' . $id : 'add-access-set-form' ) );
    ?>">Cancel</button>
	</form>
	<?php 
};
if ( isset( $success_messages[$message] ) ) {
    ?>
	<div class="notice notice-success inline"><p><?php 
    echo esc_html( $success_messages[$message] );
    ?></p></div>
<?php 
} elseif ( 'access_error' === $message ) {
    ?>
	<div class="notice notice-error inline">
		<p><?php 
    echo esc_html( $error_messages[$error_code] ?? 'The change could not be saved.' );
    ?></p>
		<?php 
    if ( $error_forums ) {
        ?>
			<ul class="gofrm-access-error-forums">
				<?php 
        foreach ( $error_forums as $forum ) {
            ?>
					<li><a href="<?php 
            echo esc_url( add_query_arg( 'board_id', (int) $forum['board_id'], $forums_tab_url ) );
            ?>" target="_blank" rel="noopener noreferrer"><?php 
            echo esc_html( $forum['name'] );
            ?></a></li>
				<?php 
        }
        ?>
			</ul>
		<?php 
    }
    ?>
	</div>
<?php 
}
?>

<div class="gops-card">
	<div class="gofrm-access-header">
		<h2 class="gops-title">Access Sets</h2>
		<button type="button" class="button button-primary gofrm-toggle-target" data-target="#gofrm-add-access-set-form">Add Access Set</button>
	</div>

	<div id="gofrm-add-access-set-form" class="gops-card gofrm-admin-hidden-form">
		<?php 
$render_set_form( null );
?>
	</div>

	<?php 
if ( empty( $access_sets ) ) {
    ?>
		<p>No access sets found. Click the button below to create defaults.</p>
		<form method="post" action="<?php 
    echo esc_url( admin_url( 'admin-post.php' ) );
    ?>">
			<input type="hidden" name="action" value="<?php 
    echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'create_default_access' );
    ?>" />
			<?php 
    wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'create_default_access' );
    ?>
			<button type="submit" class="button">Create Default Access Sets</button>
		</form>
	<?php 
} else {
    ?>
		<table class="wp-list-table widefat striped gofrm-access-sets-table">
			<thead>
			<tr>
				<th>Name</th>
				<th>Permissions</th>
				<th>Audience Keys</th>
				<th>All Forums</th>
				<th>Mapped Roles</th>
				<th>Used By</th>
				<th>Actions</th>
			</tr>
			</thead>
			<tbody>
			<?php 
    foreach ( $access_sets as $set ) {
        $set_id = (int) $set['id'];
        $set_usage = $usage[$set_id] ?? [
            'forums' => [],
            'roles'  => [],
        ];
        $enabled = array_keys( array_filter( $set['permissions'] ) );
        $roles = array_map( fn( $role_slug ) => $role_names[$role_slug] ?? $role_slug, $set_usage['roles'] );
        ?>
				<tr>
					<td>
						<strong><?php 
        echo esc_html( $set['name'] );
        ?></strong>
						<?php 
        if ( $set['is_builtin'] ) {
            ?>
							<span class="gofrm-access-badge">Built-in</span>
						<?php 
        }
        ?>
						<br><code><?php 
        echo esc_html( $set['slug'] );
        ?></code>
					</td>
					<td><?php 
        echo esc_html( ( $enabled ? implode( ', ', array_map( fn( $cap ) => $permission_labels[$cap], $enabled ) ) : '–' ) );
        ?></td>
					<td>
						<?php 
        echo esc_html( ( $set['audience_keys'] ? implode( ', ', $set['audience_keys'] ) : '–' ) );
        ?>
						<?php 
        if ( $set['audience_keys'] && !$can_premium ) {
            ?>
							<span class="gofrm-access-badge">Premium</span>
						<?php 
        }
        ?>
					</td>
					<td>
						<?php 
        echo ( $set['all_forums'] ? 'Yes' : '–' );
        ?>
						<?php 
        if ( $set['all_forums'] && !$can_premium ) {
            ?>
							<span class="gofrm-access-badge" title="Applies only with GravityOps Forum Premium.">Premium</span>
						<?php 
        }
        ?>
					</td>
					<td><?php 
        echo esc_html( ( $roles ? implode( ', ', $roles ) : '–' ) );
        ?></td>
					<td>
						<?php 
        $forum_count = count( array_unique( array_column( $set_usage['forums'], 'id' ) ) );
        if ( !$forum_count ) {
            echo '–';
        } else {
            ?>
							<?php 
            echo esc_html( $forum_count . (( 1 === $forum_count ? ' forum' : ' forums' )) );
            ?>
							<ul class="gofrm-access-used-by">
								<?php 
            foreach ( $set_usage['forums'] as $forum ) {
                ?>
									<li>
										<a href="<?php 
                echo esc_url( add_query_arg( 'board_id', (int) $forum['board_id'], $forums_tab_url ) );
                ?>" target="_blank" rel="noopener noreferrer"><?php 
                echo esc_html( $forum['name'] );
                ?></a>
										<?php 
                echo ( 'topic' === $forum['as'] ? esc_html( '(start topics)' ) : '' );
                ?>
									</li>
								<?php 
            }
            ?>
							</ul>
						<?php 
        }
        ?>
					</td>
					<td>
						<button type="button" class="button-link gofrm-toggle-target" data-target="#gofrm-edit-access-set-<?php 
        echo esc_attr( $set_id );
        ?>">Edit</button>
						<?php 
        if ( !$set['is_builtin'] ) {
            ?>
							<form method="post" action="<?php 
            echo esc_url( admin_url( 'admin-post.php' ) );
            ?>" class="gofrm-inline-form">
								<input type="hidden" name="action" value="<?php 
            echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'delete_access_set' );
            ?>" />
								<input type="hidden" name="id" value="<?php 
            echo esc_attr( $set_id );
            ?>" />
								<?php 
            wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'delete_access_set' );
            ?>
								<?php 
            $confirm = ( $roles ? sprintf( 'Delete "%s"? Its role mappings are removed too, so %s lose forum access until they are mapped to another set.', $set['name'], implode( ', ', $roles ) ) : sprintf( 'Delete "%s"?', $set['name'] ) );
            ?>
								| <button type="submit" class="button-link button-link-delete" data-gofrm-confirm="<?php 
            echo esc_attr( $confirm );
            ?>">Delete</button>
							</form>
						<?php 
        }
        ?>
					</td>
				</tr>
				<tr id="gofrm-edit-access-set-<?php 
        echo esc_attr( $set_id );
        ?>" class="gofrm-admin-hidden-form">
					<td colspan="7"><?php 
        $render_set_form( $set );
        ?></td>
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

<div class="gops-card" style="margin-top:20px;">
	<h2 class="gops-title">Map Roles to Access Sets</h2>
	<p class="description">A role maps to one access set; mapping it again replaces the current mapping.</p>
	<form method="post" action="<?php 
echo esc_url( admin_url( 'admin-post.php' ) );
?>">
		<input type="hidden" name="action" value="<?php 
echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'map_role' );
?>" />
		<?php 
wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'map_role' );
?>

		<div style="margin-bottom:10px;">
			<label for="gofrm_wp_role">WP Role:</label><br>
			<select id="gofrm_wp_role" name="wp_role">
				<?php 
foreach ( $role_names as $role_id => $role_name ) {
    echo '<option value="' . esc_attr( $role_id ) . '">' . esc_html( $role_name ) . '</option>';
}
?>
			</select>
		</div>

		<div style="margin-bottom:10px;">
			<label for="gofrm_access_set">Access Set:</label><br>
			<select id="gofrm_access_set" name="access_id">
				<?php 
foreach ( $access_sets as $set ) {
    ?>
					<option value="<?php 
    echo (int) $set['id'];
    ?>"><?php 
    echo esc_html( $set['name'] );
    ?></option>
				<?php 
}
?>
			</select>
		</div>

		<button type="submit" class="button button-primary">Map Role</button>
	</form>

	<?php 
if ( $role_map ) {
    ?>
		<h3>Current Mappings</h3>
		<table class="wp-list-table widefat fixed striped">
			<thead>
			<tr>
				<th>Role</th>
				<th>Access Set</th>
				<th>Actions</th>
			</tr>
			</thead>
			<tbody>
			<?php 
    $set_names = array_column( $access_sets, 'name', 'id' );
    foreach ( $role_map as $mapped_role => $set_id ) {
        ?>
				<tr>
					<td><?php 
        echo esc_html( $role_names[$mapped_role] ?? $mapped_role );
        ?></td>
					<td><?php 
        echo esc_html( $set_names[$set_id] ?? 'Missing access set (#' . $set_id . ')' );
        ?></td>
					<td>
						<form method="post" action="<?php 
        echo esc_url( admin_url( 'admin-post.php' ) );
        ?>" class="gofrm-inline-form">
							<input type="hidden" name="action" value="<?php 
        echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'unmap_role' );
        ?>" />
							<input type="hidden" name="wp_role" value="<?php 
        echo esc_attr( $mapped_role );
        ?>" />
							<?php 
        wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'unmap_role' );
        ?>
							<button type="submit" class="button-link button-link-delete" data-gofrm-confirm="<?php 
        echo esc_attr( sprintf( 'Unmap %s? Users with only this role lose forum access.', $role_names[$mapped_role] ?? $mapped_role ) );
        ?>">Unmap</button>
						</form>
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
