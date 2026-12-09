=== GravityOps Forum - Lite ===
Contributors: eitanatbrightleaf, freemius
Tags: gravityforms, gravity-forms, forum, community, discussion board
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.3
License: GPLv2
License URI: https://brightleafdigital.io/gravityops-forum/

Run a discussion forum where topics and replies are Gravity Forms entries, so you moderate and extend it with the form tools you already use.

== Description ==
GravityOps Forum is a community forum built on Gravity Forms for site owners who want boards, forums, topics, and replies without a separate forum plugin, with every post stored as a Gravity Forms entry.

**Free:**

* Boards, forums, topics, and replies from your own Gravity Forms
* Topic tags
* Active, Private, Hidden, and Draft status for boards and forums
* Create and edit access sets (view, post, reply, edit own, moderate) and map them to WordPress roles, including logged-out visitors
* Separate access level for starting topics
* Front-end login, registration, and profile forms built with Gravity Forms
* Front-end moderation: lock, sticky, edit, and delete
* Different topic and reply forms per board or forum
* Shortcodes, pretty URLs, menu links, SEO titles, and Yoast SEO / Rank Math sitemaps
* Import forums, topics, and replies from bbPress (on this site or from a WordPress export file) or wpForo (on this site, any board)

**Pro:**

* Choose which user each imported author's posts belong to
* Nested forums (sub-forums), including keeping bbPress and wpForo sub-forums nested on import
* Extra form fields shown in topics and replies
* Override the forum templates from your theme

**Premium:**

* Gravity Forms feeds with conditional logic for creating topics, replies, logins, and registrations
* Create feeds from the form's Feeds screen, kept in sync with Form Assignments
* Private audiences (client or course forums) and all-forums moderator sets
* Several forms of the same type per board or forum, or one form used for several types
* Follow forums and topics, "My Subscriptions" on the profile page
* "New Forum Topic" and "New Forum Reply" notification events with forum merge tags
* Gravity Flow "Create Forum Entity" step, for approval before posting
* Close inactive topics and move them to an archive forum automatically, and move a topic to another forum from the topic page

**Documentation and support:**

* [Documentation](https://brightleafdigital.io/docs-category/gravityops-forum/) (also available in the plugin's Docs tab)
* [GravityOps Help community](https://brightleafdigital.io/community/gravityops-help/)

You build the topic and reply forms in Gravity Forms, using any fields, conditional logic, and add-ons you like, then map their title, content, and tags fields to the forum. Each submission becomes a topic or reply. Because posts stay ordinary entries, Gravity Forms notifications, exports, and other entry tools work on your forum content.

Members are regular WordPress users. A registration form you map in the plugin creates a WordPress user with the Subscriber role and logs them in; a login form signs existing users in. What each role can do is set by access sets on the Access tab.

GravityOps Forum requires Gravity Forms. It does not use bbPress, wpForo or BuddyPress. If you are moving from bbPress or wpForo, the Import tab brings your forums, topics, and replies across, even after the old forum plugin is deactivated.

== Features ==

* **Boards and forums:** group forums into boards and set each one's status and topics per page.
* **Topics and replies from Gravity Forms:** map a topic form (title, content, tags) and a reply form (content) globally or per board or forum.
* **Access control:** create, edit, and delete access sets with view, post, reply, edit own, and moderate permissions, map them to WordPress roles (including logged-out visitors), and assign them to forums. A forum can require a higher access set to start topics than to read or reply. Access sets and role mappings are also available as WordPress abilities for the REST API and AI assistants.
* **Front-end accounts:** login, registration, and profile editing through Gravity Forms forms you map.
* **Moderation:** moderators can lock, sticky, edit, and delete topics and edit or delete replies from the front end. Authors with "edit own" can edit and delete their own posts and lock their own topics. Deleted posts go to the Gravity Forms trash, and trashed or spam entries are hidden from the forum.
* **Display:** `[gofrm_index]`, `[gofrm_forum]`, `[gofrm_topic]`, and `[gofrm_profile]` shortcodes, optional pretty URLs under a base slug you choose, public member profiles that list each member's topics and replies, optional avatars, and Forum index, Profile, and Logout menu links.
* **SEO:** forum pages get their own titles, descriptions, and canonical URLs; missing or inaccessible content returns a 404; public forums, topics, and member profiles are added to Yoast SEO and Rank Math sitemaps; topic structured data links each author to their public profile; the private My Profile page is kept out of search results.
* **Import from bbPress or wpForo:** preview, then import forums, topics, and replies from bbPress on this site, a WordPress export (WXR) file, or any wpForo board on this site. Dates, authors, tags, sticky topics, and closed topics are kept, wpForo attachment links are carried over, nothing is emailed during the import, and running it again skips anything already imported. On a paid plan, choose the user for each source author. Also available as WordPress abilities for the REST API and AI assistants.
* **Styling:** the stylesheet uses `gofrm-` classes and CSS custom properties (such as `--gofrm-primary`) you can override from your theme.
* **Nested forums (paid plans):** create sub-forums under a parent forum.
* **Additional fields (paid plans):** show other fields from the topic or reply form under the post.
* **Feeds (Premium):** create topics, replies, logins, and registrations through Gravity Forms feeds with conditional logic. Create a feed from the form's Feeds screen or from the Forms tab; the feed and its Form Assignment stay in sync, and deleting either removes the other.
* **Private audiences (Premium):** give an access set audience keys to make forums private to one client, course, or group, and mark staff moderator sets "Applies to all forums" so they reach every private forum. The `gofrm/create-private-forum` ability creates the role, access set, and private forum in one step.
* **Following and notifications (Premium):** members follow forums and topics, new topic authors follow their topic automatically, and Gravity Forms notifications can be sent on new topics and replies using forum merge tags.
* **Gravity Flow (Premium):** a "Create Forum Entity" workflow step, so a post can be approved before it appears.
* **Inactive topics (Premium):** each forum can close topics after a number of days and move them, with their replies, to another forum such as an archive. Days count from the latest post or from when the topic was started. Sticky topics are left alone, reopening a topic restarts its days, and links to a moved topic's old address redirect. Moderators can also move a topic by hand from the topic page.
* **Template overrides (paid plans):** copy `archive-forum.php`, `single-forum.php`, `single-topic.php`, `profile.php`, or `public-profile.php` into a `gravityops-forum` folder in your theme to change the markup.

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
Yes. The forum's markup uses `gofrm-` classes, and its colors, borders, radius, and shadow come from CSS custom properties such as `--gofrm-primary` and `--gofrm-bg`, which you can override in your theme's CSS. Paid plans also let you override the forum index, forum, topic, and profile templates by copying them into a `gravityops-forum` folder in your theme.

= Does it work with GravityView? =
There is no dedicated GravityView integration, but topics and replies are standard Gravity Forms entries, so you can list or search them in a GravityView View like any other entries. A View uses its own visibility settings, not the forum's access sets, so check what it shows before publishing it.

= What's in Premium? =
Every paid plan (Pro, Premium and Agency) adds nested forums, extra form fields displayed in posts, theme template overrides, and choosing which user each imported author's posts belong to. The Premium and Agency plans also add Gravity Forms feeds with conditional logic for posting and accounts, private audiences, several forms per board or forum, following forums and topics with email notifications, a Gravity Flow step for approving posts, and closing and archiving inactive topics automatically. See the lists above.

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

= 1.3.3 | Dec 9, 2026 =
- Premium: forums can now close inactive topics automatically and move them, with their replies, to another forum such as an archive. Choose the number of days for each, and whether they count from the latest post or from when the topic was started. Sticky topics are left alone, and reopening a closed topic starts its days again.
- Premium: moderators can move a topic to another forum they moderate from the topic page.
- Links to a topic that moved to another forum now take visitors to its new address instead of a "Page not found" page.
- Removed a premium-only check that was left in the free version. Nothing changes in how either version works.
- Updated the GravityOps shared library: updating a plugin from the GravityOps dashboard now shows the maintenance page while files are replaced, so other requests do not fail mid-update, and Update All clears the notices of plugins it updated and names any it could not update. The product catalog also rejects outdated signing keys on every site, and seasonal offer notices display with their intended styling.

= 1.3.2 | Nov 29, 2026 =
- Fixed Pro sites showing no topic, reply, login or registration forms. Forms mapped on the Forms tab now work on every paid plan.
- The readme and documentation now say which features come with Pro and which need Premium, and the WordPress.org feature comparison displays correctly.
- Fixed a PHP deprecation notice on a fresh install.
- The Affiliation tab now links to the affiliate program page.
- Paid versions keep the GravityOps product catalog up to date automatically.
- The Roadmap page in the documentation now links to the public GravityOps roadmap board.
- Tested with WordPress 7.2.
- Updated the GravityOps shared library: the GravityOps product catalog is downloaded only after an administrator opts in and can be turned off, GravityOps styles no longer change other plugins' Freemius pages, and the dashboard explains updates that have no Update button.

= 1.3.1 | Nov 22, 2026 =
- Members now have public profile pages listing their recent topics and replies, and author names on forum and topic pages link to them. Only posts the visitor is allowed to see are shown, and members with nothing visible have no profile page. Turn this off with the new Public Member Profiles setting.
- Topic structured data now includes a link to the author's profile, which clears Google Search Console's missing "url" warning for forum authors. Public profiles get their own search titles and are added to Yoast SEO and Rank Math sitemaps.
- Developers: added a filter for a member's profile link and an action for adding sections to the public profile. Premium themes can override the public profile template.
- Updated the GravityOps shared library: feedback prompts now appear only on GravityOps pages, and the GravityOps product catalog is fetched automatically only with your consent or when you open the GravityOps dashboard.

= 1.3.0 | Nov 19, 2026 =
- New importer: bring forums, topics, replies and tags over from bbPress, wpForo or a bbPress export file, keeping dates, sticky and closed topics, guest posts and posts awaiting approval. Imports run in batches you can pause, resume or cancel, and running one again skips content already imported. Available in the free version.
- Pro: choose which existing user each imported author's posts are credited to.
- Access sets can now apply to all forums, and private forums can be limited to chosen audiences.
- Forum feeds and access-set assignments now stay in sync. If a feed is deleted elsewhere, its assignment offers to recreate or remove it, and assignments are removed when their form is deleted.
- AI assistants and the REST API can now list forums, create private forums and run imports.
- Fixed an error in the free version when saving a feed's settings.
- Topic links that name only the topic no longer show "Page not found".
- Developers: custom forum repository classes must add the new repository interface methods for access sets and feed-created topics and replies.
- Updated the GravityOps shared library: the optional feedback survey also reaches administrators on sites without Gravity Forms, dashboard actions show a readable message if something fails, and a warning on GravityOps admin pages is fixed.

= 1.2.1 | Nov 15, 2026 =
- The forum index now says "1 topic" instead of "1 topics".
- The Access tab now lists role names such as Subscriber, Editor and Anonymous (Visitor) instead of internal role IDs.
- Deleting a site on a multisite network now removes that site's forum tables.
- Uninstalling the plugin now also removes the review request's saved settings.
- Turned on affiliate program support in the licensing system, so the Affiliation page works as intended.
- Rewrote the plugin description, FAQ and tags for WordPress.org, and added screenshots.
- Updated the GravityOps shared library: the one-time request to rate the plugin can now also appear after two weeks of use, not only after heavy use. Dismissing it still stops it for good.
