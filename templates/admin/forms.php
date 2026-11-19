<?php

/**
 * Template for Forms Assignment Tab in Admin
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/** Addon instance. @var $addon */
/** Assignments. @var array $assignments */
/** Boards. @var array $boards */
/** Forums. @var array $forums */
/** Premium feed/assignment reconciliation report, or null. @var array|null $sync_report */
$form_config = $addon->get_form_config();
$forms = GFAPI::get_forms();
usort( $forms, function ( $a, $b ) {
    return strcasecmp( $a['title'], $b['title'] );
} );
?>

<div class="gops-card">
    <h2 class="gops-title">Form Assignments</h2>
    <p class="description">Assign Gravity Forms to be used for Topics and Replies. You can set global defaults or specific overrides for Boards and Forums.</p>

	<?php 
$message = ( isset( $_GET['message'] ) ? sanitize_text_field( wp_unslash( $_GET['message'] ) ) : '' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( 'assignment_saved' === $message ) {
    ?>
		<div class="notice notice-success inline"><p>Assignment saved successfully.</p></div>
		<?php 
} elseif ( 'assignment_deleted' === $message ) {
    ?>
		<div class="notice notice-success inline"><p>Assignment deleted successfully.</p></div>
		<?php 
} elseif ( 'feed_recreated' === $message ) {
    ?>
		<div class="notice notice-success inline"><p>Feed recreated.</p></div>
		<?php 
} elseif ( 'assignment_error' === $message ) {
    $error_code = ( isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '' );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $error_message = 'An error occurred while saving the assignment.';
    if ( 'field_duplicate' === $error_code ) {
        $error_message = 'The same field cannot be mapped to multiple roles.';
    } elseif ( 'field_additional_overlap' === $error_code ) {
        $error_message = 'The same field cannot be mapped as both a primary field and an additional field.';
    } elseif ( 'form_already_assigned' === $error_code ) {
        $existing_type = ( isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : 'another type' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $error_message = sprintf( 'This form is already assigned as a %s. A form can only be assigned to one type.', esc_html( $existing_type ) );
    } elseif ( 'mapping_inconsistent' === $error_code ) {
        $error_message = 'The same form assigned to the same type in different contexts must have identical field mappings.';
    } elseif ( 'duplicate_entity_assignment' === $error_code ) {
        $error_message = 'An assignment for this entity type and form type already exists.';
    } elseif ( 'feed_recreate_failed' === $error_code ) {
        $error_message = 'The feed could not be recreated.';
    } else {
        foreach ( $form_config as $form_type => $c ) {
            foreach ( $c['mappings'] as $key => $me ) {
                if ( ($me['error_code'] ?? '') === $error_code ) {
                    $error_message = $me['label'] . ' is required.';
                    break 2;
                }
            }
        }
    }
    ?>
		<div class="notice notice-error inline"><p><?php 
    echo esc_html( $error_message );
    ?></p></div>
	<?php 
}
?>

	<?php 
if ( $sync_report && ($sync_report['created_assignments'] || $sync_report['created_feeds'] || $sync_report['updated'] || $sync_report['unlinked'] || $sync_report['problems']) ) {
    $sync_parts = array_filter( [
        ( $sync_report['created_assignments'] ? $sync_report['created_assignments'] . ' assignment(s) created from feeds' : '' ),
        ( $sync_report['created_feeds'] ? $sync_report['created_feeds'] . ' feed(s) created for assignments' : '' ),
        ( $sync_report['updated'] ? $sync_report['updated'] . ' assignment(s) updated from changed feeds' : '' ),
        ( $sync_report['unlinked'] ? $sync_report['unlinked'] . ' assignment(s) whose feed was deleted outside the Forum' : '' )
    ] );
    ?>
		<div class="notice <?php 
    echo esc_attr( ( $sync_report['problems'] ? 'notice-warning' : 'notice-info' ) );
    ?> inline is-dismissible gofrm-sync-notice">
			<?php 
    if ( $sync_parts ) {
        ?>
				<p><strong>Feeds and assignments synced:</strong> <?php 
        echo esc_html( implode( '; ', $sync_parts ) );
        ?>.</p>
			<?php 
    }
    ?>
			<?php 
    if ( $sync_report['problems'] ) {
        ?>
				<p><strong>Not synced:</strong></p>
				<ul class="gofrm-sync-problems">
					<?php 
        foreach ( $sync_report['problems'] as $problem ) {
            ?>
						<li><?php 
            echo esc_html( $problem );
            ?></li>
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

    <button class="button button-primary gofrm-button-add-assignment">Add New Assignment</button>

    <div id="gofrm-add-assignment-form" class="gops-card" style="display:none; background:#f9f9f9; margin-top:20px; border:1px solid #ddd;">
        <form method="post" action="<?php 
echo esc_url( admin_url( 'admin-post.php' ) );
?>">
            <input type="hidden" name="action" value="<?php 
echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_form_assignment' );
?>" />
            <input type="hidden" name="id" id="gofrm_assignment_id" value="0" />
            <?php 
wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_form_assignment' );
?>
            
            <div style="display:flex; gap:20px; margin-bottom:15px;">
                <div style="flex:1;" id="gofrm_entity_type_container">
                    <label for="gofrm_entity_type"><strong>Entity Type:</strong></label><br>
                    <select name="entity_type" id="gofrm_entity_type" style="width:100%;">
                        <option value="global">Global Default</option>
                        <option value="board">Specific Board</option>
                        <option value="forum">Specific Forum</option>
                    </select>
                </div>
                <div style="flex:1; display:none;" id="gofrm_entity_id_container">
                    <label for="gofrm_entity_id"><strong>Target Entity:</strong></label><br>
                    <select name="entity_id" id="gofrm_entity_id" style="width:100%;">
                        <!-- Populated via JS -->
                    </select>
                </div>
            </div>

            <div style="display:flex; gap:20px; margin-bottom:15px;">
                <div style="flex:1;">
                    <label for="gofrm_select_form_type"><strong>Form Type:</strong></label><br>
                    <select id="gofrm_select_form_type" name="form_type" style="width:100%;">
                        <?php 
foreach ( $form_config as $form_type => $c ) {
    ?>
                            <option value="<?php 
    echo esc_attr( $form_type );
    ?>"><?php 
    echo esc_html( $c['label'] );
    ?></option>
                        <?php 
}
?>
                    </select>
                </div>
                <div style="flex:1;">
                    <label for="gofrm_select_form_id"><strong>Gravity Form:</strong></label><br>
                    <select id="gofrm_select_form_id" name="form_id" style="width:100%;">
                        <?php 
foreach ( $forms as $form ) {
    ?>
                            <option value="<?php 
    echo (int) $form['id'];
    ?>"><?php 
    echo esc_html( $form['title'] );
    ?></option>
                        <?php 
}
?>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:15px; border-top:1px solid #eee; padding-top:15px;">
                <h4 style="margin-top:0;">Field Mapping</h4>
                <p class="description">Select the appropriate fields for each component.</p>
                <div style="display:flex; gap:20px; flex-wrap: wrap;">
                    <div style="flex:1;" class="gofrm-topic-only-field">
                        <label for="gofrm_title_field_id">Title Field: <span class="gfield_required">*</span></label><br>
                        <select id="gofrm_title_field_id" name="title_field" style="width:100%;"></select>
                    </div>
                    <div style="flex:1;" class="gofrm-topic-reply-field">
                        <label for="gofrm_content_field_id">Content Field: <span class="gfield_required">*</span></label><br>
                        <select id="gofrm_content_field_id" name="content_field" style="width:100%;"></select>
                    </div>
                    <div style="flex:1;" class="gofrm-topic-only-field">
                        <label for="gofrm_tags_field_id">Tags Field:</label><br>
                        <select id="gofrm_tags_field_id" name="tags_field" style="width:100%;"></select>
                    </div>

                    <!-- Login Mappings -->
                    <div style="flex:1; display:none;" class="gofrm-login-field">
                        <label for="gofrm_login_username_field_id">Username/Email Field: <span class="gfield_required">*</span></label><br>
                        <select id="gofrm_login_username_field_id" name="login_username_field" style="width:100%;"></select>
                    </div>
                    <div style="flex:1; display:none;" class="gofrm-login-field gofrm-register-field">
                        <label for="gofrm_password_field_id">Password Field: <span class="gfield_required">*</span></label><br>
                        <select id="gofrm_password_field_id" name="password_field" style="width:100%;"></select>
                    </div>

                    <!-- Register Mappings -->
                    <div style="flex:1; display:none;" class="gofrm-register-field">
                        <label for="gofrm_reg_username_field_id">Username Field: <span class="gfield_required">*</span></label><br>
                        <select id="gofrm_reg_username_field_id" name="reg_username_field" style="width:100%;"></select>
                    </div>
                    <div style="flex:1; display:none;" class="gofrm-register-field">
                        <label for="gofrm_reg_email_field_id">Email Field: <span class="gfield_required">*</span></label><br>
                        <select id="gofrm_reg_email_field_id" name="reg_email_field" style="width:100%;"></select>
                    </div>
                    <div style="flex:1; display:none;" class="gofrm-register-field">
                        <label for="gofrm_reg_nickname_field_id">Nickname Field:</label><br>
                        <select id="gofrm_reg_nickname_field_id" name="reg_nickname_field" style="width:100%;"></select>
                    </div>
                    <div style="flex:1; display:none;" class="gofrm-register-field">
                        <label for="gofrm_reg_display_name_field_id">Display Name Field:</label><br>
                        <select id="gofrm_reg_display_name_field_id" name="reg_display_name_field" style="width:100%;"></select>
                    </div>
                </div>

<?php 
?>
            </div>

            <button type="submit" class="button button-primary">Save Assignment</button>
            <button type="button" class="button gofrm-cancel-assignment">Cancel</button>
        </form>
    </div>

    <table class="wp-list-table widefat fixed striped" style="margin-top:20px;">
        <thead>
            <tr>
                <th>Context</th>
                <th>Form Type</th>
                <th>Form Name</th>
                <th>Mapping</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
if ( empty( $assignments ) ) {
    ?>
                <tr><td colspan="5">No assignments found.</td></tr>
            <?php 
} else {
    ?>
                <?php 
    foreach ( $assignments as $asgn ) {
        ?>
                    <?php 
        $form = GFAPI::get_form( $asgn['form_id'] );
        $delete_confirm = 'Are you sure?';
        $feed_state = null;
        $meta = ( json_decode( $asgn['meta_json'], true ) ?: [] );
        $context_label = ucfirst( $asgn['entity_type'] );
        if ( 'board' === $asgn['entity_type'] ) {
            $b = $addon->get_repository()->get_board( $asgn['entity_id'] );
            $context_label .= ': ' . (( $b ? $b['name'] : 'Unknown' ));
        } elseif ( 'forum' === $asgn['entity_type'] ) {
            $f = $addon->get_repository()->get_forum_by_id( $asgn['entity_id'] );
            $context_label .= ': ' . (( $f ? $f['name'] : 'Unknown' ));
        }
        ?>
                    <tr>
                        <td><?php 
        echo esc_html( $context_label );
        ?></td>
                        <td><?php 
        echo esc_html( ucfirst( $asgn['form_type'] ) );
        ?></td>
                        <td>
							<?php 
        echo esc_html( ( $form ? $form['title'] : 'Deleted Form (#' . $asgn['form_id'] . ')' ) );
        ?>
							<?php 
        ?>
						</td>
                        <td>
                            <small>
                                <?php 
        $display_mapping = [];
        $type_config = $form_config[$asgn['form_type']] ?? null;
        if ( $type_config ) {
            foreach ( $type_config['mappings'] as $key => $me ) {
                if ( $me['is_multi'] ?? false ) {
                    $val = (array) ($meta[$key] ?? []);
                    if ( !empty( $val ) ) {
                        $labels = array_map( function ( $id ) use($addon, $form) {
                            return $addon->get_field_label( $form, $id );
                        }, $val );
                        $display_mapping[] = $me['label'] . ': ' . implode( ', ', $labels );
                    } else {
                        $display_mapping[] = $me['label'] . ': -';
                    }
                } elseif ( $me['is_setting'] ?? false ) {
                    $display_mapping[] = $me['label'] . ': ' . ($meta[$key] ?? $me['default_value'] ?? '');
                } else {
                    $display_mapping[] = $me['label'] . ': ' . $addon->get_field_label( $form, $meta[$key] ?? '' );
                }
            }
        }
        echo esc_html( implode( ' | ', $display_mapping ) );
        ?>
                            </small>
                        </td>
                        <td>
                            <a href="#" class="gofrm-edit-assignment" 
                                data-id="<?php 
        echo (int) $asgn['id'];
        ?>"
                                data-entity_type="<?php 
        echo esc_attr( $asgn['entity_type'] );
        ?>"
                                data-entity_id="<?php 
        echo (int) $asgn['entity_id'];
        ?>"
                                data-form_type="<?php 
        echo esc_attr( $asgn['form_type'] );
        ?>"
                                data-form_id="<?php 
        echo (int) $asgn['form_id'];
        ?>"
                                data-meta='<?php 
        echo esc_attr( $asgn['meta_json'] );
        ?>'>Edit</a> |
                            <a href="<?php 
        echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . Gravity_Ops_Forum_Addon::PREFIX . 'delete_form_assignment&id=' . $asgn['id'] ), Gravity_Ops_Forum_Addon::PREFIX . 'delete_form_assignment' ) );
        ?>" class="gofrm-delete-link" style="color:red;" data-gofrm-confirm="<?php 
        echo esc_attr( $delete_confirm );
        ?>">Delete</a>
							<?php 
        if ( $feed_state ) {
            ?>
								<?php 
            if ( $feed_state['url'] ) {
                ?>
									| <a href="<?php 
                echo esc_url( $feed_state['url'] );
                ?>" target="_blank" rel="noopener noreferrer">View Feed</a>
									<?php 
                if ( $feed_state['inactive'] ) {
                    ?>
										<span class="gofrm-feed-badge gofrm-feed-badge-inactive" title="Premium does not create forum content from this form for this target while the feed is inactive.">Feed inactive</span>
									<?php 
                }
                ?>
								<?php 
            } elseif ( $feed_state['missing'] ) {
                ?>
									<div class="gofrm-error-message gofrm-feed-badge-missing">
										Feed deleted outside the Forum.
										<a href="<?php 
                echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . Gravity_Ops_Forum_Addon::PREFIX . 'recreate_assignment_feed&id=' . $asgn['id'] ), Gravity_Ops_Forum_Addon::PREFIX . 'recreate_assignment_feed' ) );
                ?>" class="button button-small">Recreate feed</a>
										<a href="<?php 
                echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . Gravity_Ops_Forum_Addon::PREFIX . 'delete_form_assignment&id=' . $asgn['id'] ), Gravity_Ops_Forum_Addon::PREFIX . 'delete_form_assignment' ) );
                ?>" class="button button-small" data-gofrm-confirm="Delete this assignment? The form stops creating forum content for this target.">Delete assignment</a>
									</div>
								<?php 
            }
            ?>
							<?php 
        }
        ?>
                        </td>
                    </tr>
                <?php 
    }
    ?>
            <?php 
}
?>
        </tbody>
    </table>
</div>
