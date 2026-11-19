# Access and Permissions Reference

The **Access** tab in the GravityOps Forum dashboard is where you define who can see and participate in your community. Permission management uses a two-step process: defining **Access Sets** (capabilities) and mapping **WordPress Roles** to those sets.

---

## 1. Access Sets

An **Access Set** is a named group of permissions. New sites start with three built-in sets, **Standard User**, **Moderator**, and **Read Only**, and you can add your own with **Add Access Set** on the Access tab.

Each set has:

-   **Name**: required and unique on the site.
-   **Slug**: a stable identifier used by abilities and integrations. It defaults from the name and is made unique.
-   **Permissions**: the five built-in permissions below.
-   **Audience keys** (Premium): see [Private audiences](#private-audiences).
-   **Applies to all forums** (Premium): see [All-forums sets](#all-forums-sets).

The table shows each set's permissions, audience keys, mapped roles, and the forums that use it (**Used By**, with links that open the forum's board in a new tab).

### Forum Capabilities

Each Access Set can enable or disable the following core capabilities (displayed in the admin UI as human-readable labels):

-   **View**: The ability to see boards, forums, and read topics/replies.
-   **Post** (Start topics): The ability to create new topics within a forum.
-   **Reply**: The ability to post a reply to an existing topic.
-   **Edit Own**: Allows a user to edit their own submitted content. This also grants authors the ability to **Lock**, **Unlock**, or **Delete** their own topics and replies.
-   **Moderate**: Grants full management access to a forum. Moderators can lock/unlock, sticky/unsticky, edit, and delete **any** topic or reply, regardless of who created it.

A set without **View** is allowed. It is useful as a forum's **Start Topics Access Set** (section 6).

### Built-in sets

You can edit a built-in set's name and permissions. The edit form warns you how many forums and which roles use it, because the change applies to all of them. Built-in sets cannot be deleted, and their slug cannot change.

### Deleting a set

**Delete** removes a set and its role mappings. The confirmation names the mapped roles: those roles lose forum access until you map them to another set.

A set that any forum uses, as its access set or its start-topics set, cannot be deleted. The error lists those forums; choose another set for them first. Sets are never reassigned automatically, because that could open a private forum to the wrong people.

### Private audiences

**Premium.** Give a set one or more **audience keys** (up to 5, such as `client_acme` or `course_101`): 3 to 63 lowercase letters, digits, or underscores, starting with a letter. A key cannot be a built-in permission name or start with `gofrm_`.

A forum whose access set has a key admits only users whose own set also has that key. Use this for client portals, courses, or any group that should not see other groups' forums:

1.  Create a role for the group (for example with a membership or LMS plugin).
2.  Create a set with the permissions members need plus the group's key, and map the role to it.
3.  Use that set as the forum's access set and set the forum to **Private**.

Several sets can share a key, so a group's members and its own moderators can be separate sets: the moderators' set has the same key plus **Moderate**.

On the Forums tab, sets with keys are labeled "(private: key)". On Premium, choosing such a set for a new forum presets its status to **Private** (developers can switch the preset to **Hidden** with the `gofrm_private_forum_status` filter).

If a site moves back to the free version, keys stay in force: private forums stay private. The free Access tab shows existing keys but cannot change them, and saving a set keeps them.

### All-forums sets

**Premium.** Turn on **Applies to all forums** for staff moderator sets. Members of such a set can use its permissions in every forum, including private audience forums, without holding every key. The set still needs the requested permission and the forum's built-in permissions; only audience keys are ignored.

The setting is off by default, including on the built-in Moderator set. It cannot be used on a set mapped to **Anonymous (Visitor)**, because that would open private forums to visitors. Without Premium the setting has no effect, so those users fall back to normal access checks.

---

## 2. Role Mapping

You must map your **WordPress User Roles** to these access sets. This determines which permission group each user belongs to.

If a role is **not mapped** to any Access Set, users with that role will have no access to the forum functionality (they cannot view boards, forums, topics, or replies), unless they are WordPress Administrators.

-   **WordPress Role**: Select any existing role in your WordPress installation (e.g., Administrator, Editor, Subscriber).
-   **Anonymous (Visitor)**: A special role representing users who are not logged into your site.
-   **Access Set**: Select the set that defines the permissions for the chosen role.

### Important: Hierarchical Access

-   **Superset Logic**: Access is hierarchical based on the capabilities defined in each set. If a forum requires the **Read Only** set (which only has the `view` capability), any user whose mapped Access Set includes `view` (like **Standard User** or **Moderator**) is granted access.
-   **Highest Capability Wins**: Once granted entry, users exercise the full range of capabilities defined in **their own** mapped Access Set, regardless of the minimum set required by the forum.
-   **Strict Separation**: Conversely, a user mapped to the **Standard User** set will be blocked from a forum that requires the **Moderator** set because their set lacks the `moderate` capability required for entry.
-   **Multiple Role Mappings**: If a user has multiple WordPress roles, the plugin checks each role's mapped set and grants access if **any** role meets the forum's requirements. Sets are never combined: one set must meet the requirements on its own.
-   **One Set per Role**: A role maps to one set. Mapping it again replaces its mapping. The **Current Mappings** table lists every mapping with an **Unmap** button.

---

## 3. Permission Inheritance and Fail-safes

GravityOps Forum follows a strict "fail-closed" model for security.

-   **Administrative Access**: Users with the `manage_options` capability (Administrators) have full access to all forum actions by default, bypassing specific Access Set rules.
-   **No Access Set**: If a forum does not have an Access Set assigned, it will not be accessible to anyone except Administrators.
-   **Sensitive Actions**: Actions like `moderate`, `post`, and `reply` require a forum context. If the plugin cannot determine which forum a user is in, these actions are blocked by default.
-   **Anonymous Users**: By default, anonymous users only have access if you explicitly map the "Anonymous (Visitor)" role to an Access Set that includes the `view` capability.

---

## 4. Guest Experience and Login Prompts

When a guest (anonymous user) attempts to perform an action they don't have permission for (like posting or replying), the forum provides a guided experience:

-   **Inline Prompts**: Instead of just hiding action buttons, the forum displays a message: **"Log in or create an account to start a topic/reply."**
-   **Account Block**: This prompt includes toggles to reveal the **Login** or **Registration** forms inline, allowing users to authenticate without leaving the page.
-   **Redirection**: If a guest accesses a restricted URL directly, they are prompted to log in, and upon success, they are automatically redirected back to their original destination.
-   **Permission Denied**: If a logged-in user attempts to access a page they don't have permission for, they are redirected to the Forum Index with a `gofrm_notice=permission_denied` parameter, which can be used to display a custom notice.

---

## 5. Developer Hooks for Access Control

Developers can use the following filters to customize the inherited access behavior for WordPress child pages:

-   `gofrm_inherit_access_enabled`: (bool) Master toggle for the inherited access feature. Defaults to `true`.
-   `gofrm_inherit_access_bypass_strict_mode`: (bool) Bypasses inheritance if "Strict Pretty URLs" is enabled. Defaults to `true`.
-   `gofrm_inherit_access_is_forum_ancestor`: (bool) Manually flag a page as a forum ancestor for inheritance.
-   `gofrm_inherit_access_use_first_match`: (bool) If `true`, stops at the closest ancestor. If `false` (default), checks all ancestors and uses the most restrictive access requirement.
-   `gofrm_inherit_access_login_url`: (string) Customize the redirect URL for guests. Defaults to the Forum Profile page.
-   `gofrm_inherit_access_denied_url`: (string) Customize the redirect URL for logged-in users with insufficient permissions. Defaults to the Forum Index.
-   `gofrm_enable_profile_editing`: (bool) Master toggle for the profile editing feature. Defaults to `true`.

Access sets have these hooks:

-   `gofrm_user_can`: (filter) `$can, $action, $forum_id, $user`. The final result of every forum permission check. Return a boolean.
-   `gofrm_private_forum_status`: (filter) `'private', $context`. The status of new private audience forums: `private` or `hidden`.
-   `gofrm_private_forum_role_caps`: (filter) `[ 'read' => true ], $input`. The capabilities of roles created by `gofrm/create-private-forum`.
-   `gofrm_access_set_saved`: (action) `$id, $set, $is_new`.
-   `gofrm_access_set_deleted`: (action) `$id, $set, $unmapped_roles`.
-   `gofrm_role_access_changed`: (action) `$role, $new_set_id, $previous_set_id`. `0` means unmapped.
-   `gofrm_private_forum_created`: (action) `$result, $input`.

### Abilities

Access sets are also available as WordPress abilities (WordPress 6.9 or later) for the REST API and AI assistants, with the same permission check as the Access tab: `gofrm/list-access-sets`, `gofrm/get-access-set`, `gofrm/save-access-set`, `gofrm/delete-access-set`, `gofrm/map-role`, `gofrm/unmap-role`, and `gofrm/list-forums`.

**Premium:** `gofrm/create-private-forum` creates a private audience forum in one step: a role (unless it exists), a set with a new audience key, the role mapping, and the forum, and can add users to the role. If any step fails, everything it created is removed. Adding users also needs the `promote_users` capability, and users can only be added to roles the plugin created. Roles the plugin created are removed when the plugin is uninstalled.

---

## 6. Start Topics Access

Each forum has one access set that controls who can enter it. Once a user meets that floor, they use their own capabilities, so a member who can reply can also start topics.

**Start Topics Access Set** is an optional second floor on the forum edit screen. Leave it as **Same as Forum Access** to keep the existing behavior. When it is set, starting a topic requires both the forum access set and the start-topics set. Viewing and replying stay on the forum access set.

Choose a higher set than the one members have. The default **Moderator** set includes `moderate`, which **Standard User** does not, so members can still reply while only staff can start topics. WordPress administrators with `manage_options` still bypass both floors.
