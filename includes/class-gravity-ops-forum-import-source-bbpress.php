<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gravity_Ops_Forum_Import_Source_Bbpress
 *
 * Reads bbPress content stored on this site. It queries the posts tables directly, so it keeps
 * working after bbPress is deactivated and its post types and statuses are no longer registered.
 */
class Gravity_Ops_Forum_Import_Source_Bbpress implements Gravity_Ops_Forum_Import_Source {

	/**
	 * Sticky topic IDs, loaded on first use.
	 *
	 * @var array|null
	 */
	private $sticky;

	/**
	 * Super sticky topic IDs, loaded on first use.
	 *
	 * @var array|null
	 */
	private $super_sticky;

	/**
	 * Forums, loaded on first use.
	 *
	 * @var array|null
	 */
	private $forums;

	/**
	 * Describe the source for the source list.
	 *
	 * @return array
	 */
	public static function describe() {
		$summary = ( new self() )->summary();

		return [
			'label'     => 'bbPress on this site',
			'available' => ( $summary['forums'] + $summary['topics'] ) > 0,
			'counts'    => [
				'forums'  => $summary['forums'],
				'topics'  => $summary['topics'],
				'replies' => $summary['replies'],
			],
			'note'      => 'Reads bbPress forums, topics and replies from this site, even when bbPress is deactivated.',
		];
	}

	/**
	 * Build the source.
	 *
	 * @param array $args Source arguments.
	 * @return Gravity_Ops_Forum_Import_Source_Bbpress
	 */
	public static function create( $args ) {
		return new self();
	}

	/**
	 * The source type.
	 *
	 * @return string
	 */
	public function type() {
		return 'bbpress';
	}

	/**
	 * The source fingerprint: this site.
	 *
	 * @return string
	 */
	public function key() {
		return 'bbpress:' . get_current_blog_id();
	}

	/**
	 * The source label.
	 *
	 * @return string
	 */
	public function label() {
		return 'bbPress on this site';
	}

	/**
	 * The arguments that rebuild this source.
	 *
	 * @return array
	 */
	public function args() {
		return [ 'type' => 'bbpress' ];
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
	 * Counts by type and status.
	 *
	 * @return array
	 */
	public function summary() {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- bbPress content is read directly so it works with bbPress deactivated.
		$rows = $wpdb->get_results( "SELECT post_type, post_status, COUNT(*) AS total FROM {$wpdb->posts} WHERE post_type IN ('forum','topic','reply') GROUP BY post_type, post_status", ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		$counts = [];
		foreach ( (array) $rows as $row ) {
			$counts[ $row['post_type'] ][ $row['post_status'] ] = (int) $row['total'];
		}

		return Gravity_Ops_Forum_Importer::summarize_statuses( $counts );
	}

	/**
	 * Importable forums keyed by source ID, with topic and reply counts.
	 *
	 * @return array
	 */
	public function forums() {
		global $wpdb;

		if ( null !== $this->forums ) {
			return $this->forums;
		}

		$statuses = Gravity_Ops_Forum_Importer::IMPORTED_STATUSES;
		$forum_in = $this->in_list( $statuses['forum'] );
		$topic_in = $this->in_list( $statuses['topic'] );
		$reply_in = $this->in_list( $statuses['reply'] );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Status lists are fixed literals escaped by in_list().
		$rows         = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_name, p.post_content, p.post_status, p.post_parent, m.meta_value AS forum_type
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_bbp_forum_type'
			WHERE p.post_type = 'forum' AND p.post_status IN ($forum_in)
			ORDER BY p.menu_order ASC, p.ID ASC",
			ARRAY_A
		);
		$topic_counts = $wpdb->get_results(
			"SELECT COALESCE(NULLIF(m.meta_value, ''), p.post_parent) AS forum_id, COUNT(*) AS total
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_bbp_forum_id'
			WHERE p.post_type = 'topic' AND p.post_status IN ($topic_in)
			GROUP BY forum_id",
			ARRAY_A
		);
		$reply_counts = $wpdb->get_results(
			"SELECT m.meta_value AS forum_id, COUNT(*) AS total
			FROM $wpdb->posts p
			INNER JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_bbp_forum_id'
			WHERE p.post_type = 'reply' AND p.post_status IN ($reply_in)
			GROUP BY forum_id",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$topics  = wp_list_pluck( (array) $topic_counts, 'total', 'forum_id' );
		$replies = wp_list_pluck( (array) $reply_counts, 'total', 'forum_id' );

		$this->forums = [];
		foreach ( (array) $rows as $row ) {
			$id                  = (int) $row['ID'];
			$this->forums[ $id ] = [
				'id'          => $id,
				'title'       => (string) $row['post_title'],
				'slug'        => (string) $row['post_name'],
				'content'     => (string) $row['post_content'],
				'status'      => (string) $row['post_status'],
				'parent'      => (int) $row['post_parent'],
				'is_category' => 'category' === $row['forum_type'],
				'topics'      => (int) ( $topics[ $id ] ?? 0 ),
				'replies'     => (int) ( $replies[ $id ] ?? 0 ),
			];
		}

		return $this->forums;
	}

	/**
	 * Importable topics after a cursor, oldest first.
	 *
	 * @param mixed $cursor [ date, id ] of the last item read, or null.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function topics( $cursor, $limit ) {
		$rows = $this->read_posts( 'topic', $cursor, $limit );
		if ( empty( $rows ) ) {
			return [];
		}

		$ids    = array_map( 'intval', wp_list_pluck( $rows, 'ID' ) );
		$meta   = $this->get_meta( $ids, [ '_bbp_forum_id', '_bbp_anonymous_name', '_bbp_anonymous_email', '_bbp_author_ip' ] );
		$tags   = $this->get_tags( $ids );
		$sticky = $this->get_sticky_ids();
		$super  = $this->get_super_sticky_ids();
		$items  = [];

		foreach ( $rows as $row ) {
			$id       = (int) $row['ID'];
			$forum_id = (int) ( $meta[ $id ]['_bbp_forum_id'] ?? 0 );
			$date     = $this->gmt_date( $row );
			$items[]  = [
				'id'           => $id,
				'forum_src'    => $forum_id ?: (int) $row['post_parent'],
				'title'        => (string) $row['post_title'],
				'content'      => (string) $row['post_content'],
				'status'       => (string) $row['post_status'],
				'author'       => $this->author( $row, $meta[ $id ] ?? [] ),
				'date_gmt'     => $date,
				'modified_gmt' => $this->valid_date( $row['post_modified_gmt'] ) ? (string) $row['post_modified_gmt'] : $date,
				'closed'       => 'closed' === $row['post_status'],
				'sticky'       => isset( $sticky[ $id ] ) || isset( $super[ $id ] ),
				'super_sticky' => isset( $super[ $id ] ),
				'tags'         => $tags[ $id ] ?? [],
				'ip'           => (string) ( $meta[ $id ]['_bbp_author_ip'] ?? '' ),
				'cursor'       => [ (string) $row['post_date_gmt'], $id ],
			];
		}

		return $items;
	}

	/**
	 * Importable replies after a cursor, oldest first.
	 *
	 * @param mixed $cursor [ date, id ] of the last item read, or null.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function replies( $cursor, $limit ) {
		$rows = $this->read_posts( 'reply', $cursor, $limit );
		if ( empty( $rows ) ) {
			return [];
		}

		$ids   = array_map( 'intval', wp_list_pluck( $rows, 'ID' ) );
		$meta  = $this->get_meta( $ids, [ '_bbp_topic_id', '_bbp_reply_to', '_bbp_anonymous_name', '_bbp_anonymous_email', '_bbp_author_ip' ] );
		$items = [];

		foreach ( $rows as $row ) {
			$id       = (int) $row['ID'];
			$topic_id = (int) ( $meta[ $id ]['_bbp_topic_id'] ?? 0 );
			$date     = $this->gmt_date( $row );
			$items[]  = [
				'id'           => $id,
				'topic_src'    => $topic_id ?: (int) $row['post_parent'],
				'content'      => (string) $row['post_content'],
				'author'       => $this->author( $row, $meta[ $id ] ?? [] ),
				'date_gmt'     => $date,
				'modified_gmt' => $this->valid_date( $row['post_modified_gmt'] ) ? (string) $row['post_modified_gmt'] : $date,
				'threaded'     => ! empty( $meta[ $id ]['_bbp_reply_to'] ),
				'ip'           => (string) ( $meta[ $id ]['_bbp_author_ip'] ?? '' ),
				'cursor'       => [ (string) $row['post_date_gmt'], $id ],
			];
		}

		return $items;
	}

	/**
	 * Read one page of topics or replies with a keyset cursor on ( post_date_gmt, ID ).
	 *
	 * @param string $type   topic or reply.
	 * @param mixed  $cursor [ date, id ] or null.
	 * @param int    $limit  Page size.
	 * @return array
	 */
	private function read_posts( $type, $cursor, $limit ) {
		global $wpdb;

		$date     = is_array( $cursor ) ? (string) ( $cursor[0] ?? '' ) : '';
		$id       = is_array( $cursor ) ? (int) ( $cursor[1] ?? 0 ) : 0;
		$statuses = $this->in_list( Gravity_Ops_Forum_Importer::IMPORTED_STATUSES[ $type ] );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Status list is a fixed literal escaped by in_list().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_content, post_status, post_parent, post_author, post_date, post_date_gmt, post_modified_gmt
				FROM {$wpdb->posts}
				WHERE post_type = %s AND post_status IN ($statuses) AND ( post_date_gmt > %s OR ( post_date_gmt = %s AND ID > %d ) )
				ORDER BY post_date_gmt ASC, ID ASC
				LIMIT %d",
				$type,
				$date,
				$date,
				$id,
				max( 1, (int) $limit )
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return (array) $rows;
	}

	/**
	 * Read selected post meta for a set of posts in one query.
	 *
	 * @param int[]    $ids  Post IDs.
	 * @param string[] $keys Meta keys.
	 * @return array post ID => [ key => value ].
	 */
	private function get_meta( $ids, $keys ) {
		global $wpdb;

		$id_list  = implode( ',', array_map( 'intval', $ids ) );
		$key_list = $this->in_list( $keys );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IDs are cast to int and keys are fixed literals escaped by in_list().
		$rows = $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($id_list) AND meta_key IN ($key_list)", ARRAY_A );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$meta = [];
		foreach ( (array) $rows as $row ) {
			$meta[ (int) $row['post_id'] ][ $row['meta_key'] ] = $row['meta_value'];
		}

		return $meta;
	}

	/**
	 * Read topic tag names for a set of topics, without needing the taxonomy to be registered.
	 *
	 * @param int[] $ids Topic IDs.
	 * @return array topic ID => string[].
	 */
	private function get_tags( $ids ) {
		global $wpdb;

		$id_list = implode( ',', array_map( 'intval', $ids ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- IDs are cast to int.
		$rows = $wpdb->get_results(
			"SELECT tr.object_id, t.name
			FROM $wpdb->term_relationships tr
			INNER JOIN $wpdb->term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'topic-tag'
			INNER JOIN $wpdb->terms t ON t.term_id = tt.term_id
			WHERE tr.object_id IN ($id_list)
			ORDER BY t.name ASC",
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$tags = [];
		foreach ( (array) $rows as $row ) {
			$tags[ (int) $row['object_id'] ][] = (string) $row['name'];
		}

		return $tags;
	}

	/**
	 * Per-forum sticky topic IDs from every forum's _bbp_sticky_topics meta.
	 *
	 * @return array topic ID => true.
	 */
	private function get_sticky_ids() {
		global $wpdb;

		if ( null !== $this->sticky ) {
			return $this->sticky;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Read directly so it works with bbPress deactivated.
		$values = $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_bbp_sticky_topics'" );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		$this->sticky = [];
		foreach ( $values as $value ) {
			foreach ( Gravity_Ops_Forum_Importer::unserialize_ids( $value ) as $id ) {
				$this->sticky[ $id ] = true;
			}
		}

		return $this->sticky;
	}

	/**
	 * Super sticky topic IDs from the bbPress option.
	 *
	 * @return array topic ID => true.
	 */
	private function get_super_sticky_ids() {
		if ( null === $this->super_sticky ) {
			$ids                = get_option( '_bbp_super_sticky_topics', [] );
			$this->super_sticky = array_fill_keys( array_filter( array_map( 'intval', is_array( $ids ) ? $ids : [] ) ), true );
		}

		return $this->super_sticky;
	}

	/**
	 * Build the normalized author of a post.
	 *
	 * @param array $row  The post row.
	 * @param array $meta The post's meta.
	 * @return array
	 */
	private function author( $row, $meta ) {
		return [
			'id'    => (int) $row['post_author'],
			'login' => '',
			'email' => (string) ( $meta['_bbp_anonymous_email'] ?? '' ),
			'name'  => (string) ( $meta['_bbp_anonymous_name'] ?? '' ),
		];
	}

	/**
	 * The post's GMT date, derived from its local date when the GMT column is empty.
	 *
	 * @param array $row The post row.
	 * @return string
	 */
	private function gmt_date( $row ) {
		if ( $this->valid_date( $row['post_date_gmt'] ) ) {
			return (string) $row['post_date_gmt'];
		}

		return get_gmt_from_date( (string) $row['post_date'] );
	}

	/**
	 * Whether a MySQL date is set.
	 *
	 * @param mixed $date The date.
	 * @return bool
	 */
	private function valid_date( $date ) {
		return is_string( $date ) && '' !== $date && ! str_starts_with( $date, '0000-00-00' );
	}

	/**
	 * Build a quoted SQL list from fixed strings.
	 *
	 * @param string[] $values The values.
	 * @return string
	 */
	private function in_list( $values ) {
		return implode( ',', array_map( static fn( $value ) => "'" . esc_sql( (string) $value ) . "'", $values ) );
	}
}
