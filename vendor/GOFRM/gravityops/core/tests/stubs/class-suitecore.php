<?php
/**
 * SuiteCore test double.
 *
 * @package GravityOps\Core
 */

namespace GOFRM\GravityOps\Core\SuiteCore;

/**
 * Provides the SuiteCore collaborators used while rendering feedback notices.
 */
final class SuiteCore { // phpcs:ignore Generic.Classes.DuplicateClassName.Found, Generic.Classes.OpeningBraceSameLine.ContentAfterBrace -- Isolated test replacement.
	/**
	 * Shared test instance.
	 *
	 * @var ?self
	 */
	private static ?self $instance = null;

	/**
	 * Returns the shared test instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		self::$instance ??= new self();

		return self::$instance;
	}

	/**
	 * Returns a minimal admin shell.
	 *
	 * @return object
	 */
	public function shell(): object {
		return new class() {
			/**
			 * Reports that no test page belongs to the shell.
			 *
			 * @param string $page Admin page slug.
			 *
			 * @return bool
			 */
			public function has_page( string $page ): bool {
				unset( $page );

				return false;
			}
		};
	}

	/**
	 * Returns feedback endpoint configuration.
	 *
	 * @return object
	 */
	public function config(): object {
		return new class() {
			/**
			 * Returns the review endpoint.
			 *
			 * @return string
			 */
			public function get_review_endpoint(): string {
				return 'https://example.test/review';
			}

			/**
			 * Returns the survey endpoint.
			 *
			 * @return string
			 */
			public function get_survey_endpoint(): string {
				return 'https://example.test/survey';
			}

			/**
			 * Returns the affiliate endpoint.
			 *
			 * @return string
			 */
			public function get_affiliate_url(): string {
				return 'https://example.test/affiliate';
			}
		};
	}
}
