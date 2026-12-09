<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class Gravity_Ops_Forum_Entry_Repository
 *
 * Implementation of the forum repository using Gravity Forms entries.
 */
class Gravity_Ops_Forum_Entry_Repository implements Gravity_Ops_Forum_Repository {

	/**
	 * The most audience keys one access set may hold.
	 *
	 * @var int
	 */
	const MAX_AUDIENCE_KEYS = 5;

	/**
	 * Get the forum hierarchy.
	 *
	 * @param int $board_id The board ID.
	 * @return array
	 */
	public function get_forum_tree( $board_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		$where = 'WHERE 1=1';
		if ( $board_id ) {
			$where .= $wpdb->prepare( ' AND board_id = %d', $board_id );
		}

		if ( ! is_admin() && ! current_user_can( 'manage_options' ) ) {
			$where .= " AND status IN ('active', 'private')";
		}

		if ( $board_id ) {
			return $wpdb->get_results( "SELECT * FROM {$addon->get_forum_table_name()} $where ORDER BY sort_order ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		$board_where = ( ! is_admin() && ! current_user_can( 'manage_options' ) ) ? "WHERE status IN ('active', 'private')" : '';
		return $wpdb->get_results( "SELECT * FROM {$addon->get_board_table_name()} $board_where ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get a single forum by its slug.
	 *
	 * @param string $slug The forum slug.
	 * @return array|null
	 */
	public function get_forum_by_slug( $slug ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		$query = $wpdb->prepare( "SELECT * FROM {$addon->get_forum_table_name()} WHERE slug = %s", $slug ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! is_admin() && ! current_user_can( 'manage_options' ) ) {
			$query .= " AND status IN ('active', 'private', 'hidden')";
		}
		$query .= ' ORDER BY id ASC LIMIT 1';

		$result = $wpdb->get_row( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return $result ?: null;
	}

	/**
	 * Get a single forum by its ID.
	 *
	 * @param int $forum_id The forum ID.
	 * @return array|null
	 */
	public function get_forum_by_id( $forum_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		$query = $wpdb->prepare( "SELECT * FROM {$addon->get_forum_table_name()} WHERE id = %d", $forum_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! is_admin() && ! current_user_can( 'manage_options' ) ) {
			$query .= " AND status IN ('active', 'private', 'hidden')";
		}

		$result = $wpdb->get_row( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		return $result ?: null;
	}

	/**
	 * Get topics for a specific forum.
	 *
	 * @param int   $forum_id The forum ID.
	 * @param array $args     Query arguments.
	 * @return array
	 */
	public function get_topics( $forum_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'topic' );

		if ( empty( $form_ids ) ) {
			return [];
		}

		$search_criteria = $this->build_topic_search_criteria( $forum_id, $args );

		$per_page = isset( $args['per_page'] ) ? (int) $args['per_page'] : 20;
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );

		// Sticky priority depends on entry meta, so we sort globally before slicing.
		$entries = $this->get_all_entries_in_batches( $form_ids, $search_criteria );

		if ( ! empty( $entries ) && is_array( $entries ) ) {
			usort(
				$entries,
				function ( $a, $b ) {
					$a_sticky = (int) gform_get_meta( $a['id'], Gravity_Ops_Forum_Addon::PREFIX . 'is_sticky' );
					$b_sticky = (int) gform_get_meta( $b['id'], Gravity_Ops_Forum_Addon::PREFIX . 'is_sticky' );
					if ( $a_sticky !== $b_sticky ) {
						return $b_sticky <=> $a_sticky;
					}
					return $b['id'] <=> $a['id']; // Default sort by ID desc
				}
			);
		}

		if ( 0 !== $per_page ) {
			$per_page = max( 1, $per_page );
			$offset   = ( $page - 1 ) * $per_page;
			$entries  = array_slice( $entries, $offset, $per_page );
		}

		return $entries;
	}

	/**
	 * Count topics for a specific forum.
	 *
	 * @param int   $forum_id The forum ID.
	 * @param array $args     Query arguments.
	 * @return int
	 */
	public function count_topics( $forum_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'topic' );

		if ( empty( $form_ids ) ) {
			return 0;
		}

		$search_criteria = $this->build_topic_search_criteria( $forum_id, $args );
		$count           = GFAPI::count_entries( $form_ids, $search_criteria );

		return is_wp_error( $count ) ? 0 : $count;
	}

	/**
	 * Get a single topic.
	 *
	 * @param int $topic_id The topic ID.
	 * @return array|null
	 */
	public function get_topic( $topic_id ) {
		$entry = GFAPI::get_entry( $topic_id );
		if ( ! is_array( $entry ) || 'active' !== rgar( $entry, 'status' ) ) {
			return null;
		}

		// Ensure it is a topic and has the correct meta flag.
		$is_topic = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_topic' );
		if ( 1 !== $is_topic ) {
			return null;
		}

		// Verify forum existence.
		$forum_id = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
		if ( ! $this->get_forum_by_id( $forum_id ) ) {
			return null;
		}

		// Verify it's a topic from form assignments.
		$topic_form_ids = $this->get_form_ids_by_type( 'topic' );
		if ( ! in_array( (int) $entry['form_id'], $topic_form_ids, true ) ) {
			return null;
		}

		return $entry;
	}

	/**
	 * Get a single post (reply).
	 *
	 * @param int $post_id The post ID.
	 * @return array|null
	 */
	public function get_post( $post_id ) {
		$entry = GFAPI::get_entry( $post_id );
		if ( ! is_array( $entry ) || 'active' !== rgar( $entry, 'status' ) ) {
			return null;
		}

		// Ensure it is a post and has the correct meta flag.
		$is_post = (int) gform_get_meta( $post_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_post' );
		if ( 1 !== $is_post ) {
			return null;
		}

		// Verify forum existence.
		$forum_id = (int) gform_get_meta( $post_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
		if ( ! $this->get_forum_by_id( $forum_id ) ) {
			return null;
		}

		// Verify it's a post from form assignments.
		$reply_form_ids = $this->get_form_ids_by_type( 'reply' );
		if ( ! in_array( (int) $entry['form_id'], $reply_form_ids, true ) ) {
			return null;
		}

		return $entry;
	}

	/**
	 * Get posts (replies) for a topic.
	 *
	 * @param int   $topic_id The topic ID.
	 * @param array $args     Query arguments.
	 * @return array
	 */
	public function get_posts( $topic_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'reply' );

		if ( empty( $form_ids ) ) {
			return [];
		}

		$search_criteria = [
			'status'        => 'active',
			'field_filters' => [
				[
					'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'topic_id',
					'value' => $topic_id,
				],
				[
					'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_post',
					'value' => 1,
				],
			],
		];

		$per_page = $args['per_page'] ?? 0;

		if ( 0 === (int) $per_page ) {
			return $this->get_all_entries_in_batches( $form_ids, $search_criteria );
		}

		$page   = $args['page'] ?? 1;
		$paging = [
			'page_size' => $per_page,
			'offset'    => ( $page - 1 ) * $per_page,
		];

		return GFAPI::get_entries( $form_ids, $search_criteria, null, $paging );
	}

	/**
	 * Get topics for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments.
	 * @return array
	 */
	public function get_user_topics( $user_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'topic' );

		// Only include topics from valid forums.
		$args['forum_id'] = $this->get_user_query_forum_ids( $args );
		if ( empty( $args['forum_id'] ) ) {
			return [];
		}

		$args['is_topic'] = 1;

		return $this->get_entries( $form_ids, $user_id, $args );
	}

	/**
	 * Get posts (replies) for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments.
	 * @return array
	 */
	public function get_user_posts( $user_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'reply' );

		// Only include posts from valid forums.
		$args['forum_id'] = $this->get_user_query_forum_ids( $args );
		if ( empty( $args['forum_id'] ) ) {
			return [];
		}

		$args['is_post'] = 1;

		return $this->get_entries( $form_ids, $user_id, $args );
	}

	/**
	 * Count topics for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments.
	 * @return int
	 */
	public function count_user_topics( $user_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'topic' );

		$args['forum_id'] = $this->get_user_query_forum_ids( $args );
		if ( empty( $args['forum_id'] ) ) {
			return 0;
		}

		$args['is_topic'] = 1;

		return $this->count_entries( $form_ids, $user_id, $args );
	}

	/**
	 * Count posts (replies) for a specific user.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $args    Query arguments.
	 * @return int
	 */
	public function count_user_posts( $user_id, $args = [] ) {
		$form_ids = $this->get_form_ids_by_type( 'reply' );

		$args['forum_id'] = $this->get_user_query_forum_ids( $args );
		if ( empty( $args['forum_id'] ) ) {
			return 0;
		}

		$args['is_post'] = 1;

		return $this->count_entries( $form_ids, $user_id, $args );
	}

	/**
	 * Get the forum IDs a per-user query may read.
	 *
	 * A caller-supplied 'forum_id' (an ID or a list of IDs) narrows the valid forums; it never adds to them.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	private function get_user_query_forum_ids( $args ) {
		$forum_ids = wp_list_pluck( $this->get_forums(), 'id' );
		if ( ! isset( $args['forum_id'] ) ) {
			return $forum_ids;
		}

		return array_values( array_intersect( $forum_ids, array_map( 'strval', (array) $args['forum_id'] ) ) );
	}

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
	public function create_topic_from_entry( $entry, $form, $feed_meta = [], $args = [] ) {
		$addon            = Gravity_Ops_Forum_Addon::get_instance();
		$forum_id         = 0;
		$skip_permissions = is_array( $args ) && ! empty( $args['skip_permissions'] );

		if ( ! empty( $feed_meta['targetForum'] ) ) {
			$forum_id = (int) $feed_meta['targetForum'];
		} elseif ( ! empty( $feed_meta['entity_type'] ) && 'forum' === $feed_meta['entity_type'] ) {
			$forum_id = (int) ( $feed_meta['entity_id'] ?? 0 );
		}

		if ( ! $forum_id ) {
			$forum_id = rgar( $entry, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' ) ?: gform_get_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
		}

		if ( ! $forum_id ) {
			// Try to find context from POST/GET or query vars if not in entry yet
			$forum_id = rgpost( Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' ) ?: rgget( 'forum_id' );
			if ( ! $forum_id ) {
				$forum_id = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
			}
		}

		if ( $forum_id && ! is_numeric( $forum_id ) ) {
			$forum    = $this->get_forum_by_slug( $forum_id );
			$forum_id = $forum ? $forum['id'] : 0;
		}

		$forum_id    = (int) $forum_id;
		$assignments = $addon->get_assigned_forms( 'topic', $forum_id );
		$assignment  = null;

		// Enforce authorization and valid context.
		if ( ! $forum_id ) {
			return new WP_Error( 'gofrm_invalid_forum', 'Forum context missing.' );
		}

		if ( empty( $feed_meta ) ) {
			if ( empty( $assignments ) ) {
				return new WP_Error( 'gofrm_invalid_assignment', 'No topic form assignment for this forum.' );
			}

			$is_assigned = false;
			foreach ( $assignments as $asgn ) {
				if ( (int) $asgn['form_id'] === (int) $form['id'] ) {
					$is_assigned = true;
					$assignment  = $asgn;
					break;
				}
			}

			if ( ! $is_assigned ) {
				return new WP_Error( 'gofrm_invalid_form', 'This form is not assigned to the requested forum.' );
			}
		}

		if ( ! $skip_permissions && ( ! function_exists( 'gravityops_forum_can' ) || ! gravityops_forum_can( 'post', $forum_id, $entry['created_by'] ?? null ) ) ) {
			return new WP_Error( 'gofrm_unauthorized', 'You do not have permission to post topics in this forum.' );
		}

		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id', $forum_id );
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'is_topic', 1 );

		// Capture tags from the mapped field.
		$tags_field_id = 0;
		if ( ! empty( $feed_meta['topicTags'] ) ) {
			$tags_field_id = is_array( $feed_meta['topicTags'] ) ? ( $feed_meta['topicTags']['tags'] ?? 0 ) : $feed_meta['topicTags'];
		} elseif ( $assignment && ! empty( $assignment['meta']['tags_field'] ) ) {
			$tags_field_id = $assignment['meta']['tags_field'];
		}

		if ( $tags_field_id && ! empty( $entry[ $tags_field_id ] ) ) {
			gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'tag', $entry[ $tags_field_id ] );
		}

		return $entry['id'];
	}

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
	public function create_post_from_entry( $entry, $form, $feed_meta = [], $args = [] ) {
		$addon            = Gravity_Ops_Forum_Addon::get_instance();
		$topic_id         = 0;
		$args             = is_array( $args ) ? $args : [];
		$skip_permissions = ! empty( $args['skip_permissions'] );

		if ( ! empty( $feed_meta['replyTopicId'] ) ) {
			$topic_id_field = is_array( $feed_meta['replyTopicId'] ) ? ( $feed_meta['replyTopicId']['topic_id'] ?? 0 ) : $feed_meta['replyTopicId'];
			if ( $topic_id_field ) {
				$topic_id = $addon->get_field_value( $form, $entry, $topic_id_field );
			}
		}

		if ( ! $topic_id ) {
			$topic_id = rgar( $entry, Gravity_Ops_Forum_Addon::PREFIX . 'topic_id' ) ?: gform_get_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'topic_id' );
		}

		if ( ! $topic_id ) {
			// Try to find context from POST/GET or query vars if not in entry yet
			$topic_id = rgpost( Gravity_Ops_Forum_Addon::PREFIX . 'topic_id' ) ?: rgget( 'topic_id' );
			if ( ! $topic_id ) {
				$topic_id = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' );
			}
		}

		$topic_id = (int) $topic_id;

		if ( ! $topic_id ) {
			return new WP_Error( 'gofrm_invalid_topic', 'Missing topic.' );
		}

		// Validate that target is a real topic and derive forum context.
		$is_topic = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_topic' );
		if ( 1 !== $is_topic ) {
			return new WP_Error( 'gofrm_invalid_topic', 'Target entry is not a forum topic.' );
		}

		$forum_id = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
		if ( $forum_id <= 0 ) {
			return new WP_Error( 'gofrm_invalid_forum', 'Forum context missing.' );
		}

		// Block replies to locked topics (moderators may still post).
		$is_locked = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_locked' );
		if ( 1 === $is_locked && ! $skip_permissions ) {
			if ( ! function_exists( 'gravityops_forum_can' ) || ! gravityops_forum_can( 'moderate', $forum_id ) ) {
				return new WP_Error( 'gofrm_topic_locked', 'This topic is locked.' );
			}
		}

		// Verify form assignment.
		$assignments = $addon->get_assigned_forms( 'reply', $forum_id );

		if ( empty( $feed_meta ) ) {
			if ( empty( $assignments ) ) {
				return new WP_Error( 'gofrm_invalid_assignment', 'No reply form assignment for this forum.' );
			}

			$is_assigned = false;
			foreach ( $assignments as $asgn ) {
				if ( (int) $asgn['form_id'] === (int) $form['id'] ) {
					$is_assigned = true;
					break;
				}
			}

			if ( ! $is_assigned ) {
				return new WP_Error( 'gofrm_invalid_form', 'This form is not assigned as a reply form for this forum.' );
			}
		}

		// Enforce ACL for reply action.
		if ( ! $skip_permissions && ( ! function_exists( 'gravityops_forum_can' ) || ! gravityops_forum_can( 'reply', $forum_id, $entry['created_by'] ?? null ) ) ) {
			return new WP_Error( 'gofrm_unauthorized', 'You do not have permission to reply in this forum.' );
		}

		// Valid: finalize reply metadata and update topic stats.
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'topic_id', $topic_id );
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'is_post', 1 );
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id', $forum_id );

		$last_post_at = $args['last_post_at'] ?? null;
		if ( false !== $last_post_at ) {
			gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'last_post_at', is_string( $last_post_at ) && '' !== $last_post_at ? $last_post_at : current_time( 'mysql' ) );
		}

		return $entry['id'];
	}

	/**
	 * Set a topic's last post time from its latest active reply, or from the topic itself.
	 *
	 * Uses site time, like create_post_from_entry().
	 *
	 * @param int $topic_id The topic ID.
	 * @return bool
	 */
	public function refresh_topic_last_post_at( $topic_id ) {
		$topic_id = absint( $topic_id );
		$topic    = $topic_id ? GFAPI::get_entry( $topic_id ) : null;
		if ( ! is_array( $topic ) ) {
			return false;
		}

		$latest         = (string) rgar( $topic, 'date_created' );
		$reply_form_ids = $this->get_form_ids_by_type( 'reply' );
		if ( ! empty( $reply_form_ids ) ) {
			$replies = GFAPI::get_entries(
				$reply_form_ids,
				[
					'status'        => 'active',
					'field_filters' => [
						[
							'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'topic_id',
							'value' => $topic_id,
						],
						[
							'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_post',
							'value' => 1,
						],
					],
				],
				[
					'key'       => 'date_created',
					'direction' => 'DESC',
				],
				[ 'page_size' => 1 ]
			);
			if ( is_array( $replies ) && ! empty( $replies[0]['date_created'] ) ) {
				$latest = (string) $replies[0]['date_created'];
			}
		}

		if ( '' === $latest ) {
			return false;
		}

		gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'last_post_at', get_date_from_gmt( $latest ) );

		return true;
	}

	/**
	 * Capture forum or topic context from the current request and save it to entry meta.
	 *
	 * @param array $entry The entry data.
	 * @param array $form  The form data.
	 */
	public function maybe_capture_request_context( $entry, $form ) {
		$topic_id = rgpost( Gravity_Ops_Forum_Addon::PREFIX . 'topic_id' ) ?: rgget( 'topic_id' );
		if ( ! $topic_id ) {
			$topic_id = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'topic' );
		}

		if ( $topic_id ) {
			$existing_topic_id = gform_get_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'topic_id' );
			if ( ! $existing_topic_id ) {
				gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'topic_id', $topic_id );
			}
		}

		$forum_id = rgpost( Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' ) ?: rgget( 'forum_id' );
		if ( ! $forum_id ) {
			$forum_id = get_query_var( Gravity_Ops_Forum_Addon::PREFIX . 'forum' );
		}

		if ( $forum_id ) {
			$existing_forum_id = gform_get_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
			if ( ! $existing_forum_id ) {
				gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id', $forum_id );
			}
		}
	}

	/**
	 * Update a forum entity (topic/post) from a Gravity Forms entry.
	 *
	 * @param array $entry The entry data.
	 * @param array $form  The form data.
	 * @return bool
	 */
	public function update_entity_from_entry( $entry, $form ) {
		// Mostly handled by GF itself as entries are canonical.
		return true;
	}

	/**
	 * Soft delete an entity.
	 *
	 * @param int    $entity_id The entity ID.
	 * @param string $type      The entity type (topic/post).
	 * @return bool
	 */
	public function soft_delete_entity( $entity_id, $type ) {
		if ( 'topic' === $type ) {
			$reply_form_ids = $this->get_form_ids_by_type( 'reply' );
			if ( ! empty( $reply_form_ids ) ) {
				$search_criteria = [
					'status'        => 'active',
					'field_filters' => [
						[
							'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'topic_id',
							'value' => $entity_id,
						],
					],
				];
				$this->trash_entries_in_batches( $reply_form_ids, $search_criteria );
			}
		} elseif ( 'post' === $type ) {
			$topic_id = (int) gform_get_meta( $entity_id, Gravity_Ops_Forum_Addon::PREFIX . 'topic_id' );
			if ( $topic_id ) {
				// Roll back last post date.
				$reply_form_ids = $this->get_form_ids_by_type( 'reply' );
				$latest_reply   = GFAPI::get_entries(
					$reply_form_ids,
					[
						'status'        => 'active',
						'field_filters' => [
							[
								'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'topic_id',
								'value' => $topic_id,
							],
							[
								'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_post',
								'value' => 1,
							],
							[
								'key'      => 'id',
								'operator' => '!=',
								'value'    => $entity_id,
							],
						],
					],
					[
						'key'       => 'date_created',
						'direction' => 'DESC',
					],
					[ 'page_size' => 1 ]
				);

				if ( ! empty( $latest_reply ) ) {
					gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'last_post_at', $latest_reply[0]['date_created'] );
				} else {
					$topic = GFAPI::get_entry( $topic_id );
					gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'last_post_at', $topic['date_created'] );
				}
			}
		}
		return GFAPI::update_entry_property( $entity_id, 'status', 'trash' );
	}

	/**
	 * Update the content of a post (topic or reply).
	 *
	 * @param int    $entry_id The entry ID.
	 * @param string $content  The new content.
	 * @param int    $field_id The field ID where content is stored.
	 * @return bool|WP_Error
	 */
	public function update_post_content( $entry_id, $content, $field_id ) {
		return GFAPI::update_entry_field( $entry_id, $field_id, $content );
	}

	/**
	 * Get all boards.
	 *
	 * @return array
	 */
	public function get_boards() {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$where = ( ! is_admin() && ! current_user_can( 'manage_options' ) ) ? "WHERE status IN ('active', 'private')" : '';
		return $wpdb->get_results( "SELECT * FROM {$addon->get_board_table_name()} {$where} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get a single board.
	 *
	 * @param int $id The board ID.
	 * @return array|null
	 */
	public function get_board( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$addon->get_board_table_name()} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Save a board.
	 *
	 * @param array $data The board data.
	 * @return int|bool
	 */
	public function save_board( $data ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$id    = $data['id'] ?? 0;

		$values = [
			'name'        => $data['name'],
			'slug'        => $data['slug'],
			'description' => $data['description'] ?? '',
			'status'      => $data['status'] ?? 'active',
		];

		if ( $id ) {
			$wpdb->update( $addon->get_board_table_name(), $values, [ 'id' => $id ] );
			return $id;
		} else {
			$values['created_at'] = current_time( 'mysql' );
			$wpdb->insert( $addon->get_board_table_name(), $values );
			return $wpdb->insert_id;
		}
	}

	/**
	 * Delete a board.
	 *
	 * @param int $id The board ID.
	 * @return bool
	 */
	public function delete_board( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		// Get all forums in this board.
		$forums = $this->get_forums( $id );
		foreach ( $forums as $forum ) {
			$this->delete_forum( $forum['id'] );
		}

		// Delete board form assignments, and their linked feeds on premium.
		$this->delete_entity_form_assignments( 'board', $id );

		// Delete board.
		return (bool) $wpdb->delete( $addon->get_board_table_name(), [ 'id' => $id ] );
	}

	/**
	 * Get all forums, optionally filtered by board.
	 *
	 * @param int $board_id Optional board ID.
	 * @return array
	 */
	public function get_forums( $board_id = 0 ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		$where = 'WHERE 1=1';
		if ( $board_id ) {
			$where .= $wpdb->prepare( ' AND board_id = %d', $board_id );
		}
		if ( ! is_admin() && ! current_user_can( 'manage_options' ) ) {
			$where .= " AND status IN ('active', 'private')";
		}

		return $wpdb->get_results( "SELECT * FROM {$addon->get_forum_table_name()} {$where} ORDER BY sort_order ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Save a forum.
	 *
	 * @param array $data The forum data.
	 * @return int|bool
	 */
	public function save_forum( $data ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$id    = $data['id'] ?? 0;

		$values = [
			'board_id'        => $data['board_id'],
			'parent_id'       => $data['parent_id'] ?? 0,
			'name'            => $data['name'],
			'slug'            => $data['slug'],
			'description'     => $data['description'] ?? '',
			'access_id'       => $data['access_id'] ?? 0,
			'topic_access_id' => $data['topic_access_id'] ?? 0,
			'status'          => $data['status'] ?? 'active',
			'topics_per_page' => $data['topics_per_page'] ?? 20,
		];

		// The close and move schedule changes only when the caller passes it.
		foreach ( Gravity_Ops_Forum_Addon::LIFECYCLE_COLUMNS as $column ) {
			if ( array_key_exists( $column, $data ) ) {
				$values[ $column ] = $data[ $column ];
			}
		}

		if ( $id ) {
			$wpdb->update( $addon->get_forum_table_name(), $values, [ 'id' => $id ] );
			return $id;
		} else {
			$wpdb->insert( $addon->get_forum_table_name(), $values );
			return $wpdb->insert_id;
		}
	}

	/**
	 * Delete a forum.
	 *
	 * @param int $id The forum ID.
	 * @return bool
	 */
	public function delete_forum( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		// Check if forum exists to avoid redundant calls (common during recursive board deletion).
		$forum = $this->get_forum_by_id( $id );
		if ( ! $forum ) {
			return false;
		}

		// Recursive deletion of sub-forums.
		$sub_forums = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$addon->get_forum_table_name()} WHERE parent_id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $sub_forums as $sub ) {
			$this->delete_forum( (int) $sub->id );
		}

		// Trash all topics and their replies for this forum.
		$form_ids = array_merge( $this->get_form_ids_by_type( 'topic' ), $this->get_form_ids_by_type( 'reply' ) );
		if ( ! empty( $form_ids ) ) {
			$search_criteria = [
				'field_filters' => [
					[
						'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'forum_id',
						'value' => $id,
					],
				],
			];
			$this->trash_entries_in_batches( $form_ids, $search_criteria );
		}

		// Delete forum form assignments, and their linked feeds on premium.
		$this->delete_entity_form_assignments( 'forum', $id );

		return (bool) $wpdb->delete( $addon->get_forum_table_name(), [ 'id' => $id ] );
	}

	/**
	 * Delete the form assignments of a board or forum through the add-on, so linked feeds go too.
	 *
	 * @param string $entity_type board or forum.
	 * @param int    $entity_id   The board or forum ID.
	 * @return void
	 */
	private function delete_entity_form_assignments( $entity_type, $entity_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$table = $addon->get_form_assignment_table_name();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $table WHERE entity_type = %s AND entity_id = %d", $entity_type, $entity_id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( $ids as $assignment_id ) {
			$addon->delete_form_assignment( (int) $assignment_id );
		}
	}

	/**
	 * Get all access sets, built-in sets first, then by name.
	 *
	 * @return array Normalized access sets (see normalize_access_set_row()).
	 */
	public function get_access_sets() {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
		$rows = $wpdb->get_results( "SELECT * FROM {$addon->get_access_table_name()} ORDER BY name ASC", ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$sets = array_values( array_filter( array_map( [ $this, 'normalize_access_set_row' ], (array) $rows ) ) );
		usort(
			$sets,
			static function ( $a, $b ) {
				return [ $b['is_builtin'], strtolower( $a['name'] ) ] <=> [ $a['is_builtin'], strtolower( $b['name'] ) ];
			}
		);

		return $sets;
	}

	/**
	 * Get a single access set.
	 *
	 * @param int $id The access set ID.
	 * @return array|null Normalized access set (see normalize_access_set_row()).
	 */
	public function get_access_set( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$addon->get_access_table_name()} WHERE id = %d", $id ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $this->normalize_access_set_row( $row );
	}

	/**
	 * Get a single access set by its slug.
	 *
	 * @param string $slug The access set slug.
	 * @return array|null Normalized access set (see normalize_access_set_row()).
	 */
	public function get_access_set_by_slug( $slug ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		if ( ! is_string( $slug ) || '' === $slug ) {
			return null;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$addon->get_access_table_name()} WHERE slug = %s LIMIT 1", $slug ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		return $this->normalize_access_set_row( $row );
	}

	/**
	 * Normalize an access set row for the admin UI and abilities.
	 *
	 * @param array|null $row The database row.
	 * @return array|null {
	 *     @type int    $id            Access set ID.
	 *     @type string $slug          Stable identifier.
	 *     @type string $name          Display name.
	 *     @type bool   $is_builtin    Whether it is one of the default sets (cannot be deleted, slug locked).
	 *     @type bool   $all_forums    Whether it applies to all forums, ignoring audience keys (premium).
	 *     @type array  $permissions   The five built-in permissions as booleans.
	 *     @type array  $audience_keys Every other enabled key.
	 *     @type string $caps_json     The stored capabilities, for existing callers.
	 * }
	 */
	public function normalize_access_set_row( $row ) {
		if ( ! is_array( $row ) || empty( $row['id'] ) ) {
			return null;
		}

		$caps = json_decode( (string) ( $row['caps_json'] ?? '' ), true );
		$caps = is_array( $caps ) ? $caps : [];

		$permissions = [];
		foreach ( Gravity_Ops_Forum_Permissions::BUILTIN_CAPS as $cap ) {
			$permissions[ $cap ] = ! empty( $caps[ $cap ] );
		}

		$audience_keys = [];
		foreach ( $caps as $key => $enabled ) {
			if ( $enabled && ! in_array( (string) $key, Gravity_Ops_Forum_Permissions::BUILTIN_CAPS, true ) ) {
				$audience_keys[] = (string) $key;
			}
		}

		return [
			'id'            => (int) $row['id'],
			'slug'          => (string) ( $row['slug'] ?? '' ),
			'name'          => (string) ( $row['name'] ?? '' ),
			'is_builtin'    => ! empty( $row['is_builtin'] ),
			'all_forums'    => ! empty( $row['all_forums'] ),
			'permissions'   => $permissions,
			'audience_keys' => $audience_keys,
			'caps_json'     => (string) ( $row['caps_json'] ?? '' ),
		];
	}

	/**
	 * Validate access set input without saving it.
	 *
	 * @param array $data    Input: name, slug?, permissions (the five built-in permissions),
	 *                       audience_keys? (string[]), all_forums? (bool).
	 * @param int   $id      The set being updated, or 0 to create one.
	 * @param array $options 'allow_premium' (bool): whether audience keys and all_forums may change.
	 *                       Without it, input that changes them is refused and stored values are kept.
	 * @return array|WP_Error Normalized values: id, name, slug, permissions, audience_keys, all_forums, is_builtin.
	 */
	public function validate_access_set( $data, $id = 0, $options = [] ) {
		$data     = is_object( $data ) ? (array) $data : ( is_array( $data ) ? $data : [] );
		$options  = is_array( $options ) ? $options : [];
		$id       = absint( $id );
		$existing = $id ? $this->get_access_set( $id ) : null;

		if ( $id && ! $existing ) {
			return new WP_Error( 'gofrm_access_not_found', 'That access set does not exist.', [ 'status' => 404 ] );
		}

		$name = sanitize_text_field( is_scalar( $data['name'] ?? null ) ? (string) $data['name'] : (string) ( $existing['name'] ?? '' ) );
		if ( '' === $name || mb_strlen( $name ) > 100 ) {
			return new WP_Error( 'gofrm_access_name_required', 'Enter a name of 1 to 100 characters.', [ 'status' => 400 ] );
		}
		if ( $this->find_access_set_id( 'name', $name, $id ) ) {
			return new WP_Error( 'gofrm_access_name_taken', 'Another access set already uses that name.', [ 'status' => 409 ] );
		}

		$requested_slug = is_scalar( $data['slug'] ?? null ) ? trim( (string) $data['slug'] ) : '';
		if ( $existing && $existing['is_builtin'] ) {
			if ( '' !== $requested_slug && sanitize_title( $requested_slug ) !== $existing['slug'] ) {
				return new WP_Error( 'gofrm_access_slug_locked', 'The slug of a built-in access set cannot be changed.', [ 'status' => 400 ] );
			}
			$slug = $existing['slug'];
		} elseif ( $existing && '' !== $requested_slug ) {
			$slug = substr( sanitize_title( $requested_slug ), 0, 100 );
			if ( '' === $slug || $this->find_access_set_id( 'slug', $slug, $id ) ) {
				return new WP_Error( 'gofrm_access_slug_taken', 'Another access set already uses that slug.', [ 'status' => 409 ] );
			}
		} elseif ( $existing && '' !== $existing['slug'] ) {
			$slug = $existing['slug'];
		} else {
			$slug = $this->get_unique_access_set_slug( '' !== $requested_slug ? $requested_slug : $name, $id );
		}

		$permissions_input = $data['permissions'] ?? ( $existing ? $existing['permissions'] : [] );
		$permissions_input = is_object( $permissions_input ) ? (array) $permissions_input : $permissions_input;
		if ( ! is_array( $permissions_input ) ) {
			return new WP_Error( 'gofrm_access_invalid_permission', 'Permissions must be an object of view, post, reply, edit_own and moderate.', [ 'status' => 400 ] );
		}
		foreach ( array_keys( $permissions_input ) as $key ) {
			if ( ! in_array( (string) $key, Gravity_Ops_Forum_Permissions::BUILTIN_CAPS, true ) ) {
				return new WP_Error( 'gofrm_access_invalid_permission', sprintf( 'Unknown permission "%s". Use view, post, reply, edit_own or moderate; private audiences use audience keys.', $key ), [ 'status' => 400 ] );
			}
		}
		$permissions = [];
		foreach ( Gravity_Ops_Forum_Permissions::BUILTIN_CAPS as $cap ) {
			$permissions[ $cap ] = ! empty( $permissions_input[ $cap ] );
		}

		$stored_keys = $existing ? $existing['audience_keys'] : [];
		$stored_all  = $existing && $existing['all_forums'];
		$keys_given  = array_key_exists( 'audience_keys', $data ) && null !== $data['audience_keys'];
		$all_given   = array_key_exists( 'all_forums', $data ) && null !== $data['all_forums'];

		$audience_keys = $stored_keys;
		if ( $keys_given ) {
			$audience_keys = $this->validate_audience_keys( $data['audience_keys'] );
			if ( is_wp_error( $audience_keys ) ) {
				return $audience_keys;
			}
		}
		$all_forums = $all_given ? (bool) $data['all_forums'] : $stored_all;

		if ( empty( $options['allow_premium'] ) ) {
			$sorted_given  = $audience_keys;
			$sorted_stored = $stored_keys;
			sort( $sorted_given );
			sort( $sorted_stored );
			if ( $sorted_given !== $sorted_stored || $all_forums !== $stored_all ) {
				return new WP_Error( 'gofrm_premium_required', 'Audience keys and "Applies to all forums" need GravityOps Forum Premium. Leave them out to keep the stored values.', [ 'status' => 403 ] );
			}
		}

		if ( $all_forums && $id && 'anonymous' === array_search( $id, $this->get_role_access_map(), true ) ) {
			return new WP_Error( 'gofrm_access_all_forums_anonymous', 'This set is mapped to visitors (anonymous). A set that applies to all forums would open private audience forums to them; map visitors to another set first.', [ 'status' => 400 ] );
		}

		return [
			'id'            => $id,
			'name'          => $name,
			'slug'          => $slug,
			'permissions'   => $permissions,
			'audience_keys' => array_values( $audience_keys ),
			'all_forums'    => $all_forums,
			'is_builtin'    => $existing && $existing['is_builtin'],
		];
	}

	/**
	 * Validate a list of audience keys.
	 *
	 * @param mixed $keys The submitted keys.
	 * @return string[]|WP_Error
	 */
	private function validate_audience_keys( $keys ) {
		if ( ! is_array( $keys ) ) {
			return new WP_Error( 'gofrm_access_invalid_key', 'Audience keys must be a list.', [ 'status' => 400 ] );
		}

		$valid = [];
		foreach ( $keys as $key ) {
			if ( ! is_string( $key ) || ! preg_match( '/^[a-z][a-z0-9_]{2,62}$/', $key ) || in_array( $key, Gravity_Ops_Forum_Permissions::BUILTIN_CAPS, true ) || str_starts_with( $key, 'gofrm_' ) ) {
				return new WP_Error( 'gofrm_access_invalid_key', sprintf( 'Invalid audience key "%s". Use 3 to 63 lowercase letters, digits or underscores starting with a letter, not a built-in permission and not starting with gofrm_.', is_scalar( $key ) ? (string) $key : '' ), [ 'status' => 400 ] );
			}
			$valid[] = $key;
		}

		$valid = array_values( array_unique( $valid ) );
		if ( count( $valid ) > self::MAX_AUDIENCE_KEYS ) {
			return new WP_Error( 'gofrm_access_too_many_keys', sprintf( 'An access set can have at most %d audience keys.', self::MAX_AUDIENCE_KEYS ), [ 'status' => 400 ] );
		}

		return $valid;
	}

	/**
	 * Create or update an access set.
	 *
	 * @param array $data    Input: id? (update when set), name, slug?, permissions, audience_keys?, all_forums?.
	 * @param array $options 'allow_premium' (bool), set by the caller from the plan check.
	 * @return int|WP_Error The access set ID.
	 */
	public function save_access_set( $data, $options = [] ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$data  = is_object( $data ) ? (array) $data : ( is_array( $data ) ? $data : [] );
		$id    = absint( $data['id'] ?? 0 );

		$valid = $this->validate_access_set( $data, $id, $options );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		$values = [
			'name'       => $valid['name'],
			'slug'       => $valid['slug'],
			'caps_json'  => wp_json_encode( $valid['permissions'] + array_fill_keys( $valid['audience_keys'], true ) ),
			'all_forums' => $valid['all_forums'] ? 1 : 0,
		];

		$is_new = ! $id;
		if ( $is_new ) {
			$values['is_builtin'] = 0;
			if ( ! $wpdb->insert( $addon->get_access_table_name(), $values ) ) {
				return new WP_Error( 'gofrm_access_save_failed', 'The access set could not be saved.', [ 'status' => 500 ] );
			}
			$id = $wpdb->insert_id;
		} elseif ( false === $wpdb->update( $addon->get_access_table_name(), $values, [ 'id' => $id ] ) ) {
			return new WP_Error( 'gofrm_access_save_failed', 'The access set could not be saved.', [ 'status' => 500 ] );
		}

		/**
		 * Fires after an access set is created or updated.
		 *
		 * @param int   $id     The access set ID.
		 * @param array $set    The normalized access set.
		 * @param bool  $is_new Whether it was created.
		 */
		do_action( 'gofrm_access_set_saved', $id, $this->get_access_set( $id ), $is_new );

		return $id;
	}

	/**
	 * Delete an access set and its role mappings.
	 *
	 * @param int $id The access set ID.
	 * @return true|WP_Error Refused for built-in sets and sets forums use.
	 */
	public function delete_access_set( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$id    = absint( $id );
		$set   = $id ? $this->get_access_set( $id ) : null;

		if ( ! $set ) {
			return new WP_Error( 'gofrm_access_not_found', 'That access set does not exist.', [ 'status' => 404 ] );
		}

		if ( $set['is_builtin'] ) {
			return new WP_Error( 'gofrm_access_builtin', 'Built-in access sets cannot be deleted.', [ 'status' => 409 ] );
		}

		$usage = $this->get_access_set_usage( $id );
		if ( $usage['forums'] ) {
			$labels = [];
			foreach ( $usage['forums'] as $forum ) {
				$labels[] = sprintf( '%s (#%d, %s)', $forum['name'], $forum['id'], 'topic' === $forum['as'] ? 'start topics' : 'access' );
			}

			return new WP_Error(
				'gofrm_access_in_use',
				'Used by: ' . implode( ', ', $labels ) . '. Choose another access set for these forums first.',
				[
					'status' => 409,
					'forums' => $usage['forums'],
				]
			);
		}

		$wpdb->delete( $addon->get_access_map_table_name(), [ 'access_id' => $id ] );
		if ( ! $wpdb->delete( $addon->get_access_table_name(), [ 'id' => $id ] ) ) {
			return new WP_Error( 'gofrm_access_delete_failed', 'The access set could not be deleted.', [ 'status' => 500 ] );
		}

		foreach ( $usage['roles'] as $role ) {
			/** This action is documented in map_role_to_access(). */
			do_action( 'gofrm_role_access_changed', $role, 0, $id );
		}

		/**
		 * Fires after an access set is deleted.
		 *
		 * @param int      $id             The deleted access set ID.
		 * @param array    $set            The access set as it was.
		 * @param string[] $unmapped_roles The roles that were mapped to it and now have no forum access set.
		 */
		do_action( 'gofrm_access_set_deleted', $id, $set, $usage['roles'] );

		return true;
	}

	/**
	 * Get the forums and roles that use an access set.
	 *
	 * @param int $id The access set ID.
	 * @return array{forums: array<int,array{id:int,name:string,board_id:int,as:string}>, roles: string[]}
	 *               "as" is "access" for the forum's access set, "topic" for its start-topics set.
	 */
	public function get_access_set_usage( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$id    = absint( $id );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, name, board_id, access_id, topic_access_id FROM {$addon->get_forum_table_name()} WHERE access_id = %d OR topic_access_id = %d ORDER BY name ASC", $id, $id ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$forums = [];
		foreach ( (array) $rows as $row ) {
			$columns = [
				'access_id'       => 'access',
				'topic_access_id' => 'topic',
			];
			foreach ( $columns as $column => $as ) {
				if ( (int) $row[ $column ] === $id ) {
					$forums[] = [
						'id'       => (int) $row['id'],
						'name'     => (string) $row['name'],
						'board_id' => (int) $row['board_id'],
						'as'       => $as,
					];
				}
			}
		}

		return [
			'forums' => $forums,
			'roles'  => array_values( array_map( 'strval', $this->get_mapped_roles( $id ) ) ),
		];
	}

	/**
	 * Check if any of the roles have access to the access set.
	 *
	 * @param array $roles     The WP roles.
	 * @param int   $access_id The access set ID.
	 * @return bool
	 */
	public function check_user_role_access( $roles, $access_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		if ( empty( $roles ) ) {
			return false;
		}

		$placeholders = array_fill( 0, count( $roles ), '%s' );
		$query        = $wpdb->prepare(
			"SELECT COUNT(*) FROM {$addon->get_access_map_table_name()} WHERE access_id = %d AND wp_role IN (" . implode( ',', $placeholders ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL
			array_merge( [ $access_id ], $roles )
		);

		return $wpdb->get_var( $query ) > 0; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared above.
	}

	/**
	 * Map a WP role to an access set, replacing the role's current mapping.
	 *
	 * @param string $role      The WP role, or "anonymous" for visitors.
	 * @param int    $access_id The access set ID.
	 * @return true|WP_Error
	 */
	public function map_role_to_access( $role, $access_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		$role  = is_string( $role ) ? $role : '';

		if ( '' === $role ) {
			return new WP_Error( 'gofrm_access_role_required', 'Choose a role.', [ 'status' => 400 ] );
		}

		$set = $this->get_access_set( $access_id );
		if ( ! $set ) {
			return new WP_Error( 'gofrm_access_not_found', 'That access set does not exist.', [ 'status' => 404 ] );
		}

		if ( 'anonymous' === $role && $set['all_forums'] ) {
			return new WP_Error( 'gofrm_access_all_forums_anonymous', 'Visitors (anonymous) cannot be mapped to a set that applies to all forums, because it would open private audience forums to them.', [ 'status' => 400 ] );
		}

		$previous = $this->get_role_access_map()[ $role ] ?? 0;

		// Remove existing mapping for this role
		$wpdb->delete( $addon->get_access_map_table_name(), [ 'wp_role' => $role ] );

		// Add new mapping
		$inserted = $wpdb->insert(
			$addon->get_access_map_table_name(),
			[
				'wp_role'   => $role,
				'access_id' => $set['id'],
			]
		);

		if ( ! $inserted ) {
			return new WP_Error( 'gofrm_access_map_failed', 'The role could not be mapped.', [ 'status' => 500 ] );
		}

		/**
		 * Fires after a role's access set changes.
		 *
		 * @param string $role            The role, or "anonymous".
		 * @param int    $new_set_id      The new access set ID, 0 when the role was unmapped.
		 * @param int    $previous_set_id The previous access set ID, 0 when the role had none.
		 */
		do_action( 'gofrm_role_access_changed', $role, $set['id'], $previous );

		return true;
	}

	/**
	 * Remove a role's access set mapping.
	 *
	 * @param string $role The WP role, or "anonymous".
	 * @return bool Whether a mapping was removed.
	 */
	public function unmap_role( $role ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		if ( ! is_string( $role ) || '' === $role ) {
			return false;
		}

		$previous = $this->get_role_access_map()[ $role ] ?? 0;
		$deleted  = (bool) $wpdb->delete( $addon->get_access_map_table_name(), [ 'wp_role' => $role ] );

		if ( $deleted ) {
			/** This action is documented in map_role_to_access(). */
			do_action( 'gofrm_role_access_changed', $role, 0, $previous );
		}

		return $deleted;
	}

	/**
	 * Get every role's mapped access set.
	 *
	 * @return array<string,int> Role => access set ID.
	 */
	public function get_role_access_map() {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from the add-on.
		$rows = $wpdb->get_results( "SELECT wp_role, access_id FROM {$addon->get_access_map_table_name()} ORDER BY id ASC", ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$map = [];
		foreach ( (array) $rows as $row ) {
			$map[ (string) $row['wp_role'] ] = (int) $row['access_id'];
		}

		return $map;
	}

	/**
	 * Make a unique access set slug.
	 *
	 * @param string $base       The name or requested slug.
	 * @param int    $exclude_id The set being updated, if any.
	 * @return string
	 */
	public function get_unique_access_set_slug( $base, $exclude_id = 0 ) {
		$base = trim( substr( sanitize_title( (string) $base ), 0, 90 ), '-' );
		$base = '' !== $base ? $base : 'access-set';

		$slug   = $base;
		$suffix = 2;

		while ( $this->find_access_set_id( 'slug', $slug, $exclude_id ) ) {
			$slug = $base . '-' . $suffix;
			++$suffix;
		}

		return $slug;
	}

	/**
	 * Find another access set with the same name (case-insensitive) or slug.
	 *
	 * @param string $column     name or slug.
	 * @param string $value      The value to look for.
	 * @param int    $exclude_id The set to ignore.
	 * @return int The matching set ID, or 0.
	 */
	private function find_access_set_id( $column, $value, $exclude_id = 0 ) {
		global $wpdb;
		$addon  = Gravity_Ops_Forum_Addon::get_instance();
		$table  = $addon->get_access_table_name();
		$column = 'slug' === $column ? 'slug' : 'name';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table and column names are fixed above.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE LOWER($column) = LOWER(%s) AND id != %d LIMIT 1", $value, absint( $exclude_id ) ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get all access sets mapped to specific roles.
	 *
	 * @param array $roles The WP roles.
	 * @return array
	 */
	public function get_user_access_sets( $roles ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		if ( empty( $roles ) ) {
			return [];
		}

		$placeholders = array_fill( 0, count( $roles ), '%s' );
		$query        = $wpdb->prepare(
			"SELECT DISTINCT access_id FROM {$addon->get_access_map_table_name()} WHERE wp_role IN (" . implode( ',', $placeholders ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$roles
		);

		$access_ids = $wpdb->get_col( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $access_ids ) ) {
			return [];
		}

		$results = [];
		foreach ( $access_ids as $id ) {
			$set = $this->get_access_set( $id );
			if ( $set ) {
				$results[] = $set;
			}
		}

		return $results;
	}

	/**
	 * Get roles mapped to an access set.
	 *
	 * @param int $access_id The access set ID.
	 * @return array
	 */
	public function get_mapped_roles( $access_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		return $wpdb->get_col( $wpdb->prepare( "SELECT wp_role FROM {$addon->get_access_map_table_name()} WHERE access_id = %d", $access_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Lock a topic.
	 *
	 * @param int  $topic_id           The topic ID.
	 * @param bool $is_locked          Whether it should be locked.
	 * @param bool $locked_by_moderator Whether it was locked by a moderator.
	 * @return bool
	 */
	public function lock_topic( $topic_id, $is_locked = true, $locked_by_moderator = false ) {
		if ( $is_locked ) {
			gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'locked_by_moderator', $locked_by_moderator ? 1 : 0 );
		} else {
			gform_delete_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'locked_by_moderator' );
		}
		return gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_locked', $is_locked ? 1 : 0 );
	}

	/**
	 * Move a topic and its replies to another forum.
	 *
	 * Replies carry their own forum ID, so each one moves with the topic, trashed ones included,
	 * so a restored reply lands in the topic's current forum.
	 *
	 * @param int $topic_id The topic ID.
	 * @param int $forum_id The forum to move it to.
	 * @return bool Whether the topic was moved.
	 */
	public function move_topic( $topic_id, $forum_id ) {
		$topic_id = absint( $topic_id );
		$forum_id = absint( $forum_id );

		if ( ! $topic_id || ! $forum_id || 1 !== (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_topic' ) ) {
			return false;
		}

		$from_forum_id = (int) gform_get_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id' );
		if ( $from_forum_id === $forum_id ) {
			return false;
		}

		$reply_form_ids = $this->get_form_ids_by_type( 'reply' );
		if ( ! empty( $reply_form_ids ) ) {
			$replies = $this->get_all_entries_in_batches(
				$reply_form_ids,
				[
					'field_filters' => [
						[
							'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'topic_id',
							'value' => $topic_id,
						],
					],
				]
			);
			foreach ( $replies as $reply ) {
				gform_update_meta( $reply['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id', $forum_id );
			}
		}

		gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'forum_id', $forum_id );

		/**
		 * Fires after a topic and its replies moved to another forum.
		 *
		 * @param int $topic_id      The topic ID.
		 * @param int $from_forum_id The forum it left.
		 * @param int $forum_id      The forum it moved to.
		 */
		do_action( 'gofrm_topic_moved', $topic_id, $from_forum_id, $forum_id );

		return true;
	}

	/**
	 * Sticky a topic.
	 *
	 * @param int  $topic_id  The topic ID.
	 * @param bool $is_sticky Whether it should be sticky.
	 * @return bool
	 */
	public function sticky_topic( $topic_id, $is_sticky = true ) {
		return gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'is_sticky', $is_sticky ? 1 : 0 );
	}

	/**
	 * Helper to get form IDs mapped to a specific forum type.
	 *
	 * @param string $type topic or reply.
	 * @return array
	 */
	protected function get_form_ids_by_type( $type ) {
		$addon       = Gravity_Ops_Forum_Addon::get_instance();
		$assignments = $addon->get_form_assignments();
		$form_ids    = [];

		foreach ( $assignments as $asgn ) {
			if ( $asgn['form_type'] === $type ) {
				$form_ids[] = (int) $asgn['form_id'];
			}
		}

		return array_unique( $form_ids );
	}

	/**
	 * Build search criteria for forum topics.
	 *
	 * @param int   $forum_id The forum ID.
	 * @param array $args     Query arguments.
	 * @return array
	 */
	private function build_topic_search_criteria( $forum_id, $args = [] ) {
		$search_criteria = [
			'status'        => 'active',
			'field_filters' => [
				[
					'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'forum_id',
					'value' => $forum_id,
				],
				[
					'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_topic',
					'value' => 1,
				],
			],
		];

		if ( ! empty( $args['tag'] ) ) {
			$search_criteria['field_filters'][] = [
				'key'      => Gravity_Ops_Forum_Addon::PREFIX . 'tag',
				'value'    => $args['tag'],
				'operator' => 'contains',
			];
		}

		return $search_criteria;
	}

	/**
	 * Build common entry search criteria from query arguments.
	 *
	 * @param int   $user_id The entry creator user ID.
	 * @param array $args    Query arguments.
	 * @return array
	 */
	private function build_entry_search_criteria( $user_id, $args = [] ) {
		$search_criteria = [
			'status'        => 'active',
			'field_filters' => [],
		];

		if ( $user_id ) {
			$search_criteria['field_filters'][] = [
				'key'   => 'created_by',
				'value' => $user_id,
			];
		}

		if ( ! empty( $args['forum_id'] ) ) {
			$search_criteria['field_filters'][] = [
				'key'      => Gravity_Ops_Forum_Addon::PREFIX . 'forum_id',
				'value'    => $args['forum_id'],
				'operator' => is_array( $args['forum_id'] ) ? 'in' : '=',
			];
		}

		if ( ! empty( $args['topic_id'] ) ) {
			$search_criteria['field_filters'][] = [
				'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'topic_id',
				'value' => $args['topic_id'],
			];
		}

		if ( ! empty( $args['is_topic'] ) ) {
			$search_criteria['field_filters'][] = [
				'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_topic',
				'value' => 1,
			];
		}

		if ( ! empty( $args['is_post'] ) ) {
			$search_criteria['field_filters'][] = [
				'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_post',
				'value' => 1,
			];
		}

		return $search_criteria;
	}

	/**
	 * Retrieve entries for the specified forms created by a specific user.
	 *
	 * @param array $form_ids An array of form IDs to fetch entries from.
	 * @param int   $user_id The ID of the user who created the entries.
	 * @param array $args An array of arguments including pagination details:
	 *                        - 'per_page' (int): The number of entries per page. Defaults to 20.
	 *                        - 'page' (int): The current page number. Defaults to 1.
	 *
	 * @return array|WP_Error Returns an array of entries on success or a WP_Error object on failure.
	 */
	private function get_entries( $form_ids, $user_id, $args ) {
		if ( empty( $form_ids ) ) {
			return [];
		}

		$search_criteria = $this->build_entry_search_criteria( $user_id, $args );

		$per_page = $args['per_page'] ?? 20;

		if ( 0 === (int) $per_page ) {
			return $this->get_all_entries_in_batches( $form_ids, $search_criteria );
		}

		$page   = $args['page'] ?? 1;
		$paging = [
			'page_size' => $per_page,
			'offset'    => ( $page - 1 ) * $per_page,
		];

		return GFAPI::get_entries( $form_ids, $search_criteria, null, $paging );
	}

	/**
	 * Count entries for the specified forms created by a specific user.
	 *
	 * @param array $form_ids An array of form IDs to fetch entries from.
	 * @param int   $user_id  The ID of the user who created the entries.
	 * @param array $args     Query arguments.
	 * @return int
	 */
	private function count_entries( $form_ids, $user_id, $args ) {
		if ( empty( $form_ids ) ) {
			return 0;
		}

		$search_criteria = $this->build_entry_search_criteria( $user_id, $args );
		$count           = GFAPI::count_entries( $form_ids, $search_criteria );

		return is_wp_error( $count ) ? 0 : $count;
	}

	/**
	 * Retrieve all entries from specified forms in manageable batches.
	 *
	 * @param array $form_ids An array of form IDs to retrieve entries from.
	 * @param array $search_criteria Criteria to filter the entries based on specific conditions.
	 *
	 * @return array An array of all retrieved entries.
	 */
	private function get_all_entries_in_batches( $form_ids, $search_criteria ) {
		$all_entries = [];
		$page_size   = 100; // Manageable chunk size
		$page        = 1;

		while ( true ) {
			$paging = [
				'page_size' => $page_size,
				'offset'    => ( $page - 1 ) * $page_size,
			];

			$entries = GFAPI::get_entries( $form_ids, $search_criteria, null, $paging );

			if ( is_wp_error( $entries ) || empty( $entries ) ) {
				break;
			}

			$all_entries = array_merge( $all_entries, $entries );

			if ( count( $entries ) < $page_size ) {
				break;
			}

			++$page;
		}

		return $all_entries;
	}

	/**
	 * Move entries to the trash in batches for the given forms based on search criteria.
	 *
	 * @param array $form_ids An array of form IDs from which entries will be trashed.
	 * @param array $search_criteria Search criteria filters to identify the entries to be trashed.
	 *
	 * @return void
	 */
	private function trash_entries_in_batches( $form_ids, $search_criteria ) {
		$search_criteria['status'] = 'active';
		$paging                    = [ 'page_size' => 100 ];

		while ( true ) {
			// Offset 0 because trashing removes items from the 'active' pool
			$entries = GFAPI::get_entries( $form_ids, $search_criteria, null, $paging );

			if ( is_wp_error( $entries ) || empty( $entries ) ) {
				break;
			}

			foreach ( $entries as $entry ) {
				GFAPI::update_entry_property( $entry['id'], 'status', 'trash' );
			}

			if ( count( $entries ) < $paging['page_size'] ) {
				break;
			}
		}
	}
	/**
	 * Get reply counts for multiple topics.
	 *
	 * @param array $topic_ids Array of topic entry IDs.
	 * @return array Associative array of topic_id => reply_count.
	 */
	public function get_topic_reply_counts( $topic_ids ) {
		if ( empty( $topic_ids ) ) {
			return [];
		}

		global $wpdb;
		$meta_table     = $wpdb->prefix . 'gf_entry_meta';
		$entry_table    = $wpdb->prefix . 'gf_entry';
		$reply_form_ids = $this->get_form_ids_by_type( 'reply' );

		if ( empty( $reply_form_ids ) ) {
			return [];
		}

		$form_placeholders  = array_fill( 0, count( $reply_form_ids ), '%d' );
		$topic_placeholders = array_fill( 0, count( $topic_ids ), '%d' );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

		$sql = $wpdb->prepare(
			"SELECT m1.meta_value as topic_id, COUNT(DISTINCT e.id) as reply_count
			 FROM $entry_table e
			 JOIN $meta_table m1 ON e.id = m1.entry_id AND m1.meta_key = '" . Gravity_Ops_Forum_Addon::PREFIX . "topic_id'
			 JOIN $meta_table m2 ON e.id = m2.entry_id AND m2.meta_key = '" . Gravity_Ops_Forum_Addon::PREFIX . "is_post' AND m2.meta_value = '1'
			 WHERE e.status = 'active'
			 AND e.form_id IN (" . implode( ',', $form_placeholders ) . ')
			 AND m1.meta_value IN (' . implode( ',', $topic_placeholders ) . ')
			 GROUP BY m1.meta_value',
			array_merge( $reply_form_ids, $topic_ids )
		);

		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

		$results = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$counts  = [];
		foreach ( $results as $row ) {
			$counts[ (int) $row->topic_id ] = (int) $row->reply_count;
		}
		return $counts;
	}

	/**
	 * Get topic counts for all forums.
	 *
	 * @return array Associative array of forum_id => topic_count.
	 */
	public function get_forum_topic_counts() {
		$form_ids = $this->get_form_ids_by_type( 'topic' );
		if ( empty( $form_ids ) ) {
			return [];
		}

		global $wpdb;
		$meta_table  = $wpdb->prefix . 'gf_entry_meta';
		$entry_table = $wpdb->prefix . 'gf_entry';

		$placeholders = array_fill( 0, count( $form_ids ), '%d' );
		$format       = implode( ',', $placeholders );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$sql = $wpdb->prepare(
			"
			SELECT m.meta_value as forum_id, COUNT(DISTINCT e.id) as topic_count
			FROM $entry_table e
			JOIN $meta_table m ON e.id = m.entry_id AND m.meta_key = '" . Gravity_Ops_Forum_Addon::PREFIX . "forum_id'
			JOIN $meta_table m2 ON e.id = m2.entry_id AND m2.meta_key = '" . Gravity_Ops_Forum_Addon::PREFIX . "is_topic' AND m2.meta_value = '1'
			WHERE e.status = 'active'
			AND e.form_id IN ($format)
			GROUP BY m.meta_value",
			$form_ids
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

		$results = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$counts  = [];

		foreach ( $results as $row ) {
			$counts[ (int) $row->forum_id ] = (int) $row->topic_count;
		}

		return $counts;
	}

	/**
	 * Get overall forum stats.
	 *
	 * @return array
	 */
	public function get_forum_stats() {
		$topic_form_ids = $this->get_form_ids_by_type( 'topic' );
		$reply_form_ids = $this->get_form_ids_by_type( 'reply' );

		$topic_count = 0;
		if ( ! empty( $topic_form_ids ) ) {
			$topic_count = GFAPI::count_entries(
                $topic_form_ids,
                [
					'status'        => 'active',
					'field_filters' => [
						[
							'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_topic',
							'value' => 1,
						],
					],
				]
                );
		}

		$reply_count = 0;
		if ( ! empty( $reply_form_ids ) ) {
			$reply_count = GFAPI::count_entries(
                $reply_form_ids,
                [
					'status'        => 'active',
					'field_filters' => [
						[
							'key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_post',
							'value' => 1,
						],
					],
				]
                );
		}

		$count_type = apply_filters( 'gofrm_member_count_type', 'all' );

		if ( 'active' === $count_type ) {
			$user_count = count_users(
                null,
                [
					'meta_key'   => Gravity_Ops_Forum_Addon::PREFIX . 'is_author', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				]
                )['total_users'];
		} else {
			$user_count = count_users()['total_users'];
		}

		return [
			'forums'  => count( $this->get_forums() ),
			'topics'  => $topic_count,
			'replies' => $reply_count,
			'posts'   => $topic_count + $reply_count,
			'users'   => $user_count,
		];
	}
}
