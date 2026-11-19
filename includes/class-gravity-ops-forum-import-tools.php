<?php

use GOFRM\GravityOps\Core\SuiteCore\Admin\GridRenderer;
use GOFRM\GravityOps\Core\SuiteCore\Admin\SettingsForm;
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Import_Tools
 *
 * The Import tab: choose a source, preview and map forums, then run the import in batches.
 */
class Gravity_Ops_Forum_Import_Tools {
    /**
     * Nonce action shared by every import AJAX request.
     */
    const NONCE = 'gofrm_import';

    /**
     * Labels for job counters.
     */
    const COUNT_LABELS = [
        'forums_created'           => 'Forums created',
        'forums_mapped'            => 'Forums mapped to existing forums',
        'forums_skipped'           => 'Forums skipped',
        'subforums_flattened'      => 'Sub-forums created as top-level forums',
        'topics_imported'          => 'Topics imported',
        'topics_already_imported'  => 'Topics already imported',
        'replies_imported'         => 'Replies imported',
        'replies_already_imported' => 'Replies already imported',
        'repaired'                 => 'Interrupted items repaired',
        'failed'                   => 'Failed',
        'threaded_flattened'       => 'Threaded replies shown in date order',
        'unmatched_authors'        => 'Posts by authors with no matching user',
        'authors_remapped'         => 'Posts whose author you chose',
        'last_post_refreshed'      => 'Topics with last post time updated',
    ];

    /**
     * Labels for skip reasons.
     */
    const SKIP_LABELS = [
        'topic_forum_not_imported' => 'Topics in a skipped or missing forum',
        'no_topic_form'            => 'Topics in a forum with no topic form',
        'no_reply_form'            => 'Replies in a forum with no reply form',
        'form_fields_not_mapped'   => 'Items whose form has no title or content field mapped',
        'reply_topic_not_imported' => 'Replies whose topic is not imported',
        'reply_topic_not_active'   => 'Replies whose topic is in the trash or spam',
    ];

    /**
     * The add-on slug.
     *
     * @var string
     */
    private $slug;

    /**
     * Create the tab.
     *
     * @param string $slug The add-on slug.
     */
    public function __construct( $slug ) {
        $this->slug = $slug;
    }

    /**
     * Register the AJAX handlers.
     *
     * @return void
     */
    public function register_ajax() {
        foreach ( [
            'upload',
            'preview',
            'start',
            'batch',
            'status',
            'cancel'
        ] as $action ) {
            add_action( 'wp_ajax_gofrm_import_' . $action, [$this, 'ajax_' . $action] );
        }
    }

    /**
     * Enqueue the tab's script.
     *
     * @return void
     */
    public function enqueue() {
        $job = ( new Gravity_Ops_Forum_Importer() )->get_job();
        wp_enqueue_script(
            'gravityops-forum-admin-import',
            plugins_url( 'assets/js/admin-import.js', GRAVITYOPS_FORUM_PATH . 'gravityops-forum.php' ),
            [],
            GRAVITYOPS_FORUM_VERSION,
            true
        );
        wp_localize_script( 'gravityops-forum-admin-import', 'gofrmImport', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( self::NONCE ),
            'jobId'   => ( $job ? $job['id'] : '' ),
        ] );
    }

    /**
     * Render the tab.
     *
     * @return void
     */
    public function render() {
        if ( !Gravity_Ops_Forum_Importer::current_user_can_import() ) {
            echo '<div class="gops-card"><p>You do not have permission to import forum content.</p></div>';
            return;
        }
        $importer = new Gravity_Ops_Forum_Importer();
        $job = $importer->get_job();
        $docs_url = admin_url( 'admin.php?page=' . $this->slug . '&tab=docs' );
        ?>
		<div class="gofrm-import" data-gofrm-import>
			<div class="gops-card gops-card--brand">
				<h2 class="gops-title">Import from bbPress or wpForo</h2>
				<p>Bring bbPress or wpForo forums, topics and replies into GravityOps Forum. Each topic and reply becomes an entry on the topic or reply form assigned to its forum, keeping its date, author, tags, sticky and closed state. Run a dry run first: it counts everything and writes nothing. Running an import again skips anything already imported.</p>
				<p><a href="<?php 
        echo esc_url( $docs_url );
        ?>" target="_blank" rel="noopener noreferrer">Read the import guide</a></p>
			</div>

			<?php 
        if ( $job ) {
            ?>
				<div class="gops-card gofrm-import-resume" data-gofrm-import-resume>
					<h2 class="gops-title">An import is in progress</h2>
					<p><?php 
            echo esc_html( $job['source_label'] . (( !empty( $job['options']['dry_run'] ) ? ' (dry run)' : '' )) . ', phase: ' . $job['phase'] . '.' );
            ?></p>
					<p>
						<button type="button" class="button button-primary" data-gofrm-import-continue>Continue</button>
						<button type="button" class="button" data-gofrm-import-cancel>Cancel import</button>
					</p>
				</div>
			<?php 
        }
        ?>

			<div class="gops-card gofrm-import-source" data-gofrm-import-source-card<?php 
        echo ( $job ? ' hidden' : '' );
        ?>>
				<h2 class="gops-title">1. Source</h2>
				<?php 
        foreach ( $this->group_sources( $importer->list_sources() ) as $source ) {
            ?>
					<div class="gofrm-import-source-option">
						<label>
							<input type="radio" name="gofrm_import_source" value="<?php 
            echo esc_attr( $source['type'] );
            ?>" <?php 
            disabled( !$source['available'] );
            ?> <?php 
            checked( 'bbpress' === $source['type'] && $source['available'] );
            ?> />
							<strong><?php 
            echo esc_html( $source['label'] );
            ?></strong>
							<?php 
            if ( !empty( $source['counts'] ) && empty( $source['boards'] ) ) {
                ?>
								<span class="gofrm-import-source-counts"><?php 
                echo esc_html( $this->count_text( $source['counts'] ) );
                ?></span>
							<?php 
            }
            ?>
						</label>
						<span class="gops-field__desc"><?php 
            echo esc_html( ( $source['available'] ? $source['note'] : $this->unavailable_text( $source['type'] ) ) );
            ?></span>
						<?php 
            if ( !empty( $source['boards'] ) && $source['available'] ) {
                ?>
							<div class="gofrm-import-board">
								<label for="gofrm_import_board">Board</label>
								<select id="gofrm_import_board" data-gofrm-import-board>
									<?php 
                foreach ( $source['boards'] as $board ) {
                    ?>
										<option value="<?php 
                    echo esc_attr( (string) $board['args']['board'] );
                    ?>" <?php 
                    disabled( !$board['available'] );
                    ?>><?php 
                    echo esc_html( $board['label'] . ': ' . $this->count_text( $board['counts'] ) );
                    ?></option>
									<?php 
                }
                ?>
								</select>
							</div>
						<?php 
            }
            ?>
						<?php 
            if ( 'wxr' === $source['type'] && $source['available'] ) {
                ?>
							<div class="gofrm-import-upload">
								<label class="screen-reader-text" for="gofrm_import_file">Export file</label>
								<input type="file" id="gofrm_import_file" accept=".xml,text/xml,application/xml" data-gofrm-import-file />
								<button type="button" class="button" data-gofrm-import-upload>Upload</button>
								<span class="gofrm-import-upload-status" data-gofrm-import-upload-status></span>
							</div>
						<?php 
            }
            ?>
					</div>
				<?php 
        }
        ?>
				<p><button type="button" class="button button-primary" data-gofrm-import-preview-button>Preview import</button></p>
			</div>

			<div class="gofrm-import-notice" data-gofrm-import-notice hidden></div>
			<div class="gofrm-import-preview" data-gofrm-import-preview></div>

			<div class="gops-card gofrm-import-progress" data-gofrm-import-progress hidden>
				<h2 class="gops-title">Import progress</h2>
				<div class="gofrm-import-progress-bar"><div class="gofrm-import-progress-fill" data-gofrm-import-progress-fill></div></div>
				<p class="gofrm-import-progress-text" data-gofrm-import-progress-text></p>
				<ul class="gofrm-import-warnings" data-gofrm-import-progress-warnings></ul>
				<p>
					<button type="button" class="button" data-gofrm-import-pause>Pause</button>
					<button type="button" class="button" data-gofrm-import-resume-button hidden>Resume</button>
					<button type="button" class="button" data-gofrm-import-cancel>Cancel import</button>
				</p>
			</div>

			<div class="gofrm-import-report" data-gofrm-import-report></div>
		</div>
		<?php 
    }

    /**
     * Group the source list by type. A type listed once per board becomes one choice with a board picker.
     *
     * @param array $sources The importer's source list.
     * @return array
     */
    private function group_sources( $sources ) {
        $grouped = [];
        foreach ( $sources as $source ) {
            $type = $source['type'];
            if ( !array_key_exists( 'board', $source['args'] ) ) {
                $grouped[$type] = $source;
                continue;
            }
            if ( !isset( $grouped[$type] ) ) {
                $grouped[$type] = [
                    'type'      => $type,
                    'label'     => ( 'wpforo' === $type ? 'wpForo on this site' : $type ),
                    'available' => false,
                    'counts'    => [],
                    'note'      => $source['note'],
                    'boards'    => [],
                ];
            }
            $grouped[$type]['boards'][] = $source;
            if ( $source['available'] ) {
                $grouped[$type]['available'] = true;
            }
        }
        return array_values( $grouped );
    }

    /**
     * Describe source counts.
     *
     * @param array $counts forums, topics and replies.
     * @return string
     */
    private function count_text( $counts ) {
        return sprintf(
            '%d forums, %d topics, %d replies',
            $counts['forums'] ?? 0,
            $counts['topics'] ?? 0,
            $counts['replies'] ?? 0
        );
    }

    /**
     * Explain why a source cannot be chosen.
     *
     * @param string $type The source type.
     * @return string
     */
    private function unavailable_text( $type ) {
        $texts = [
            'bbpress' => 'No bbPress content was found on this site.',
            'wpforo'  => 'No wpForo content was found on this site.',
        ];
        return $texts[$type] ?? 'This source is not available on this server.';
    }

    /**
     * Store an uploaded export file.
     *
     * @return void
     */
    public function ajax_upload() {
        $this->check_request();
        // phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Verified in check_request(); the upload is validated by store_upload().
        $file = $_FILES['file'] ?? null;
        // phpcs:enable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput
        $upload_id = Gravity_Ops_Forum_Import_Source_Wxr::store_upload( $file );
        if ( is_wp_error( $upload_id ) ) {
            $this->send_error( $upload_id );
        }
        wp_send_json_success( [
            'upload_id' => $upload_id,
        ] );
    }

    /**
     * Preview an import and return the mapping screen.
     *
     * @return void
     */
    public function ajax_preview() {
        $this->check_request();
        $preview = ( new Gravity_Ops_Forum_Importer() )->preview( $this->read_source(), $this->read_input() );
        if ( is_wp_error( $preview ) ) {
            $this->send_error( $preview );
        }
        wp_send_json_success( [
            'html'   => $this->render_preview( $preview ),
            'source' => $preview['source']['args'],
        ] );
    }

    /**
     * Start an import job.
     *
     * @return void
     */
    public function ajax_start() {
        $this->check_request();
        $status = ( new Gravity_Ops_Forum_Importer() )->start( $this->read_source(), $this->read_input() );
        if ( is_wp_error( $status ) ) {
            $this->send_error( $status );
        }
        wp_send_json_success( $status );
    }

    /**
     * Run one batch of the import job.
     *
     * @return void
     */
    public function ajax_batch() {
        $this->check_request();
        $status = ( new Gravity_Ops_Forum_Importer() )->run_batch( $this->read_job_id() );
        if ( is_wp_error( $status ) ) {
            $this->send_error( $status );
        }
        if ( !empty( $status['report'] ) ) {
            $status['report_html'] = $this->render_report( $status['report'] );
        }
        wp_send_json_success( $status );
    }

    /**
     * Return the import job's status.
     *
     * @return void
     */
    public function ajax_status() {
        $this->check_request();
        $status = ( new Gravity_Ops_Forum_Importer() )->get_status( $this->read_job_id() );
        if ( is_wp_error( $status ) ) {
            $this->send_error( $status );
        }
        wp_send_json_success( $status );
    }

    /**
     * Cancel the import job.
     *
     * @return void
     */
    public function ajax_cancel() {
        $this->check_request();
        $result = ( new Gravity_Ops_Forum_Importer() )->cancel( $this->read_job_id() );
        if ( is_wp_error( $result ) ) {
            $this->send_error( $result );
        }
        wp_send_json_success( $result );
    }

    /**
     * Verify the nonce and the capability, or end the request.
     *
     * @return void
     */
    private function check_request() {
        if ( !check_ajax_referer( self::NONCE, 'nonce', false ) ) {
            wp_send_json_error( [
                'message' => 'Your session expired. Reload the page and try again.',
            ], 403 );
        }
        if ( !Gravity_Ops_Forum_Importer::current_user_can_import() ) {
            wp_send_json_error( [
                'message' => 'You do not have permission to import forum content.',
            ], 403 );
        }
    }

    /**
     * Send an error response.
     *
     * @param WP_Error $error The error.
     * @return void
     */
    private function send_error( $error ) {
        $data = $error->get_error_data();
        wp_send_json_error( [
            'code'    => $error->get_error_code(),
            'message' => $error->get_error_message(),
        ], ( is_array( $data ) && !empty( $data['status'] ) ? (int) $data['status'] : 400 ) );
    }

    // phpcs:disable WordPress.Security.NonceVerification.Missing -- Every handler calls check_request() before reading input.
    /**
     * Read the source from the request.
     *
     * @return array
     */
    private function read_source() {
        $type = sanitize_key( wp_unslash( $_POST['source'] ?? '' ) );
        $args = [
            'type' => $type,
        ];
        if ( 'wxr' === $type ) {
            $args['upload_id'] = sanitize_key( wp_unslash( $_POST['upload_id'] ?? '' ) );
        }
        if ( 'wpforo' === $type ) {
            $args['board'] = absint( $_POST['board'] ?? 0 );
        }
        return $args;
    }

    /**
     * Read the job ID from the request.
     *
     * @return string
     */
    private function read_job_id() {
        return sanitize_text_field( wp_unslash( $_POST['job_id'] ?? '' ) );
    }

    /**
     * Read import options and forum rows from the request. The importer validates every value.
     *
     * @return array
     */
    private function read_input() {
        $input = [];
        if ( empty( $_POST['gofrm_import_options'] ) ) {
            return $input;
        }
        foreach ( [
            'board_id',
            'access_id',
            'default_author',
            'limit'
        ] as $key ) {
            $input[$key] = absint( $_POST['gofrm_import_' . $key] ?? 0 );
        }
        $input['forum_status'] = sanitize_key( wp_unslash( $_POST['gofrm_import_forum_status'] ?? '' ) );
        foreach ( [
            'keep_hierarchy',
            'dry_run',
            'tags',
            'sticky',
            'closed_locks',
            'note_unmatched',
            'keep_ip'
        ] as $key ) {
            $input[$key] = !empty( $_POST['gofrm_import_' . $key] );
        }
        $input['forums'] = [];
        $actions = ( isset( $_POST['gofrm_import_forum'] ) && is_array( $_POST['gofrm_import_forum'] ) ? map_deep( wp_unslash( $_POST['gofrm_import_forum'] ), 'sanitize_text_field' ) : [] );
        foreach ( $actions as $source_id => $action ) {
            $parts = explode( ':', (string) $action, 2 );
            $input['forums'][] = [
                'source_id' => absint( $source_id ),
                'action'    => sanitize_key( $parts[0] ),
                'forum_id'  => absint( $parts[1] ?? 0 ),
            ];
        }
        return $input;
    }

    /**
     * Build the choice for one source author: keep the automatic match, use the default author, or
     * a user found by searching.
     *
     * @param int   $index  The row index.
     * @param array $author The listed author.
     * @param array $chosen author key => user ID chosen earlier (0 = the default author).
     * @return string
     */
    private function author_choice( $index, $author, $chosen ) {
        $key = (string) $author['author'];
        $value = ( array_key_exists( $key, $chosen ) ? ( (int) $chosen[$key] ? (string) (int) $chosen[$key] : 'default' ) : 'auto' );
        $id = 'gofrm_import_author_' . (int) $index;
        $html = '<div class="gofrm-import-author-choice" data-gofrm-import-author-choice>';
        $html .= '<input type="hidden" name="gofrm_import_author_key[]" value="' . esc_attr( $key ) . '" />';
        $html .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">Import ' . esc_html( $author['name'] ) . ' as</label>';
        $html .= '<select id="' . esc_attr( $id ) . '" name="gofrm_import_author_user[]" class="gofrm-import-author-select" data-gofrm-import-author-select>';
        $html .= '<option value="auto"' . selected( $value, 'auto', false ) . '>Keep the automatic match</option>';
        $html .= '<option value="default"' . selected( $value, 'default', false ) . '>Use the default author</option>';
        if ( !in_array( $value, ['auto', 'default'], true ) ) {
            $user = get_userdata( (int) $value );
            $html .= '<option value="' . esc_attr( $value ) . '" selected="selected" data-gofrm-import-author-user>' . esc_html( ( $user ? $this->user_label( $user ) : 'User #' . $value ) ) . '</option>';
        }
        $html .= '</select>';
        $html .= '<label class="screen-reader-text" for="' . esc_attr( $id . '_search' ) . '">Search users for ' . esc_html( $author['name'] ) . '</label>';
        $html .= '<input type="search" id="' . esc_attr( $id . '_search' ) . '" class="gofrm-import-author-search" placeholder="Search users" autocomplete="off" data-gofrm-import-author-search />';
        $html .= '</div>';
        return $html;
    }

    /**
     * A user's label in author choices.
     *
     * @param WP_User|object $user The user.
     * @return string
     */
    private function user_label( $user ) {
        return $user->display_name . ' (' . $user->user_login . ') #' . (int) $user->ID;
    }

    /**
     * Build the preview and mapping screen.
     *
     * @param array $preview The importer's preview.
     * @return string
     */
    private function render_preview( $preview ) {
        $importer = new Gravity_Ops_Forum_Importer();
        $boards = $importer->get_all_boards();
        $forums = $importer->get_all_forums();
        $options = $preview['options'];
        $counts = $preview['counts'];
        ob_start();
        ?>
		<form class="gofrm-import-options" data-gofrm-import-options>
			<input type="hidden" name="gofrm_import_options" value="1" />
			<div class="gops-card">
				<h2 class="gops-title">2. Preview: <?php 
        echo esc_html( $preview['source']['label'] );
        ?></h2>
				<?php 
        GridRenderer::stat_cards( [
            [
                'label' => 'Forums',
                'value' => (string) $counts['forums'],
            ],
            [
                'label' => 'Topics',
                'value' => (string) $counts['topics'],
            ],
            [
                'label' => 'Replies',
                'value' => (string) $counts['replies'],
            ],
            [
                'label' => 'Already imported',
                'value' => (string) ($preview['already_imported']['topics'] + $preview['already_imported']['replies']),
            ],
            [
                'label' => 'Authors matched',
                'value' => (string) $preview['authors']['matched'],
            ],
            [
                'label' => 'Authors not matched',
                'value' => (string) $preview['authors']['unmatched'],
            ]
        ] );
        ?>
				<?php 
        if ( !empty( $preview['warnings'] ) ) {
            ?>
					<ul class="gofrm-import-warnings">
						<?php 
            foreach ( $preview['warnings'] as $warning ) {
                ?>
							<li><?php 
                echo esc_html( $warning );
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
        $this->render_skipped_by_status( $preview['skipped_by_status'] );
        $rows = [];
        foreach ( $preview['forums'] as $row ) {
            $forms = ( $row['has_topic_form'] && $row['has_reply_form'] ? GridRenderer::badge( 'Forms assigned', 'ok' ) : GridRenderer::badge( 'No ' . (( $row['has_topic_form'] ? 'reply' : 'topic' )) . ' form', 'warn' ) );
            $name = esc_html( $row['path'] ) . (( $row['is_category'] ? ' ' . GridRenderer::badge( 'Category' ) : '' )) . (( $row['imported_before'] ? ' ' . GridRenderer::badge( 'Imported before', 'ok' ) : '' ));
            $rows[] = [
                [
                    'html' => $name,
                ],
                $row['status'],
                $row['topics'],
                $row['replies'],
                [
                    'html' => $this->forum_action_select( $row, $forums, $boards ),
                ],
                [
                    'html' => $forms,
                ]
            ];
        }
        GridRenderer::table( [
            'title'   => 'Forums',
            'intro'   => 'Choose what happens to each source forum. New forums are created on the board chosen below, parents first.',
            'columns' => [
                'Source forum',
                'Status',
                GridRenderer::col( 'Topics', 'right' ),
                GridRenderer::col( 'Replies', 'right' ),
                'Action',
                'Forms'
            ],
            'rows'    => $rows,
            'empty'   => [
                'title'    => 'No forums found',
                'message'  => 'The source has no forums to import.',
                'docs_url' => admin_url( 'admin.php?page=' . $this->slug . '&tab=docs' ),
            ],
        ] );
        $mapped_authors = false;
        if ( !$mapped_authors && !empty( $preview['authors']['unmatched_names'] ) ) {
            $author_rows = [];
            foreach ( $preview['authors']['unmatched_names'] as $name => $count ) {
                $author_rows[] = [$name, $count];
            }
            GridRenderer::table( [
                'title'   => 'Authors with no matching user',
                'intro'   => 'Matched by user ID (bbPress and wpForo on this site only), then username, then email. Their posts get the default author below.',
                'columns' => ['Original author', GridRenderer::col( 'Posts', 'right' )],
                'rows'    => $author_rows,
            ] );
        }
        ?>
			<div class="gops-card">
				<h2 class="gops-title">3. Options</h2>
				<?php 
        SettingsForm::field(
            'select',
            'gofrm_import_board_id',
            'Board for new forums',
            [
                'value'        => (string) $options['board_id'],
                'choices'      => wp_list_pluck( $boards, 'name', 'id' ),
                'include_none' => ( $boards ? null : 'No boards yet' ),
            ]
        );
        $access_sets = [];
        foreach ( Gravity_Ops_Forum_Addon::get_instance()->get_repository()->get_access_sets() as $set ) {
            $access_sets[$set['id']] = $set['name'];
        }
        SettingsForm::field(
            'select',
            'gofrm_import_access_id',
            'Access set for new forums',
            [
                'value'   => (string) $options['access_id'],
                'choices' => $access_sets,
            ]
        );
        SettingsForm::field(
            'select',
            'gofrm_import_forum_status',
            'Status of new forums',
            [
                'value'       => $options['forum_status'],
                'choices'     => [
                    'match' => 'Match the source (published becomes Active)',
                    'draft' => 'Draft, publish later',
                ],
                'description' => 'Private and hidden source forums stay private and hidden.',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_keep_hierarchy',
            'Sub-forums',
            [
                'checked'        => $options['keep_hierarchy'],
                'checkbox_label' => 'Keep sub-forums nested under their parent',
                'description'    => ( $preview['can_keep_hierarchy'] ? 'Off: every forum is created at the top level.' : 'Keeping sub-forums needs GravityOps Forum Premium. Every forum is created at the top level.' ),
                'attributes'     => ( $preview['can_keep_hierarchy'] ? [] : [
                    'disabled' => 'disabled',
                ] ),
            ]
        );
        SettingsForm::field(
            'select',
            'gofrm_import_default_author',
            'Default author',
            [
                'value'       => (string) $options['default_author'],
                'choices'     => [
                    '0' => 'Guest (no user)',
                ] + $this->author_choices(),
                'description' => 'Used for posts whose author has no matching user on this site.',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_note_unmatched',
            'Author note',
            [
                'checked'        => $options['note_unmatched'],
                'checkbox_label' => 'Add an entry note naming the original author',
            ]
        );
        SettingsForm::field(
            'number',
            'gofrm_import_limit',
            'Topic limit',
            [
                'value'       => ( $options['limit'] ? (string) $options['limit'] : '' ),
                'placeholder' => 'All',
                'class'       => 'small-text',
                'attributes'  => [
                    'min' => '0',
                ],
                'description' => 'Import only this many topics, for a trial run. Their replies are imported too.',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_tags',
            'Tags',
            [
                'checked'        => $options['tags'],
                'checkbox_label' => 'Import topic tags into the mapped tags field',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_sticky',
            'Sticky topics',
            [
                'checked'        => $options['sticky'],
                'checkbox_label' => 'Keep sticky topics sticky',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_closed_locks',
            'Closed topics',
            [
                'checked'        => $options['closed_locks'],
                'checkbox_label' => 'Lock closed topics',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_keep_ip',
            'IP addresses',
            [
                'checked'        => $options['keep_ip'],
                'checkbox_label' => 'Keep authors\' IP addresses',
                'description'    => 'Off by default for privacy.',
            ]
        );
        SettingsForm::field(
            'checkbox',
            'gofrm_import_dry_run',
            'Dry run',
            [
                'checked'        => $options['dry_run'],
                'checkbox_label' => 'Count everything, write nothing',
            ]
        );
        ?>
				<p>
					<button type="button" class="button" data-gofrm-import-refresh>Refresh preview</button>
					<button type="button" class="button button-primary" data-gofrm-import-start>Start</button>
				</p>
			</div>
		</form>
		<?php 
        return (string) ob_get_clean();
    }

    /**
     * Build the action select for one source forum.
     *
     * @param array $row    The preview row.
     * @param array $forums Existing forums keyed by ID.
     * @param array $boards Boards keyed by ID.
     * @return string
     */
    private function forum_action_select( $row, $forums, $boards ) {
        $value = ( 'map' === $row['action'] ? 'map:' . $row['forum_id'] : $row['action'] );
        $groups = [];
        foreach ( $forums as $forum ) {
            $groups[(int) $forum['board_id']][] = $forum;
        }
        $html = '<label class="screen-reader-text" for="gofrm_import_forum_' . (int) $row['source_id'] . '">Action for ' . esc_html( $row['title'] ) . '</label>';
        $html .= '<select id="gofrm_import_forum_' . (int) $row['source_id'] . '" name="gofrm_import_forum[' . (int) $row['source_id'] . ']" class="gofrm-import-forum-action">';
        $html .= '<option value="create"' . selected( $value, 'create', false ) . '>Create a new forum</option>';
        $html .= '<option value="skip"' . selected( $value, 'skip', false ) . '>Skip</option>';
        foreach ( $groups as $board_id => $board_forums ) {
            $html .= '<optgroup label="' . esc_attr( 'Map to a forum on ' . ($boards[$board_id]['name'] ?? 'board ' . $board_id) ) . '">';
            foreach ( $board_forums as $forum ) {
                $option = 'map:' . (int) $forum['id'];
                $html .= '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $forum['name'] ) . '</option>';
            }
            $html .= '</optgroup>';
        }
        $html .= '</select>';
        return $html;
    }

    /**
     * Users who can be the default author.
     *
     * @return array user ID => display name.
     */
    private function author_choices() {
        $users = get_users( [
            'capability' => 'edit_posts',
            'fields'     => ['ID', 'display_name'],
            'number'     => 200,
            'orderby'    => 'display_name',
        ] );
        $choices = [];
        foreach ( $users as $user ) {
            $choices[(string) $user->ID] = $user->display_name;
        }
        return $choices;
    }

    /**
     * Render the source content that is skipped because of its status.
     *
     * @param array $skipped type => [ status => count ].
     * @return void
     */
    private function render_skipped_by_status( $skipped ) {
        $rows = [];
        foreach ( (array) $skipped as $type => $statuses ) {
            foreach ( (array) $statuses as $status => $count ) {
                $rows[] = [ucfirst( $type ), $status, $count];
            }
        }
        if ( !$rows ) {
            return;
        }
        GridRenderer::table( [
            'title'   => 'Not imported because of their status',
            'intro'   => 'Only published and closed topics, published replies, and published, private and hidden forums are imported. Pending, unapproved, private, spam and trashed topics and replies are not.',
            'columns' => ['Type', 'Status', GridRenderer::col( 'Count', 'right' )],
            'rows'    => $rows,
        ] );
    }

    /**
     * Build the final report.
     *
     * @param array $report The importer's report.
     * @return string
     */
    private function render_report( $report ) {
        $counts = $report['counts'];
        $skipped = array_sum( $report['skipped'] );
        ob_start();
        ?>
		<div class="gops-card gops-card--brand">
			<h2 class="gops-title"><?php 
        echo esc_html( ( $report['dry_run'] ? 'Dry run finished. Nothing was written.' : 'Import finished.' ) );
        ?></h2>
			<?php 
        GridRenderer::stat_cards( [
            [
                'label' => ( $report['dry_run'] ? 'Forums to create' : 'Forums created' ),
                'value' => (string) $counts['forums_created'],
            ],
            [
                'label' => ( $report['dry_run'] ? 'Topics to import' : 'Topics imported' ),
                'value' => (string) $counts['topics_imported'],
            ],
            [
                'label' => ( $report['dry_run'] ? 'Replies to import' : 'Replies imported' ),
                'value' => (string) $counts['replies_imported'],
            ],
            [
                'label' => 'Already imported',
                'value' => (string) ($counts['topics_already_imported'] + $counts['replies_already_imported']),
            ],
            [
                'label' => 'Skipped',
                'value' => (string) $skipped,
            ],
            [
                'label' => 'Failed',
                'value' => (string) $counts['failed'],
            ]
        ] );
        if ( $report['dry_run'] ) {
            echo '<p>Untick "Dry run" in the options above and start again to import.</p>';
        }
        ?>
		</div>
		<?php 
        $rows = [];
        foreach ( self::COUNT_LABELS as $key => $label ) {
            if ( !empty( $counts[$key] ) ) {
                $rows[] = [$label, $counts[$key]];
            }
        }
        foreach ( $report['skipped'] as $reason => $count ) {
            $rows[] = ['Skipped: ' . (self::SKIP_LABELS[$reason] ?? $reason), $count];
        }
        foreach ( (array) $report['skipped_by_status'] as $type => $statuses ) {
            foreach ( (array) $statuses as $status => $count ) {
                $rows[] = ['Not imported: ' . $type . ' with status ' . $status, $count];
            }
        }
        GridRenderer::table( [
            'title'   => 'Report: ' . $report['source'],
            'columns' => ['Item', GridRenderer::col( 'Count', 'right' )],
            'rows'    => $rows,
        ] );
        if ( !empty( $report['created_forums'] ) ) {
            $forum_rows = [];
            foreach ( $report['created_forums'] as $forum ) {
                $forum_rows[] = [[
                    'html' => '<a href="' . esc_url( $forum['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $forum['name'] ) . '</a>',
                ]];
            }
            GridRenderer::table( [
                'title'   => 'Forums created',
                'columns' => ['Forum'],
                'rows'    => $forum_rows,
            ] );
        }
        if ( !empty( $report['unmatched_authors'] ) ) {
            $author_rows = [];
            foreach ( $report['unmatched_authors'] as $name => $count ) {
                $author_rows[] = [$name, $count];
            }
            GridRenderer::table( [
                'title'   => 'Authors with no matching user',
                'columns' => ['Original author', GridRenderer::col( 'Posts', 'right' )],
                'rows'    => $author_rows,
            ] );
        }
        if ( !empty( $report['warnings'] ) ) {
            echo '<div class="gops-card"><h2 class="gops-title">Warnings</h2><ul class="gofrm-import-warnings">';
            foreach ( $report['warnings'] as $warning ) {
                echo '<li>' . esc_html( $warning ) . '</li>';
            }
            echo '</ul></div>';
        }
        return (string) ob_get_clean();
    }

}
