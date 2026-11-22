<?php

namespace GOFRM\GravityOps\Core\SuiteCore\Admin;

use GOFRM\GravityOps\Core\SuiteCore\SuiteCore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ReviewPrompter
 *
 * This class is responsible for prompting users to leave a review for the plugin. It manages
 * the display of admin notices, user actions in response to the notice, and tracks whether
 * the review request has already been made or postponed.
 */
class ReviewPrompter {

	/**
	 * Tracks whether the review prompt was postponed during the current request.
	 *
	 * @var bool
	 */
	private bool $rating_postponed = false;

    /**
     * Prefix used for naming or identification purposes.
     *
     * @var string
     */
    private $prefix;
    /**
     * Title or name of the plugin.
     *
     * @var string
     */
    private $plugin_title;
    /**
     * URL directing to the review page or section.
     *
     * @var string|array
     */
    private $review_url_or_params;

	/**
	 * Capability required to view and act on the prompt. Empty means the suite default.
	 *
	 * @var string
	 */
	private $capability;

    /**
     * Constructor method to initialize the class properties.
     *
     * @param string       $prefix A unique prefix used for options and notices.
     * @param string       $plugin_title The title of the plugin.
     * @param string|array $review_url_or_params The URL for submitting a review.
	 * @param string       $capability Capability required to view and act on the prompt. Empty uses the suite default.
     */
	public function __construct( $prefix, $plugin_title, $review_url_or_params, $capability = '' ) {
		$this->prefix               = $prefix;
		$this->plugin_title         = $plugin_title;
		$this->review_url_or_params = $review_url_or_params;
		$this->capability           = $capability;
	}

	/**
	 * Capability required to view and act on the prompt, resolved at check time.
	 *
	 * @return string
	 */
	private function capability() {
		return DefaultCapability::resolve( $this->capability );
	}

	/**
	 * Initialize the hooks.
	 */
	public function init() {
		if ( ! current_user_can( $this->capability() ) ) {
			return;
		}

		$this->handle_review_action();
		$this->handle_review_redirect();
	}

	/**
	 * Returns the current page when it is the GravityOps dashboard or a suite plugin page.
	 *
	 * Prompts appear only there, never across the rest of the dashboard.
	 *
	 * @return string The page slug, or an empty string on any other screen.
	 */
	private static function suite_page() {
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '' !== $page && ( SuiteMenu::MENU_SLUG === $page || SuiteCore::instance()->shell()->has_page( $page ) ) ? $page : '';
	}

	/**
	 * Sends the administrator to the review page after they click the prompt's link.
	 *
	 * The review address is requested from the review service only here, when the administrator
	 * asks for it, never while the prompt is being shown.
	 *
	 * @return void
	 */
	private function handle_review_redirect() {
		$key = $this->prefix . 'review_redirect';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only detects the request; the nonce is verified below.
		if ( ! isset( $_GET[ $key ] ) || ! is_array( $this->review_url_or_params ) || headers_sent() ) {
			return;
		}

		$nonce = isset( $_GET[ $key . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key . '_nonce' ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $key ) ) {
			wp_die( 'This review link has expired. Reload the page and try again.', 'Review link expired', [ 'response' => 403 ] );
		}

		$url  = $this->get_url();
		$host = is_string( $url ) && wp_http_validate_url( $url ) ? wp_parse_url( $url, PHP_URL_HOST ) : '';
		if ( ! is_string( $host ) || '' === $host ) {
			wp_die(
				'The review page could not be opened. Please try again later.',
				'Review page unavailable',
				[
					'response'  => 502,
					'back_link' => true,
				]
			);
		}

		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				$hosts   = is_array( $hosts ) ? $hosts : [];
				$hosts[] = $host;
				return $hosts;
			}
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Persists dismissal from an admin notice without reloading the page.
	 *
	 * @return void
	 */
	public static function ajax_dismiss() {
		$prefix     = isset( $_POST['prefix'] ) ? sanitize_key( wp_unslash( $_POST['prefix'] ) ) : '';
		$nonce      = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		$capability = isset( $_POST['capability'] ) ? sanitize_text_field( wp_unslash( $_POST['capability'] ) ) : '';

		// The nonce is bound to the prompter's capability, so a posted capability cannot be swapped for another.
		// Notices rendered without one predate this and use the suite default.
		$nonce_action = '' === $capability ? 'gops_dismiss_review_' . $prefix : self::dismiss_nonce_action( $prefix, $capability );
		if ( '' === $prefix || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_send_json_error( [ 'message' => 'Security check failed. Refresh and try again.' ], 403 );
		}

		if ( ! current_user_can( DefaultCapability::resolve( $capability ) ) ) {
			wp_send_json_error( [ 'message' => 'You do not have permission to dismiss this prompt.' ], 403 );
		}

		update_option( $prefix . 'rating_asked', true );
		wp_send_json_success( [ 'message' => 'You will not be asked again.' ] );
	}

	/**
	 * Builds the dismissal nonce action for a prompter prefix and capability.
	 *
	 * @param string $prefix     The prompter prefix.
	 * @param string $capability Capability required to dismiss the prompt.
	 *
	 * @return string
	 */
	private static function dismiss_nonce_action( $prefix, $capability ) {
		return 'gops_dismiss_review_' . $prefix . '|' . $capability;
	}

	/**
	 * Checks conditions and adds the admin notice if met.
	 *
	 * The notice shows once the usage count reaches the threshold or the given number of days has passed
	 * since the prompter first ran, whichever comes first. The clock starts on the first admin load, so
	 * installs that predate it start counting from the update.
	 *
	 * @param int $current_count The current usage count (e.g., tasks created).
	 * @param int $threshold     The number to reach before showing the notice (e.g., 50).
	 * @param int $days          Days since the prompter first ran before showing the notice regardless of usage.
	 */
	public function maybe_show_review_request( $current_count, $threshold, $days = 14 ) {
		if ( ! current_user_can( $this->capability() ) ) {
			return;
		}

		$rating_asked = get_option( $this->prefix . 'rating_asked' );

		// Check if already asked or if "remind me later" cookie exists
		if ( $rating_asked || isset( $_COOKIE[ $this->prefix . 'suspend_notice' ] ) || $this->rating_postponed ) {
			return;
		}

		if ( (int) $current_count >= (int) $threshold || $this->days_since_start() >= (int) $days ) {
			$this->render_notice();
		}
	}

	/**
	 * Returns the whole days since the prompter first ran, starting the clock when it has not started yet.
	 *
	 * @return int
	 */
	private function days_since_start() {
		$option = $this->prefix . 'review_started_at';
		$start  = (int) get_option( $option );

		if ( $start <= 0 ) {
			$start = time();
			update_option( $option, $start, false );
		}

		return (int) floor( ( time() - $start ) / DAY_IN_SECONDS );
	}

	/**
	 * Handles the POST action when a user clicks a button in the notice.
	 */
	private function handle_review_action() {
		$action_key = $this->prefix . 'rating_action';
		$nonce_key  = $this->prefix . 'rating_nonce';
		$submitted  = isset( $_POST[ $action_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $action_key ] ) ) : false;

		if ( $submitted ) {
			if ( ! current_user_can( $this->capability() ) ) {
				return;
			}

			$nonce = isset( $_POST[ $nonce_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) ) : '';

			if ( wp_verify_nonce( $nonce, $this->prefix . 'rating_asked' ) ) {
				if ( 'remind' === $submitted ) {
					$cookie_name   = $this->prefix . 'suspend_notice';
					$cookie_value  = '1';
					$cookie_expiry = time() + ( 2 * 24 * 60 * 60 ); // 2 days from now

					if ( ! headers_sent() ) {
						$cookie_args = [
							'expires'  => $cookie_expiry,
							'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
							'secure'   => is_ssl(),
							'httponly' => true,
							'samesite' => 'Lax',
						];
						if ( defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ) {
							$cookie_args['domain'] = COOKIE_DOMAIN;
						}
						setcookie( $cookie_name, $cookie_value, $cookie_args );
					}
					$this->rating_postponed = true;
				} elseif ( 'done' === $submitted ) {
					update_option( $this->prefix . 'rating_asked', true );
				}
			}
		}
	}

	/**
	 * Renders the actual HTML admin notice.
	 */
	public function render_notice() {
		$page = self::suite_page();
		if ( ! current_user_can( $this->capability() ) || '' === $page ) {
			return;
		}

        if ( is_string( $this->review_url_or_params ) ) {
            $url = $this->review_url_or_params;
        } else {
            // Points back to this page; handle_review_redirect() looks up the review page on click.
            $key = $this->prefix . 'review_redirect';
            $url = add_query_arg(
                [
					$key            => '1',
					$key . '_nonce' => wp_create_nonce( $key ),
				],
                admin_url( 'admin.php?page=' . $page )
            );
        }
        if ( empty( $url ) ) {
            return;
        }

        $nonce_field  = $this->prefix . 'rating_nonce';
        $action_field = $this->prefix . 'rating_action';
        $nonce_action = $this->prefix . 'rating_asked';
        $plugin_title = $this->plugin_title;

		$nonce = wp_create_nonce( $nonce_action );

        $notice_classes = 'notice notice-success is-dismissible inline';
        add_action(
            'admin_notices',
            function () use ( $nonce, $action_field, $nonce_field, $plugin_title, $url, $notice_classes ) {
				?>
            <div class="<?= esc_attr( $notice_classes . ' gops-feedback-notice gops-review-notice' ); ?>"
				data-gops-feedback-action="gops_dismiss_review"
				data-gops-feedback-prefix="<?= esc_attr( $this->prefix ); ?>"
				data-gops-feedback-capability="<?= esc_attr( $this->capability() ); ?>"
				data-gops-feedback-nonce="<?= esc_attr( wp_create_nonce( self::dismiss_nonce_action( $this->prefix, $this->capability() ) ) ); ?>">
                <h3>Thank you for using <?php echo esc_html( $plugin_title ); ?>!</h3>
                <h4>
                    If it has been helpful, could you do us a big favor and <a
                            href="<?php echo esc_url( $url ); ?>"
                            target="_blank" rel="noopener noreferrer">rate it</a> with ⭐⭐⭐⭐⭐?
                    It helps other people find the plugin and keeps us motivated.
                </h4>
                <form method="post" action="">
                    <input type="hidden" name="<?php echo esc_attr( $nonce_field ); ?>" value="<?php echo esc_attr( $nonce ); ?>">
                    <button class="button" type="submit" name="<?php echo esc_attr( $action_field ); ?>" value="remind">Remind me later</button>
                    <button class="button" type="submit" name="<?php echo esc_attr( $action_field ); ?>" value="done">Done!</button>
                    <button class="button" type="submit" name="<?php echo esc_attr( $action_field ); ?>" value="done">Not Interested</button>
				</form>
			</div>
				<?php SuiteCore::instance()->survey_prompter()->render_feedback_script(); ?>
				<?php
			}
            );
	}

    /**
     * Retrieves a URL from an external endpoint.
     *
     * This method sends a GET request to a specified endpoint using provided parameters,
     * then extracts and returns the URL from the JSON response. If the request fails
     * or the response is invalid, an empty string is returned.
     *
     * @return string The retrieved URL or an empty string if the request fails or the response is invalid.
     */
    private function get_url() {
        $endpoint = SuiteCore::instance()->config()->get_review_endpoint();
        $params   = $this->review_url_or_params;
        if ( ! is_array( $params ) ) {
            $params = [];
        }
        if ( isset( $params['license_key'] ) ) {
            $params['license_key'] = rawurlencode( $params['license_key'] );
        }
        $url      = add_query_arg( $params, $endpoint );
        $response = wp_safe_remote_get( $url );
        if ( is_wp_error( $response ) ) {
            return '';
        }
        $body = wp_remote_retrieve_body( $response );
        if ( empty( $body ) ) {
            return '';
        }
        $data = json_decode( $body, true );
        return $data['url'] ?? '';
    }
}
