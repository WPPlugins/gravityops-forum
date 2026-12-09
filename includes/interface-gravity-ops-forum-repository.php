<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Interface Gravity_Ops_Forum_Repository
 *
 * Defines the contract for all forum data storage engines.
 */
interface Gravity_Ops_Forum_Repository {

	/**
	 * Get the forum hierarchy.
	 *
	 * @param int $board_id The board ID.
	 * @return array
	 */
	public function get_forum_tree( $board_id );

	/**
	 * Get a single forum by its slug.
	 *
	 * @param string $slug The forum slug.
	 * @return array|null
	 */
	public function get_forum_by_slug( $slug );

	/**
	 * Get a single forum by its ID.
	 *
	 * @param int $forum_id The forum ID.
	 * @return array|null
	 */
	public function get_forum_by_id( $forum_id );

	/**
	 * Get topics for a specific forum.
	 *
	 * @param int   $forum_id The forum ID.
	 * @param array $args     Query arguments.
	 * @return array
	 */
	public function get_topics( $forum_id, $args = [] );

	/**
	 * Count topics for a specific forum.
	 *
	 * @param int   $forum_id The forum ID.
	 * @param array $args     Query arguments.
	 * @return int
	 */
	public function count_topics( $forum_id, $args = [] );

	/**
	 * Get a single topic.
	 *
	 * @param int $topic_id The topic ID.
	 * @return array|null
	 */
	public function get_topic( $topic_id );

	/**
	 * Get a single post (reply).
	 *
	 * @param int $post_id The post ID.
	 * @return array|null
	 */
	public function get_post( $post_id );

	/**
	 * Get posts (replies) for a topic.
	 *
	 * @param int   $topic_id The topic ID.
	 * @param array $args     Query arguments.
	 * @return array
	 */
	public function get_posts( $topic_id, $args = [] );

	/**
	 * Get topics for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments. 'forum_id' (an ID or list of IDs) limits the query to those forums.
	 * @return array
	 */
	public function get_user_topics( $user_id, $args = [] );

	/**
	 * Get posts (replies) for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments. 'forum_id' (an ID or list of IDs) limits the query to those forums.
	 * @return array
	 */
	public function get_user_posts( $user_id, $args = [] );

	/**
	 * Count topics for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments. 'forum_id' (an ID or list of IDs) limits the query to those forums.
	 * @return int
	 */
	public function count_user_topics( $user_id, $args = [] );

	/**
	 * Count posts (replies) for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments. 'forum_id' (an ID or list of IDs) limits the query to those forums.
	 * @return int
	 */
	public function count_user_posts( $user_id, $args = [] );

	/**
	 * Create a topic from a Gravity Forms entry.
	 *
	 * @param array $entry     The entry data.
	 * @param array $form      The form data.
	 * @param array $feed_meta Optional feed meta mapping.
	 * @param array $args      Optional. 'skip_permissions' (bool) skips the forum ACL check; only for
	 *                         trusted server-side callers that have checked capabilities themselves.
	 * @return int|WP_Error
	 */
	public function create_topic_from_entry( $entry, $form, $feed_meta = [], $args = [] );

	/**
	 * Create a post from a Gravity Forms entry.
	 *
	 * @param array $entry     The entry data.
	 * @param array $form      The form data.
	 * @param array $feed_meta Optional feed meta mapping.
	 * @param array $args      Optional. 'skip_permissions' (bool) skips the forum ACL and locked-topic
	 *                         checks; only for trusted server-side callers that have checked capabilities
	 *                         themselves. 'last_post_at' sets the topic's last post time: absent or null
	 *                         writes the current site time, a string is written as given, false skips it.
	 * @return int|WP_Error
	 */
	public function create_post_from_entry( $entry, $form, $feed_meta = [], $args = [] );

	/**
	 * Set a topic's last post time from its latest active reply, or from the topic itself.
	 *
	 * @param int $topic_id The topic ID.
	 * @return bool
	 */
	public function refresh_topic_last_post_at( $topic_id );

	/**
	 * Capture forum or topic context from the current request and save it to entry meta.
	 *
	 * @param array $entry The entry data.
	 * @param array $form  The form data.
	 * @return void
	 */
	public function maybe_capture_request_context( $entry, $form );

	/**
	 * Update a forum entity (topic/post) from a Gravity Forms entry.
	 *
	 * @param array $entry The entry data.
	 * @param array $form  The form data.
	 * @return bool
	 */
	public function update_entity_from_entry( $entry, $form );

	/**
	 * Soft delete an entity.
	 *
	 * @param int    $entity_id The entity ID.
	 * @param string $type      The entity type (topic/post).
	 * @return bool
	 */
	public function soft_delete_entity( $entity_id, $type );

	/**
	 * Update the content of a post (topic or reply).
	 *
	 * @param int    $entry_id The entry ID.
	 * @param string $content  The new content.
	 * @param int    $field_id The field ID where content is stored.
	 * @return bool|WP_Error
	 */
	public function update_post_content( $entry_id, $content, $field_id );

	/**
	 * Get all boards.
	 *
	 * @return array
	 */
	public function get_boards();

	/**
	 * Get a single board.
	 *
	 * @param int $id The board ID.
	 * @return array|null
	 */
	public function get_board( $id );

	/**
	 * Save a board.
	 *
	 * @param array $data The board data.
	 * @return int|bool
	 */
	public function save_board( $data );

	/**
	 * Delete a board.
	 *
	 * @param int $id The board ID.
	 * @return bool
	 */
	public function delete_board( $id );

	/**
	 * Get all forums, optionally filtered by board.
	 *
	 * @param int $board_id Optional board ID.
	 * @return array
	 */
	public function get_forums( $board_id = 0 );

	/**
	 * Save a forum.
	 *
	 * @param array $data The forum data.
	 * @return int|bool
	 */
	public function save_forum( $data );

	/**
	 * Delete a forum.
	 *
	 * @param int $id The forum ID.
	 * @return bool
	 */
	public function delete_forum( $id );

	/**
	 * Get all access sets, built-in sets first, then by name.
	 *
	 * Each set is normalized: id, slug, name, is_builtin, all_forums, permissions (the five built-in
	 * permissions as booleans), audience_keys (every other enabled key) and caps_json.
	 *
	 * @return array
	 */
	public function get_access_sets();

	/**
	 * Get a single access set, normalized like get_access_sets().
	 *
	 * @param int $id The access set ID.
	 * @return array|null
	 */
	public function get_access_set( $id );

	/**
	 * Get a single access set by its slug, normalized like get_access_sets().
	 *
	 * @param string $slug The access set slug.
	 * @return array|null
	 */
	public function get_access_set_by_slug( $slug );

	/**
	 * Validate access set input without saving it.
	 *
	 * @param array $data    Input: name, slug?, permissions, audience_keys?, all_forums?.
	 * @param int   $id      The set being updated, or 0 to create one.
	 * @param array $options 'allow_premium' (bool): whether audience keys and all_forums may change.
	 * @return array|WP_Error Normalized values.
	 */
	public function validate_access_set( $data, $id = 0, $options = [] );

	/**
	 * Create or update an access set.
	 *
	 * @param array $data    Input: id? (update when set), name, slug?, permissions, audience_keys?, all_forums?.
	 * @param array $options 'allow_premium' (bool), set by the caller from the plan check.
	 * @return int|WP_Error The access set ID.
	 */
	public function save_access_set( $data, $options = [] );

	/**
	 * Delete an access set and its role mappings. Refused for built-in sets and sets forums use.
	 *
	 * @param int $id The access set ID.
	 * @return true|WP_Error
	 */
	public function delete_access_set( $id );

	/**
	 * Get the forums and roles that use an access set.
	 *
	 * @param int $id The access set ID.
	 * @return array{forums: array<int,array{id:int,name:string,board_id:int,as:string}>, roles: string[]}
	 */
	public function get_access_set_usage( $id );

	/**
	 * Remove a role's access set mapping.
	 *
	 * @param string $role The WP role, or "anonymous".
	 * @return bool
	 */
	public function unmap_role( $role );

	/**
	 * Get every role's mapped access set.
	 *
	 * @return array<string,int> Role => access set ID.
	 */
	public function get_role_access_map();

	/**
	 * Check if any of the roles have access to the access set.
	 *
	 * @param array $roles     The WP roles.
	 * @param int   $access_id The access set ID.
	 * @return bool
	 */
	public function check_user_role_access( $roles, $access_id );

	/**
	 * Map a WP role to an access set, replacing the role's current mapping.
	 *
	 * @param string $role      The WP role, or "anonymous" for visitors.
	 * @param int    $access_id The access set ID.
	 * @return true|WP_Error
	 */
	public function map_role_to_access( $role, $access_id );

	/**
	 * Get all access sets mapped to specific roles.
	 *
	 * @param array $roles The WP roles.
	 * @return array
	 */
	public function get_user_access_sets( $roles );

	/**
	 * Get roles mapped to an access set.
	 *
	 * @param int $access_id The access set ID.
	 * @return array
	 */
	public function get_mapped_roles( $access_id );

	/**
	 * Lock a topic.
	 *
	 * @param int  $topic_id           The topic ID.
	 * @param bool $is_locked          Whether it should be locked.
	 * @param bool $locked_by_moderator Whether it was locked by a moderator.
	 * @return bool
	 */
	public function lock_topic( $topic_id, $is_locked = true, $locked_by_moderator = false );

	/**
	 * Move a topic and its replies to another forum.
	 *
	 * @param int $topic_id The topic ID.
	 * @param int $forum_id The forum to move it to.
	 * @return bool Whether the topic was moved.
	 */
	public function move_topic( $topic_id, $forum_id );

	/**
	 * Sticky a topic.
	 *
	 * @param int  $topic_id  The topic ID.
	 * @param bool $is_sticky Whether it should be sticky.
	 * @return bool
	 */
	public function sticky_topic( $topic_id, $is_sticky = true );

	/**
	 * Get topic counts for all forums.
	 *
	 * @return array Associative array of forum_id => topic_count.
	 */
	public function get_forum_topic_counts();

	/**
	 * Get overall forum stats.
	 *
	 * @return array
	 */
	public function get_forum_stats();
}
