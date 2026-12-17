/* global gofrmAdmin */
jQuery(document).ready(function ($) {
	// General toggle handler
	$('.gofrm-toggle-target').on('click', function (e) {
		e.preventDefault();
		const target = $(this).data('target');
		if (target) {
			$(target).toggle();
		}
	});

	// Confirm destructive actions; the message comes from the data-gofrm-confirm attribute.
	$(document).on('click', '[data-gofrm-confirm]', function (e) {
		// eslint-disable-next-line no-alert
		if (!window.confirm($(this).data('gofrm-confirm'))) {
			e.preventDefault();
			e.stopImmediatePropagation();
		}
	});

	// New forum: an access set with audience keys presets the private status (premium).
	$('#gofrm_access_id').on('change', function () {
		const status = $(this)
			.find('option:selected')
			.data('gofrm-private-status');
		if (status) {
			$('#gofrm_forum_status').val(status);
		}
	});

	// Copy shortcode to clipboard
	$('.gofrm-copy-shortcode').on('click', function () {
		const $this = $(this);
		const text = $this.text();

		const doFlash = function () {
			const originalBackground = $this.css('background-color');
			const originalColor = $this.css('color');

			$this.css({
				'background-color': '#99D328',
				color: '#fff',
			});

			setTimeout(function () {
				$this.css({
					'background-color': originalBackground,
					color: originalColor,
				});
			}, 500);
		};

		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(doFlash);
		} else {
			// Fallback
			const $temp = $('<input>');
			$('body').append($temp);
			$temp.val(text).trigger('select');
			document.execCommand('copy');
			$temp.remove();
			doFlash();
		}
	});

	// Toggle forum page dropdown based on rewrite rules checkbox
	$('#gofrm_enable_rewrites').on('change', function () {
		if ($(this).is(':checked')) {
			$('#gofrm_forum_page_container').hide();
		} else {
			$('#gofrm_forum_page_container').show();
		}
	});

	// Auto-slugify name into slug field if empty
	$(document).on(
		'input',
		'input#gofrm_add_board_name, input#gofrm_forum_name, input[id^="gofrm_board_name_"], input[id^="gofrm_edit_forum_name_"]',
		function () {
			const $this = $(this);
			const $form = $this.closest('form');
			const $slug = $form.find('input[name="slug"]');
			if (
				$slug.length &&
				($slug.val() === '' || $slug.data('auto-filled') === '1')
			) {
				const slugified = $this
					.val()
					.toLowerCase()
					.replace(/[^a-z0-9\s-]/g, '') // remove prohibited chars
					.replace(/\s+/g, '-') // replace spaces with hyphens
					.replace(/-+/g, '-') // remove duplicate hyphens
					.replace(/^-+|-+$/g, ''); // remove leading/trailing hyphens
				$slug.val(slugified);
				$slug.data('auto-filled', '1');
			}
		}
	);

	$(document).on(
		'input',
		'input#gofrm_add_board_slug, input#gofrm_forum_slug, input[id^="gofrm_board_slug_"], input[id^="gofrm_edit_forum_slug_"]',
		function () {
			$(this).data('auto-filled', '0');
		}
	);

	// Handle notice dismissal
	$(document).on(
		'click',
		'.gofrm-global-notice .notice-dismiss',
		function () {
			if (typeof gofrmAdmin === 'undefined') {
				return;
			}

			$.post(gofrmAdmin.ajaxUrl, {
				action: gofrmAdmin.dismissAction,
				nonce: gofrmAdmin.nonce,
			});
		}
	);
});
