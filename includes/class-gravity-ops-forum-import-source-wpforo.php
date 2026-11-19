<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gravity_Ops_Forum_Import_Source_Wpforo
 *
 * Reads one wpForo board stored on this site. It queries wpForo's tables directly, so it keeps
 * working after wpForo is deactivated.
 *
 * wpForo keeps one set of forum, topic and post tables per board: wpforo_forums for board 0 and
 * wpforo_N_forums for board N. IDs repeat across boards, so the source key includes the board.
 * Dates are stored in UTC. A topic's body is its first post. Unapproved (status 1) and private
 * topics and posts are skipped and counted. Content, including wpForo's default attachment links,
 * is carried over as is; attachment files are not copied.
 */
class Gravity_Ops_Forum_Import_Source_Wpforo implements Gravity_Ops_Forum_Import_Source {

	/**
	 * The email wpForo gives guests with no email and the posts of deleted users ("soft" delete).
	 */
	const PLACEHOLDER_EMAIL = '/^anonymous_[a-z0-9.]+@example\.com$/i';

	/**
	 * The board ID.
	 *
	 * @var int
	 */
	private $board;

	/**
	 * The board's title.
	 *
	 * @var string
	 */
	private $title;

	/**
	 * Forums, loaded on first use.
	 *
	 * @var array|null
	 */
	private $forums;

	/**
	 * Build the source for a board.
	 *
	 * @param int    $board The board ID.
	 * @param string $title The board's title.
	 */
	public function __construct( $board, $title = '' ) {
		$this->board = max( 0, (int) $board );
		$this->title = (string) $title;
	}

	/**
	 * Describe the source, with one variant per board that has tables.
	 *
	 * @return array
	 */
	public static function describe() {
		$variants = [];
		$totals   = [
			'forums'  => 0,
			'topics'  => 0,
			'replies' => 0,
		];

		foreach ( self::get_boards() as $board => $title ) {
			$summary    = ( new self( $board, $title ) )->summary();
			$counts     = [
				'forums'  => $summary['forums'],
				'topics'  => $summary['topics'],
				'replies' => $summary['replies'],
			];
			$variants[] = [
				'label'     => self::board_label( $board, $title ),
				'args'      => [
					'type'  => 'wpforo',
					'board' => $board,
				],
				'available' => ( $summary['forums'] + $summary['topics'] ) > 0,
				'counts'    => $counts,
			];
			foreach ( $counts as $key => $count ) {
				$totals[ $key ] += $count;
			}
		}

		return [
			'label'     => 'wpForo on this site',
			'available' => ! empty( array_filter( array_column( $variants, 'available' ) ) ),
			'counts'    => $totals,
			'note'      => 'Reads wpForo forums, topics and posts from this site, one board at a time, even when wpForo is deactivated.',
			'variants'  => $variants,
		];
	}

	/**
	 * Build the source for the board in the arguments.
	 *
	 * @param array $args Source arguments: board (default 0).
	 * @return Gravity_Ops_Forum_Import_Source_Wpforo|WP_Error
	 */
	public static function create( $args ) {
		$board  = is_array( $args ) ? absint( $args['board'] ?? 0 ) : 0;
		$boards = self::get_boards();
		if ( ! isset( $boards[ $board ] ) ) {
			return new WP_Error( 'gofrm_import_wpforo_board', 'wpForo board ' . $board . ' was not found on this site.' . ( $boards ? ' Boards: ' . implode( ', ', array_keys( $boards ) ) . '.' : '' ), [ 'status' => 400 ] );
		}

		return new self( $board, $boards[ $board ] );
	}

	/**
	 * Boards whose tables exist, as board ID => title. A site from before boards existed has board 0 only.
	 *
	 * @return array
	 */
	public static function get_boards() {
		global $wpdb;

		$boards = [];
		$table  = $wpdb->prefix . 'wpforo_boards';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- wpForo's tables are read directly so they work with wpForo deactivated; the table name is built from the site prefix.
		if ( self::table_exists( $table ) ) {
			$rows = $wpdb->get_results( "SELECT boardid, title FROM {$table} ORDER BY boardid ASC", ARRAY_A );
			foreach ( (array) $rows as $row ) {
				$boards[ (int) $row['boardid'] ] = (string) $row['title'];
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! $boards ) {
			$boards[0] = '';
		}

		// A board row can exist before its tables are created.
		foreach ( array_keys( $boards ) as $board ) {
			if ( ! self::table_exists( self::table_name( $board, 'topics' ) ) || ! self::table_exists( self::table_name( $board, 'posts' ) ) || ! self::table_exists( self::table_name( $board, 'forums' ) ) ) {
				unset( $boards[ $board ] );
			}
		}

		return $boards;
	}

	/**
	 * A board table's name: wpforo_<table> for board 0, wpforo_<board>_<table> for other boards.
	 *
	 * @param int    $board The board ID.
	 * @param string $table forums, topics or posts.
	 * @return string
	 */
	public static function table_name( $board, $table ) {
		global $wpdb;

		return $wpdb->prefix . 'wpforo_' . ( (int) $board ? (int) $board . '_' : '' ) . $table;
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $table The table name.
	 * @return bool
	 */
	private static function table_exists( $table ) {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Checks for wpForo's tables.
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		return (string) $found === $table;
	}

	/**
	 * A board's label.
	 *
	 * @param int    $board The board ID.
	 * @param string $title The board's title.
	 * @return string
	 */
	private static function board_label( $board, $title ) {
		$title = wp_strip_all_tags( (string) $title );

		return 'wpForo: ' . ( '' !== $title ? $title . ' (board ' . (int) $board . ')' : 'board ' . (int) $board );
	}

	/**
	 * The source type.
	 *
	 * @return string
	 */
	public function type() {
		return 'wpforo';
	}

	/**
	 * The source fingerprint: the board, since IDs repeat across boards.
	 *
	 * @return string
	 */
	public function key() {
		return 'wpforo:' . $this->board;
	}

	/**
	 * The source label.
	 *
	 * @return string
	 */
	public function label() {
		return self::board_label( $this->board, $this->title );
	}

	/**
	 * The arguments that rebuild this source.
	 *
	 * @return array
	 */
	public function args() {
		return [
			'type'  => 'wpforo',
			'board' => $this->board,
		];
	}

	/**
	 * Author IDs are this site's users.
	 *
	 * @return bool
	 */
	public function trusts_user_ids() {
		return true;
	}

	/**
	 * Nothing to prepare.
	 *
	 * @return true
	 */
	public function prepare() {
		return true;
	}

	/**
	 * Nothing to clean up.
	 *
	 * @param bool $delete_upload Unused.
	 * @return void
	 */
	public function cleanup( $delete_upload ) {
	}

	/**
	 * Counts by type and state. Topics and replies are publish, closed (topics), unapproved or
	 * private; forums are publish, or hidden when disabled in wpForo.
	 *
	 * @return array
	 */
	public function summary() {
		global $wpdb;

		$forums = self::table_name( $this->board, 'forums' );
		$topics = self::table_name( $this->board, 'topics' );
		$posts  = self::table_name( $this->board, 'posts' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are built from the site prefix and an integer board ID.
		$rows = [
			'forum' => $wpdb->get_results( "SELECT CASE WHEN status = 1 THEN 'publish' ELSE 'hidden' END AS state, COUNT(*) AS total FROM {$forums} GROUP BY state", ARRAY_A ),
			'topic' => $wpdb->get_results( "SELECT CASE WHEN private = 1 THEN 'private' WHEN status <> 0 THEN 'unapproved' WHEN closed = 1 THEN 'closed' ELSE 'publish' END AS state, COUNT(*) AS total FROM {$topics} GROUP BY state", ARRAY_A ),
			'reply' => $wpdb->get_results( "SELECT CASE WHEN private = 1 THEN 'private' WHEN status <> 0 THEN 'unapproved' ELSE 'publish' END AS state, COUNT(*) AS total FROM {$posts} WHERE is_first_post = 0 GROUP BY state", ARRAY_A ),
		];
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$counts = [];
		foreach ( $rows as $type => $states ) {
			foreach ( (array) $states as $row ) {
				$counts[ $type ][ $row['state'] ] = (int) $row['total'];
			}
		}

		return Gravity_Ops_Forum_Importer::summarize_statuses( $counts );
	}

	/**
	 * Forums keyed by source ID, with importable topic and reply counts. Categories (is_cat) are
	 * forums whose children hold the topics.
	 *
	 * @return array
	 */
	public function forums() {
		global $wpdb;

		if ( null !== $this->forums ) {
			return $this->forums;
		}

		$forums = self::table_name( $this->board, 'forums' );
		$topics = self::table_name( $this->board, 'topics' );
		$posts  = self::table_name( $this->board, 'posts' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are built from the site prefix and an integer board ID.
		$rows         = $wpdb->get_results( "SELECT forumid, title, slug, description, parentid, is_cat, status FROM {$forums} ORDER BY `order` ASC, forumid ASC", ARRAY_A );
		$topic_counts = $wpdb->get_results( "SELECT forumid, COUNT(*) AS total FROM {$topics} WHERE private = 0 AND status = 0 GROUP BY forumid", ARRAY_A );
		$reply_counts = $wpdb->get_results( "SELECT forumid, COUNT(*) AS total FROM {$posts} WHERE is_first_post = 0 AND private = 0 AND status = 0 GROUP BY forumid", ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$topic_totals = wp_list_pluck( (array) $topic_counts, 'total', 'forumid' );
		$reply_totals = wp_list_pluck( (array) $reply_counts, 'total', 'forumid' );

		$this->forums = [];
		foreach ( (array) $rows as $row ) {
			$id                  = (int) $row['forumid'];
			$this->forums[ $id ] = [
				'id'          => $id,
				'title'       => (string) $row['title'],
				'slug'        => (string) $row['slug'],
				'content'     => (string) $row['description'],
				'status'      => 1 === (int) $row['status'] ? 'publish' : 'hidden',
				'parent'      => (int) $row['parentid'],
				'is_category' => 1 === (int) $row['is_cat'],
				'topics'      => (int) ( $topic_totals[ $id ] ?? 0 ),
				'replies'     => (int) ( $reply_totals[ $id ] ?? 0 ),
			];
		}

		return $this->forums;
	}

	/**
	 * Approved, public topics after a cursor, oldest first. The body comes from the first post.
	 *
	 * @param mixed $cursor [ created, topicid ] of the last item read, or null.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function topics( $cursor, $limit ) {
		global $wpdb;

		[ $date, $id ] = $this->read_cursor( $cursor );
		$topics        = self::table_name( $this->board, 'topics' );
		$posts         = self::table_name( $this->board, 'posts' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are built from the site prefix and an integer board ID.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.topicid, t.forumid, t.userid, t.title, t.created, t.type, t.closed, t.name, t.email, t.tags, p.body, p.modified
				FROM {$topics} t
				LEFT JOIN {$posts} p ON p.postid = t.first_postid
				WHERE t.private = 0 AND t.status = 0 AND ( t.created > %s OR ( t.created = %s AND t.topicid > %d ) )
				ORDER BY t.created ASC, t.topicid ASC
				LIMIT %d",
				$date,
				$date,
				$id,
				max( 1, (int) $limit )
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$items = [];
		foreach ( (array) $rows as $row ) {
			$created = (string) $row['created'];
			$items[] = [
				'id'           => (int) $row['topicid'],
				'forum_src'    => (int) $row['forumid'],
				'title'        => (string) $row['title'],
				'content'      => (string) $row['body'],
				'status'       => 1 === (int) $row['closed'] ? 'closed' : 'publish',
				'author'       => self::author( $row ),
				'date_gmt'     => $created,
				'modified_gmt' => self::valid_date( $row['modified'] ) ? (string) $row['modified'] : $created,
				'closed'       => 1 === (int) $row['closed'],
				'sticky'       => 1 === (int) $row['type'],
				'super_sticky' => false,
				'tags'         => self::split_tags( $row['tags'] ),
				'ip'           => '',
				'cursor'       => [ $created, (int) $row['topicid'] ],
			];
		}

		return $items;
	}

	/**
	 * Approved, public replies (every post but a topic's first) after a cursor, oldest first.
	 *
	 * @param mixed $cursor [ created, postid ] of the last item read, or null.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function replies( $cursor, $limit ) {
		global $wpdb;

		[ $date, $id ] = $this->read_cursor( $cursor );
		$posts         = self::table_name( $this->board, 'posts' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are built from the site prefix and an integer board ID.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT postid, parentid, topicid, userid, body, created, modified, name, email
				FROM {$posts}
				WHERE is_first_post = 0 AND private = 0 AND status = 0 AND ( created > %s OR ( created = %s AND postid > %d ) )
				ORDER BY created ASC, postid ASC
				LIMIT %d",
				$date,
				$date,
				$id,
				max( 1, (int) $limit )
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$items = [];
		foreach ( (array) $rows as $row ) {
			$created = (string) $row['created'];
			$items[] = [
				'id'           => (int) $row['postid'],
				'topic_src'    => (int) $row['topicid'],
				'content'      => (string) $row['body'],
				'author'       => self::author( $row ),
				'date_gmt'     => $created,
				'modified_gmt' => self::valid_date( $row['modified'] ) ? (string) $row['modified'] : $created,
				// parentid is the post replied to; wpForo's root column only caches the same chain.
				'threaded'     => (int) $row['parentid'] > 0,
				'ip'           => '',
				'cursor'       => [ $created, (int) $row['postid'] ],
			];
		}

		return $items;
	}

	/**
	 * Build the normalized author of a topic or post row. Guests have user ID 0 and a name. wpForo
	 * rewrites a deleted user's posts to a guest named "Anonymous <old ID>" with a placeholder email,
	 * which is dropped so it never matches a user.
	 *
	 * @param array $row The row: userid, name, email.
	 * @return array
	 */
	public static function author( $row ) {
		$email = trim( (string) ( $row['email'] ?? '' ) );

		return [
			'id'    => (int) ( $row['userid'] ?? 0 ),
			'login' => '',
			'email' => preg_match( self::PLACEHOLDER_EMAIL, $email ) ? '' : $email,
			'name'  => trim( (string) ( $row['name'] ?? '' ) ),
		];
	}

	/**
	 * Split wpForo's comma-separated topic tags.
	 *
	 * @param mixed $tags The tags column.
	 * @return string[]
	 */
	public static function split_tags( $tags ) {
		$list = preg_split( '/[,،]/u', (string) $tags );

		return array_values( array_unique( array_filter( array_map( 'trim', is_array( $list ) ? $list : [] ), 'strlen' ) ) );
	}

	/**
	 * Read a [ date, id ] cursor.
	 *
	 * @param mixed $cursor The cursor.
	 * @return array
	 */
	private function read_cursor( $cursor ) {
		return [
			is_array( $cursor ) ? (string) ( $cursor[0] ?? '' ) : '',
			is_array( $cursor ) ? (int) ( $cursor[1] ?? 0 ) : 0,
		];
	}

	/**
	 * Whether a MySQL date is set.
	 *
	 * @param mixed $date The date.
	 * @return bool
	 */
	private static function valid_date( $date ) {
		return is_string( $date ) && '' !== $date && ! str_starts_with( $date, '0000-00-00' );
	}
}
