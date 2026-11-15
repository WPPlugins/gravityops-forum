<?php
/**
 * Template for Access Tab in Admin
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Access Sets
 *
 * @var array $access_sets
 */
/**
 * Forum Repository
 *
 * @var Gravity_Ops_Forum_Repository $repository
 */
?>
<div class="gops-card">
    <h2 class="gops-title">Access Sets</h2>

	<?php if ( empty( $access_sets ) ) : ?>
        <p>No access sets found. Click the button below to create defaults.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'create_default_access' ); ?>" />
			<?php wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'create_default_access' ); ?>
            <button type="submit" class="button">Create Default Access Sets</button>
        </form>
	<?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
            <tr>
                <th>Name</th>
                <th>Capabilities</th>
                <th>Mapped Roles</th>
            </tr>
            </thead>
            <tbody>
			<?php
			// Show role display names; the visitor pseudo-role matches the label in the mapping form below.
			$role_names              = wp_roles()->get_names();
			$role_names['anonymous'] = 'Anonymous (Visitor)';
            foreach ( $access_sets as $set ) :
				$set        = (object) $set;
				$caps       = json_decode( (string) $set->caps_json, true );
				$cap_labels = [];
				foreach ( $caps as $cap => $enabled ) {
					if ( $enabled ) {
						$cap_labels[] = ucwords( str_replace( '_', ' ', $cap ) );
					}
				}

				// Get mapped roles
				$mapped_roles = $repository->get_mapped_roles( $set->id );
				?>
                <tr>
                    <td><strong><?php echo esc_html( $set->name ); ?></strong></td>
                    <td><?php echo esc_html( implode( ', ', $cap_labels ) ); ?></td>
                    <td><?php echo esc_html( implode( ', ', array_map( fn( $role ) => $role_names[ $role ] ?? $role, $mapped_roles ) ) ); ?></td>
                </tr>
			<?php endforeach; ?>
            </tbody>
        </table>
	<?php endif; ?>
</div>

<div class="gops-card" style="margin-top:20px;">
    <h2 class="gops-title">Map Roles to Access Sets</h2>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="<?php echo esc_attr( Gravity_Ops_Forum_Addon::PREFIX . 'map_role' ); ?>" />
		<?php wp_nonce_field( Gravity_Ops_Forum_Addon::PREFIX . 'map_role' ); ?>

        <div style="margin-bottom:10px;">
            <label for="gofrm_wp_role">WP Role:</label><br>
            <select id="gofrm_wp_role" name="wp_role">
				<?php
				$roles = wp_roles()->get_names();
				foreach ( $roles as $role_id => $role_name ) {
					echo '<option value="' . esc_attr( $role_id ) . '">' . esc_html( $role_name ) . '</option>';
				}
				?>
                <option value="anonymous">Anonymous (Visitor)</option>
            </select>
        </div>

        <div style="margin-bottom:10px;">
            <label for="gofrm_access_set">Access Set:</label><br>
            <select id="gofrm_access_set" name="access_id">
				<?php
                foreach ( $access_sets as $set ) :
					$set = (object) $set;
					?>
                    <option value="<?php echo esc_attr( $set->id ); ?>"><?php echo esc_html( $set->name ); ?></option>
				<?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="button button-primary">Map Role</button>
    </form>
</div>
