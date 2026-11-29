/**
 * Shared AJAX controller for the GravityOps review and survey prompts.
 */
(function () {
	if (window.gopsFeedbackActionsBound) {
		return;
	}
	window.gopsFeedbackActionsBound = true;

	function request(data) {
		return fetch(window.ajaxurl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type':
					'application/x-www-form-urlencoded; charset=UTF-8',
			},
			body: new URLSearchParams(data).toString(),
		}).then(function (response) {
			return response.json().then(function (json) {
				if (!response.ok || !json.success) {
					throw new Error(
						json.data && json.data.message
							? json.data.message
							: 'The request failed.'
					);
				}
				return json.data || {};
			});
		});
	}

	function showRequestError(message) {
		const container =
			document.querySelector('.gops-notices') || document.body;
		const notice = document.createElement('div');
		notice.className = 'notice notice-error';
		notice.setAttribute('role', 'alert');
		const text = document.createElement('p');
		text.textContent = message;
		notice.appendChild(text);
		container.appendChild(notice);
	}

	function replaceCardMessage(message) {
		const card = document.querySelector('[data-gops-survey-result]');
		if (!card) {
			return;
		}
		const heading = document.createElement('h2');
		heading.textContent = message;
		card.replaceChildren(heading);
	}

	document.addEventListener(
		'click',
		function (event) {
			const dismiss = event.target.closest(
				'.gops-feedback-notice .notice-dismiss'
			);
			const actionButton = event.target.closest('.gops-survey-action');
			if (!dismiss && !actionButton) {
				return;
			}

			const notice = event.target.closest('.gops-feedback-notice');
			const nonceInput = document.querySelector(
				'[data-gops-survey-form] input[name="nonce"]'
			);
			const fallbackNonce = nonceInput ? nonceInput.value : '';
			const nonce = notice
				? notice.getAttribute('data-gops-feedback-nonce')
				: fallbackNonce;
			const action = notice
				? notice.getAttribute('data-gops-feedback-action')
				: 'gops_survey_action';
			let value = notice
				? notice.getAttribute('data-gops-feedback-value')
				: 'skip';
			if (actionButton) {
				value = actionButton.getAttribute('data-gops-survey-action');
			}
			const data = { action, nonce: nonce || '' };
			if ('gops_survey_action' === action) {
				data.survey_action = value;
			} else if (notice) {
				data.prefix =
					notice.getAttribute('data-gops-feedback-prefix') || '';
				data.capability =
					notice.getAttribute('data-gops-feedback-capability') || '';
			}

			event.preventDefault();
			event.stopImmediatePropagation();
			request(data)
				.then(function (result) {
					if (notice) {
						notice.remove();
						return;
					}
					replaceCardMessage(result.message || 'Survey updated.');
				})
				.catch(function (error) {
					showRequestError(error.message);
				});
		},
		true
	);

	document.addEventListener('submit', function (event) {
		const form = event.target.closest('[data-gops-survey-form]');
		if (!form) {
			return;
		}
		event.preventDefault();
		const data = {
			...Object.fromEntries(new FormData(form).entries()),
			action: 'gops_survey_action',
			survey_action: 'done',
		};
		request(data)
			.then(function (result) {
				replaceCardMessage(
					result.message || 'Thank you for your feedback!'
				);
			})
			.catch(function (error) {
				showRequestError(error.message);
			});
	});
})();
