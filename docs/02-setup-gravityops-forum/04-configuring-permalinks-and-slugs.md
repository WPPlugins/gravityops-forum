# Configuring Permalinks and Slugs

GravityOps Forum allows you to customize the URLs for your community to ensure they are clean, descriptive, and user-friendly.

## 1. Global Configuration

Navigate to **Forms > GravityOps > Forum** and click on the **Configuration** tab to find the following settings:

### Forum Base Slug
This is the base URL for all forum content. The default is `forum` (e.g., `your-site.com/forum/`). You can change this to something else like `community` or `discussions`.

### Enable Custom Rewrite Rules
- **Enabled (Default):** This setting provides the most seamless experience. The plugin creates "pretty" URLs (e.g., `your-site.com/forum/general-discussion/123`).
- **Disabled:** If your site has complex permalink structures or conflicts, you can disable rewrite rules. The forum will then only be accessible via shortcodes and query parameters (e.g., `your-site.com/forum-page/?gofrm_forum=general-discussion`).

### Strict Pretty URLs
When rewrite rules are enabled, this setting ensures that all forum links strictly use the centralized `/forum/` URL structure. It prevents the plugin from "jumping" to separate WordPress pages that might contain forum shortcodes for custom layouts.

## 2. Board and Forum Slugs

In the **Forums** tab, you can set individual slugs for each Board and Forum.

- **Board Slugs:** Useful for board management and internal organization. They are not currently used as a dedicated segment in front-end forum routes.
- **Forum Slugs:** Used in front-end forum URLs.

For example, if your base slug is `forum` and your forum slug is `general`, the forum URL would be:
`your-site.com/forum/general/`

Topic URLs use the topic entry ID as the last segment:
`your-site.com/forum/general/123`

Public member profiles use the member's WordPress user ID:
`your-site.com/forum/user/42/`

Because `profile`, `logout`, and `user` are reserved segments, don't give a forum one of those slugs.

## 3. Troubleshooting Permalink Issues

If you encounter **404 Not Found** errors or if navigation is not working after setting up your forum:

1. **Check Permalinks Structure:** For custom rewrite rules to work, your WordPress permalink structure (under **Settings > Permalinks**) must be set to something other than **Plain**.
2. **Re-save Settings:** Go to the Configuration tab and click **Save Configuration** again. This triggers a refresh of the rewrite rules.
3. **Flush Rewrite Rules:** Go to **Settings > Permalinks** in the main WordPress menu and simply click **Save Changes** without making any changes to the permalink structure.
4. **Check for Conflicts:** Ensure that no other page or post on your site has the same slug as your "Forum Base Slug."
5. **Shortcode Mode Configuration:** If using shortcode mode (rewrites disabled), ensure you have at least one page with the `[gofrm_index]` shortcode. This page will act as the "Home" for your forum navigation.

## 4. Canonical URLs

When custom rewrite rules are enabled, forum and topic links use the pretty URL everywhere, including inside shortcodes. A shortcode only skips the theme header and footer. It does not create a second `?gofrm_forum=` or `?gofrm_topic=` address.

Old query-string links redirect with a 301 to that canonical URL. The redirect runs only on GET requests and keeps `gofrm_tag`, `gofrm_notice`, and `paged`. Pretty routes are not redirected to themselves.

If **Strict Pretty URLs** is off and a dedicated page is the canonical address, that page URL stays canonical. Disabling rewrite rules also keeps the query-string addresses.

## 5. Titles and SEO

Pretty forum routes are not WordPress pages, so without this integration every hub, forum, and topic page would use the blog title. On those routes the plugin sets the document title from the forum hub title, forum name, or topic title.

If Yoast SEO or Rank Math is active, the same title, description, canonical URL, robots directive, and Open Graph values are passed to that plugin. The plugin suppresses that plugin's schema graph on these routes so the blog graph is not used, and public topics include `DiscussionForumPosting` JSON-LD. Sites without an SEO plugin get a canonical link and meta description directly.

Public forums and topics are added to the Yoast or Rank Math sitemap as `gofrm-sitemap.xml`. Draft, private, and hidden forums, and forums anonymous visitors cannot view, are omitted and marked `noindex`. Shortcode pages keep the WordPress page title. The private My Profile and logout routes are not given forum SEO.

When **Public Member Profiles** is on, the `DiscussionForumPosting` author includes a `url` that points to the author's public profile, which is what Google Search Console expects. A public profile gets its own title, description, and canonical URL. It is indexed when the member has topics or replies in a forum anonymous visitors can view, and marked `noindex` otherwise. Profiles of members who started a public topic are added to the sitemap; members who have only replied are found through the author links on topics.
