<?php

use GOFRM\GravityOps\Core\SuiteCore\Abilities\AbilityGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gravity_Ops_Forum_Import_Abilities
 *
 * Abilities that preview and run forum imports. They drive the same importer as the Import tab,
 * with the same capability check, so a caller cannot do anything the screen does not allow.
 */
class Gravity_Ops_Forum_Import_Abilities extends AbilityGroup {

	/**
	 * The ability namespace.
	 *
	 * @return string
	 */
	protected function prefix() {
		return 'gofrm';
	}

	/**
	 * Same check as the Import tab.
	 *
	 * @return bool
	 */
	public function can_use() {
		return Gravity_Ops_Forum_Importer::current_user_can_import();
	}

	/**
	 * Register the abilities.
	 *
	 * @return void
	 */
	public function register() {
		$source  = [
			'type'                 => 'object',
			'description'          => 'Where to import from. type "bbpress" reads bbPress on this site. type "wpforo" reads one wpForo board on this site: give board (gofrm/list-import-sources lists each board). type "wxr" reads a WordPress export file: give upload_id (from an upload in the Import tab) or attachment_id (an .xml file in the Media Library).',
			'properties'           => [
				'type'          => [
					'type'        => 'string',
					'description' => 'bbpress, wpforo or wxr, or a type added with the gofrm_import_sources filter.',
				],
				'board'         => [
					'type'        => 'integer',
					'minimum'     => 0,
					'description' => 'The wpForo board ID, for type "wpforo". Defaults to 0.',
				],
				'upload_id'     => [
					'type'    => 'string',
					'pattern' => '^[a-z0-9]{24}$',
				],
				'attachment_id' => [
					'type'    => 'integer',
					'minimum' => 1,
				],
			],
			'required'             => [ 'type' ],
			'additionalProperties' => false,
		];
		$options = [
			'forums'         => [
				'type'        => 'array',
				'description' => 'What happens to each source forum. Forums not listed are mapped to the forum they were imported into before, or created.',
				'items'       => [
					'type'                 => 'object',
					'properties'           => [
						'source_id' => [
							'type'    => 'integer',
							'minimum' => 1,
						],
						'action'    => [
							'type' => 'string',
							'enum' => [ 'create', 'map', 'skip' ],
						],
						'forum_id'  => [
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => 'The existing forum, for action "map".',
						],
					],
					'required'             => [ 'source_id', 'action' ],
					'additionalProperties' => false,
				],
			],
			'board_id'       => [
				'type'        => 'integer',
				'minimum'     => 1,
				'description' => 'Board for created forums. Defaults to the first board.',
			],
			'access_id'      => [
				'type'        => 'integer',
				'minimum'     => 1,
				'description' => 'Access set for created forums. Defaults to "Standard User", else the first set.',
			],
			'forum_status'   => [
				'type'        => 'string',
				'enum'        => [ 'match', 'draft' ],
				'default'     => 'match',
				'description' => 'match: published becomes active, private and hidden stay so. draft: create every forum as a draft.',
			],
			'keep_hierarchy' => [
				'type'        => 'boolean',
				'default'     => false,
				'description' => 'Keep sub-forums nested. Needs GravityOps Forum Premium.',
			],
			'default_author' => [
				'type'        => 'integer',
				'minimum'     => 0,
				'default'     => 0,
				'description' => 'User for posts whose author has no matching user. 0 is a guest.',
			],
			'author_map'     => [
				'type'        => 'array',
				'maxItems'    => Gravity_Ops_Forum_Importer::MAX_AUTHOR_MAP,
				'description' => 'Premium. Choose the user for source authors instead of the automatic match. author is a key from the authors.list of gofrm/preview-import (such as "id:12", "login:jane", "email:jane@example.com" or "name:Guest Gary"); user_id is a user on this site, or 0 for the default author. Authors not listed keep the automatic match.',
				'items'       => [
					'type'                 => 'object',
					'properties'           => [
						'author'  => [
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 255,
						],
						'user_id' => [
							'type'    => 'integer',
							'minimum' => 0,
						],
					],
					'required'             => [ 'author', 'user_id' ],
					'additionalProperties' => false,
				],
			],
			'limit'          => [
				'type'        => 'integer',
				'minimum'     => 0,
				'default'     => 0,
				'description' => 'Import at most this many topics (0 for all). Replies of imported topics are imported too.',
			],
			'dry_run'        => [
				'type'        => 'boolean',
				'default'     => true,
				'description' => 'Count everything and write nothing.',
			],
			'tags'           => [
				'type'    => 'boolean',
				'default' => true,
			],
			'sticky'         => [
				'type'    => 'boolean',
				'default' => true,
			],
			'closed_locks'   => [
				'type'        => 'boolean',
				'default'     => true,
				'description' => 'Lock closed topics.',
			],
			'note_unmatched' => [
				'type'        => 'boolean',
				'default'     => true,
				'description' => 'Add an entry note naming the original author of posts with no matching user.',
			],
			'keep_ip'        => [
				'type'        => 'boolean',
				'default'     => false,
				'description' => 'Keep authors\' IP addresses.',
			],
		];
		$job_id  = [
			'type'        => 'string',
			'minLength'   => 1,
			'description' => 'The job ID returned by gofrm/start-import.',
		];
		$status  = [
			'type'       => 'object',
			'properties' => [
				'job_id'   => [ 'type' => 'string' ],
				'phase'    => [ 'type' => 'string' ],
				'progress' => [ 'type' => 'integer' ],
				'counts'   => [ 'type' => 'object' ],
				'skipped'  => [ 'type' => 'object' ],
				'warnings' => [ 'type' => 'array' ],
				'done'     => [ 'type' => 'boolean' ],
				'report'   => [ 'type' => 'object' ],
			],
		];

		$this->add(
			'list-import-sources',
			[
				'label'            => 'List forum import sources',
				'description'      => 'Lists the places GravityOps Forum can import from, whether each is available, and the bbPress and wpForo content found on this site. wpForo is listed once per board. Pass an entry\'s args as the source of the other import abilities.',
				'execute_callback' => [ $this, 'list_sources' ],
				'output_schema'    => [ 'type' => 'array' ],
			],
			$this->read_only()
		);

		$this->add(
			'preview-import',
			[
				'label'            => 'Preview a forum import',
				'description'      => 'Reads a source and reports what an import would do: counts, content skipped by status, content already imported, author matches, each source author with its automatic match (authors.list, whose author keys author_map takes), and per source forum the suggested action (map to the forum it was imported into before, else create) and whether the target has topic and reply forms assigned. Writes no content.',
				'execute_callback' => [ $this, 'preview' ],
				'input_schema'     => [
					'type'                 => 'object',
					'properties'           => [
						'source'  => $source,
						'options' => [
							'type'                 => 'object',
							'properties'           => $options,
							'additionalProperties' => false,
						],
					],
					'required'             => [ 'source' ],
					'additionalProperties' => false,
				],
				'output_schema'    => [ 'type' => 'object' ],
			],
			$this->read_only()
		);

		$this->add(
			'start-import',
			[
				'label'            => 'Start a forum import',
				'description'      => 'Starts an import job and returns its job_id. Nothing is imported until gofrm/continue-import is called. dry_run defaults to true; pass false to write. Only one job runs at a time. Topics and replies are created as entries on the forms assigned to each forum, without running feeds, notifications or Gravity Flow workflows. Re-running an import skips anything already imported.',
				'execute_callback' => [ $this, 'start' ],
				'input_schema'     => [
					'type'                 => 'object',
					'properties'           => array_merge( [ 'source' => $source ], $options ),
					'required'             => [ 'source' ],
					'additionalProperties' => false,
				],
				'output_schema'    => $status,
			],
			$this->writes( false, false )
		);

		$this->add(
			'continue-import',
			[
				'label'            => 'Continue a forum import',
				'description'      => 'Runs the next batch of an import job and returns its progress and any new warnings. Call it until done is true; the final call returns the report. Re-running a batch is safe.',
				'execute_callback' => [ $this, 'continue_import' ],
				'input_schema'     => [
					'type'                 => 'object',
					'properties'           => [
						'job_id'    => $job_id,
						'max_items' => [
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 200,
							'default' => 50,
						],
					],
					'required'             => [ 'job_id' ],
					'additionalProperties' => false,
				],
				'output_schema'    => $status,
			],
			$this->writes( false, true )
		);

		$this->add(
			'get-import-status',
			[
				'label'            => 'Get forum import status',
				'description'      => 'Returns the progress, counts and warnings of the running import job without doing any work.',
				'execute_callback' => [ $this, 'get_status' ],
				'input_schema'     => [
					'type'                 => 'object',
					'properties'           => [ 'job_id' => $job_id ],
					'required'             => [ 'job_id' ],
					'additionalProperties' => false,
				],
				'output_schema'    => $status,
			],
			$this->read_only()
		);

		$this->add(
			'cancel-import',
			[
				'label'            => 'Cancel a forum import',
				'description'      => 'Stops an import job and deletes its working files and any export file uploaded for it. Content already imported is kept.',
				'execute_callback' => [ $this, 'cancel' ],
				'input_schema'     => [
					'type'                 => 'object',
					'properties'           => [ 'job_id' => $job_id ],
					'required'             => [ 'job_id' ],
					'additionalProperties' => false,
				],
				'output_schema'    => $this->ok_schema(),
			],
			$this->writes( false, true )
		);
	}

	/**
	 * List the import sources.
	 *
	 * @return array
	 */
	public function list_sources() {
		return ( new Gravity_Ops_Forum_Importer() )->list_sources();
	}

	/**
	 * Preview an import.
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error
	 */
	public function preview( $input ) {
		$input   = $this->to_array( $input );
		$options = $this->to_array( $input['options'] ?? [] );
		$refusal = $this->check_plan( $options );
		if ( $refusal ) {
			return $refusal;
		}

		return $this->result( ( new Gravity_Ops_Forum_Importer() )->preview( $input['source'] ?? [], $options ) );
	}

	/**
	 * Start an import job.
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error
	 */
	public function start( $input ) {
		$input   = $this->to_array( $input );
		$refusal = $this->check_plan( $input );
		if ( $refusal ) {
			return $refusal;
		}

		$source = $input['source'] ?? [];
		unset( $input['source'] );

		return $this->result( ( new Gravity_Ops_Forum_Importer() )->start( $source, $input ) );
	}

	/**
	 * Run the next batch of an import job.
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error
	 */
	public function continue_import( $input ) {
		$input = $this->to_array( $input );

		return $this->result( ( new Gravity_Ops_Forum_Importer() )->run_batch( (string) ( $input['job_id'] ?? '' ), min( 200, $this->id( $input, 'max_items' ) ) ) );
	}

	/**
	 * Return an import job's status.
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error
	 */
	public function get_status( $input ) {
		$input = $this->to_array( $input );

		return $this->result( ( new Gravity_Ops_Forum_Importer() )->get_status( (string) ( $input['job_id'] ?? '' ) ) );
	}

	/**
	 * Cancel an import job.
	 *
	 * @param mixed $input Ability input.
	 * @return array|WP_Error
	 */
	public function cancel( $input ) {
		$input = $this->to_array( $input );

		return $this->result( ( new Gravity_Ops_Forum_Importer() )->cancel( (string) ( $input['job_id'] ?? '' ) ) );
	}

	/**
	 * Refuse plan-gated options with a message the caller can act on.
	 *
	 * @param array $options Import options.
	 * @return WP_Error|null
	 */
	private function check_plan( $options ) {
		if ( ! empty( $options['keep_hierarchy'] ) && ! Gravity_Ops_Forum_Importer::can_keep_hierarchy() ) {
			return $this->refused( 'Keeping sub-forums needs GravityOps Forum Premium. Leave keep_hierarchy off to import every forum at the top level.' );
		}
		if ( ! empty( $options['author_map'] ) && ! Gravity_Ops_Forum_Importer::can_map_authors() ) {
			return $this->refused( 'Choosing users for source authors needs GravityOps Forum Premium. Leave author_map out to match authors automatically by user ID, username and email.' );
		}

		return null;
	}

	/**
	 * Convert an importer result to the suite's ability result shape.
	 *
	 * @param array|WP_Error $result The importer result.
	 * @return array|WP_Error
	 */
	private function result( $result ) {
		if ( ! is_wp_error( $result ) ) {
			return $result;
		}

		$data   = $result->get_error_data();
		$status = is_array( $data ) && ! empty( $data['status'] ) ? (int) $data['status'] : 400;

		return 403 === $status ? $this->refused( $result->get_error_message() ) : $this->error( $result->get_error_message(), $result->get_error_code(), $status );
	}

	/**
	 * Normalize ability input to an array.
	 *
	 * @param mixed $input Ability input.
	 * @return array
	 */
	private function to_array( $input ) {
		if ( is_object( $input ) ) {
			$input = (array) $input;
		}

		return is_array( $input ) ? $input : [];
	}
}
