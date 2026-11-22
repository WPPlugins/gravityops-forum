<?php
/**
 * Template for a member's public forum profile
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
echo '<div id="primary" class="content-area"><main id="main" class="site-main">';

$addon      = Gravity_Ops_Forum_Addon::get_instance();
$repository = gravityops_forum()->get_repository();
$user_id    = absint( get_query_var( GRAVITYOPS_FORUM_PREFIX . 'user' ) );
$member     = get_userdata( $user_id );
$forum_ids  = $addon->get_viewable_forum_ids();
$counts     = $addon->count_public_profile_posts( $user_id, $forum_ids );

if ( ! $member || '' === $addon->get_public_profile_url( $user_id ) || $counts['topics'] + $counts['replies'] < 1 ) {
	echo '<div class="gravityops-forum-profile gofrm-public-profile"><p>Profile not found.</p></div>';
	echo '</main></div>';
	get_footer();
	return;
}

$topics      = $repository->get_user_topics(
	$user_id,
	[
		'per_page' => 10,
		'forum_id' => $forum_ids,
	]
);
$forum_posts = $repository->get_user_posts(
	$user_id,
	[
		'per_page' => 10,
		'forum_id' => $forum_ids,
	]
);
?>
<div class="gravityops-forum-profile gofrm-public-profile">
	<?php $addon->render_notices(); ?>
	<div class="gofrm-breadcrumb">
		<a href="<?= esc_url( home_url() ); ?>">Home</a>
		<span class="sep">›</span>
		<a href="<?= esc_url( $addon->get_forum_url() ); ?>">Forums</a>
		<span class="sep">›</span>
		<span><?= esc_html( $member->display_name ); ?></span>
	</div>

	<div class="gofrm-profile-header">
		<div class="gofrm-profile-cover"></div>
		<div class="gofrm-profile-info">
			<div class="gofrm-profile-avatar">
				<?= wp_kses_post( $addon->get_user_avatar_markup( $user_id, 120 ) ); ?>
			</div>
			<div class="gofrm-profile-details">
				<h1 class="gofrm-profile-name"><?= esc_html( $member->display_name ); ?></h1>
			</div>
		</div>

		<div class="gofrm-profile-stats-grid">
			<div class="gofrm-stat-card">
				<span class="gofrm-stats-value"><?= (int) $counts['topics']; ?></span>
				<span class="gofrm-stats-label">Topics Started</span>
			</div>
			<div class="gofrm-stat-card">
				<span class="gofrm-stats-value"><?= (int) $counts['replies']; ?></span>
				<span class="gofrm-stats-label">Total Replies</span>
			</div>
			<div class="gofrm-stat-card">
				<span class="gofrm-stats-value"><?= (int) ( $counts['topics'] + $counts['replies'] ); ?></span>
				<span class="gofrm-stats-label">Total Posts</span>
			</div>
		</div>
	</div>

	<div class="gofrm-profile-sections">
		<div class="gofrm-profile-section">
			<h2>Recent Topics</h2>
			<?php if ( empty( $topics ) ) : ?>
				<p>No topics yet.</p>
			<?php else : ?>
				<ul class="gofrm-profile-list">
					<?php
					foreach ( $topics as $topic ) {
						$label      = '';
						$date       = $topic['date_created'];
						$show_forum = true;
						include GRAVITYOPS_FORUM_PATH . 'templates/profile-item.php';
					}
					?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="gofrm-profile-section">
			<h2>Recent Replies</h2>
			<?php if ( empty( $forum_posts ) ) : ?>
				<p>No replies yet.</p>
			<?php else : ?>
				<ul class="gofrm-profile-list">
					<?php
					foreach ( $forum_posts as $forum_post ) {
						$topic = $repository->get_topic( gform_get_meta( $forum_post['id'], GRAVITYOPS_FORUM_PREFIX . 'topic_id' ) );
						if ( ! $topic ) {
							continue;
						}

						$label      = 'Replied to ';
						$date       = $forum_post['date_created'];
						$show_forum = false;
						include GRAVITYOPS_FORUM_PATH . 'templates/profile-item.php';
					}
					?>
				</ul>
			<?php endif; ?>
		</div>

		<?php
		/**
		 * Fires after the default sections of a member's public forum profile.
		 *
		 * @param WP_User $member    The member whose profile is shown.
		 * @param int[]   $forum_ids The forums the visitor can read.
		 */
		do_action( 'gofrm_public_profile_sections', $member, $forum_ids );
		?>
	</div>
</div>
<?php
echo '</main></div>';
get_footer();
