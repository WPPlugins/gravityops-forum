<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Importer
 *
 * Imports forums, topics and replies from another forum (bbPress or wpForo on this site, or a
 * bbPress export file) into GravityOps Forum.
 *
 * Every topic and reply becomes a Gravity Forms entry created with GFAPI::add_entry() and then
 * turned into forum content by the repository's create_topic_from_entry() and
 * create_post_from_entry(), so imported content passes the same forum and form-assignment checks,
 * and gets the same meta, as content posted on the site. Work is split into resumable batches
 * kept in one job option, so the Tools tab, abilities and a later WP-CLI command can all drive it.
 * Every imported entry carries a source key, so re-running an import never creates duplicates.
 */
class Gravity_Ops_Forum_Importer {
    /**
     * Option that holds the active job.
     */
    const JOB_OPTION = 'gofrm_import_job';

    /**
     * Option that remembers which forum each source forum was imported into.
     */
    const FORUM_MAP_OPTION = 'gofrm_import_forum_map';

    /**
     * Entry meta key holding "<source key>|<type>|<source id>".
     */
    const SOURCE_META = 'gofrm_import_source';

    /**
     * Entry meta key written by the earlier BrightLeaf importer snippet ("topic:<id>" / "reply:<id>").
     */
    const LEGACY_SOURCE_META = 'bld_bbp_source_id';

    /**
     * Source statuses that are imported. Everything else is skipped and counted by status.
     */
    const IMPORTED_STATUSES = [
        'forum' => ['publish', 'private', 'hidden'],
        'topic' => ['publish', 'closed'],
        'reply' => ['publish'],
    ];

    /**
     * Forum status for each source forum status.
     */
    const FORUM_STATUSES = [
        'publish' => 'active',
        'private' => 'private',
        'hidden'  => 'hidden',
    ];

    /**
     * Seconds after which a batch lock is considered abandoned.
     */
    const LOCK_TIMEOUT = 120;

    /**
     * Default work per batch.
     */
    const BATCH_ITEMS = 50;

    const BATCH_SECONDS = 20;

    /**
     * Most warnings kept on a job.
     */
    const MAX_WARNINGS = 100;

    /**
     * Most distinct unmatched author names tracked.
     */
    const MAX_AUTHOR_NAMES = 200;

    /**
     * Most distinct source authors listed for author mapping, and accepted in an author map.
     */
    const MAX_AUTHOR_LIST = 500;

    const MAX_AUTHOR_MAP = 2000;

    /**
     * The forum repository.
     *
     * @var Gravity_Ops_Forum_Repository
     */
    private $repository;

    /**
     * Warnings raised in the current batch.
     *
     * @var string[]
     */
    private $batch_warnings = [];

    /**
     * Per-request caches.
     *
     * @var array
     */
    private $cache = [
        'assignments' => [],
        'forms'       => [],
        'authors'     => [],
    ];

    /**
     * Create the importer.
     *
     * @param Gravity_Ops_Forum_Repository|null $repository The repository; defaults to the add-on's.
     */
    public function __construct( $repository = null ) {
        $this->repository = ( $repository ?: Gravity_Ops_Forum_Addon::get_instance()->get_repository() );
    }

    /**
     * Whether the current user may run imports: the same check as the Forum admin screens.
     *
     * @return bool
     */
    public static function current_user_can_import() {
        // The add-on's full-access capability, granted to administrators by grant_forum_caps().
        $capability = 'gravityops_forum_full_access';
        return current_user_can( $capability ) || current_user_can( 'manage_options' );
    }

    /**
     * Whether this build may keep the sub-forum hierarchy. Matches the forum editor's parent field.
     *
     * @return bool
     */
    public static function can_keep_hierarchy() {
        $allowed = false;
        return $allowed;
    }

    /**
     * Whether this build may map source authors to chosen users.
     *
     * @return bool
     */
    public static function can_map_authors() {
        $allowed = false;
        return $allowed;
    }

    /**
     * A stable identity for a source author, used to list authors and in author maps: "id:<ID>",
     * "login:<login>", "email:<email>", "name:<name>" or "guest", from the first field that is set.
     *
     * @param mixed $author The normalized author.
     * @return string
     */
    public static function author_key( $author ) {
        $author = ( is_array( $author ) ? $author : [] );
        $id = (int) ($author['id'] ?? 0);
        $login = sanitize_text_field( (string) ($author['login'] ?? '') );
        $email = strtolower( sanitize_text_field( (string) ($author['email'] ?? '') ) );
        $name = sanitize_text_field( (string) ($author['name'] ?? '') );
        if ( $id > 0 ) {
            return 'id:' . $id;
        }
        if ( '' !== $login ) {
            return 'login:' . $login;
        }
        if ( '' !== $email ) {
            return 'email:' . $email;
        }
        return ( '' !== $name ? 'name:' . $name : 'guest' );
    }

    /**
     * The registered source adapters.
     *
     * @return array type => class name implementing Gravity_Ops_Forum_Import_Source.
     */
    public static function get_source_classes() {
        $sources = [
            'bbpress' => Gravity_Ops_Forum_Import_Source_Bbpress::class,
            'wxr'     => Gravity_Ops_Forum_Import_Source_Wxr::class,
            'wpforo'  => Gravity_Ops_Forum_Import_Source_Wpforo::class,
        ];
        /**
         * Filters the import source adapters.
         *
         * @param array $sources Source type => class name implementing Gravity_Ops_Forum_Import_Source.
         */
        $filtered = apply_filters( 'gofrm_import_sources', $sources );
        if ( !is_array( $filtered ) ) {
            return $sources;
        }
        return array_filter( $filtered, static function ( $source_class, $type ) {
            return is_string( $type ) && preg_match( '/^[a-z0-9_-]+$/', $type ) && is_string( $source_class ) && is_subclass_of( $source_class, Gravity_Ops_Forum_Import_Source::class );
        }, ARRAY_FILTER_USE_BOTH );
    }

    /**
     * List the sources with their availability and counts. A source with several parts, such as
     * wpForo's boards, is listed once per part, with the arguments that select it.
     *
     * @return array
     */
    public function list_sources() {
        $list = [];
        foreach ( self::get_source_classes() as $type => $class ) {
            $info = (array) call_user_func( [$class, 'describe'] );
            $variants = ( !empty( $info['variants'] ) && is_array( $info['variants'] ) ? $info['variants'] : [[]] );
            foreach ( $variants as $variant ) {
                $variant = ( is_array( $variant ) ? $variant : [] );
                $list[] = [
                    'type'      => $type,
                    'label'     => (string) ($variant['label'] ?? $info['label'] ?? $type),
                    'available' => !empty( $variant['available'] ?? $info['available'] ?? false ),
                    'counts'    => (array) ($variant['counts'] ?? $info['counts'] ?? []),
                    'note'      => (string) ($info['note'] ?? ''),
                    'args'      => array_merge( (array) ($variant['args'] ?? []), [
                        'type' => $type,
                    ] ),
                ];
            }
        }
        return $list;
    }

    /**
     * Build a source from request arguments.
     *
     * @param mixed $args Source arguments with a "type".
     * @return Gravity_Ops_Forum_Import_Source|WP_Error
     */
    public static function create_source( $args ) {
        $args = ( is_object( $args ) ? (array) $args : $args );
        $type = ( is_array( $args ) ? sanitize_key( (string) ($args['type'] ?? '') ) : '' );
        $classes = self::get_source_classes();
        if ( !isset( $classes[$type] ) ) {
            return new WP_Error('gofrm_import_source', 'Unknown import source. Use one of: ' . implode( ', ', array_keys( $classes ) ) . '.');
        }
        $source = call_user_func( [$classes[$type], 'create'], $args );
        if ( !is_wp_error( $source ) && !$source instanceof Gravity_Ops_Forum_Import_Source ) {
            return new WP_Error('gofrm_import_source', 'The import source could not be loaded.');
        }
        return $source;
    }

    /**
     * Turn status counts into importable totals and skipped counts by status.
     *
     * @param array $counts type => [ status => count ].
     * @return array
     */
    public static function summarize_statuses( $counts ) {
        $summary = [
            'forums'  => 0,
            'topics'  => 0,
            'replies' => 0,
            'skipped' => [],
        ];
        $plural = [
            'forum' => 'forums',
            'topic' => 'topics',
            'reply' => 'replies',
        ];
        foreach ( $plural as $type => $key ) {
            foreach ( (array) ($counts[$type] ?? []) as $status => $count ) {
                if ( in_array( $status, self::IMPORTED_STATUSES[$type], true ) ) {
                    $summary[$key] += (int) $count;
                } else {
                    $summary['skipped'][$key][(string) $status] = (int) $count;
                }
            }
        }
        return $summary;
    }

    /**
     * Read topic IDs from a serialized bbPress list without ever creating objects.
     *
     * @param mixed $value A serialized array, or an array.
     * @return int[]
     */
    public static function unserialize_ids( $value ) {
        if ( is_string( $value ) ) {
            if ( !is_serialized( $value ) ) {
                return [];
            }
            // phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- allowed_classes false: the value may come from an export file.
            $value = unserialize( trim( $value ), [
                'allowed_classes' => false,
            ] );
            // phpcs:enable WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
        }
        if ( !is_array( $value ) ) {
            return [];
        }
        $ids = [];
        foreach ( $value as $id ) {
            if ( is_scalar( $id ) && (int) $id > 0 ) {
                $ids[] = (int) $id;
            }
        }
        return $ids;
    }

    /**
     * Order source forum IDs so that every parent comes before its children. Cycles are tolerated.
     *
     * @param array $forums Source forums keyed by ID.
     * @return int[]
     */
    public static function order_by_depth( $forums ) {
        $depths = [];
        $order = 0;
        foreach ( $forums as $id => $forum ) {
            $depth = 0;
            $seen = [
                (int) $id => true,
            ];
            $parent = (int) ($forum['parent'] ?? 0);
            while ( $parent && isset( $forums[$parent] ) && !isset( $seen[$parent] ) ) {
                $seen[$parent] = true;
                ++$depth;
                $parent = (int) ($forums[$parent]['parent'] ?? 0);
            }
            $depths[(int) $id] = [$depth, $order++];
        }
        uasort( $depths, static function ( $a, $b ) {
            return $a <=> $b;
        } );
        return array_keys( $depths );
    }

    /**
     * The idempotency key of a source item.
     *
     * @param string     $source_key The source fingerprint.
     * @param string     $type       forum, topic or reply.
     * @param int|string $id         The source ID.
     * @return string
     */
    public static function item_key( $source_key, $type, $id ) {
        return $source_key . '|' . $type . '|' . (int) $id;
    }

    /**
     * Translate a key to the value the earlier importer snippet wrote, if it has one.
     *
     * @param string $key A key from item_key().
     * @return string Empty when the key has no legacy form.
     */
    public static function legacy_key( $key ) {
        $parts = explode( '|', (string) $key );
        if ( 3 !== count( $parts ) || !in_array( $parts[1], ['topic', 'reply'], true ) ) {
            return '';
        }
        return $parts[1] . ':' . (int) $parts[2];
    }

    /**
     * Remembered source forum => forum ID pairs for a source, without forums deleted since.
     *
     * @param string $source_key The source fingerprint.
     * @return array source forum ID => forum ID.
     */
    public function get_remembered_forums( $source_key ) {
        $stored = get_option( self::FORUM_MAP_OPTION, [] );
        $prefix = $source_key . '|forum|';
        $map = [];
        $forums = $this->get_all_forums();
        foreach ( ( is_array( $stored ) ? $stored : [] ) as $key => $forum_id ) {
            if ( str_starts_with( (string) $key, $prefix ) && isset( $forums[(int) $forum_id] ) ) {
                $map[(int) substr( (string) $key, strlen( $prefix ) )] = (int) $forum_id;
            }
        }
        return $map;
    }

    /**
     * Remember where source forums were imported.
     *
     * @param string $source_key The source fingerprint.
     * @param array  $map        source forum ID => forum ID.
     * @return void
     */
    private function remember_forums( $source_key, $map ) {
        $stored = get_option( self::FORUM_MAP_OPTION, [] );
        $stored = ( is_array( $stored ) ? $stored : [] );
        foreach ( $map as $source_id => $forum_id ) {
            if ( (int) $forum_id > 0 ) {
                $stored[self::item_key( $source_key, 'forum', $source_id )] = (int) $forum_id;
            }
        }
        update_option( self::FORUM_MAP_OPTION, $stored, false );
    }

    /**
     * Every forum, keyed by ID, whatever its status. Admin context does not depend on is_admin().
     *
     * @return array
     */
    public function get_all_forums() {
        global $wpdb;
        $table = Gravity_Ops_Forum_Addon::get_instance()->get_forum_table_name();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name comes from the add-on.
        $rows = $wpdb->get_results( "SELECT id, board_id, parent_id, name, slug, status FROM {$table} ORDER BY board_id ASC, sort_order ASC, id ASC", ARRAY_A );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $forums = [];
        foreach ( (array) $rows as $row ) {
            $forums[(int) $row['id']] = $row;
        }
        return $forums;
    }

    /**
     * Every board, keyed by ID.
     *
     * @return array
     */
    public function get_all_boards() {
        global $wpdb;
        $table = Gravity_Ops_Forum_Addon::get_instance()->get_board_table_name();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name comes from the add-on.
        $rows = $wpdb->get_results( "SELECT id, name, slug, status FROM {$table} ORDER BY id ASC", ARRAY_A );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $boards = [];
        foreach ( (array) $rows as $row ) {
            $boards[(int) $row['id']] = $row;
        }
        return $boards;
    }

    /**
     * Validate and complete import options.
     *
     * @param mixed $input Raw options.
     * @return array|WP_Error
     */
    public function normalize_options( $input ) {
        $input = ( is_object( $input ) ? (array) $input : (( is_array( $input ) ? $input : [] )) );
        $boolean = static function ( $key, $fallback ) use($input) {
            if ( !array_key_exists( $key, $input ) ) {
                return $fallback;
            }
            return filter_var( $input[$key], FILTER_VALIDATE_BOOLEAN );
        };
        $options = [
            'board_id'       => absint( $input['board_id'] ?? 0 ),
            'access_id'      => absint( $input['access_id'] ?? 0 ),
            'forum_status'   => ( 'draft' === ($input['forum_status'] ?? '') ? 'draft' : 'match' ),
            'keep_hierarchy' => $boolean( 'keep_hierarchy', false ),
            'default_author' => absint( $input['default_author'] ?? 0 ),
            'limit'          => absint( $input['limit'] ?? 0 ),
            'dry_run'        => $boolean( 'dry_run', true ),
            'tags'           => $boolean( 'tags', true ),
            'sticky'         => $boolean( 'sticky', true ),
            'closed_locks'   => $boolean( 'closed_locks', true ),
            'note_unmatched' => $boolean( 'note_unmatched', true ),
            'keep_ip'        => $boolean( 'keep_ip', false ),
        ];
        if ( $options['keep_hierarchy'] && !self::can_keep_hierarchy() ) {
            return new WP_Error('gofrm_import_premium', 'Keeping sub-forums needs GravityOps Forum Premium. Turn off keep_hierarchy to import them as top-level forums.', [
                'status' => 403,
            ]);
        }
        if ( $options['default_author'] && !get_userdata( $options['default_author'] ) ) {
            return new WP_Error('gofrm_import_author', 'The default author is not a user on this site.', [
                'status' => 400,
            ]);
        }
        $boards = $this->get_all_boards();
        if ( $options['board_id'] && !isset( $boards[$options['board_id']] ) ) {
            return new WP_Error('gofrm_import_board', 'The chosen board does not exist.', [
                'status' => 400,
            ]);
        }
        if ( !$options['board_id'] && $boards ) {
            $options['board_id'] = (int) array_key_first( $boards );
        }
        $access_sets = [];
        foreach ( $this->repository->get_access_sets() as $set ) {
            $access_sets[(int) $set['id']] = (string) $set['name'];
        }
        if ( $options['access_id'] && !isset( $access_sets[$options['access_id']] ) ) {
            return new WP_Error('gofrm_import_access', 'The chosen access set does not exist.', [
                'status' => 400,
            ]);
        }
        if ( !$options['access_id'] && $access_sets ) {
            $standard = array_search( 'Standard User', $access_sets, true );
            $options['access_id'] = ( false !== $standard ? (int) $standard : (int) array_key_first( $access_sets ) );
        }
        $options['author_map'] = [];
        if ( !empty( $input['author_map'] ) ) {
            $author_map = new WP_Error('gofrm_import_premium', 'Choosing users for source authors needs GravityOps Forum Premium. Leave author_map out to match authors automatically.', [
                'status' => 403,
            ]);
            if ( is_wp_error( $author_map ) ) {
                return $author_map;
            }
            $options['author_map'] = $author_map;
        }
        return $options;
    }

    /**
     * Build the per-forum plan: what happens to each source forum.
     *
     * @param array $source_forums Source forums keyed by ID.
     * @param array $remembered    Remembered source forum => forum ID pairs.
     * @param mixed $requested     Requested rows: [ { source_id, action, forum_id } ].
     * @return array|WP_Error source forum ID => [ action, forum_id ].
     */
    public function build_forum_plan( $source_forums, $remembered, $requested ) {
        $forums = $this->get_all_forums();
        $plan = [];
        foreach ( $source_forums as $id => $forum ) {
            $plan[(int) $id] = ( isset( $remembered[(int) $id] ) ? [
                'action'   => 'map',
                'forum_id' => (int) $remembered[(int) $id],
            ] : [
                'action'   => 'create',
                'forum_id' => 0,
            ] );
        }
        foreach ( ( is_array( $requested ) ? $requested : [] ) as $row ) {
            $row = ( is_object( $row ) ? (array) $row : $row );
            $source_id = ( is_array( $row ) ? absint( $row['source_id'] ?? 0 ) : 0 );
            $action = ( is_array( $row ) ? sanitize_key( (string) ($row['action'] ?? '') ) : '' );
            $forum_id = ( is_array( $row ) ? absint( $row['forum_id'] ?? 0 ) : 0 );
            if ( !isset( $source_forums[$source_id] ) ) {
                return new WP_Error('gofrm_import_forum', 'Source forum ' . $source_id . ' is not in this source.', [
                    'status' => 400,
                ]);
            }
            if ( !in_array( $action, ['create', 'map', 'skip'], true ) ) {
                return new WP_Error('gofrm_import_forum', 'Source forum ' . $source_id . ': the action must be create, map or skip.', [
                    'status' => 400,
                ]);
            }
            if ( 'map' === $action && !isset( $forums[$forum_id] ) ) {
                return new WP_Error('gofrm_import_forum', 'Source forum ' . $source_id . ': forum ' . $forum_id . ' does not exist.', [
                    'status' => 400,
                ]);
            }
            $plan[$source_id] = [
                'action'   => $action,
                'forum_id' => ( 'map' === $action ? $forum_id : 0 ),
            ];
        }
        return $plan;
    }

    /**
     * Build and prepare the source, and validate the options and forum rows.
     *
     * @param mixed $source_args Source arguments.
     * @param mixed $input       Options plus "forums" rows.
     * @return array|WP_Error [ source, options, plan ].
     */
    private function load( $source_args, $input ) {
        $source = self::create_source( $source_args );
        if ( is_wp_error( $source ) ) {
            return $source;
        }
        $prepared = $source->prepare();
        if ( is_wp_error( $prepared ) ) {
            return $prepared;
        }
        $options = $this->normalize_options( $input );
        if ( is_wp_error( $options ) ) {
            return $options;
        }
        $input = ( is_object( $input ) ? (array) $input : (( is_array( $input ) ? $input : [] )) );
        $plan = $this->build_forum_plan( $source->forums(), $this->get_remembered_forums( $source->key() ), $input['forums'] ?? [] );
        if ( is_wp_error( $plan ) ) {
            return $plan;
        }
        return [$source, $options, $plan];
    }

    /**
     * Preview an import without writing anything (apart from an export file's spool).
     *
     * @param mixed $source_args Source arguments.
     * @param mixed $input       Options and forum rows, as for start().
     * @return array|WP_Error
     */
    public function preview( $source_args, $input ) {
        $loaded = $this->load( $source_args, $input );
        if ( is_wp_error( $loaded ) ) {
            return $loaded;
        }
        [$source, $options, $plan] = $loaded;
        $source_forums = $source->forums();
        $remembered = $this->get_remembered_forums( $source->key() );
        $summary = $source->summary();
        $forums = $this->get_all_forums();
        $rows = [];
        $warnings = [];
        $flatten = 0;
        $category = 0;
        foreach ( self::order_by_depth( $source_forums ) as $id ) {
            $forum = $source_forums[$id];
            $step = $plan[$id];
            $target = ( 'map' === $step['action'] ? $step['forum_id'] : 0 );
            $board_id = ( $target ? (int) ($forums[$target]['board_id'] ?? 0) : $options['board_id'] );
            $has_parent = $forum['parent'] && isset( $source_forums[$forum['parent']] );
            if ( 'create' === $step['action'] && $has_parent && !$options['keep_hierarchy'] ) {
                ++$flatten;
            }
            if ( !empty( $forum['is_category'] ) ) {
                ++$category;
            }
            $rows[] = [
                'source_id'       => $id,
                'title'           => (string) $forum['title'],
                'path'            => $this->source_path( $source_forums, $id ),
                'parent'          => (int) $forum['parent'],
                'status'          => (string) $forum['status'],
                'is_category'     => !empty( $forum['is_category'] ),
                'topics'          => (int) $forum['topics'],
                'replies'         => (int) $forum['replies'],
                'action'          => $step['action'],
                'forum_id'        => $target,
                'imported_before' => isset( $remembered[$id] ),
                'has_topic_form'  => 'skip' === $step['action'] || $this->has_assignment( 'topic', $target, $board_id ),
                'has_reply_form'  => 'skip' === $step['action'] || $this->has_assignment( 'reply', $target, $board_id ),
            ];
        }
        $creates = count( array_filter( $plan, static fn( $step ) => 'create' === $step['action'] ) );
        if ( $creates && !$options['board_id'] ) {
            $warnings[] = 'Create a board in Forum > Forums first. New forums need a board.';
        }
        if ( $creates && !$options['access_id'] ) {
            $warnings[] = 'No access set exists, so new forums would be visible to administrators only. Create access sets in Forum > Access.';
        }
        if ( $flatten ) {
            $warnings[] = $flatten . ' sub-forum(s) will be created as top-level forums.' . (( self::can_keep_hierarchy() ? ' Turn on "Keep sub-forums" to keep them nested.' : ' Keeping sub-forums needs GravityOps Forum Premium.' ));
        }
        if ( $category ) {
            $warnings[] = ( 1 === $category ? '1 category will be imported as a forum. Choose Skip if you do not want it.' : $category . ' categories will be imported as forums. Choose Skip for any you do not want.' );
        }
        foreach ( $rows as $row ) {
            if ( !$row['has_topic_form'] || !$row['has_reply_form'] ) {
                $warnings[] = 'No ' . (( $row['has_topic_form'] ? 'reply' : 'topic' )) . ' form is assigned for "' . $row['title'] . '". Assign one to the forum, its board or globally in Forum > Forms, or its content is skipped.';
            }
        }
        $scan = $this->scan_source( $source, $options );
        foreach ( $scan['warnings'] as $warning ) {
            $warnings[] = $warning;
        }
        return [
            'source'             => [
                'type'  => $source->type(),
                'label' => $source->label(),
                'key'   => $source->key(),
                'args'  => $source->args(),
            ],
            'counts'             => [
                'forums'  => (int) $summary['forums'],
                'topics'  => (int) $summary['topics'],
                'replies' => (int) $summary['replies'],
            ],
            'skipped_by_status'  => $summary['skipped'],
            'already_imported'   => $this->count_imported( $source->key(), in_array( $source->type(), ['bbpress', 'wxr'], true ) ),
            'authors'            => $scan['authors'],
            'forums'             => $rows,
            'options'            => $options,
            'can_keep_hierarchy' => self::can_keep_hierarchy(),
            'can_map_authors'    => self::can_map_authors(),
            'warnings'           => $warnings,
        ];
    }

    /**
     * Read through the source (within a time budget) for author statistics and content warnings.
     *
     * @param Gravity_Ops_Forum_Import_Source $source  The source.
     * @param array                           $options Import options.
     * @return array
     */
    private function scan_source( $source, $options ) {
        $deadline = microtime( true ) + 10;
        $authors = [
            'matched'         => 0,
            'unmatched'       => 0,
            'unmatched_names' => [],
            'partial'         => false,
        ];
        $listed = [];
        $counts = [
            'super_sticky' => 0,
            'threaded'     => 0,
            'orphans'      => 0,
        ];
        $topics = [];
        foreach ( ['topic', 'reply'] as $type ) {
            $cursor = null;
            do {
                $items = ( 'topic' === $type ? $source->topics( $cursor, 500 ) : $source->replies( $cursor, 500 ) );
                foreach ( $items as $item ) {
                    $cursor = $item['cursor'];
                    $user = $this->resolve_author( $item['author'], $source->trusts_user_ids() );
                    $this->list_author( $listed, $item['author'], $user );
                    if ( $user ) {
                        ++$authors['matched'];
                    } else {
                        ++$authors['unmatched'];
                        $this->count_name( $authors['unmatched_names'], $this->author_name( $item['author'] ) );
                    }
                    if ( 'topic' === $type ) {
                        $topics[(int) $item['id']] = true;
                        if ( !empty( $item['super_sticky'] ) ) {
                            ++$counts['super_sticky'];
                        }
                    } else {
                        if ( !empty( $item['threaded'] ) ) {
                            ++$counts['threaded'];
                        }
                        if ( !isset( $topics[(int) $item['topic_src']] ) ) {
                            ++$counts['orphans'];
                        }
                    }
                }
                if ( microtime( true ) > $deadline ) {
                    $authors['partial'] = true;
                    break 2;
                }
            } while ( count( $items ) >= 500 );
        }
        arsort( $authors['unmatched_names'] );
        $authors['unmatched_names'] = array_slice(
            $authors['unmatched_names'],
            0,
            20,
            true
        );
        $authors['list'] = $this->finish_author_list( $listed, $source->trusts_user_ids() );
        $authors['list_truncated'] = count( $listed ) > self::MAX_AUTHOR_LIST;
        $warnings = [];
        if ( $counts['super_sticky'] ) {
            $warnings[] = $counts['super_sticky'] . ' super sticky topic(s) will be sticky in their own forum.';
        }
        if ( $counts['threaded'] ) {
            $warnings[] = $counts['threaded'] . ' threaded repl' . (( 1 === $counts['threaded'] ? 'y' : 'ies' )) . ' will be shown in date order, not nested.';
        }
        if ( $counts['orphans'] && !$authors['partial'] ) {
            $warnings[] = $counts['orphans'] . ' repl' . (( 1 === $counts['orphans'] ? 'y belongs' : 'ies belong' )) . ' to a topic that is not imported and will be skipped.';
        }
        if ( $authors['unmatched'] ) {
            $warnings[] = $authors['unmatched'] . ' post(s) have an author with no matching user here. They get the default author' . (( $options['note_unmatched'] ? ' and a note naming the original author.' : '.' ));
        }
        if ( $authors['partial'] ) {
            $warnings[] = 'The source is large, so author and reply checks cover only part of it.';
        }
        return [
            'authors'  => $authors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Count one post of a source author for the author list.
     *
     * @param array $listed  author key => entry, updated.
     * @param array $author  The normalized author.
     * @param int   $user_id The automatic match, or 0.
     * @return void
     */
    private function list_author( &$listed, $author, $user_id ) {
        $key = self::author_key( $author );
        if ( !isset( $listed[$key] ) ) {
            $listed[$key] = [
                'author'  => $key,
                'id'      => (int) ($author['id'] ?? 0),
                'login'   => sanitize_text_field( (string) ($author['login'] ?? '') ),
                'email'   => sanitize_text_field( (string) ($author['email'] ?? '') ),
                'name'    => $this->author_name( $author ),
                'posts'   => 0,
                'user_id' => (int) $user_id,
            ];
        }
        ++$listed[$key]['posts'];
    }

    /**
     * The source authors with the most posts, with their automatic match described.
     *
     * @param array $listed    author key => entry.
     * @param bool  $trust_ids Whether source user IDs are this site's.
     * @return array
     */
    private function finish_author_list( $listed, $trust_ids ) {
        uasort( $listed, static function ( $a, $b ) {
            return [$b['posts'], $a['name']] <=> [$a['posts'], $b['name']];
        } );
        $list = [];
        foreach ( array_slice( $listed, 0, self::MAX_AUTHOR_LIST ) as $entry ) {
            // An author ID from this site names a user here: show that user's login and email.
            $source_user = ( $trust_ids && $entry['id'] > 0 ? get_userdata( $entry['id'] ) : false );
            if ( $source_user ) {
                $entry['login'] = $source_user->user_login;
                $entry['email'] = $source_user->user_email;
                $entry['name'] = $source_user->display_name;
            }
            $match = ( $entry['user_id'] ? get_userdata( $entry['user_id'] ) : false );
            $entry['user_name'] = ( $match ? $match->display_name . ' (' . $match->user_login . ')' : '' );
            $list[] = $entry;
        }
        return $list;
    }

    /**
     * Start an import job.
     *
     * @param mixed $source_args Source arguments.
     * @param mixed $input       Options plus "forums" rows.
     * @return array|WP_Error The job status.
     */
    public function start( $source_args, $input ) {
        $existing = $this->get_job();
        if ( $existing ) {
            return new WP_Error('gofrm_import_running', 'An import is already in progress (job ' . $existing['id'] . '). Continue or cancel it first.', [
                'status' => 409,
            ]);
        }
        $loaded = $this->load( $source_args, $input );
        if ( is_wp_error( $loaded ) ) {
            return $loaded;
        }
        [$source, $options, $plan] = $loaded;
        $creates = array_filter( $plan, static fn( $step ) => 'create' === $step['action'] );
        if ( $creates && !$options['board_id'] ) {
            return new WP_Error('gofrm_import_board', 'New forums need a board. Create one in Forum > Forums, or map every source forum to an existing forum.', [
                'status' => 400,
            ]);
        }
        $summary = $source->summary();
        $job = [
            'id'             => wp_generate_uuid4(),
            'source'         => $source->args(),
            'source_key'     => $source->key(),
            'source_label'   => $source->label(),
            'trust_ids'      => $source->trusts_user_ids(),
            'options'        => $options,
            'plan'           => $plan,
            'forum_map'      => [],
            'phase'          => 'prepare',
            'cursor'         => null,
            'totals'         => [
                'topics'  => (int) $summary['topics'],
                'replies' => (int) $summary['replies'],
            ],
            'counts'         => [
                'forums_created'           => 0,
                'forums_mapped'            => 0,
                'forums_skipped'           => 0,
                'subforums_flattened'      => 0,
                'topics_imported'          => 0,
                'topics_already_imported'  => 0,
                'replies_imported'         => 0,
                'replies_already_imported' => 0,
                'repaired'                 => 0,
                'failed'                   => 0,
                'threaded_flattened'       => 0,
                'unmatched_authors'        => 0,
                'authors_remapped'         => 0,
                'last_post_refreshed'      => 0,
            ],
            'skipped'        => [],
            'source_skipped' => $summary['skipped'],
            'unmatched'      => [],
            'created_forums' => [],
            'warnings'       => [],
            'touched'        => [],
            'dry_topics'     => [],
            'owner'          => get_current_user_id(),
            'started_at'     => time(),
            'lock'           => 0,
        ];
        $this->save_job( $job );
        return $this->status( $job );
    }

    /**
     * Run one batch of an import job.
     *
     * @param string $job_id    The job ID.
     * @param int    $max_items The most items to process; 0 for the default.
     * @return array|WP_Error The job status, with "done" and, when done, the "report".
     */
    public function run_batch( $job_id, $max_items = 0 ) {
        $job = $this->get_job( $job_id );
        if ( !$job ) {
            return $this->missing_job();
        }
        if ( !empty( $job['lock'] ) && time() - (int) $job['lock'] < self::LOCK_TIMEOUT ) {
            return new WP_Error('gofrm_import_busy', 'Another request is running this import. Try again in a moment.', [
                'status' => 409,
            ]);
        }
        $source = self::create_source( $job['source'] );
        if ( is_wp_error( $source ) ) {
            return $source;
        }
        $prepared = $source->prepare();
        if ( is_wp_error( $prepared ) ) {
            return $prepared;
        }
        /**
         * Filters how many items one import batch processes.
         *
         * @param int   $items The default batch size.
         * @param array $job   The import job.
         */
        $default = (int) apply_filters( 'gofrm_import_batch_size', self::BATCH_ITEMS, $job );
        $budget = max( 1, ( $max_items ? (int) $max_items : $default ) );
        $deadline = microtime( true ) + self::BATCH_SECONDS;
        $job['lock'] = time();
        $this->save_job( $job );
        $this->batch_warnings = [];
        try {
            while ( $budget > 0 && microtime( true ) < $deadline && 'done' !== $job['phase'] ) {
                if ( 'prepare' === $job['phase'] ) {
                    $this->run_prepare( $job, $source );
                    --$budget;
                    $job['phase'] = 'topics';
                    $job['cursor'] = null;
                } elseif ( 'topics' === $job['phase'] || 'replies' === $job['phase'] ) {
                    $budget = $this->run_items(
                        $job,
                        $source,
                        $budget,
                        $deadline
                    );
                } elseif ( 'finalize' === $job['phase'] ) {
                    $budget = $this->run_finalize( $job, $budget, $deadline );
                } else {
                    $job['phase'] = 'done';
                }
            }
        } finally {
            $job['lock'] = 0;
            $this->save_job( $job );
        }
        if ( 'done' === $job['phase'] ) {
            return $this->finish( $job, $source );
        }
        return $this->status( $job );
    }

    /**
     * Map and create forums, parents first.
     *
     * @param array                           $job    The job, updated.
     * @param Gravity_Ops_Forum_Import_Source $source The source.
     * @return void
     */
    private function run_prepare( &$job, $source ) {
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $forums = $source->forums();
        $options = $job['options'];
        $dry_run = !empty( $options['dry_run'] );
        $targets = $this->get_all_forums();
        $map = [];
        foreach ( self::order_by_depth( $forums ) as $id ) {
            $forum = $forums[$id];
            $step = $job['plan'][$id] ?? [
                'action'   => 'skip',
                'forum_id' => 0,
            ];
            if ( 'skip' === $step['action'] ) {
                ++$job['counts']['forums_skipped'];
                continue;
            }
            if ( 'map' === $step['action'] ) {
                if ( isset( $targets[(int) $step['forum_id']] ) ) {
                    $map[$id] = (int) $step['forum_id'];
                    ++$job['counts']['forums_mapped'];
                } else {
                    $this->warn( $job, 'Forum ' . (int) $step['forum_id'] . ' for "' . $forum['title'] . '" no longer exists. Its content is skipped.' );
                }
                continue;
            }
            $parent_id = 0;
            $has_parent = $forum['parent'] && isset( $forums[$forum['parent']] ) && 'skip' !== ($job['plan'][$forum['parent']]['action'] ?? 'skip');
            if ( $has_parent ) {
                $parent_target = (int) ($map[$forum['parent']] ?? 0);
                $same_board = $parent_target > 0 && (int) ($targets[$parent_target]['board_id'] ?? 0) === (int) $options['board_id'];
                if ( $options['keep_hierarchy'] && $same_board ) {
                    $parent_id = $parent_target;
                } elseif ( !$options['keep_hierarchy'] || -1 !== $parent_target ) {
                    // A dry run's placeholder parent (-1) would have been created on the same board.
                    ++$job['counts']['subforums_flattened'];
                }
            }
            if ( $dry_run ) {
                $map[$id] = -1;
                ++$job['counts']['forums_created'];
                continue;
            }
            $name = wp_strip_all_tags( (string) $forum['title'] );
            $slug = sanitize_title( ( '' !== (string) $forum['slug'] ? (string) $forum['slug'] : $name ) );
            $forum_id = (int) $this->repository->save_forum( [
                'board_id'    => (int) $options['board_id'],
                'parent_id'   => $parent_id,
                'name'        => ( '' !== $name ? $name : 'Imported forum ' . $id ),
                'slug'        => $addon->get_unique_slug( $slug, $addon->get_forum_table_name() ),
                'description' => wp_strip_all_tags( (string) $forum['content'] ),
                'access_id'   => (int) $options['access_id'],
                'status'      => ( 'draft' === $options['forum_status'] ? 'draft' : self::FORUM_STATUSES[$forum['status']] ?? 'active' ),
            ] );
            if ( $forum_id <= 0 ) {
                $this->warn( $job, 'The forum for "' . $forum['title'] . '" could not be created. Its content is skipped.' );
                continue;
            }
            $map[$id] = $forum_id;
            $targets[$forum_id] = [
                'id'       => $forum_id,
                'board_id' => (int) $options['board_id'],
            ];
            $job['created_forums'][] = [
                'id'       => $forum_id,
                'name'     => $name,
                'board_id' => (int) $options['board_id'],
            ];
            ++$job['counts']['forums_created'];
            $this->remember_forums( $job['source_key'], [
                $id => $forum_id,
            ] );
        }
        if ( !$dry_run ) {
            $this->remember_forums( $job['source_key'], $map );
        }
        $job['forum_map'] = $map;
    }

    /**
     * Process topics or replies until the budget or the source runs out.
     *
     * @param array                           $job      The job, updated.
     * @param Gravity_Ops_Forum_Import_Source $source   The source.
     * @param int                             $budget   Items left in this batch.
     * @param float                           $deadline Time this batch must stop by.
     * @return int Items left.
     */
    private function run_items(
        &$job,
        $source,
        $budget,
        $deadline
    ) {
        $type = ( 'topics' === $job['phase'] ? 'topic' : 'reply' );
        $items = ( 'topic' === $type ? $source->topics( $job['cursor'], $budget ) : $source->replies( $job['cursor'], $budget ) );
        if ( empty( $items ) ) {
            $job['phase'] = ( 'topic' === $type ? 'replies' : 'finalize' );
            $job['cursor'] = null;
            return $budget;
        }
        $existing = $this->find_imported( $job, $type, $items );
        foreach ( $items as $item ) {
            if ( 'topic' === $type && $this->limit_reached( $job ) ) {
                $job['phase'] = 'replies';
                $job['cursor'] = null;
                return $budget;
            }
            if ( 'topic' === $type ) {
                $this->import_topic( $job, $item, $existing );
            } else {
                $this->import_reply( $job, $item, $existing );
            }
            $job['cursor'] = $item['cursor'];
            --$budget;
            if ( $budget <= 0 || microtime( true ) >= $deadline ) {
                break;
            }
        }
        return $budget;
    }

    /**
     * Whether the job's topic limit has been reached.
     *
     * @param array $job The job.
     * @return bool
     */
    private function limit_reached( $job ) {
        $limit = (int) ($job['options']['limit'] ?? 0);
        return $limit > 0 && $job['counts']['topics_imported'] >= $limit;
    }

    /**
     * Import one topic.
     *
     * @param array $job      The job, updated.
     * @param array $item     The normalized topic.
     * @param array $existing Imported entries by key.
     * @return void
     */
    private function import_topic( &$job, $item, $existing ) {
        $key = self::item_key( $job['source_key'], 'topic', $item['id'] );
        $forum_id = (int) ($job['forum_map'][(int) $item['forum_src']] ?? 0);
        $options = $job['options'];
        if ( isset( $existing[$key] ) ) {
            ++$job['counts']['topics_already_imported'];
            $this->repair_topic(
                $job,
                $existing[$key],
                $item,
                $key,
                $forum_id
            );
            return;
        }
        if ( !$forum_id ) {
            $this->skip( $job, 'topic_forum_not_imported' );
            return;
        }
        $assignment = ( $forum_id > 0 ? $this->get_assignment( 'topic', $forum_id ) : null );
        if ( $forum_id > 0 && !$assignment ) {
            $this->skip( $job, 'no_topic_form' );
            $this->warn( $job, 'No topic form is assigned for forum ' . $forum_id . '. Assign one in Forum > Forms; its topics were skipped.', 'no_topic_form_' . $forum_id );
            return;
        }
        $author = $this->map_author( $job, $item['author'] );
        if ( !empty( $options['dry_run'] ) ) {
            $job['dry_topics'][(int) $item['id']] = 1;
            ++$job['counts']['topics_imported'];
            return;
        }
        $title_field = (string) ($assignment['meta']['title_field'] ?? '');
        $content_field = (string) ($assignment['meta']['content_field'] ?? '');
        $tags_field = (string) ($assignment['meta']['tags_field'] ?? '');
        if ( '' === $title_field || '' === $content_field ) {
            $this->skip( $job, 'form_fields_not_mapped' );
            $this->warn( $job, 'The topic form for forum ' . $forum_id . ' has no title or content field mapped in Forum > Forms; its topics were skipped.', 'topic_fields_' . $forum_id );
            return;
        }
        $entry = $this->base_entry(
            (int) $assignment['form_id'],
            $item,
            $author['user_id'],
            $options
        );
        $entry[$title_field] = wp_strip_all_tags( (string) $item['title'] );
        $entry[$content_field] = wp_kses_post( (string) $item['content'] );
        if ( '' !== $tags_field && !empty( $options['tags'] ) && !empty( $item['tags'] ) ) {
            $entry[$tags_field] = implode( ', ', array_map( 'sanitize_text_field', (array) $item['tags'] ) );
        }
        $entry_id = $this->add_entry(
            $job,
            $entry,
            $item,
            'topic'
        );
        if ( !$entry_id ) {
            return;
        }
        // The source key is written first: an interrupted import finds the entry and repairs it.
        gform_update_meta( $entry_id, self::SOURCE_META, $key );
        $result = $this->attach_topic( $entry_id, $forum_id );
        if ( is_wp_error( $result ) ) {
            GFAPI::delete_entry( $entry_id );
            ++$job['counts']['failed'];
            $this->warn( $job, 'Topic ' . (int) $item['id'] . ': ' . $result->get_error_message() );
            return;
        }
        $this->apply_topic_state( $entry_id, $item, $options );
        $this->maybe_note_author(
            $entry_id,
            $item['author'],
            $author,
            $options
        );
        $job['touched'][$entry_id] = 1;
        ++$job['counts']['topics_imported'];
        /** This action is documented in Gravity_Ops_Forum_Importer::add_entry(). */
        do_action(
            'gofrm_import_after_entry',
            $entry_id,
            'topic',
            $item,
            $job
        );
    }

    /**
     * Import one reply.
     *
     * @param array $job      The job, updated.
     * @param array $item     The normalized reply.
     * @param array $existing Imported entries by key, including the replies' topics.
     * @return void
     */
    private function import_reply( &$job, $item, $existing ) {
        $key = self::item_key( $job['source_key'], 'reply', $item['id'] );
        $topic_key = self::item_key( $job['source_key'], 'topic', $item['topic_src'] );
        $topic = $existing[$topic_key] ?? null;
        $options = $job['options'];
        if ( isset( $existing[$key] ) ) {
            ++$job['counts']['replies_already_imported'];
            $this->repair_reply(
                $job,
                $existing[$key],
                $key,
                $topic
            );
            return;
        }
        if ( !empty( $options['dry_run'] ) ) {
            if ( isset( $job['dry_topics'][(int) $item['topic_src']] ) || $topic && 'active' === $topic['status'] ) {
                $this->map_author( $job, $item['author'] );
                ++$job['counts']['replies_imported'];
                if ( !empty( $item['threaded'] ) ) {
                    ++$job['counts']['threaded_flattened'];
                }
            } else {
                $this->skip( $job, ( $topic ? 'reply_topic_not_active' : 'reply_topic_not_imported' ) );
            }
            return;
        }
        if ( !$topic ) {
            $this->skip( $job, 'reply_topic_not_imported' );
            return;
        }
        if ( 'active' !== $topic['status'] ) {
            $this->skip( $job, 'reply_topic_not_active' );
            return;
        }
        $topic_id = (int) $topic['entry_id'];
        $forum_id = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
        $assignment = ( $forum_id ? $this->get_assignment( 'reply', $forum_id ) : null );
        if ( !$assignment ) {
            $this->skip( $job, 'no_reply_form' );
            $this->warn( $job, 'No reply form is assigned for forum ' . $forum_id . '. Assign one in Forum > Forms; its replies were skipped.', 'no_reply_form_' . $forum_id );
            return;
        }
        $content_field = (string) ($assignment['meta']['content_field'] ?? '');
        if ( '' === $content_field ) {
            $this->skip( $job, 'form_fields_not_mapped' );
            $this->warn( $job, 'The reply form for forum ' . $forum_id . ' has no content field mapped in Forum > Forms; its replies were skipped.', 'reply_fields_' . $forum_id );
            return;
        }
        $author = $this->map_author( $job, $item['author'] );
        $entry = $this->base_entry(
            (int) $assignment['form_id'],
            $item,
            $author['user_id'],
            $options
        );
        $entry[$content_field] = wp_kses_post( (string) $item['content'] );
        $entry_id = $this->add_entry(
            $job,
            $entry,
            $item,
            'reply'
        );
        if ( !$entry_id ) {
            return;
        }
        gform_update_meta( $entry_id, self::SOURCE_META, $key );
        $result = $this->attach_reply( $entry_id, $topic_id );
        if ( is_wp_error( $result ) ) {
            GFAPI::delete_entry( $entry_id );
            ++$job['counts']['failed'];
            $this->warn( $job, 'Reply ' . (int) $item['id'] . ': ' . $result->get_error_message() );
            return;
        }
        $this->maybe_note_author(
            $entry_id,
            $item['author'],
            $author,
            $options
        );
        if ( !empty( $item['threaded'] ) ) {
            ++$job['counts']['threaded_flattened'];
        }
        $job['touched'][$topic_id] = 1;
        ++$job['counts']['replies_imported'];
        /** This action is documented in Gravity_Ops_Forum_Importer::add_entry(). */
        do_action(
            'gofrm_import_after_entry',
            $entry_id,
            'reply',
            $item,
            $job
        );
    }

    /**
     * Finish an earlier topic that an interrupted import left without its forum meta.
     *
     * @param array  $job      The job, updated.
     * @param array  $found    The imported entry: entry_id, status, legacy.
     * @param array  $item     The normalized topic.
     * @param string $key      The topic's source key.
     * @param int    $forum_id The target forum.
     * @return void
     */
    private function repair_topic(
        &$job,
        $found,
        $item,
        $key,
        $forum_id
    ) {
        if ( !empty( $job['options']['dry_run'] ) ) {
            return;
        }
        $entry_id = (int) $found['entry_id'];
        if ( !empty( $found['legacy'] ) ) {
            gform_update_meta( $entry_id, self::SOURCE_META, $key );
        }
        if ( 1 === (int) gform_get_meta( $entry_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_topic' ) || $forum_id <= 0 ) {
            return;
        }
        $result = $this->attach_topic( $entry_id, $forum_id );
        if ( is_wp_error( $result ) ) {
            $this->warn( $job, 'Topic ' . (int) $item['id'] . ' could not be repaired: ' . $result->get_error_message() );
            return;
        }
        $this->apply_topic_state( $entry_id, $item, $job['options'] );
        $job['touched'][$entry_id] = 1;
        ++$job['counts']['repaired'];
    }

    /**
     * Finish an earlier reply that an interrupted import left without its topic meta.
     *
     * @param array      $job   The job, updated.
     * @param array      $found The imported entry: entry_id, status, legacy.
     * @param string     $key   The reply's source key.
     * @param array|null $topic The imported topic, if any.
     * @return void
     */
    private function repair_reply(
        &$job,
        $found,
        $key,
        $topic
    ) {
        if ( !empty( $job['options']['dry_run'] ) ) {
            return;
        }
        $entry_id = (int) $found['entry_id'];
        if ( !empty( $found['legacy'] ) ) {
            gform_update_meta( $entry_id, self::SOURCE_META, $key );
        }
        if ( !$topic || 1 === (int) gform_get_meta( $entry_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_post' ) ) {
            return;
        }
        $result = $this->attach_reply( $entry_id, (int) $topic['entry_id'] );
        if ( is_wp_error( $result ) ) {
            $this->warn( $job, 'Reply entry ' . $entry_id . ' could not be repaired: ' . $result->get_error_message() );
            return;
        }
        $job['touched'][(int) $topic['entry_id']] = 1;
        ++$job['counts']['repaired'];
    }

    /**
     * Make an entry a topic of a forum through the repository.
     *
     * @param int $entry_id The entry ID.
     * @param int $forum_id The forum ID.
     * @return int|WP_Error
     */
    private function attach_topic( $entry_id, $forum_id ) {
        $entry = GFAPI::get_entry( $entry_id );
        if ( is_wp_error( $entry ) ) {
            return $entry;
        }
        // Passed in memory only: Forum registers no entry meta, so add_entry() would drop it.
        $entry[Gravity_Ops_Forum_Addon::PREFIX . 'forum_id'] = $forum_id;
        return $this->repository->create_topic_from_entry(
            $entry,
            $this->get_form( (int) $entry['form_id'] ),
            [],
            [
                'skip_permissions' => true,
            ]
        );
    }

    /**
     * Make an entry a reply to a topic through the repository.
     *
     * @param int $entry_id The entry ID.
     * @param int $topic_id The topic entry ID.
     * @return int|WP_Error
     */
    private function attach_reply( $entry_id, $topic_id ) {
        $entry = GFAPI::get_entry( $entry_id );
        if ( is_wp_error( $entry ) ) {
            return $entry;
        }
        $entry[Gravity_Ops_Forum_Addon::PREFIX . 'topic_id'] = $topic_id;
        // The topic's last post time is set once per topic when the job finalizes.
        return $this->repository->create_post_from_entry(
            $entry,
            $this->get_form( (int) $entry['form_id'] ),
            [],
            [
                'skip_permissions' => true,
                'last_post_at'     => false,
            ]
        );
    }

    /**
     * Apply sticky and locked state to an imported topic.
     *
     * @param int   $entry_id The topic entry ID.
     * @param array $item     The normalized topic.
     * @param array $options  Import options.
     * @return void
     */
    private function apply_topic_state( $entry_id, $item, $options ) {
        if ( !empty( $options['sticky'] ) && !empty( $item['sticky'] ) ) {
            $this->repository->sticky_topic( $entry_id );
        }
        if ( !empty( $options['closed_locks'] ) && !empty( $item['closed'] ) ) {
            $this->repository->lock_topic( $entry_id, true, true );
        }
    }

    /**
     * The entry fields every imported topic and reply shares.
     *
     * @param int   $form_id The form ID.
     * @param array $item    The normalized item.
     * @param int   $user_id The resolved author.
     * @param array $options Import options.
     * @return array
     */
    private function base_entry(
        $form_id,
        $item,
        $user_id,
        $options
    ) {
        $date = (string) $item['date_gmt'];
        return [
            'form_id'      => $form_id,
            'created_by'   => ( $user_id ?: null ),
            'date_created' => $date,
            'date_updated' => ( '' !== (string) ($item['modified_gmt'] ?? '') ? (string) $item['modified_gmt'] : $date ),
            'status'       => 'active',
            'is_read'      => 1,
            'ip'           => ( !empty( $options['keep_ip'] ) && rest_is_ip_address( (string) ($item['ip'] ?? '') ) ? (string) $item['ip'] : '' ),
            'user_agent'   => 'GravityOps Forum import',
            'source_url'   => '',
        ];
    }

    /**
     * Add an entry with Gravity Flow's workflow starter switched off.
     *
     * @param array  $job   The job, updated.
     * @param array  $entry The entry.
     * @param array  $item  The normalized item.
     * @param string $type  topic or reply.
     * @return int The entry ID, or 0 on failure.
     */
    private function add_entry(
        &$job,
        $entry,
        $item,
        $type
    ) {
        /**
         * Filters the Gravity Forms entry built for an imported topic or reply.
         *
         * @param array  $entry The entry passed to GFAPI::add_entry().
         * @param array  $item  The normalized source item.
         * @param string $type  topic or reply.
         * @param array  $job   The import job.
         */
        $filtered = apply_filters(
            'gofrm_import_entry',
            $entry,
            $item,
            $type,
            $job
        );
        if ( is_array( $filtered ) ) {
            $entry = $filtered;
        }
        /**
         * Fires before an imported topic or reply is added, and gofrm_import_after_entry after it is
         * complete ( $entry_id, $type, $item, $job ). Use the pair to switch off site-specific
         * gform_post_add_entry listeners during an import.
         *
         * @param array  $entry The entry.
         * @param string $type  topic or reply.
         * @param array  $item  The normalized source item.
         * @param array  $job   The import job.
         */
        do_action(
            'gofrm_import_before_entry',
            $entry,
            $type,
            $item,
            $job
        );
        /**
         * Filters whether Gravity Flow is kept from starting workflows for imported entries.
         *
         * @param bool  $suppress Default true.
         * @param array $entry    The entry.
         * @param array $job      The import job.
         */
        $suppress = (bool) apply_filters(
            'gofrm_import_suppress_workflow',
            true,
            $entry,
            $job
        );
        // Gravity Flow starts a workflow (steps and notifications) for every entry added through
        // GFAPI::add_entry(). Historical posts must not trigger that, so the starter is off for the call.
        $flow = ( $suppress && function_exists( 'gravity_flow' ) ? gravity_flow() : null );
        $starter = ( is_object( $flow ) ? [$flow, 'action_gform_post_add_entry'] : null );
        $removed = null !== $starter && remove_action( 'gform_post_add_entry', $starter );
        try {
            $entry_id = GFAPI::add_entry( $entry );
        } finally {
            if ( $removed ) {
                add_action(
                    'gform_post_add_entry',
                    $starter,
                    10,
                    2
                );
            }
        }
        if ( is_wp_error( $entry_id ) || !$entry_id ) {
            ++$job['counts']['failed'];
            $this->warn( $job, ucfirst( $type ) . ' ' . (int) $item['id'] . ': ' . (( is_wp_error( $entry_id ) ? $entry_id->get_error_message() : 'the entry could not be added.' )) );
            return 0;
        }
        // GFAPI::add_entry() gives an entry without an author to the current user. A guest post has none.
        if ( empty( $entry['created_by'] ) ) {
            GFAPI::update_entry_property( $entry_id, 'created_by', null );
        }
        return (int) $entry_id;
    }

    /**
     * Resolve an author and count unmatched ones.
     *
     * @param array $job    The job, updated.
     * @param array $author The normalized author.
     * @return array{user_id: int, matched: bool}
     */
    private function map_author( &$job, $author ) {
        $mapped = null;
        if ( null !== $mapped ) {
            $job['counts']['authors_remapped'] = ($job['counts']['authors_remapped'] ?? 0) + 1;
            $user_id = $mapped;
        } else {
            $user_id = $this->resolve_author( $author, !empty( $job['trust_ids'] ), $job );
        }
        if ( $user_id ) {
            return [
                'user_id' => $user_id,
                'matched' => true,
            ];
        }
        ++$job['counts']['unmatched_authors'];
        if ( count( $job['unmatched'] ) < self::MAX_AUTHOR_NAMES || isset( $job['unmatched'][$this->author_name( $author )] ) ) {
            $this->count_name( $job['unmatched'], $this->author_name( $author ) );
        }
        return [
            'user_id' => (int) ($job['options']['default_author'] ?? 0),
            'matched' => false,
        ];
    }

    /**
     * Find a site user for a source author: by ID (same site only), then login, then email.
     *
     * @param array      $author    The normalized author.
     * @param bool       $trust_ids Whether source user IDs are this site's.
     * @param array|null $job       The job, for the filter.
     * @return int The user ID, or 0.
     */
    private function resolve_author( $author, $trust_ids, $job = null ) {
        $author = ( is_array( $author ) ? $author : [] );
        $cache_key = md5( (string) wp_json_encode( [$author, $trust_ids] ) );
        if ( isset( $this->cache['authors'][$cache_key] ) ) {
            return $this->cache['authors'][$cache_key];
        }
        $user_id = 0;
        $id = (int) ($author['id'] ?? 0);
        $login = (string) ($author['login'] ?? '');
        $email = (string) ($author['email'] ?? '');
        if ( $trust_ids && $id > 0 && get_userdata( $id ) ) {
            $user_id = $id;
        }
        if ( !$user_id && '' !== $login ) {
            $user = get_user_by( 'login', $login );
            $user_id = ( $user ? $user->ID : 0 );
        }
        if ( !$user_id && '' !== $email && is_email( $email ) ) {
            $user = get_user_by( 'email', $email );
            $user_id = ( $user ? $user->ID : 0 );
        }
        /**
         * Filters the site user an imported post is attributed to. Return 0 for no match.
         *
         * @param int        $user_id The matched user ID, or 0.
         * @param array      $author  The source author: id, login, email, name.
         * @param array|null $job     The import job; null during a preview.
         */
        $user_id = absint( apply_filters(
            'gofrm_import_author',
            $user_id,
            $author,
            $job
        ) );
        $this->cache['authors'][$cache_key] = $user_id;
        return $user_id;
    }

    /**
     * Add a note naming the original author of a post whose author had no match.
     *
     * @param int   $entry_id The entry ID.
     * @param array $source   The normalized source author.
     * @param array $author   The resolved author.
     * @param array $options  Import options.
     * @return void
     */
    private function maybe_note_author(
        $entry_id,
        $source,
        $author,
        $options
    ) {
        if ( $author['matched'] || empty( $options['note_unmatched'] ) ) {
            return;
        }
        GFAPI::add_note(
            $entry_id,
            0,
            'GravityOps Forum import',
            'Original author: ' . $this->author_name( $source )
        );
    }

    /**
     * A display name for a source author. Never the email address.
     *
     * @param array $author The normalized author.
     * @return string
     */
    private function author_name( $author ) {
        $name = sanitize_text_field( (string) ($author['name'] ?? '') );
        $login = sanitize_text_field( (string) ($author['login'] ?? '') );
        if ( '' !== $name ) {
            return $name;
        }
        if ( '' !== $login ) {
            return $login;
        }
        // Source author IDs are set only for sources on this site. With no user here, the user was deleted.
        $id = (int) ($author['id'] ?? 0);
        if ( $id <= 0 ) {
            return 'Guest';
        }
        $user = get_userdata( $id );
        return ( $user ? $user->display_name . ' (' . $user->user_login . ')' : 'Former user #' . $id );
    }

    /**
     * Increment a name counter.
     *
     * @param array  $names Name => count, updated.
     * @param string $name  The name.
     * @return void
     */
    private function count_name( &$names, $name ) {
        $names[$name] = ($names[$name] ?? 0) + 1;
    }

    /**
     * Refresh the last post time of every topic the job touched.
     *
     * @param array $job      The job, updated.
     * @param int   $budget   Items left in this batch.
     * @param float $deadline Time this batch must stop by.
     * @return int Items left.
     */
    private function run_finalize( &$job, $budget, $deadline ) {
        if ( !empty( $job['options']['dry_run'] ) ) {
            $job['touched'] = [];
        }
        foreach ( array_keys( $job['touched'] ) as $topic_id ) {
            if ( $budget <= 0 || microtime( true ) >= $deadline ) {
                return $budget;
            }
            if ( $this->repository->refresh_topic_last_post_at( $topic_id ) ) {
                ++$job['counts']['last_post_refreshed'];
            }
            unset($job['touched'][$topic_id]);
            --$budget;
        }
        $job['phase'] = 'done';
        return $budget;
    }

    /**
     * Complete a job: build the report, clean up and delete the job.
     *
     * @param array                           $job    The job.
     * @param Gravity_Ops_Forum_Import_Source $source The source.
     * @return array
     */
    private function finish( $job, $source ) {
        $status = $this->status( $job );
        $status['done'] = true;
        $status['report'] = $this->build_report( $job );
        // A dry run or a trial run with a topic limit keeps an uploaded file, so the full import can
        // follow without uploading again.
        $source->cleanup( empty( $job['options']['dry_run'] ) && empty( $job['options']['limit'] ) );
        delete_option( self::JOB_OPTION );
        /**
         * Fires when an import job finishes.
         *
         * @param array $report The final report.
         * @param array $job    The import job.
         */
        do_action( 'gofrm_import_completed', $status['report'], $job );
        return $status;
    }

    /**
     * The final report of a job.
     *
     * @param array $job The job.
     * @return array
     */
    private function build_report( $job ) {
        arsort( $job['unmatched'] );
        $forums = [];
        foreach ( $job['created_forums'] as $forum ) {
            $forums[] = [
                'id'   => (int) $forum['id'],
                'name' => (string) $forum['name'],
                'url'  => admin_url( 'admin.php?page=gravityops-forum&tab=forums&board_id=' . (int) $forum['board_id'] ),
            ];
        }
        return [
            'dry_run'           => !empty( $job['options']['dry_run'] ),
            'source'            => $job['source_label'],
            'counts'            => $job['counts'],
            'skipped'           => $job['skipped'],
            'skipped_by_status' => $job['source_skipped'],
            'created_forums'    => $forums,
            'unmatched_authors' => array_slice(
                $job['unmatched'],
                0,
                20,
                true
            ),
            'warnings'          => $job['warnings'],
        ];
    }

    /**
     * The public status of a job.
     *
     * @param array $job The job.
     * @return array
     */
    public function status( $job ) {
        $totals = $job['totals'];
        $counts = $job['counts'];
        $skipped = $job['skipped'];
        $topics = $counts['topics_imported'] + $counts['topics_already_imported'] + ($skipped['topic_forum_not_imported'] ?? 0) + ($skipped['no_topic_form'] ?? 0);
        $replies = $counts['replies_imported'] + $counts['replies_already_imported'] + ($skipped['reply_topic_not_imported'] ?? 0) + ($skipped['reply_topic_not_active'] ?? 0) + ($skipped['no_reply_form'] ?? 0);
        $fractions = [
            'prepare'  => 0,
            'topics'   => 0.05 + 0.45 * (( $totals['topics'] ? min( 1, $topics / $totals['topics'] ) : 1 )),
            'replies'  => 0.5 + 0.45 * (( $totals['replies'] ? min( 1, $replies / $totals['replies'] ) : 1 )),
            'finalize' => 0.95,
            'done'     => 1,
        ];
        return [
            'job_id'   => $job['id'],
            'phase'    => $job['phase'],
            'dry_run'  => !empty( $job['options']['dry_run'] ),
            'source'   => $job['source_label'],
            'progress' => (int) floor( 100 * ($fractions[$job['phase']] ?? 0) ),
            'counts'   => $counts,
            'skipped'  => $skipped,
            'warnings' => $this->batch_warnings,
            'done'     => 'done' === $job['phase'],
        ];
    }

    /**
     * The status of the active job.
     *
     * @param string $job_id The job ID; empty for whichever job is active.
     * @return array|WP_Error
     */
    public function get_status( $job_id = '' ) {
        $job = $this->get_job( $job_id );
        if ( !$job ) {
            return $this->missing_job();
        }
        $status = $this->status( $job );
        $status['warnings'] = $job['warnings'];
        return $status;
    }

    /**
     * Cancel the active job. Content already imported stays.
     *
     * @param string $job_id The job ID.
     * @return array|WP_Error
     */
    public function cancel( $job_id ) {
        $job = $this->get_job( $job_id );
        if ( !$job ) {
            return $this->missing_job();
        }
        $source = self::create_source( $job['source'] );
        if ( !is_wp_error( $source ) ) {
            $source->cleanup( true );
        }
        delete_option( self::JOB_OPTION );
        return [
            'ok'     => true,
            'job_id' => $job['id'],
            'counts' => $job['counts'],
        ];
    }

    /**
     * The active job, optionally only when it has a given ID.
     *
     * @param string $job_id The expected job ID; empty for any.
     * @return array|null
     */
    public function get_job( $job_id = '' ) {
        $job = get_option( self::JOB_OPTION );
        if ( !is_array( $job ) || empty( $job['id'] ) ) {
            return null;
        }
        if ( '' !== (string) $job_id && !hash_equals( (string) $job['id'], (string) $job_id ) ) {
            return null;
        }
        return $job;
    }

    /**
     * Save a job.
     *
     * @param array $job The job.
     * @return void
     */
    private function save_job( $job ) {
        update_option( self::JOB_OPTION, $job, false );
    }

    /**
     * The error for an unknown job.
     *
     * @return WP_Error
     */
    private function missing_job() {
        return new WP_Error('gofrm_import_no_job', 'No import job with that ID is running. It may have finished or been cancelled.', [
            'status' => 404,
        ]);
    }

    /**
     * Count a skipped item.
     *
     * @param array  $job    The job, updated.
     * @param string $reason The reason.
     * @return void
     */
    private function skip( &$job, $reason ) {
        $job['skipped'][$reason] = ($job['skipped'][$reason] ?? 0) + 1;
    }

    /**
     * Record a warning on the job and in this batch.
     *
     * @param array  $job     The job, updated.
     * @param string $message The warning.
     * @param string $once    A key that limits the warning to once per job.
     * @return void
     */
    private function warn( &$job, $message, $once = '' ) {
        if ( '' !== $once ) {
            if ( isset( $job['warned'][$once] ) ) {
                return;
            }
            $job['warned'][$once] = 1;
        }
        $this->batch_warnings[] = $message;
        if ( count( $job['warnings'] ) < self::MAX_WARNINGS ) {
            $job['warnings'][] = $message;
        }
    }

    /**
     * Entries already imported from this source, by key, for a page of items (and their topics).
     *
     * @param array  $job   The job.
     * @param string $type  topic or reply.
     * @param array  $items Normalized items.
     * @return array key => [ entry_id, status, legacy ].
     */
    private function find_imported( $job, $type, $items ) {
        $keys = [];
        foreach ( $items as $item ) {
            $keys[] = self::item_key( $job['source_key'], $type, $item['id'] );
            if ( 'reply' === $type ) {
                $keys[] = self::item_key( $job['source_key'], 'topic', $item['topic_src'] );
            }
        }
        return $this->lookup_keys( array_values( array_unique( $keys ) ), in_array( $job['source']['type'] ?? '', ['bbpress', 'wxr'], true ) );
    }

    /**
     * Look up entries by source key, and by the earlier snippet's key for bbPress sources.
     *
     * @param string[] $keys   Source keys.
     * @param bool     $legacy Whether to also match the earlier snippet's keys.
     * @return array key => [ entry_id, status, legacy ].
     */
    public function lookup_keys( $keys, $legacy ) {
        global $wpdb;
        if ( empty( $keys ) ) {
            return [];
        }
        $meta_table = GFFormsModel::get_entry_meta_table_name();
        $entry_table = GFFormsModel::get_entry_table_name();
        $found = [];
        $lookups = [
            self::SOURCE_META => array_combine( $keys, $keys ),
        ];
        if ( $legacy ) {
            $lookups[self::LEGACY_SOURCE_META] = [];
            foreach ( $keys as $key ) {
                $old = self::legacy_key( $key );
                if ( '' !== $old ) {
                    $lookups[self::LEGACY_SOURCE_META][$old] = $key;
                }
            }
        }
        foreach ( $lookups as $meta_key => $values ) {
            if ( empty( $values ) ) {
                continue;
            }
            $placeholders = implode( ',', array_fill( 0, count( $values ), '%s' ) );
            // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Table names come from Gravity Forms; values are placeholders.
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.entry_id, m.meta_value, e.status FROM {$meta_table} m INNER JOIN {$entry_table} e ON e.id = m.entry_id WHERE m.meta_key = %s AND m.meta_value IN ({$placeholders}) ORDER BY m.entry_id ASC", array_merge( [$meta_key], array_keys( $values ) ) ), ARRAY_A );
            // phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            foreach ( (array) $rows as $row ) {
                $key = $values[$row['meta_value']] ?? '';
                if ( '' !== $key && !isset( $found[$key] ) ) {
                    $found[$key] = [
                        'entry_id' => (int) $row['entry_id'],
                        'status'   => (string) $row['status'],
                        'legacy'   => self::LEGACY_SOURCE_META === $meta_key,
                    ];
                }
            }
        }
        return $found;
    }

    /**
     * Count topics and replies already imported from a source.
     *
     * @param string $source_key The source fingerprint.
     * @param bool   $legacy     Whether to include the earlier snippet's keys.
     * @return array{topics: int, replies: int}
     */
    private function count_imported( $source_key, $legacy ) {
        global $wpdb;
        $meta_table = GFFormsModel::get_entry_meta_table_name();
        $counts = [];
        foreach ( [
            'topics'  => 'topic',
            'replies' => 'reply',
        ] as $key => $type ) {
            // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name comes from Gravity Forms.
            $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT entry_id) FROM {$meta_table} WHERE meta_key = %s AND meta_value LIKE %s", self::SOURCE_META, $wpdb->esc_like( $source_key . '|' . $type . '|' ) . '%' ) );
            if ( $legacy ) {
                $count += (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(DISTINCT m.entry_id) FROM {$meta_table} m WHERE m.meta_key = %s AND m.meta_value LIKE %s AND NOT EXISTS ( SELECT 1 FROM {$meta_table} n WHERE n.entry_id = m.entry_id AND n.meta_key = %s )",
                    self::LEGACY_SOURCE_META,
                    $wpdb->esc_like( $type . ':' ) . '%',
                    self::SOURCE_META
                ) );
            }
            // phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $counts[$key] = $count;
        }
        return $counts;
    }

    /**
     * The assignment to use for a forum: the same lookup the forum itself uses.
     *
     * @param string $type     topic or reply.
     * @param int    $forum_id The forum ID.
     * @return array|null
     */
    private function get_assignment( $type, $forum_id ) {
        $cache_key = $type . ':' . $forum_id;
        if ( !array_key_exists( $cache_key, $this->cache['assignments'] ) ) {
            $assignments = Gravity_Ops_Forum_Addon::get_instance()->get_assigned_forms( $type, $forum_id );
            $this->cache['assignments'][$cache_key] = ( !empty( $assignments ) ? $assignments[0] : null );
        }
        return $this->cache['assignments'][$cache_key];
    }

    /**
     * Whether a topic or reply form would be found for a forum, or for a new forum on a board.
     *
     * @param string $type     topic or reply.
     * @param int    $forum_id An existing forum, or 0 for a forum still to be created.
     * @param int    $board_id The board of a forum still to be created.
     * @return bool
     */
    private function has_assignment( $type, $forum_id, $board_id ) {
        global $wpdb;
        if ( $forum_id > 0 ) {
            return null !== $this->get_assignment( $type, $forum_id );
        }
        if ( null !== $this->get_assignment( $type, 0 ) ) {
            return true;
        }
        if ( !$board_id ) {
            return false;
        }
        $table = Gravity_Ops_Forum_Addon::get_instance()->get_form_assignment_table_name();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The table name comes from the add-on.
        $found = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE entity_type = 'board' AND entity_id = %d AND form_type = %s LIMIT 1", $board_id, $type ) );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (bool) $found;
    }

    /**
     * A form, cached for the request.
     *
     * @param int $form_id The form ID.
     * @return array
     */
    private function get_form( $form_id ) {
        if ( !isset( $this->cache['forms'][$form_id] ) ) {
            $form = GFAPI::get_form( $form_id );
            $this->cache['forms'][$form_id] = ( is_array( $form ) ? $form : [
                'id' => $form_id,
            ] );
        }
        return $this->cache['forms'][$form_id];
    }

    /**
     * A source forum's path, such as "Parent > Child".
     *
     * @param array $forums Source forums keyed by ID.
     * @param int   $id     The forum ID.
     * @return string
     */
    private function source_path( $forums, $id ) {
        $names = [];
        $seen = [];
        while ( $id && isset( $forums[$id] ) && !isset( $seen[$id] ) ) {
            $seen[$id] = true;
            array_unshift( $names, wp_strip_all_tags( (string) $forums[$id]['title'] ) );
            $id = (int) $forums[$id]['parent'];
        }
        return implode( ' > ', $names );
    }

}
