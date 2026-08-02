<?php
/**
 * Shared feedback helper tests.
 *
 * @package GravityOps\Core
 */

namespace GOFRM\GravityOps\Core\Tests\Unit;

use GOFRM\GravityOps\Core\SuiteCore\Admin\ReviewPrompter;
use GOFRM\GravityOps\Core\SuiteCore\Admin\SurveyPrompter;
use PHPUnit\Framework\TestCase;
use WP_Error;

/**
 * Covers shared review and survey prompt lifecycle boundaries.
 */
final class FeedbackPrompterTest extends TestCase {
	/**
	 * Resets WordPress test state.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$_GET                               = [];
		$_POST                              = [];
		$_COOKIE                            = [];
		$GLOBALS['_test_actions']           = [];
		$GLOBALS['_test_caps']              = [];
		$GLOBALS['_test_options']           = [];
		$GLOBALS['_test_scheduled']         = [];
		$GLOBALS['_test_cleared_schedules'] = [];
		$GLOBALS['_test_remote_response']   = [
			'response' => [ 'code' => 200 ],
			'body'     => '{}',
		];
	}

	/**
	 * Clears request state.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		$_GET    = [];
		$_POST   = [];
		$_COOKIE = [];
	}

	/**
	 * Ensures review display and actions require the configured capability.
	 *
	 * @return void
	 */
	public function test_review_prompt_enforces_capability_and_uses_inclusive_threshold(): void {
		$prompter = new ReviewPrompter( 'test_', 'Test', 'https://example.test/review' );
		$_POST    = [
			'test_rating_action' => 'done',
			'test_rating_nonce'  => wp_create_nonce( 'test_rating_asked' ),
		];

		$prompter->init();
		$prompter->maybe_show_review_request( 20, 20 );
		$this->assertFalse( get_option( 'test_rating_asked' ) );
		$this->assertArrayNotHasKey( 'admin_notices', $GLOBALS['_test_actions'] );

		$_POST                 = [];
		$GLOBALS['_test_caps'] = [ 'gform_full_access' ];
		$prompter->maybe_show_review_request( 20, 20 );
		$this->assertArrayHasKey( 'admin_notices', $GLOBALS['_test_actions'] );
	}

	/**
	 * Ensures old boolean scheduling state becomes persistent timestamp state.
	 *
	 * @return void
	 */
	public function test_legacy_schedule_migrates_to_persistent_state_and_clears_cron(): void {
		$due_at = time() + 600;
		$GLOBALS['_test_options']['test_survey_status'] = true;
		$GLOBALS['_test_scheduled']['test_survey']      = $due_at;

		$this->survey()->init();

		$this->assertSame(
			[
				'state'  => 'scheduled',
				'due_at' => $due_at,
			],
			get_option( 'test_survey_status' )
		);
		$this->assertContains( 'test_survey', $GLOBALS['_test_cleared_schedules'] );
	}

	/**
	 * Ensures every action requires authorization and persists a distinct state.
	 *
	 * @param string $action Submitted action.
	 * @param string $state  Expected lifecycle state.
	 *
	 * @dataProvider actions
	 */
	public function test_survey_actions_require_capability_and_persist_lifecycle_state( string $action, string $state ): void {
		$GLOBALS['_test_options']['test_survey_status'] = [
			'state'  => 'ready',
			'due_at' => 0,
		];

		$_POST = [
			'test_survey_submit' => $action,
			'test_survey_nonce'  => wp_create_nonce( 'test_do_survey' ),
		];

		$this->survey()->init();
		$this->assertSame( 'ready', get_option( 'test_survey_status' )['state'] );

		$GLOBALS['_test_caps'] = [ 'gform_full_access' ];
		$this->survey()->init();
		$this->assertSame( $state, get_option( 'test_survey_status' )['state'] );
	}

	/**
	 * Provides survey action and lifecycle state pairs.
	 *
	 * @return array
	 */
	public function actions(): array {
		return [
			'skip'         => [ 'skip', 'skipped' ],
			'remind later' => [ 'remind', 'remind_later' ],
			'complete'     => [ 'done', 'completed' ],
		];
	}

	/**
	 * Ensures due state advances and submission failure remains retryable.
	 *
	 * @return void
	 */
	public function test_due_state_becomes_ready_and_submission_errors_leave_it_ready(): void {
		$GLOBALS['_test_options']['test_survey_status'] = [
			'state'  => 'scheduled',
			'due_at' => time() - 1,
		];
		$this->survey()->init();
		$this->assertSame( 'ready', get_option( 'test_survey_status' )['state'] );

		$GLOBALS['_test_caps']            = [ 'gform_full_access' ];
		$GLOBALS['_test_remote_response'] = new WP_Error( 'network', 'Network failed.' );

		$_POST = [
			'test_survey_submit' => 'done',
			'test_survey_nonce'  => wp_create_nonce( 'test_do_survey' ),
		];
		$this->survey()->init();

		$this->assertSame( 'ready', get_option( 'test_survey_status' )['state'] );
	}

	/**
	 * Creates a survey helper for tests.
	 *
	 * @return SurveyPrompter
	 */
	private function survey(): SurveyPrompter {
		return new SurveyPrompter(
			'test_',
			'Test',
			'1.0.0',
			'premium'
		);
	}
}
