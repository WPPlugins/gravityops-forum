jQuery(document).ready(function ($) {
	$('#gofrm_enable_rewrites').on('change', function () {
		$('#gofrm_strict_rewrites_container').css(
			'display',
			this.checked ? 'block' : 'none'
		);
	});
	$('#gofrm_forum_slug_setting').on('input', function () {
		const codes = $('#gofrm_strict_rewrites_container code');
		codes.text('/' + (this.value || 'forum') + '/');
	});
});
