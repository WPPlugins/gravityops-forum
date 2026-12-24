/* global gofrmFrontend */
jQuery(document).ready(function ($) {
	// New Topic toggle
	$('.gofrm-button-new-topic').on('click', function (e) {
		e.preventDefault();
		$('#gofrm-new-topic-form').toggle();
	});

	// General toggle handler
	$('.gofrm-toggle-target').on('click', function (e) {
		e.preventDefault();
		const target = $(this).data('target');
		if (target) {
			$(target).toggle();
		}
	});

	// Account block toggle
	$('.gofrm-toggle-account').on('click', function (e) {
		e.preventDefault();
		const target = $(this).data('target');
		const $accountBlock = $(this).closest('.gofrm-account-block');
		$accountBlock.find('.gofrm-account-container').hide();
		$accountBlock.find('#gofrm-' + target + '-container').show();
	});

	// If GF rendered validation errors, ensure the affected auth pane is visible.
	$('.gofrm-account-block').each(function () {
		const $accountBlock = $(this);
		const $errorContainer = $accountBlock
			.find('.gofrm-account-container')
			.has('.gform_validation_error, .gfield_error')
			.first();

		if ($errorContainer.length) {
			$accountBlock.find('.gofrm-account-container').hide();
			$errorContainer.show();
		}
	});

	// Login form toggle
	$('#gofrm-show-login').on('click', function (e) {
		e.preventDefault();
		$(this).hide();
		$('#gofrm-login-block-wrapper').show();
	});

	// Topic Moderation
	$('.gofrm-moderate-topic').on('click', function (e) {
		e.preventDefault();
		const $btn = $(this);
		const action = $btn.data('action');

		if (action === 'delete') {
			if (
				// eslint-disable-next-line no-alert -- Intentional delete confirmation.
				!window.confirm(
					'Are you sure you want to delete this topic? This cannot be undone.'
				)
			) {
				return;
			}
		}

		$btn.prop('disabled', true).css('opacity', '0.5');

		const topicId = $btn.data('topic-id');
		$.post(
			gofrmFrontend.ajaxUrl,
			{
				action: 'gofrm_moderate_topic',
				nonce: gofrmFrontend.nonce,
				moderate_action: action,
				topic_id: topicId,
			},
			function (response) {
				if (response.success) {
					if (response.data.redirect) {
						window.location.href = response.data.redirect;
					} else if (response.data.new_label) {
						$btn.text(response.data.new_label);
						$btn.prop('disabled', false).css('opacity', '1');

						if (action === 'lock') {
							const $container = $btn.closest(
								'.gravityops-forum-topic'
							);
							const isModerator =
								$container.find('.gofrm-moderation-controls')
									.length > 0;
							$container
								.find('.gofrm-locked-message')
								.toggleClass(
									'gofrm-hidden',
									!response.data.is_locked
								);
							$container
								.find('.gofrm-moderator-notice')
								.toggleClass(
									'gofrm-hidden',
									!response.data.is_locked
								);
							if (!isModerator) {
								$container
									.find('.gofrm-form-wrapper')
									.toggleClass(
										'gofrm-hidden',
										response.data.is_locked
									);
							}
						}
					} else {
						location.reload();
					}
				} else {
					// eslint-disable-next-line no-alert -- Intentional error feedback.
					window.alert('Error: ' + response.data);
					$btn.prop('disabled', false).css('opacity', '1');
				}
			}
		).fail(function () {
			// eslint-disable-next-line no-alert -- Intentional error feedback.
			window.alert('AJAX error');
			$btn.prop('disabled', false).css('opacity', '1');
		});
	});

	// Move a topic to another forum
	$('.gofrm-move-topic').on('click', function (e) {
		e.preventDefault();
		const $btn = $(this);
		const $target = $btn
			.closest('.gofrm-move-topic-controls')
			.find('.gofrm-move-topic-target');
		const targetForumId = $target.val();

		if (!targetForumId) {
			// eslint-disable-next-line no-alert -- Intentional error feedback.
			window.alert('Choose a forum to move the topic to.');
			return;
		}

		const payload = {
			action: 'gofrm_moderate_topic',
			nonce: gofrmFrontend.nonce,
			moderate_action: 'move',
			topic_id: $btn.data('topic-id'),
			target_forum_id: targetForumId,
		};

		$btn.prop('disabled', true).css('opacity', '0.5');

		$.post(gofrmFrontend.ajaxUrl, payload, function (response) {
			if (response.success && response.data.redirect) {
				window.location.href = response.data.redirect;
			} else {
				// eslint-disable-next-line no-alert -- Intentional error feedback.
				window.alert('Error: ' + response.data);
				$btn.prop('disabled', false).css('opacity', '1');
			}
		}).fail(function () {
			// eslint-disable-next-line no-alert -- Intentional error feedback.
			window.alert('AJAX error');
			$btn.prop('disabled', false).css('opacity', '1');
		});
	});

	// Reply Moderation
	$('.gofrm-moderate-reply').on('click', function (e) {
		e.preventDefault();
		const $btn = $(this);
		const action = $btn.data('action');

		if (action === 'delete') {
			if (
				// eslint-disable-next-line no-alert -- Intentional delete confirmation.
				!window.confirm('Are you sure you want to delete this reply?')
			) {
				return;
			}
		}

		$btn.prop('disabled', true).css('opacity', '0.5');

		const replyId = $btn.data('reply-id');
		$.post(
			gofrmFrontend.ajaxUrl,
			{
				action: 'gofrm_moderate_reply',
				nonce: gofrmFrontend.nonce,
				moderate_action: action,
				reply_id: replyId,
			},
			function (response) {
				if (response.success) {
					if (action === 'delete') {
						$btn.closest('.gofrm-post--reply').fadeOut(function () {
							$(this).remove();
						});
					} else {
						location.reload();
					}
				} else {
					// eslint-disable-next-line no-alert -- Intentional error feedback.
					window.alert('Error: ' + response.data);
					$btn.prop('disabled', false).css('opacity', '1');
				}
			}
		).fail(function () {
			// eslint-disable-next-line no-alert -- Intentional error feedback.
			window.alert('AJAX error');
			$btn.prop('disabled', false).css('opacity', '1');
		});
	});

	// Post Editing
	$('.gofrm-edit-post').on('click', function (e) {
		e.preventDefault();
		const $btn = $(this);
		let $post = $btn.closest('.gofrm-post');
		if (!$post.length && $btn.data('type') === 'topic') {
			$post = $btn
				.closest('.gravityops-forum-topic')
				.find('.gofrm-post--topic');
		}

		if ($post.hasClass('gofrm-is-editing')) {
			return;
		}

		$post.addClass('gofrm-is-editing');
		const $contentContainer = $post.find('.gofrm-post-content');
		const $contentRaw = $contentContainer.find('.gofrm-post-content-raw');
		const currentText = $contentRaw.val() || $contentRaw.text().trim();

		const $contentInner = $contentContainer.find(
			'.gofrm-post-content-inner'
		);
		$contentInner.hide();
		$contentContainer.append(`
            <div class="gofrm-edit-wrapper">
                <textarea class="gofrm-edit-textarea" style="width: 100%; min-height: 100px;"></textarea>
                <div class="gofrm-edit-actions" style="margin-top: 10px;">
                    <button class="button gofrm-save-edit">Save</button>
                    <button class="button gofrm-cancel-edit">Cancel</button>
                </div>
            </div>
        `);

		const $wrapper = $contentContainer.find('.gofrm-edit-wrapper');
		// Set as a value, never as markup: the text is what a member typed.
		$wrapper.find('.gofrm-edit-textarea').val(currentText);

		$wrapper.find('.gofrm-save-edit').on('click', function () {
			const newContent = $wrapper.find('.gofrm-edit-textarea').val();
			const $saveBtn = $(this);
			$saveBtn.prop('disabled', true).text('Saving...');

			const type = $btn.data('type'); // 'topic' or 'reply'
			const ajaxAction =
				type === 'topic'
					? 'gofrm_moderate_topic'
					: 'gofrm_moderate_reply';
			const data = {
				action: ajaxAction,
				nonce: gofrmFrontend.nonce,
				moderate_action: 'edit',
				content: newContent,
			};
			const id = $btn.data('id');
			if (type === 'topic') {
				data.topic_id = id;
			} else {
				data.reply_id = id;
			}

			$.post(gofrmFrontend.ajaxUrl, data, function (response) {
				if (response.success) {
					$contentInner.html(response.data.content).show();
					$contentRaw.val(newContent).text(newContent);
					$wrapper.remove();
					$post.removeClass('gofrm-is-editing');
				} else {
					// eslint-disable-next-line no-alert -- Intentional error feedback.
					window.alert('Error: ' + response.data);
					$saveBtn.prop('disabled', false).text('Save');
				}
			}).fail(function () {
				// eslint-disable-next-line no-alert -- Intentional error feedback.
				window.alert('AJAX error');
				$saveBtn.prop('disabled', false).text('Save');
			});
		});

		$wrapper.find('.gofrm-cancel-edit').on('click', function () {
			$wrapper.remove();
			$contentInner.show();
			$post.removeClass('gofrm-is-editing');
		});
	});

	// Dismissible notices
	$(document).on('click', '.gofrm-notice-dismiss', function (e) {
		e.preventDefault();
		$(this).closest('.gofrm-notice').fadeOut();
	});

	// Subscription Toggling
	$('.gofrm-toggle-subscription').on('click', function (e) {
		e.preventDefault();
		const $btn = $(this);
		const id = $btn.data('id');
		const type = $btn.data('type');

		$btn.prop('disabled', true).css('opacity', '0.5');

		$.post(
			gofrmFrontend.ajaxUrl,
			{
				action: 'gofrm_toggle_subscription',
				nonce: gofrmFrontend.nonce,
				entity_id: id,
				entity_type: type,
			},
			function (response) {
				if (response.success) {
					$btn.text(response.data.label);
					if (response.data.subscribed) {
						$btn.addClass('gofrm-is-subscribed');
					} else {
						$btn.removeClass('gofrm-is-subscribed');
					}
				} else {
					// eslint-disable-next-line no-alert -- Intentional error feedback.
					window.alert('Error: ' + response.data);
				}
				$btn.prop('disabled', false).css('opacity', '1');
			}
		).fail(function () {
			// eslint-disable-next-line no-alert -- Intentional error feedback.
			window.alert('AJAX error');
			$btn.prop('disabled', false).css('opacity', '1');
		});
	});

	$('.gofrm-notice[data-auto-dismiss]').each(function () {
		const $notice = $(this);
		const timeout = parseInt($notice.data('auto-dismiss'), 10);
		if (timeout > 0) {
			setTimeout(function () {
				$notice.fadeOut();
			}, timeout);
		}
	});

	// Remove notice query params from URL
	if (
		window.history.replaceState &&
		window.location.search.indexOf('gofrm_notice') !== -1
	) {
		const url = new URL(window.location.href);
		url.searchParams.delete('gofrm_notice');
		url.searchParams.delete('gofrm_err');
		url.searchParams.delete('gofrm_err_code');
		url.searchParams.delete('gofrm_eid');
		window.history.replaceState({}, '', url.toString());
	}
});
