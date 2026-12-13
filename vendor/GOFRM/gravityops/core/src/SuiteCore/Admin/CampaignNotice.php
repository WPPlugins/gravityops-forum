<?php
/**
 * Scheduled catalog campaigns on registered product settings pages.
 */

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use GOFRM\GravityOps\Core\SuiteCore\InstalledPlugins;
use GOFRM\GravityOps\Core\SuiteCore\Updates\FreemiusUpdateProvider;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps scheduling, audience checks, escaping, and dismissal on the local site.
 */
final class CampaignNotice {

	/**
	 * Current elected provider.
	 *
	 * @var object
	 */
	private $core;

	/**
	 * Registered product pages.
	 *
	 * @var AdminShell
	 */
	private $shell;

	/**
	 * Clock for deterministic boundary tests; production uses the local UTC clock.
	 *
	 * @var callable
	 */
	private $clock;

	/**
	 * Compose without hooks, HTTP, or SDK initialization.
	 *
	 * @param object     $core  Elected provider.
	 * @param AdminShell $shell Settings page registry.
	 * @param callable   $clock Optional clock.
	 */
	public function __construct( $core, $shell, $clock = null ) {
		$this->core  = $core;
		$this->shell = $shell;
		$this->clock = $clock ?: 'time';
	}

	/**
	 * Register through the elected shell only.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'wp_ajax_gops_dismiss_campaign', [ $this, 'ajax_dismiss' ], 5 );
	}

	/**
	 * Resolve only a registered product settings screen with administrator access.
	 *
	 * @param string $slug Page slug.
	 * @return array|null
	 */
	private function product( $slug ) {
		if ( ! current_user_can( 'manage_options' ) || ! get_current_user_id() || ! $this->shell->has_page( $slug ) ) {
			return null;
		}
		$product = $this->core->catalog()->find( $slug );
		return $product && in_array( $product['status'], [ 'published', 'retired' ], true ) ? $product : null;
	}

	/**
	 * Respect expiry even when rendering an old last-known-good snapshot.
	 *
	 * @param array $campaign Validated campaign.
	 * @param array $product Current product.
	 * @param int   $now Local UTC timestamp.
	 * @return bool
	 */
	private function visible( $campaign, $product, $now ) {
		return $campaign['enabled'] && $now >= strtotime( $campaign['starts_at'] ) && $now < strtotime( $campaign['ends_at'] )
			&& ( ! $campaign['product_ids'] || in_array( $product['product_id'], $campaign['product_ids'], true ) )
			&& ! get_user_meta( get_current_user_id(), 'gravityops_campaign_dismissed_v1_' . $campaign['id'], true );
	}

	/**
	 * Evaluate known local SDK state without initializing SDKs or requesting licenses.
	 *
	 * @param array $rules Declarative exclusion identifiers.
	 * @return bool
	 */
	private function excluded( $rules ) {
		if ( ! $rules ) {
			return false;
		}
		$installed = InstalledPlugins::all();
		$provider  = new FreemiusUpdateProvider();
		foreach ( $this->core->catalog()->all() as $product ) {
			foreach ( $product['variants'] as $variant ) {
				$file = $variant['plugin_file'];
				if ( ! isset( $installed[ $file ] ) || ! is_plugin_active( $file ) ) {
					continue;
				}
				$sdk = $provider->instance( $file, $installed );
				if ( ! $sdk ) {
					if ( 'freemius' === $variant['update_provider'] ) {
						return true;
					}
					continue;
				}
				try {
					foreach ( $rules as $rule ) {
						if ( $this->sdk_excludes( $sdk, $rule ) ) {
							return true;
						}
					}
				} catch ( Throwable $error ) {
					unset( $error );
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Interpret only locally implemented rules; missing SDK support hides the notice.
	 *
	 * @param object $sdk Initialized plugin SDK.
	 * @param string $rule Validated rule.
	 * @return bool
	 */
	private function sdk_excludes( $sdk, $rule ) {
		$methods = [
			'bundle'      => 'is_activated_with_bundle_license',
			'agency'      => 'is_plan_or_trial',
			'white_label' => 'is_whitelabeled',
			'lifetime'    => '_get_license',
		];
		$method  = $methods[ $rule ];
		if ( ! method_exists( $sdk, $method ) ) {
			return true;
		}
		if ( 'agency' === $rule ) {
			return (bool) $sdk->is_plan_or_trial( 'agency' );
		}
		if ( 'lifetime' === $rule ) {
			$license = $sdk->_get_license();
			return $license && ( ! is_object( $license ) || ! method_exists( $license, 'is_lifetime' ) || $license->is_lifetime() );
		}
		return (bool) $sdk->$method();
	}

	/**
	 * Render escaped copy and one exact validated external destination.
	 *
	 * @param string $slug Registered page slug.
	 * @return void
	 */
	public function render( $slug ) {
		$product = $this->product( $slug );
		if ( ! $product ) {
			return;
		}
		$suite = $this->core->catalog()->suite();
		$now   = call_user_func( $this->clock );
		foreach ( $suite['campaigns'] ?? [] as $campaign ) {
			if ( ! $this->visible( $campaign, $product, $now ) || $this->excluded( $campaign['exclude'] ) ) {
				continue;
			}
			?>
			<div class="gops-campaign-notice notice notice-info inline" data-gops-campaign="<?= esc_attr( $campaign['id'] ); ?>" data-gops-campaign-slug="<?= esc_attr( $slug ); ?>" data-gops-campaign-end="<?= esc_attr( $campaign['ends_at'] ); ?>">
				<p><?= esc_html( $campaign['message'] ); ?></p>
				<p>
					<a class="button button-primary" href="<?= esc_url( $campaign['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?= esc_html( $campaign['button_label'] ); ?></a>
					<button class="button-link gops-campaign-dismiss" type="button">Dismiss permanently</button>
				</p>
				<p class="gops-campaign-status" role="status" hidden></p>
			</div>
			<?php
		}
	}

	/**
	 * Save one campaign dismissal per user across eligible product pages.
	 *
	 * @return void
	 */
	public function ajax_dismiss() {
		check_ajax_referer( 'gops_admin', 'nonce' );
		$slug    = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
		$id      = sanitize_text_field( wp_unslash( $_POST['campaign'] ?? '' ) );
		$product = $this->product( $slug );
		$suite   = $this->core->catalog()->suite();
		foreach ( $suite['campaigns'] ?? [] as $campaign ) {
			if ( $product && $id === $campaign['id'] && $this->visible( $campaign, $product, call_user_func( $this->clock ) ) && ! $this->excluded( $campaign['exclude'] ) ) {
				$key = 'gravityops_campaign_dismissed_v1_' . $id;
				update_user_meta( get_current_user_id(), $key, true );
				if ( ! get_user_meta( get_current_user_id(), $key, true ) ) {
					wp_send_json_error( [ 'message' => 'Could not save dismissal. Please try again.' ], 500 );
				}
				wp_send_json_success( [ 'message' => 'Campaign dismissed.' ] );
			}
		}
		wp_send_json_error( [ 'message' => 'This campaign is unavailable.' ], 403 );
	}

	/**
	 * Remove every user's campaign dismissals. For a suite-wide uninstall.
	 *
	 * One meta key per campaign, so the keys are looked up first; there are only as many as
	 * campaigns ever shown.
	 *
	 * @return void
	 */
	public static function uninstall() {
		global $wpdb;
		$keys = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time uninstall lookup of core's own meta keys.
			$wpdb->prepare( "SELECT DISTINCT meta_key FROM $wpdb->usermeta WHERE meta_key LIKE %s", $wpdb->esc_like( 'gravityops_campaign_dismissed_v1_' ) . '%' )
		);
		foreach ( (array) $keys as $key ) {
			delete_metadata( 'user', 0, (string) $key, '', true );
		}
	}
}
