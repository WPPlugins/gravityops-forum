<?php
/**
 * Template partial for a single item in the user profile list.
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Topic. @var array $topic */
/** Addon. @var Gravity_Ops_Forum_Addon $addon */
/** Label. @var string $label */
/** Date. @var string $date */

$forum_id   = gform_get_meta( $topic['id'], GRAVITYOPS_FORUM_PREFIX . 'forum_id' );
$forum      = gravityops_forum()->get_repository()->get_forum_by_id( $forum_id );
$forum_slug = $forum['slug'] ?? 'unknown';

// Resolve topic title
$topic_title = $addon->get_topic_title( $topic );
$topic_url   = $addon->get_forum_url(
    'topic',
    [
		'forum_slug' => $forum_slug,
		'topic_id'   => $topic['id'],
	]
    );
?>
<li class="gofrm-profile-list-item">
    <div class="gofrm-profile-list-item-title">
        <?php echo esc_html( $label ); ?>
        <a href="<?php echo esc_url( $topic_url ); ?>" class="gofrm-topic-title"><?php echo esc_html( $topic_title ); ?></a>
    </div>
    <div class="gofrm-meta">
        <?php if ( isset( $show_forum ) && $show_forum ) : ?>
            <span class="gofrm-forum-badge">
                <?php echo esc_html( $forum['name'] ?? 'Unknown Forum' ); ?>
            </span>
        <?php endif; ?>
        <?php echo esc_html( human_time_diff( strtotime( $date ), time() ) ); ?> ago
    </div>
</li>
