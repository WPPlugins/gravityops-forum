<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface Gravity_Ops_Forum_Import_Source
 *
 * A place forum content is imported from. Each adapter turns its source into the same normalized
 * arrays, so the importer, the mapping screen and the idempotency keys do not depend on the source.
 *
 * Normalized forum:  id, title, slug, content, status, parent, is_category, topics, replies.
 * Normalized topic:  id, forum_src, title, content, status, author, date_gmt, modified_gmt, closed,
 *                    sticky, super_sticky, tags, ip, cursor.
 * Normalized reply:  id, topic_src, content, author, date_gmt, modified_gmt, threaded, ip, cursor.
 * Normalized author: id (trusted only when trusts_user_ids() is true), login, email, name.
 *
 * Topics and replies are returned oldest first. Each item carries the cursor that resumes after it.
 */
interface Gravity_Ops_Forum_Import_Source {

	/**
	 * Describe the source for the source list, without reading content. A source with several
	 * parts (such as wpForo boards) adds "variants": one { label, args, available, counts } per
	 * part, where args are the arguments create() takes to select that part.
	 *
	 * @return array{label: string, available: bool, counts: array, note: string, variants?: array}
	 */
	public static function describe();

	/**
	 * Build the source from validated job arguments.
	 *
	 * @param array $args Source arguments, as returned by args().
	 * @return Gravity_Ops_Forum_Import_Source|WP_Error
	 */
	public static function create( $args );

	/**
	 * The source type, such as "bbpress".
	 *
	 * @return string
	 */
	public function type();

	/**
	 * A stable fingerprint of the source, used in idempotency keys. Valid after prepare().
	 *
	 * @return string
	 */
	public function key();

	/**
	 * A label for screens and reports.
	 *
	 * @return string
	 */
	public function label();

	/**
	 * The arguments that rebuild this source in a later request.
	 *
	 * @return array
	 */
	public function args();

	/**
	 * Whether author user IDs refer to users of this site.
	 *
	 * @return bool
	 */
	public function trusts_user_ids();

	/**
	 * Do any one-time work before reading, such as parsing an export file.
	 *
	 * @return true|WP_Error
	 */
	public function prepare();

	/**
	 * Counts of importable content, and of skipped content by type and status.
	 *
	 * @return array{forums: int, topics: int, replies: int, skipped: array}
	 */
	public function summary();

	/**
	 * Importable forums keyed by source ID.
	 *
	 * @return array
	 */
	public function forums();

	/**
	 * Importable topics after a cursor, oldest first.
	 *
	 * @param mixed $cursor A cursor from an earlier item, or null to start.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function topics( $cursor, $limit );

	/**
	 * Importable replies after a cursor, oldest first.
	 *
	 * @param mixed $cursor A cursor from an earlier item, or null to start.
	 * @param int   $limit  The most items to return.
	 * @return array
	 */
	public function replies( $cursor, $limit );

	/**
	 * Remove working files made by prepare().
	 *
	 * @param bool $delete_upload Whether to delete an uploaded source file as well.
	 * @return void
	 */
	public function cleanup( $delete_upload );
}
