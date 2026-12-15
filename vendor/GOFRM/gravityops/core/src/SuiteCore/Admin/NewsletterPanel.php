<?php
/**
 * Opt-in newsletter navigation on active free product screens.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use GFCommon;
use GOFRM\GravityOps\Core\SuiteCore\InstalledPlugins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses the approved link fallback until public attributed submission is verified.
 */
final class NewsletterPanel {

	/**
	 * Elected SuiteCore provider.
	 *
	 * @var object
	 */
	private $core;

	/**
	 * Current page registrations.
	 *
	 * @var AdminShell
	 */
	private $shell;

	/**
	 * Keep construction free of hooks and requests.
	 *
	 * @param object     $core Elected provider.
	 * @param AdminShell $shell Shell page registry.
	 */
	public function __construct( $core, $shell ) {
		$this->core  = $core;
		$this->shell = $shell;
	}

	/**
	 * Register once through the elected shell.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'wp_ajax_gops_dismiss_newsletter', [ $this, 'ajax_dismiss' ], 5 );
	}

	/**
	 * Determine whether a real active free variant owns this screen.
	 *
	 * @param string $slug Registered page identifier.
	 * @return bool
	 */
	private function eligible( $slug ) {
		$capability = $this->shell->page_capability( $slug );
		$allowed    = $capability && ( current_user_can( $capability ) || ( class_exists( GFCommon::class ) && GFCommon::current_user_can_any( [ $capability ] ) ) );
		if ( ! $allowed || get_user_meta( get_current_user_id(), 'gravityops_newsletter_dismissed_v1', true ) ) {
			return false;
		}
		$product = $this->core->catalog()->find( $slug );
		if ( ! $product || ! in_array( $product['status'], [ 'published', 'retired' ], true ) ) {
			return false;
		}
		$installed   = InstalledPlugins::all();
		$active_free = false;
		foreach ( $product['variants'] as $variant ) {
			$file = $variant['plugin_file'];
			if ( isset( $installed[ $file ] ) && is_plugin_active( $file ) ) {
				if ( 'premium' === $variant['channel'] ) {
					return false;
				}
				$active_free = true;
			}
		}
		return $active_free;
	}

	/**
	 * Render only catalog-supplied presentation and an explicit fallback link.
	 *
	 * @param string $slug Registered page identifier.
	 * @return void
	 */
	public function render( $slug ) {
		if ( ! $this->eligible( $slug ) ) {
			return;
		}
		$suite = $this->core->catalog()->suite();
		if ( empty( $suite['newsletter'] ) ) {
			return;
		}
		$copy = $suite['newsletter'];
		$url  = add_query_arg(
			[
				'utm_source'   => 'plugin',
				'utm_medium'   => 'newsletter-panel',
				'utm_campaign' => 'gravityops-weekly',
				'utm_content'  => rawurlencode( $slug ),
			],
			$copy['page_url']
		);
		?>
		<aside class="gops-card gops-newsletter" data-gops-newsletter data-gops-newsletter-slug="<?= esc_attr( $slug ); ?>">
			<h2><?= esc_html( $copy['title'] ); ?></h2>
			<p><?= esc_html( $copy['description'] ); ?></p>
			<p class="description"><?= esc_html( $copy['privacy_note'] ); ?></p>
			<a class="button" target="_blank" rel="noopener noreferrer" href="<?= esc_url( $url ); ?>">Subscribe to GravityOps Weekly</a>
			<button class="button-link gops-newsletter-dismiss" type="button">Dismiss</button>
		</aside>
		<?php
	}

	/**
	 * Persist one user's choice across free-product screens.
	 *
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( 'gops_admin', 'nonce' );
		$slug = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
		if ( ! $this->eligible( $slug ) ) {
			wp_send_json_error( [ 'message' => 'This newsletter panel is unavailable.' ], 403 );
		}
		update_user_meta( get_current_user_id(), 'gravityops_newsletter_dismissed_v1', true );
		if ( ! get_user_meta( get_current_user_id(), 'gravityops_newsletter_dismissed_v1', true ) ) {
			wp_send_json_error( [ 'message' => 'Could not save dismissal. Please try again.' ], 500 );
		}
		wp_send_json_success( [ 'message' => 'Newsletter panel dismissed.' ] );
	}

	/**
	 * Remove every user's newsletter dismissal. For a suite-wide uninstall.
	 *
	 * @return void
	 */
	public static function uninstall() {
		delete_metadata( 'user', 0, 'gravityops_newsletter_dismissed_v1', '', true );
	}
}
