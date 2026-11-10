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
		$forums           = $this->get_forums();
		$args['forum_id'] = wp_list_pluck( $forums, 'id' );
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
		$forums           = $this->get_forums();
		$args['forum_id'] = wp_list_pluck( $forums, 'id' );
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

		$forums           = $this->get_forums();
		$args['forum_id'] = wp_list_pluck( $forums, 'id' );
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

		$forums           = $this->get_forums();
		$args['forum_id'] = wp_list_pluck( $forums, 'id' );
		if ( empty( $args['forum_id'] ) ) {
			return 0;
		}

		$args['is_post'] = 1;

		return $this->count_entries( $form_ids, $user_id, $args );
	}

	/**
	 * Create a topic from a Gravity Forms entry.
	 *
	 * @param array $entry     The entry data.
	 * @param array $form      The form data.
	 * @param array $feed_meta Optional feed meta mapping.
	 * @return int|WP_Error
	 */
	public function create_topic_from_entry( $entry, $form, $feed_meta = [] ) {
		$addon    = Gravity_Ops_Forum_Addon::get_instance();
		$forum_id = 0;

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

		if ( ! function_exists( 'gravityops_forum_can' ) || ! gravityops_forum_can( 'post', $forum_id, $entry['created_by'] ?? null ) ) {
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
	 * @return int|WP_Error
	 */
	public function create_post_from_entry( $entry, $form, $feed_meta = [] ) {
		$addon    = Gravity_Ops_Forum_Addon::get_instance();
		$topic_id = 0;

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
		if ( 1 === $is_locked ) {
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
		if ( ! function_exists( 'gravityops_forum_can' ) || ! gravityops_forum_can( 'reply', $forum_id, $entry['created_by'] ?? null ) ) {
			return new WP_Error( 'gofrm_unauthorized', 'You do not have permission to reply in this forum.' );
		}

		// Valid: finalize reply metadata and update topic stats.
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'topic_id', $topic_id );
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'is_post', 1 );
		gform_update_meta( $entry['id'], Gravity_Ops_Forum_Addon::PREFIX . 'forum_id', $forum_id );

		gform_update_meta( $topic_id, Gravity_Ops_Forum_Addon::PREFIX . 'last_post_at', current_time( 'mysql' ) );

		return $entry['id'];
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

		// Delete board form assignments.
		$wpdb->delete(
            $addon->get_form_assignment_table_name(),
            [
				'entity_type' => 'board',
				'entity_id'   => $id,
			]
            );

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

		$wpdb->delete(
			$addon->get_form_assignment_table_name(),
			[
				'entity_type' => 'forum',
				'entity_id'   => $id,
			]
		);

		return (bool) $wpdb->delete( $addon->get_forum_table_name(), [ 'id' => $id ] );
	}

	/**
	 * Get all access sets.
	 *
	 * @return array
	 */
	public function get_access_sets() {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		return $wpdb->get_results( "SELECT * FROM {$addon->get_access_table_name()}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get a single access set.
	 *
	 * @param int $id The access set ID.
	 * @return array|null
	 */
	public function get_access_set( $id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$addon->get_access_table_name()} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
	 * Map a WP role to an access set.
	 *
	 * @param string $role      The WP role.
	 * @param int    $access_id The access set ID.
	 * @return bool
	 */
	public function map_role_to_access( $role, $access_id ) {
		global $wpdb;
		$addon = Gravity_Ops_Forum_Addon::get_instance();

		// Remove existing mapping for this role
		$wpdb->delete( $addon->get_access_map_table_name(), [ 'wp_role' => $role ] );

		// Add new mapping
		return (bool) $wpdb->insert(
			$addon->get_access_map_table_name(),
			[
				'wp_role'   => $role,
				'access_id' => $access_id,
			]
		);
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
