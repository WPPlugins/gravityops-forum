<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic Appearance -> Menus items for the forum index, profile, and logout.
 *
 * URLs are resolved when the menu renders so a slug change and the logout nonce stay current.
 */
class Gravity_Ops_Forum_Nav_Menu {

	/**
	 * Post meta key that identifies a forum menu item.
	 */
	const META_KEY = '_gofrm_menu_item';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_head-nav-menus.php', [ $this, 'register_meta_box' ] );
		add_action( 'wp_update_nav_menu_item', [ $this, 'save_menu_item' ], 10, 3 );
		add_filter( 'wp_nav_menu_objects', [ $this, 'resolve_urls' ] );
	}

	/**
	 * Add the forum links meta box to the classic menu screen.
	 */
	public function register_meta_box() {
		add_meta_box(
			'gofrm-nav-links',
			'GravityOps Forum',
			[ $this, 'render_meta_box' ],
			'nav-menus',
			'side'
		);
	}

	/**
	 * Render the Forum index, Profile, and Logout choices.
	 */
	public function render_meta_box() {
		global $nav_menu_selected_id;

		$items = [
			'index'   => 'Forum index',
			'profile' => 'Profile',
			'logout'  => 'Logout',
		];
		$index = -1;
		?>
		<div id="gofrm-nav-links" class="posttypediv">
			<div class="tabs-panel tabs-panel-active">
				<ul class="categorychecklist form-no-clear">
					<?php foreach ( $items as $type => $label ) : ?>
						<li>
							<label class="menu-item-title">
								<input type="checkbox" class="menu-item-checkbox" name="menu-item[<?php echo (int) $index; ?>][menu-item-object-id]" value="<?php echo esc_attr( $type ); ?>" />
								<?php echo esc_html( $label ); ?>
							</label>
							<input type="hidden" class="menu-item-db-id" name="menu-item[<?php echo (int) $index; ?>][menu-item-db-id]" value="0" />
							<input type="hidden" class="menu-item-object" name="menu-item[<?php echo (int) $index; ?>][menu-item-object]" value="gofrm" />
							<input type="hidden" class="menu-item-parent-id" name="menu-item[<?php echo (int) $index; ?>][menu-item-parent-id]" value="0" />
							<input type="hidden" class="menu-item-type" name="menu-item[<?php echo (int) $index; ?>][menu-item-type]" value="custom" />
							<input type="hidden" class="menu-item-title" name="menu-item[<?php echo (int) $index; ?>][menu-item-title]" value="<?php echo esc_attr( $label ); ?>" />
							<input type="hidden" class="menu-item-url" name="menu-item[<?php echo (int) $index; ?>][menu-item-url]" value="#gofrm-<?php echo esc_attr( $type ); ?>" />
							<input type="hidden" class="menu-item-target" name="menu-item[<?php echo (int) $index; ?>][menu-item-target]" value="" />
							<input type="hidden" class="menu-item-attr-title" name="menu-item[<?php echo (int) $index; ?>][menu-item-attr-title]" value="" />
							<input type="hidden" class="menu-item-classes" name="menu-item[<?php echo (int) $index; ?>][menu-item-classes]" value="gofrm-menu-<?php echo esc_attr( $type ); ?>" />
							<input type="hidden" class="menu-item-xfn" name="menu-item[<?php echo (int) $index; ?>][menu-item-xfn]" value="" />
						</li>
						<?php --$index; ?>
					<?php endforeach; ?>
				</ul>
			</div>
			<p class="button-controls">
				<span class="add-to-menu">
					<input type="submit" class="button submit-add-to-menu right" value="Add to Menu" name="add-gofrm-menu-item" id="submit-gofrm-nav-links" <?php wp_nav_menu_disabled_check( $nav_menu_selected_id ); ?> />
					<span class="spinner"></span>
				</span>
			</p>
		</div>
		<p class="description">These links use the current forum URLs when the menu is displayed. Logout includes a fresh nonce and is not stored as a permanent URL.</p>
		<?php
	}

	/**
	 * Store which forum link a menu item represents.
	 *
	 * @param int   $menu_id         The menu ID.
	 * @param int   $menu_item_db_id The menu item ID.
	 * @param array $args            The menu item arguments saved by WordPress.
	 */
	public function save_menu_item( $menu_id, $menu_item_db_id, $args ) {
		unset( $menu_id );

		if ( ! is_array( $args ) ) {
			return;
		}

		$classes = $args['menu-item-classes'] ?? '';
		if ( is_array( $classes ) ) {
			$classes = implode( ' ', $classes );
		}
		$type = $this->type_from_marker( (string) $classes, (string) ( $args['menu-item-url'] ?? '' ) );
		if ( '' === $type ) {
			return;
		}

		update_post_meta( $menu_item_db_id, self::META_KEY, $type );

		$addon = class_exists( 'Gravity_Ops_Forum_Addon' ) ? Gravity_Ops_Forum_Addon::get_instance() : null;
		if ( ! $addon ) {
			return;
		}

		if ( 'logout' === $type ) {
			update_post_meta( $menu_item_db_id, '_menu_item_url', '#gofrm-logout' );
			return;
		}

		$url = 'profile' === $type ? $addon->get_forum_url( 'profile' ) : $addon->get_forum_url();
		update_post_meta( $menu_item_db_id, '_menu_item_url', $url );
	}

	/**
	 * Replace stored menu URLs with the current forum URLs.
	 *
	 * @param array $items The menu items.
	 * @return array
	 */
	public function resolve_urls( $items ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}

		$addon = class_exists( 'Gravity_Ops_Forum_Addon' ) ? Gravity_Ops_Forum_Addon::get_instance() : null;
		if ( ! $addon ) {
			return $items;
		}

		foreach ( $items as $item ) {
			$type = '';
			if ( ! empty( $item->ID ) ) {
				$type = (string) get_post_meta( $item->ID, self::META_KEY, true );
			}
			if ( '' === $type ) {
				$type = $this->type_from_marker( implode( ' ', (array) ( $item->classes ?? [] ) ), (string) ( $item->url ?? '' ) );
			}
			if ( '' === $type ) {
				continue;
			}

			if ( 'logout' === $type ) {
				$item->url = $addon->get_forum_url( 'logout' );
			} elseif ( 'profile' === $type ) {
				$item->url = $addon->get_forum_url( 'profile' );
			} else {
				$item->url = $addon->get_forum_url();
			}
		}

		return $items;
	}

	/**
	 * Read a forum menu type from a CSS class or placeholder URL.
	 *
	 * @param string $classes The menu item classes.
	 * @param string $url     The stored menu item URL.
	 * @return string
	 */
	protected function type_from_marker( $classes, $url ) {
		foreach ( [ 'index', 'profile', 'logout' ] as $type ) {
			if ( str_contains( $classes, 'gofrm-menu-' . $type ) || str_contains( $url, '#gofrm-' . $type ) ) {
				return $type;
			}
		}

		return '';
	}
}
