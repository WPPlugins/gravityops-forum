=== GravityOps Forum - Lite ===
Contributors: eitanatbrightleaf, freemius
Tags: gravityforms, gravity-forms, forum, community, discussion board
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.2.1
License: GPLv2
License URI: https://brightleafdigital.io/gravityops-forum/

Run a discussion forum where topics and replies are Gravity Forms entries, so you moderate and extend it with the form tools you already use.

== Description ==
GravityOps Forum is a community forum built on Gravity Forms for site owners who want boards, forums, topics, and replies without a separate forum plugin, with every post stored as a Gravity Forms entry.

| Feature | Free | Premium |
| --- | --- | --- |
| Boards, forums, topics, and replies from your own Gravity Forms | Yes | Yes |
| Topic tags | Yes | Yes |
| Active, Private, Hidden, and Draft status for boards and forums | Yes | Yes |
| Access sets (view, post, reply, edit own, moderate) mapped to WordPress roles, including logged-out visitors | Yes | Yes |
| Separate access level for starting topics | Yes | Yes |
| Front-end login, registration, and profile forms built with Gravity Forms | Yes | Yes |
| Front-end moderation: lock, sticky, edit, and delete | Yes | Yes |
| Different topic and reply forms per board or forum | Yes | Yes |
| Shortcodes, pretty URLs, menu links, SEO titles, and Yoast SEO / Rank Math sitemaps | Yes | Yes |
| Nested forums (sub-forums) | No | Yes |
| Extra form fields shown in topics and replies | No | Yes |
| Gravity Forms feeds with conditional logic for creating topics, replies, logins, and registrations | No | Yes |
| Several forms of the same type per board or forum, or one form used for several types | No | Yes |
| Follow forums and topics, "My Subscriptions" on the profile page | No | Yes |
| "New Forum Topic" and "New Forum Reply" notification events with forum merge tags | No | Yes |
| Gravity Flow "Create Forum Entity" step, for approval before posting | No | Yes |
| Override the forum templates from your theme | No | Yes |

* [Documentation](https://brightleafdigital.io/docs-category/gravityops-forum/) (also available in the plugin's Docs tab)
* [GravityOps Help community](https://brightleafdigital.io/community/gravityops-help/)

You build the topic and reply forms in Gravity Forms, using any fields, conditional logic, and add-ons you like, then map their title, content, and tags fields to the forum. Each submission becomes a topic or reply. Because posts stay ordinary entries, Gravity Forms notifications, exports, and other entry tools work on your forum content.

Members are regular WordPress users. A registration form you map in the plugin creates a WordPress user with the Subscriber role and logs them in; a login form signs existing users in. What each role can do is set by access sets on the Access tab.

GravityOps Forum requires Gravity Forms. It does not use bbPress or BuddyPress.

== Features ==

* **Boards and forums:** group forums into boards and set each one's status and topics per page.
* **Topics and replies from Gravity Forms:** map a topic form (title, content, tags) and a reply form (content) globally or per board or forum.
* **Access control:** create access sets with view, post, reply, edit own, and moderate permissions, map them to WordPress roles (including logged-out visitors), and assign them to forums. A forum can require a higher access set to start topics than to read or reply.
* **Front-end accounts:** login, registration, and profile editing through Gravity Forms forms you map.
* **Moderation:** moderators can lock, sticky, edit, and delete topics and edit or delete replies from the front end. Authors with "edit own" can edit and delete their own posts and lock their own topics. Deleted posts go to the Gravity Forms trash, and trashed or spam entries are hidden from the forum.
* **Display:** `[gofrm_index]`, `[gofrm_forum]`, `[gofrm_topic]`, and `[gofrm_profile]` shortcodes, optional pretty URLs under a base slug you choose, optional avatars, and Forum index, Profile, and Logout menu links.
* **SEO:** forum pages get their own titles, descriptions, and canonical URLs; missing or inaccessible content returns a 404; public forums and topics are added to Yoast SEO and Rank Math sitemaps; profile pages are kept out of search results.
* **Styling:** the stylesheet uses `gofrm-` classes and CSS custom properties (such as `--gofrm-primary`) you can override from your theme.
* **Nested forums (Premium):** create sub-forums under a parent forum.
* **Additional fields (Premium):** show other fields from the topic or reply form under the post.
* **Feeds (Premium):** create topics, replies, logins, and registrations through Gravity Forms feeds with conditional logic.
* **Following and notifications (Premium):** members follow forums and topics, new topic authors follow their topic automatically, and Gravity Forms notifications can be sent on new topics and replies using forum merge tags.
* **Gravity Flow (Premium):** a "Create Forum Entity" workflow step, so a post can be approved before it appears.
* **Template overrides (Premium):** copy `archive-forum.php`, `single-forum.php`, `single-topic.php`, or `profile.php` into a `gravityops-forum` folder in your theme to change the markup.

== Installation ==
1. Install and activate Gravity Forms and GravityOps Forum.
2. Create a topic form and a reply form in Gravity Forms. Optionally create login and registration forms.
3. Open GravityOps Forum from the GravityOps dashboard. On the **Forms** tab, map each form and its fields.
4. On the **Forums** tab, create a board, then a forum inside it, and choose its access set.
5. On the **Access** tab, map WordPress roles to access sets.
6. On the **Configuration** tab, set the forum base slug and enable custom rewrite rules, or place `[gofrm_index]` on a page.
7. Visit the forum on the front end and post a test topic.

== Frequently Asked Questions ==
= Do I need bbPress or BuddyPress? =
No. GravityOps Forum is a standalone forum that only needs Gravity Forms. Forum structure and settings are stored in the plugin's own tables, and topics and replies are Gravity Forms entries.

= Can members sign up and post from the front end? =
Yes. Map a Gravity Forms form as the Registration Form and the plugin creates a WordPress user with the Subscriber role and logs them in; a mapped Login Form signs existing users in. Logged-in members can edit their profile with the registration form. Members post topics and replies through the forms you map, as long as their role is mapped to an access set with post or reply permission. You can also give logged-out visitors an access set.

= Are members stored as Gravity Forms entries? =
No. Members are WordPress users. Topics and replies are Gravity Forms entries, and each one records its author's WordPress user.

= How do I moderate posts? =
Give moderators an access set with the moderate permission. On a topic page they can lock or unlock it, make it sticky, edit it, or delete it, and they can edit or delete individual replies. Deleted posts move to the Gravity Forms trash (deleting a topic trashes its replies too), so you can restore them from the Entries screen. Authors with "edit own" can edit and delete their own posts. With Premium and Gravity Flow, a "Create Forum Entity" step lets you approve posts before they are published.

= Can I style it to match my theme? =
Yes. The forum's markup uses `gofrm-` classes, and its colors, borders, radius, and shadow come from CSS custom properties such as `--gofrm-primary` and `--gofrm-bg`, which you can override in your theme's CSS. Premium also lets you override the forum index, forum, topic, and profile templates by copying them into a `gravityops-forum` folder in your theme.

= Does it work with GravityView? =
There is no dedicated GravityView integration, but topics and replies are standard Gravity Forms entries, so you can list or search them in a GravityView View like any other entries. A View uses its own visibility settings, not the forum's access sets, so check what it shows before publishing it.

= What's in Premium? =
Nested forums, extra form fields displayed in posts, Gravity Forms feeds with conditional logic for posting and accounts, several forms per board or forum, following forums and topics with email notifications, a Gravity Flow step for approving posts, and theme template overrides. See the Free vs Premium table above.

== Screenshots ==
1. Forum index built on Gravity Forms with boards and forums.
2. Forum topic list with sticky and locked topics.
3. Forum topic with replies and a Gravity Forms reply form.
4. Map Gravity Forms forms to forum topics and replies.
5. Map WordPress roles to forum access sets.

== Community Help ==

For how-to questions and examples of what others have built, visit the [GravityOps Help community](https://brightleafdigital.io/community/gravityops-help/).

If you opened a support thread on WordPress.org, continue that conversation there. The community is an additional place for help and ideas.

== External services ==

Your forum content and member data stay on your site.

The plugin connects to outside services only in these cases:

- **GravityOps product catalog.** When an administrator uses the WordPress admin (or shortly afterwards, through WP-Cron), the shared GravityOps library downloads the GravityOps product catalog (names, versions, icons, links and announcements) from brightleafdigital.io, at most about twice a day. The request sends no personal data or site content; like any web request, it reveals your server's IP address.
- **Newsletter signup.** Only if you choose to subscribe to GravityOps Weekly, the email address you enter is sent to brightleafdigital.io.
- **Feedback prompts.** Only if you choose to answer the short GravityOps survey or open the review prompt, your answers, or the plugin and version being reviewed, are sent to brightleafdigital.io.
- **Support access.** Only if you grant BrightLeaf Digital support access, TrustedLogin creates a temporary login and notifies BrightLeaf Digital through TrustedLogin and brightleafdigital.io.
- **Freemius.** Licensing and updates for the premium version run through Freemius. In the free version, Freemius receives information only if you opt in when activating the plugin: your name and email address, your site's URL, your WordPress, PHP and plugin versions, and plugin events such as activation and deactivation. You can skip the opt-in and the plugin works the same.

BrightLeaf Digital: [Privacy Policy](https://brightleafdigital.io/privacy/). TrustedLogin: [Authorized User Terms](https://www.trustedlogin.com/authorized-user-terms/), [Privacy Policy](https://www.trustedlogin.com/privacy-policy/). Freemius: [Terms](https://freemius.com/terms/), [Privacy Policy](https://freemius.com/privacy/).

== Changelog ==

= 1.2.1 | Nov 15, 2026 =
- The forum index now says "1 topic" instead of "1 topics".
- The Access tab now lists role names such as Subscriber, Editor and Anonymous (Visitor) instead of internal role IDs.
- Deleting a site on a multisite network now removes that site's forum tables.
- Uninstalling the plugin now also removes the review request's saved settings.
- Turned on affiliate program support in the licensing system, so the Affiliation page works as intended.
- Rewrote the plugin description, FAQ and tags for WordPress.org, and added screenshots.
- Updated the GravityOps shared library: the one-time request to rate the plugin can now also appear after two weeks of use, not only after heavy use. Dismissing it still stops it for good.

= 1.2.0 | Nov 10, 2026 =
- Added a setting for the forum hub's meta description. Leave it empty to keep the automatic description.
- Forum pages now load with the correct page context, and missing or private content returns a proper "not found" page. Trashed and spam posts are hidden everywhere, and topics only load under the forum they belong to.
- Profile pages have their own title and are kept out of search engines.
- Fixed login and registration forms sometimes showing the default Gravity Forms message instead of the forum's confirmation.
- New how-to questions now point to the GravityOps Help community.
- Added an External services section to this readme describing when the plugin connects to outside services.
- Updated the GravityOps shared library: the GravityOps dashboard now gets its product list, categories, links and announcements from BrightLeaf Digital's signed online catalog, so new tools appear without a plugin update. Free versions offer an optional GravityOps Weekly newsletter signup, seasonal offers can appear on the plugin's settings screen, and updating from the dashboard keeps a network-activated plugin network-active.

= 1.1.4 | Oct 28, 2026 =
- Forums can require a higher access set to start topics than to view or reply. Leave Start Topics as Same as Forum Access to keep the previous behavior. Administrators can still start topics.
- Rich-text posts no longer get an extra line break after every block. Plain text still gets paragraph formatting, and editing a post keeps allowed HTML.
- When custom rewrite rules are on, links inside shortcodes use the same pretty URL as the rest of the forum. Old query-string forum and topic links redirect to that URL.
- Pretty forum pages now have their own titles, descriptions, and canonical URLs. Yoast SEO and Rank Math receive the same metadata, and public forums and topics are included in their sitemaps. Draft, private, hidden, and anonymous-blocked forums stay out and are not indexed.
- Appearance menus can add Forum index, Profile, and Logout links. Logout returns to the forum hub and shows a confirmation.
- Updated how the Freemius SDK is packaged. The SDK version is unchanged.

= 1.1.3 | Oct 25, 2026 =
- Improved additional-field display across older and newer Gravity Forms versions.
- Updated the GravityOps shared library with clearer premium update requirements, more consistent dashboard navigation and review prompts, corrected Code Snippet Manager links, and more reliable admin table display.

= 1.1.2 | Oct 11, 2026 =
- Fixed the forum not registering with the GravityOps dashboard in distributed builds.
- Forum form buttons now keep their branded styling on Gravity Forms 3.0.
- Updated Freemius SDK to the latest version.
- Tested with WordPress 7.1.
- Updated the GravityOps shared library to 2.0.11, bringing a consistent Feeds screen across the suite, more reliable feed activation toggles and feed links, the Docs tab placed before Help, dashboard links that open in a new tab, and updated third-party components.
