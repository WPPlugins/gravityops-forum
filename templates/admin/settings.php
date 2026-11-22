<?php
/**
 * Template for Configuration Tab in Admin
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Addon instance. @var $addon */
$forum_slug         = $addon->get_plugin_setting( 'forum_slug' ) ?: 'forum';
$forum_title        = $addon->get_plugin_setting( 'forum_title' ) ?: 'Forum Hub';
$hub_description    = $addon->get_plugin_setting( 'hub_description' );
$show_avatars       = $addon->get_plugin_setting( 'show_avatars' ) !== '0';
$public_profiles    = $addon->get_plugin_setting( 'public_profiles' ) !== '0';
$enable_rewrites    = $addon->get_plugin_setting( 'enable_rewrites' ) !== '0';
$strict_pretty_urls = $addon->get_plugin_setting( 'strict_pretty_urls' ) === '1';

$mapping_fields = [
	'index'   => 'Index Page',
	'forum'   => 'Forum Page',
	'topic'   => 'Topic Page',
	'profile' => 'Profile Page',
];
?>

<div class="gops-card">
    <h2 class="gops-title">General Configuration</h2>
    
    <?php if ( isset( $_GET['message'] ) && 'settings_saved' === $_GET['message'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <div class="notice notice-success inline"><p>Settings saved successfully.</p></div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="<?php echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'save_configuration' ); ?>" />
		<?php wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'save_configuration' ); ?>
        
        <div style="margin-bottom:20px;">
            <label for="gofrm_forum_title_setting"><strong>Forum Title (Hub):</strong></label><br>
            <input id="gofrm_forum_title_setting" type="text" name="forum_title" value="<?php echo esc_attr( $forum_title ); ?>" class="regular-text" />
            <p class="description">The display title for the forum index. Default is <code>Forum Hub</code>.</p>
        </div>

        <div style="margin-bottom:20px;">
            <label for="gofrm_hub_description"><strong>Hub Description:</strong></label><br>
            <textarea id="gofrm_hub_description" name="hub_description" rows="3" class="large-text"><?= esc_textarea( $hub_description ); ?></textarea>
            <p class="description">Meta description and social sharing description for the forum index. Leave blank to use the default description based on the hub title.</p>
        </div>

        <div style="margin-bottom:20px;">
            <label for="gofrm_forum_slug_setting"><strong>Forum Base Slug:</strong></label><br>
            <input id="gofrm_forum_slug_setting" type="text" name="forum_slug" value="<?php echo esc_attr( $forum_slug ); ?>" class="regular-text" />
            <p class="description">The base URL for your forum. Default is <code>forum</code>.</p>
        </div>

        <div style="margin-bottom:20px;">
            <label>
                <input type="checkbox" id="gofrm_show_avatars" name="show_avatars" value="1" <?php checked( $show_avatars ); ?> />
                <strong>Show User Avatars</strong>
            </label>
            <p class="description">Enable to display Gravatars for forum participants.</p>
        </div>

        <div style="margin-bottom:20px;">
            <label>
                <input type="checkbox" id="gofrm_public_profiles" name="public_profiles" value="1" <?php checked( $public_profiles ); ?> />
                <strong>Public Member Profiles</strong>
            </label>
            <p class="description">Give each member a public profile at <code>/<?= esc_html( $forum_slug ); ?>/user/{id}/</code> that lists their topics and replies, and link author names to it. A profile only exists for members with posts the visitor can see. Needs Custom Rewrite Rules.</p>
        </div>

        <div style="margin-bottom:20px;">
            <label>
                <input type="checkbox" id="gofrm_enable_rewrites" name="enable_rewrites" value="1" <?php checked( $enable_rewrites ); ?> />
                <strong>Enable Custom Rewrite Rules</strong>
            </label>
            <p class="description">If disabled, the forum will only be accessible via shortcodes on WordPress Pages.</p>
        </div>

        <div style="margin-bottom:20px; margin-left: 25px; <?php echo $enable_rewrites ? '' : 'display:none;'; ?>" id="gofrm_strict_rewrites_container">
            <label>
                <input type="checkbox" id="gofrm_strict_pretty_urls" name="strict_pretty_urls" value="1" <?php checked( $strict_pretty_urls ); ?> />
                <strong>Strict Pretty URLs</strong>
            </label>
            <p class="description">If enabled, the forum will <strong>always</strong> use the centralized <code>/<?php echo esc_html( $forum_slug ); ?>/</code> URL structure and ignore any dedicated shortcode pages for navigation.</p>
        </div>

        <div style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
            <h3 class="gops-title" style="margin-bottom: 15px;">Advanced Page Mapping (Overrides)</h3>
            <p class="description">By default, the plugin automatically finds where you have placed the forum shortcodes. Use these settings only if you want to <strong>override</strong> the auto-discovery.</p>

            <table class="form-table">
				<?php foreach ( $mapping_fields as $key => $label ) : ?>
                    <tr>
                        <th scope="row"><label for="gofrm_forum_<?php echo esc_attr( $key ); ?>_page_id"><?php echo esc_html( $label ); ?>:</label></th>
                        <td>
							<?php
							wp_dropdown_pages(
								[
									'name'              => esc_attr( "forum_{$key}_page_id" ),
									'id'                => esc_attr( "gofrm_forum_{$key}_page_id" ),
									'selected'          => absint( $addon->get_plugin_setting( "forum_{$key}_page_id" ) ),
									'show_option_none'  => '— Auto-Discover —',
									'option_none_value' => '0',
								]
							);

							$discovered_id = $addon->get_discovered_page_id( $key );
							if ( $discovered_id ) {
								echo '<p class="description" style="margin-top: 5px;">';
								echo 'Currently auto-discovered on: <strong><a target="_blank" href="' . esc_url( get_edit_post_link( $discovered_id ) ) . '">' . esc_html( get_the_title( $discovered_id ) ) . '</a></strong>';
								echo '</p>';
							}
							?>
                        </td>
                    </tr>
				<?php endforeach; ?>
            </table>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="button button-primary">Save Configuration</button>
        </div>
    </form>
</div>
