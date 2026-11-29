# Plugin Configuration Reference

The **Configuration** tab in the GravityOps Forum dashboard is where you set the global behavior of your forum. These settings control the URL structure and the primary method of displaying your forum.

---

## 1. Forum Title (Hub)

-   **Forum Title (Hub)**: The display title for the main forum index page.
-   **Default**: `Forum Hub`.
-   **Hub Description**: Optional plain-text meta description for the pretty forum index, also used for Open Graph and Twitter sharing through supported SEO plugins. Leave blank to use “Browse the latest conversations in {hub title}.”
-   **Example**: This title appears as the main heading when viewing the list of all boards and forums.

---

## 2. Forum Base Slug

-   **Forum Base Slug**: The base segment for your forum's URL structure.
-   **Default**: `forum`.
-   **Example**: If your slug is `forum`, the index page will be at `yourdomain.com/forum/`.
-   **Note**: This is only applicable when **Custom Rewrite Rules** are enabled.

---

## 3. Show User Avatars

-   **Show User Avatars**: Global toggle for avatar rendering in forum views.
-   **Default**: Enabled.
-   **Per-user control**: Each logged-in user can hide their own avatar from the profile "Forum Settings" section when this global toggle is enabled.

Avatar rendering behavior:

| Global setting | User profile setting ("Show my avatar") | User has Gravatar | What is shown                                                                                                            |
|----------------|-----------------------------------------|-------------------|--------------------------------------------------------------------------------------------------------------------------|
| Disabled       | Any value                               | Yes/No            | Plugin generic avatar icon                                                                                               |
| Enabled        | Disabled                                | Yes/No            | Plugin generic avatar icon                                                                                               |
| Enabled        | Enabled (or unset default)              | Yes               | Gravatar image (falls back to plugin generic avatar if WordPress returns empty)                                          |
| Enabled        | Enabled (or unset default)              | No                | WordPress default avatar image from Discussion settings (falls back to plugin generic avatar if WordPress returns empty) |

Important caveat:

- When avatar display is enabled in this plugin, it attempts WordPress avatar output first (`get_avatar()`), then automatically falls back to the plugin's generic avatar icon if WordPress returns empty.

---

## 4. Public Member Profiles

-   **Public Member Profiles**: Gives each member a public profile page at `/{forum-slug}/user/{user-id}/`.
-   **Default**: Enabled.
-   **Requires**: Custom Rewrite Rules. In shortcode mode there are no public profiles.

What a public profile shows:

-   The member's display name and avatar (the avatar follows **Show User Avatars** and the member's own avatar choice). The login name is never shown.
-   Topic and reply counts and the 10 most recent topics and replies, counted only in forums the visitor can view.

Who gets one:

-   A profile only exists for a member with at least one topic or reply the visitor can see. Anyone else gets a 404, so the route cannot be used to list every account on the site.
-   Author names on forum and topic pages link to the profile.

When the setting is disabled, author names are plain text, every `/user/` URL returns a 404, and topic structured data has no author `url`.

### Developer notes

-   `gofrm_public_profile_url` filters a member's profile URL. Return an empty string to leave that member without a linked profile.
-   `gofrm_public_profile_sections` fires after the default sections of a public profile, with the member's `WP_User` and the IDs of the forums the visitor can view.
-   On paid plans, themes can override the page by copying `templates/public-profile.php` to `gravityops-forum/public-profile.php`.

---

## 5. Custom Rewrite Rules

-   **Enable Custom Rewrite Rules**: A checkbox that toggles how the forum is routed and displayed.
-   **Enabled (Default)**:
    -   The plugin handles routing automatically via clean WordPress permalinks (e.g., `/forum/{forum-slug}/{topic-id}/`).
    -   No manual page creation is required, but you must have WordPress Permalinks set to something other than **Plain**.
-   **Disabled (Shortcode Mode)**:
    -   The forum will only be accessible via the WordPress page(s) where you have placed the forum shortcodes.
    -   Use this mode if you want full control over where the forum appears or if your environment doesn't support custom rewrites.

---

## 6. Strict Pretty URLs

-   **Strict Pretty URLs**: Only applicable when **Custom Rewrite Rules** are enabled.
-   **Purpose**: Ensures all forum links strictly use the centralized URL structure. If you have placed forum shortcodes on separate WordPress pages for custom layouts, this setting prevents the plugin from navigating users to those pages, keeping them within the main forum structure.

---

## 7. Advanced Page Mapping (Overrides)

By default, GravityOps Forum automatically discovers the WordPress pages where you've placed its shortcodes. This section allows you to manually specify or override those locations.

-   **Index Page**: The primary page for the forum index.
-   **Forum Page**: Dedicated page for viewing a single forum.
-   **Topic Page**: Dedicated page for viewing a single topic and its replies.
-   **Profile Page**: Dedicated page for the user profile view.

If any of these are left as **"Auto-Discover"**, the plugin will continue to look for the shortcodes on your published pages.

---

## 8. User Profile Settings

In addition to the global plugin configuration, users have access to their own "Forum Settings" on their profile page (e.g., `/forum/profile/`).

-   **Show my avatar in the forum**: Allows individual users to toggle avatar visibility for their own forum posts/profile display. This setting is only visible if the global **Show User Avatars** setting is enabled.
-   **Edit Profile**: By default, logged-in users can update their profile information using the registration form mapped in the **Forms** tab.

### Developer Note: Disabling Profile Editing
The ability for users to edit their profile via the forum can be disabled globally using the `gofrm_enable_profile_editing` filter:

```php
add_filter( 'gofrm_enable_profile_editing', '__return_false' );
```
