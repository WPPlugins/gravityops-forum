# Using Feeds for Topic and Reply Creation

With the **Premium tier and above**, you can use Gravity Forms Feeds to automate the creation of topics and replies. This allows you to leverage powerful features like **Feed Conditional Logic** to decide when a forum post should be created.

## How it Works

A Forum feed and a **Form Assignment** (on the **Forms** tab) describe the same thing: which form creates which kind of content for which target. On Premium they stay linked, and you can start from either side:

-   **From the Forms tab:** saving an assignment creates its feed, or updates the feed it is linked to. A new feed is named "Forum: Topic (target)"; rename it freely.
-   **From the form's Feeds screen:** open the form, go to **Settings > GravityOps Forum**, and click **Add New**. Saving the feed creates its Form Assignment, or updates the one it is linked to.

The assignment holds the form type, the target (global, board, or forum), and the field mapping. The feed keeps its own name, conditional logic, and active state. Changing the target on either side moves the other with it; it never creates a second feed or assignment.

A form can have only one Forum feed per target. If you pick a target that another feed on the form already uses, the feed shows an error naming that feed: edit that feed instead.

### Deleting and deactivating

-   **Deleting an assignment** deletes its feed. The confirmation names the feed.
-   **Deleting a feed** from the Feeds screen deletes its assignment. The confirmation says so.
-   **Deleting a form** removes its assignments (on every plan) and its feeds.
-   **Deleting a board or forum** removes its assignments and their feeds.
-   **Deactivating a feed** keeps the assignment, but Premium stops creating content from that form for that target. The Forms tab shows a "Feed inactive" badge with a link to the feed.

### Feeds created or changed outside the Forum

Feeds created through the Gravity Forms REST API, `GFAPI::add_feed()`, or abilities get an assignment right away. If the feed's mapping is invalid or its target is taken, no assignment is created, and the feed list shows "Not linked" with the reason.

Gravity Forms has no hook for feeds changed or deleted through the API, so the plugin checks again when you open the Forms tab or the form's Feeds screen:

-   A changed feed's target and mapping are copied into its assignment.
-   An assignment whose feed was deleted is kept, unlinked, and flagged "Feed deleted outside the Forum", with **Recreate feed** and **Delete assignment** buttons. Nothing is deleted while you view a page.
-   An assignment with no feed gets one. This is also what happens once when a site upgrades from the free version, which uses assignments without feeds.

The Forms tab shows a notice when this check changed anything or found a feed it could not link.

### Feed-driven processing

In Premium, posting is feed-driven at submission time. Active feeds (including conditional logic) determine whether forum entities are created. The free version has no feeds and creates content from Form Assignments.

## Why use Feeds instead of standard assignments?

Feeds provide several advantages for advanced forum setups (Premium tier and above):

-   **Conditional Logic**: Create topics in different forums based on form input.
-   **Granular Control**: Use different feeds on the same form for different purposes.
-   **Native Experience**: Manage forum integration just like you manage other Gravity Forms Add-ons with the same familiar setup.
-   **Flexible Context**: Use a single form for multiple forums or topic types with different mapping rules for each.

## Multiple Feeds

You can create multiple GravityOps Forum feeds on a single form. This is useful if you want to create multiple topics in different forums from a single submission, or if you have complex logic that requires separate mappings.

## Customizing the "Skipped Feed" Message

If a form submission is received but the **Feed Conditional Logic** is not met, the entry will not be posted to the forum. In this case, the user will be redirected back to the forum with a notification.

You can customize this notification message using the `gofrm_skipped_feed_message` filter.

```php
/**
 * Customize the message shown when a feed is skipped due to conditional logic.
 *
 * @param string $message The default message.
 * @param array  $form    The Gravity Form object.
 * @param array  $entry   The Gravity Forms entry object.
 * @return string The filtered message.
 */
add_filter( 'gofrm_skipped_feed_message', function( $message, $form, $entry ) {
    // You can use $form['id'] or $entry values to provide context-specific messages.
    return 'Your submission was received but did not meet the criteria to be posted immediately. Our moderators will review it shortly.';
}, 10, 3 );
```

> [!IMPORTANT]
> If you create multiple feeds for the same form, **enable Feed Conditional Logic** on each feed to avoid unintended duplicate posts. The plugin will warn you when multiple feeds exist without conditional logic.
