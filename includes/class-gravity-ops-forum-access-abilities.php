<?php

use GOFRM\GravityOps\Core\SuiteCore\Abilities\AbilityGroup;
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Class Gravity_Ops_Forum_Access_Abilities
 *
 * Abilities that manage access sets and role mappings, list forums, and create private audience
 * forums. They use the same repository methods and capability check as the Access tab, so a caller
 * cannot do anything the screen does not allow.
 */
class Gravity_Ops_Forum_Access_Abilities extends AbilityGroup {
    /**
     * The ability namespace.
     *
     * @return string
     */
    protected function prefix() {
        return 'gofrm';
    }

    /**
     * Same check as the Access tab.
     *
     * @return bool
     */
    public function can_use() {
        return Gravity_Ops_Forum_Addon::get_instance()->current_user_can_manage_access();
    }

    /**
     * Register the abilities.
     *
     * @return void
     */
    public function register() {
        $key_pattern = '^[a-z][a-z0-9_]{2,62}$';
        $permissions = [
            'type'                 => 'object',
            'description'          => 'The five built-in permissions. A permission left out is off.',
            'properties'           => [
                'view'     => [
                    'type' => 'boolean',
                ],
                'post'     => [
                    'type'        => 'boolean',
                    'description' => 'Start topics.',
                ],
                'reply'    => [
                    'type' => 'boolean',
                ],
                'edit_own' => [
                    'type' => 'boolean',
                ],
                'moderate' => [
                    'type' => 'boolean',
                ],
            ],
            'additionalProperties' => false,
        ];
        $access_set = [
            'type'       => 'object',
            'properties' => [
                'id'            => [
                    'type' => 'integer',
                ],
                'slug'          => [
                    'type' => 'string',
                ],
                'name'          => [
                    'type' => 'string',
                ],
                'is_builtin'    => [
                    'type' => 'boolean',
                ],
                'all_forums'    => [
                    'type' => 'boolean',
                ],
                'permissions'   => [
                    'type' => 'object',
                ],
                'audience_keys' => [
                    'type' => 'array',
                ],
                'roles'         => [
                    'type' => 'array',
                ],
                'used_by'       => [
                    'type' => 'object',
                ],
            ],
        ];
        $this->add( 'list-access-sets', [
            'label'            => 'List forum access sets',
            'description'      => 'Lists every access set with its permissions, audience keys, "applies to all forums" flag, mapped roles and the forums that use it, plus the role-to-set map. A forum admits a user when one set mapped to one of the user\'s roles has the requested permission and every permission and audience key of the forum\'s set.',
            'execute_callback' => [$this, 'list_access_sets'],
            'output_schema'    => [
                'type'       => 'object',
                'properties' => [
                    'access_sets' => [
                        'type'  => 'array',
                        'items' => $access_set,
                    ],
                    'role_map'    => [
                        'type' => 'object',
                    ],
                ],
            ],
        ], $this->read_only() );
        $this->add( 'get-access-set', [
            'label'            => 'Get a forum access set',
            'description'      => 'Returns one access set, by id or slug, with its mapped roles and the forums that use it.',
            'execute_callback' => [$this, 'get_access_set'],
            'input_schema'     => [
                'type'                 => 'object',
                'properties'           => [
                    'id'   => [
                        'type'    => 'integer',
                        'minimum' => 1,
                    ],
                    'slug' => [
                        'type'      => 'string',
                        'minLength' => 1,
                    ],
                ],
                'anyOf'                => [[
                    'required' => ['id'],
                ], [
                    'required' => ['slug'],
                ]],
                'additionalProperties' => false,
            ],
            'output_schema'    => [
                'type'       => 'object',
                'properties' => [
                    'access_set' => $access_set,
                ],
            ],
        ], $this->read_only() );
        $this->add( 'save-access-set', [
            'label'            => 'Save a forum access set',
            'description'      => 'Creates an access set (omit id) or updates one. Audience keys make forums that use the set private to sets holding the same keys; "all_forums" lets a set (such as staff moderators) use its permissions in every forum regardless of audience keys. Both need GravityOps Forum Premium; leave them out to keep the stored values. Editing a built-in set changes every forum and role that uses it, and a built-in set\'s slug cannot change.',
            'execute_callback' => [$this, 'save_access_set'],
            'input_schema'     => [
                'type'                 => 'object',
                'properties'           => [
                    'id'            => [
                        'type'        => 'integer',
                        'minimum'     => 1,
                        'description' => 'The set to update. Omit to create one.',
                    ],
                    'name'          => [
                        'type'      => 'string',
                        'minLength' => 1,
                        'maxLength' => 100,
                    ],
                    'slug'          => [
                        'type'        => 'string',
                        'description' => 'Stable identifier. Defaults from the name and is made unique on create.',
                    ],
                    'permissions'   => $permissions,
                    'audience_keys' => [
                        'type'        => 'array',
                        'maxItems'    => Gravity_Ops_Forum_Entry_Repository::MAX_AUDIENCE_KEYS,
                        'items'       => [
                            'type'    => 'string',
                            'pattern' => $key_pattern,
                        ],
                        'description' => 'Premium. Lowercase keys such as client_acme. Sets may share a key, for example members and moderators of the same client.',
                    ],
                    'all_forums'    => [
                        'type'        => 'boolean',
                        'description' => 'Premium. Applies to all forums, including private audience forums. Not allowed on a set mapped to visitors (anonymous).',
                    ],
                ],
                'required'             => ['name', 'permissions'],
                'additionalProperties' => false,
            ],
            'output_schema'    => [
                'type'       => 'object',
                'properties' => [
                    'access_set' => $access_set,
                    'created'    => [
                        'type' => 'boolean',
                    ],
                ],
            ],
        ], $this->writes( true, false ) );
        $this->add( 'delete-access-set', [
            'label'            => 'Delete a forum access set',
            'description'      => 'Deletes an access set and its role mappings; those roles lose forum access until they are mapped again. Refused for built-in sets and for sets a forum uses, which are listed.',
            'execute_callback' => [$this, 'delete_access_set'],
            'input_schema'     => $this->id_schema( 'The access set ID.' ),
            'output_schema'    => $this->ok_schema( [
                'unmapped_roles' => [
                    'type' => 'array',
                ],
            ] ),
        ], $this->writes( true, true ) );
        $this->add( 'map-role', [
            'label'            => 'Map a role to a forum access set',
            'description'      => 'Maps a WordPress role, or "anonymous" for visitors, to an access set. A role maps to one set, so this replaces its current mapping.',
            'execute_callback' => [$this, 'map_role'],
            'input_schema'     => [
                'type'                 => 'object',
                'properties'           => [
                    'role'          => [
                        'type'      => 'string',
                        'minLength' => 1,
                    ],
                    'access_set_id' => [
                        'type'    => 'integer',
                        'minimum' => 1,
                    ],
                ],
                'required'             => ['role', 'access_set_id'],
                'additionalProperties' => false,
            ],
            'output_schema'    => $this->ok_schema( [
                'role'                   => [
                    'type' => 'string',
                ],
                'access_set_id'          => [
                    'type' => 'integer',
                ],
                'previous_access_set_id' => [
                    'type' => 'integer',
                ],
            ] ),
        ], $this->writes( true, true ) );
        $this->add( 'unmap-role', [
            'label'            => 'Unmap a role from its forum access set',
            'description'      => 'Removes a role\'s access set mapping. Users with only that role lose forum access.',
            'execute_callback' => [$this, 'unmap_role'],
            'input_schema'     => [
                'type'                 => 'object',
                'properties'           => [
                    'role' => [
                        'type'      => 'string',
                        'minLength' => 1,
                    ],
                ],
                'required'             => ['role'],
                'additionalProperties' => false,
            ],
            'output_schema'    => $this->ok_schema( [
                'previous_access_set_id' => [
                    'type' => 'integer',
                ],
            ] ),
        ], $this->writes( true, true ) );
        $this->add( 'list-forums', [
            'label'            => 'List forum boards and forums',
            'description'      => 'Lists every board and its forums with their status and access sets, whatever their status. Use it to find the board_id for gofrm/create-private-forum.',
            'execute_callback' => [$this, 'list_forums'],
            'output_schema'    => [
                'type'       => 'object',
                'properties' => [
                    'boards' => [
                        'type' => 'array',
                    ],
                ],
            ],
        ], $this->read_only() );
        $this->add( 'create-private-forum', [
            'label'            => 'Create a private audience forum',
            'description'      => 'Creates a forum only one audience can use, such as a client or a course: a role (created unless it exists), an access set holding a new audience key, the role mapped to that set, the forum using that set, and optionally users added to the role. Everything is rolled back if a step fails. Staff moderators reach it through a set with "applies to all forums"; for client-scoped moderators, save another set with the same audience key plus moderate and map a role to it. Needs GravityOps Forum Premium.',
            'execute_callback' => [$this, 'create_private_forum'],
            'input_schema'     => [
                'type'                 => 'object',
                'properties'           => [
                    'name'            => [
                        'type'        => 'string',
                        'minLength'   => 1,
                        'maxLength'   => 100,
                        'description' => 'Forum name.',
                    ],
                    'board_id'        => [
                        'type'    => 'integer',
                        'minimum' => 1,
                    ],
                    'parent_id'       => [
                        'type'    => 'integer',
                        'minimum' => 0,
                        'default' => 0,
                    ],
                    'slug'            => [
                        'type'        => 'string',
                        'description' => 'Forum slug; made unique. Defaults from the name.',
                    ],
                    'description'     => [
                        'type' => 'string',
                    ],
                    'status'          => [
                        'type'        => 'string',
                        'enum'        => ['private', 'hidden'],
                        'description' => 'private lists the forum to members who can view it; hidden is reached by link only. Defaults to the gofrm_private_forum_status filter, normally private.',
                    ],
                    'audience_key'    => [
                        'type'        => 'string',
                        'pattern'     => $key_pattern,
                        'description' => 'Defaults from the forum slug (hyphens become underscores, "f_" prefix if it starts with a digit).',
                    ],
                    'role'            => [
                        'type'                 => 'object',
                        'properties'           => [
                            'slug'            => [
                                'type'    => 'string',
                                'pattern' => '^[a-z0-9_-]{2,60}$',
                            ],
                            'name'            => [
                                'type' => 'string',
                            ],
                            'replace_mapping' => [
                                'type'        => 'boolean',
                                'default'     => false,
                                'description' => 'Allow replacing an existing role\'s current mapping, which changes its access in every forum.',
                            ],
                        ],
                        'required'             => ['slug'],
                        'additionalProperties' => false,
                    ],
                    'access_set_name' => [
                        'type'        => 'string',
                        'description' => 'Defaults to "<name> members".',
                    ],
                    'permissions'     => array_merge( $permissions, [
                        'description' => 'Members\' permissions. Default view, post, reply, edit_own; moderate off.',
                    ] ),
                    'user_ids'        => [
                        'type'        => 'array',
                        'maxItems'    => 100,
                        'items'       => [
                            'type'    => 'integer',
                            'minimum' => 1,
                        ],
                        'description' => 'Users to add to the role. Needs the promote_users capability, and only roles created by this ability can be given out.',
                    ],
                ],
                'required'             => ['name', 'board_id', 'role'],
                'additionalProperties' => false,
            ],
            'output_schema'    => [
                'type'       => 'object',
                'properties' => [
                    'forum'         => [
                        'type' => 'object',
                    ],
                    'access_set'    => $access_set,
                    'role'          => [
                        'type' => 'object',
                    ],
                    'users_added'   => [
                        'type' => 'array',
                    ],
                    'users_skipped' => [
                        'type' => 'array',
                    ],
                ],
            ],
        ], $this->writes( false, false ) );
    }

    /**
     * List the access sets and the role map.
     *
     * @return array
     */
    public function list_access_sets() {
        $repository = $this->repository();
        return [
            'access_sets' => array_map( [$this, 'present'], $repository->get_access_sets() ),
            'role_map'    => (object) $repository->get_role_access_map(),
        ];
    }

    /**
     * Get one access set.
     *
     * @param mixed $input Ability input.
     * @return array|WP_Error
     */
    public function get_access_set( $input ) {
        $input = $this->to_array( $input );
        $id = $this->id( $input );
        $set = ( $id ? $this->repository()->get_access_set( $id ) : $this->repository()->get_access_set_by_slug( $this->text( $input, 'slug' ) ) );
        if ( !$set ) {
            return $this->error( 'That access set does not exist.', 'gofrm_access_not_found', 404 );
        }
        return [
            'access_set' => $this->present( $set ),
        ];
    }

    /**
     * Create or update an access set.
     *
     * @param mixed $input Ability input.
     * @return array|WP_Error
     */
    public function save_access_set( $input ) {
        $input = $this->to_array( $input );
        $data = [
            'id'          => $this->id( $input ),
            'name'        => $this->text( $input, 'name' ),
            'permissions' => $this->to_array( $input['permissions'] ?? [] ),
        ];
        if ( isset( $input['slug'] ) ) {
            $data['slug'] = $this->text( $input, 'slug' );
        }
        if ( array_key_exists( 'audience_keys', $input ) ) {
            $data['audience_keys'] = ( is_array( $input['audience_keys'] ) ? array_values( $input['audience_keys'] ) : $input['audience_keys'] );
        }
        if ( array_key_exists( 'all_forums', $input ) ) {
            $data['all_forums'] = (bool) $input['all_forums'];
        }
        $id = $this->repository()->save_access_set( $data, [
            'allow_premium' => Gravity_Ops_Forum_Addon::get_instance()->can_use_access_premium(),
        ] );
        if ( is_wp_error( $id ) ) {
            return $this->result( $id );
        }
        return [
            'access_set' => $this->present( $this->repository()->get_access_set( $id ) ),
            'created'    => !$data['id'],
        ];
    }

    /**
     * Delete an access set.
     *
     * @param mixed $input Ability input.
     * @return array|WP_Error
     */
    public function delete_access_set( $input ) {
        $id = $this->id( $input );
        $roles = ( $id ? $this->repository()->get_mapped_roles( $id ) : [] );
        $result = $this->repository()->delete_access_set( $id );
        if ( is_wp_error( $result ) ) {
            return $this->result( $result );
        }
        return [
            'ok'             => true,
            'unmapped_roles' => array_values( array_map( 'strval', $roles ) ),
        ];
    }

    /**
     * Map a role to an access set.
     *
     * @param mixed $input Ability input.
     * @return array|WP_Error
     */
    public function map_role( $input ) {
        $input = $this->to_array( $input );
        $role = $this->text( $input, 'role' );
        $set_id = $this->id( $input, 'access_set_id' );
        if ( 'anonymous' !== $role && !wp_roles()->is_role( $role ) ) {
            return $this->error( sprintf( 'There is no role "%s". Use a WordPress role slug, or "anonymous" for visitors.', $role ), 'gofrm_access_unknown_role', 404 );
        }
        $previous = $this->repository()->get_role_access_map()[$role] ?? 0;
        $result = $this->repository()->map_role_to_access( $role, $set_id );
        if ( is_wp_error( $result ) ) {
            return $this->result( $result );
        }
        return [
            'ok'                     => true,
            'role'                   => $role,
            'access_set_id'          => $set_id,
            'previous_access_set_id' => $previous,
        ];
    }

    /**
     * Remove a role's mapping.
     *
     * @param mixed $input Ability input.
     * @return array
     */
    public function unmap_role( $input ) {
        $role = $this->text( $this->to_array( $input ), 'role' );
        $previous = $this->repository()->get_role_access_map()[$role] ?? 0;
        $this->repository()->unmap_role( $role );
        return [
            'ok'                     => true,
            'previous_access_set_id' => $previous,
        ];
    }

    /**
     * List boards and their forums, whatever their status.
     *
     * @return array
     */
    public function list_forums() {
        global $wpdb;
        $addon = Gravity_Ops_Forum_Addon::get_instance();
        $sets = [];
        foreach ( $this->repository()->get_access_sets() as $set ) {
            $sets[$set['id']] = [
                'id'            => $set['id'],
                'slug'          => $set['slug'],
                'name'          => $set['name'],
                'audience_keys' => $set['audience_keys'],
            ];
        }
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names from the add-on.
        $boards = $wpdb->get_results( "SELECT id, name, slug, status FROM {$addon->get_board_table_name()} ORDER BY id ASC", ARRAY_A );
        $forums = $wpdb->get_results( "SELECT id, board_id, parent_id, name, slug, status, access_id, topic_access_id FROM {$addon->get_forum_table_name()} ORDER BY sort_order ASC, id ASC", ARRAY_A );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $by_board = [];
        foreach ( (array) $forums as $forum ) {
            $by_board[(int) $forum['board_id']][] = [
                'id'               => (int) $forum['id'],
                'parent_id'        => (int) $forum['parent_id'],
                'name'             => (string) $forum['name'],
                'slug'             => (string) $forum['slug'],
                'status'           => (string) $forum['status'],
                'access_set'       => $sets[(int) $forum['access_id']] ?? null,
                'topic_access_set' => $sets[(int) $forum['topic_access_id']] ?? null,
            ];
        }
        $result = [];
        foreach ( (array) $boards as $board ) {
            $result[] = [
                'id'     => (int) $board['id'],
                'name'   => (string) $board['name'],
                'slug'   => (string) $board['slug'],
                'status' => (string) $board['status'],
                'forums' => $by_board[(int) $board['id']] ?? [],
            ];
        }
        return [
            'boards' => $result,
        ];
    }

    /**
     * Create a private audience forum. Premium.
     *
     * @param mixed $input Ability input.
     * @return array|WP_Error
     */
    public function create_private_forum( $input = [] ) {
        $result = $this->refused( 'Private audience forums need GravityOps Forum Premium. Upgrade at https://brightleafdigital.io/gravityops-forum/ to create them.', 'gofrm_premium_required' );
        return $result;
    }

    /**
     * Undo earlier writes in reverse order and return the error.
     *
     * @param callable[] $undo  The undo steps.
     * @param WP_Error   $error The failure.
     * @return WP_Error
     */
    private function rollback( $undo, $error ) {
        foreach ( array_reverse( $undo ) as $step ) {
            $step();
        }
        return $this->result( $error );
    }

    /**
     * An audience key from a forum slug: hyphens become underscores, "f_" before a leading digit.
     *
     * @param string $slug The forum slug.
     * @return string
     */
    private function key_from_slug( $slug ) {
        $key = trim( preg_replace( '/_+/', '_', preg_replace( '/[^a-z0-9_]/', '_', strtolower( $slug ) ) ), '_' );
        if ( '' === $key || !ctype_alpha( $key[0] ) ) {
            $key = 'f_' . $key;
        }
        return substr( str_pad( $key, 3, '_' ), 0, 63 );
    }

    /**
     * An access set as abilities return it: without caps_json, with its roles and forums.
     *
     * @param array|null $set The normalized access set.
     * @return array|null
     */
    public function present( $set ) {
        if ( !is_array( $set ) ) {
            return null;
        }
        $usage = $this->repository()->get_access_set_usage( $set['id'] );
        unset($set['caps_json']);
        $set['roles'] = $usage['roles'];
        $set['used_by'] = [
            'forums' => $usage['forums'],
        ];
        return $set;
    }

    /**
     * Convert a repository error to the suite's ability error shape.
     *
     * @param WP_Error $error The repository error.
     * @return WP_Error
     */
    private function result( $error ) {
        $data = $error->get_error_data();
        $status = ( is_array( $data ) && !empty( $data['status'] ) ? (int) $data['status'] : 400 );
        return ( 403 === $status ? $this->refused( $error->get_error_message(), $error->get_error_code() ) : $this->error( $error->get_error_message(), $error->get_error_code(), $status ) );
    }

    /**
     * The forum repository.
     *
     * @return Gravity_Ops_Forum_Repository
     */
    private function repository() {
        return Gravity_Ops_Forum_Addon::get_instance()->get_repository();
    }

    /**
     * Read a trimmed, sanitized string from input.
     *
     * @param array  $input Ability input.
     * @param string $key   Property name.
     * @return string
     */
    private function text( $input, $key ) {
        return ( isset( $input[$key] ) && is_scalar( $input[$key] ) ? sanitize_text_field( (string) $input[$key] ) : '' );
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
        return ( is_array( $input ) ? $input : [] );
    }

}
