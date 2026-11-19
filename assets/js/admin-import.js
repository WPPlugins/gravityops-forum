(() => {
	const config = window.gofrmImport;
	const root = document.querySelector('[data-gofrm-import]');
	if (!config || !root) {
		return;
	}

	const find = (name) => root.querySelector(`[data-gofrm-import-${name}]`);
	const state = {
		source: null,
		uploadId: '',
		jobId: config.jobId || '',
		running: false,
		paused: false,
	};

	/**
	 * Post an import request. Every value is passed in, never read from the page after an await.
	 *
	 * @param {string}          action Request action.
	 * @param {Object|FormData} fields Request fields.
	 * @return {Promise<Object>} The response data.
	 */
	const post = async (action, fields) => {
		const body = fields instanceof FormData ? fields : new FormData();
		if (!(fields instanceof FormData)) {
			Object.entries(fields || {}).forEach(([key, value]) =>
				body.append(key, value)
			);
		}
		body.append('action', action);
		body.append('nonce', config.nonce);

		const response = await fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body,
		});

		let json = null;
		try {
			json = await response.json();
		} catch (error) {
			throw new Error(
				`The server returned an unexpected response (HTTP ${response.status}).`
			);
		}

		if (!json || !json.success) {
			throw new Error(json?.data?.message || 'The request failed.');
		}

		return json.data;
	};

	const showNotice = (message, type = 'error') => {
		const notice = find('notice');
		notice.className = `gofrm-import-notice notice notice-${type}`;
		notice.textContent = message;
		notice.hidden = !message;
	};

	const sourceFields = () => {
		const fields = { source: state.source.type };
		if (state.source.upload_id) {
			fields.upload_id = state.source.upload_id;
		}
		if ('' !== state.source.board) {
			fields.board = state.source.board;
		}
		return fields;
	};

	const setRunning = (running) => {
		state.running = running;
		root.querySelectorAll('[data-gofrm-import-start]').forEach((button) => {
			button.disabled = running;
		});
	};

	const setCancelVisible = (visible) => {
		root.querySelectorAll('[data-gofrm-import-cancel]').forEach(
			(button) => {
				button.hidden = !visible;
			}
		);
	};

	const renderStatus = (status) => {
		const progress = find('progress');
		progress.hidden = false;
		find('progress-fill').style.width = `${status.progress}%`;

		const counts = status.counts || {};
		const skipped = Object.values(status.skipped || {}).reduce(
			(sum, count) => sum + count,
			0
		);
		find('progress-text').textContent =
			`${status.dry_run ? 'Dry run. ' : ''}Phase: ${status.phase}, ${status.progress}%. ` +
			`Topics ${counts.topics_imported || 0}, replies ${
				counts.replies_imported || 0
			}, already imported ${
				(counts.topics_already_imported || 0) +
				(counts.replies_already_imported || 0)
			}, skipped ${skipped}, failed ${counts.failed || 0}.`;

		const list = find('progress-warnings');
		(status.warnings || []).forEach((warning) => {
			const item = document.createElement('li');
			item.textContent = warning;
			list.appendChild(item);
		});
	};

	const runJob = async () => {
		if (state.running || !state.jobId) {
			return;
		}

		const jobId = state.jobId;
		state.paused = false;
		setRunning(true);
		setCancelVisible(true);
		find('pause').hidden = false;
		find('resume-button').hidden = true;
		const resume = find('resume');
		if (resume) {
			resume.hidden = true;
		}

		try {
			while (!state.paused) {
				const status = await post('gofrm_import_batch', {
					job_id: jobId,
				});
				renderStatus(status);
				if (status.done) {
					state.jobId = '';
					find('report').innerHTML = status.report_html || '';
					find('pause').hidden = true;
					setCancelVisible(false);
					find('source-card').hidden = false;
					showNotice(
						status.dry_run
							? 'Dry run finished.'
							: 'Import finished.',
						'success'
					);
					break;
				}
			}
		} catch (error) {
			showNotice(`${error.message} Use Resume to try the batch again.`);
			state.paused = true;
		}

		setRunning(false);
		if (state.paused && state.jobId) {
			find('pause').hidden = true;
			find('resume-button').hidden = false;
		}
	};

	const loadPreview = async (fields) => {
		const preview = find('preview');
		preview.setAttribute('aria-busy', 'true');
		try {
			const data = await post('gofrm_import_preview', fields);
			preview.innerHTML = data.html;
			showNotice('');
		} catch (error) {
			showNotice(error.message);
		}
		preview.removeAttribute('aria-busy');
	};

	const searchTimers = new WeakMap();
	const searchRuns = new WeakMap();

	/**
	 * Replace the found-user options of one author choice, keeping its fixed choices and the
	 * selected user.
	 *
	 * @param {HTMLSelectElement} select The author's select.
	 * @param {Array<Object>}     users  Users found: id and label.
	 */
	const fillAuthorSelect = (select, users) => {
		select
			.querySelectorAll('option[data-gofrm-import-author-user]')
			.forEach((option) => {
				if (!option.selected) {
					option.remove();
				}
			});
		users.forEach((user) => {
			const value = String(user.id);
			if (select.querySelector(`option[value="${value}"]`)) {
				return;
			}
			const option = document.createElement('option');
			option.value = value;
			option.textContent = user.label;
			option.dataset.gofrmImportAuthorUser = '';
			select.appendChild(option);
		});
	};

	const searchUsers = async (input) => {
		const choice = input.closest('[data-gofrm-import-author-choice]');
		const select = choice
			? choice.querySelector('[data-gofrm-import-author-select]')
			: null;
		const term = input.value.trim();
		if (!select || '' === term) {
			return;
		}

		const run = (searchRuns.get(input) || 0) + 1;
		searchRuns.set(input, run);
		try {
			const data = await post('gofrm_import_users', { term });
			// A slower, older search must not overwrite a newer one.
			if (searchRuns.get(input) !== run) {
				return;
			}
			const users = data.users || [];
			fillAuthorSelect(select, users);
			// Searching means a user is wanted: select the best match, which the list shows.
			if (users.length) {
				select.value = String(users[0].id);
			}
			input.setAttribute(
				'aria-description',
				`${users.length} users found. The first is selected; choose another in the list.`
			);
		} catch (error) {
			showNotice(error.message);
		}
	};

	root.addEventListener('input', (event) => {
		const input = event.target.closest('[data-gofrm-import-author-search]');
		if (!input) {
			return;
		}
		clearTimeout(searchTimers.get(input));
		searchTimers.set(
			input,
			setTimeout(() => searchUsers(input), 300)
		);
	});

	root.addEventListener('click', async (event) => {
		const target = event.target.closest('button');
		if (!target || !root.contains(target)) {
			return;
		}

		if (target.matches('[data-gofrm-import-upload]')) {
			const input = find('file');
			const file = input.files[0];
			const status = find('upload-status');
			if (!file) {
				showNotice('Choose an .xml export file first.');
				return;
			}
			const fields = new FormData();
			fields.append('file', file);
			status.textContent = 'Uploading…';
			target.disabled = true;
			try {
				const data = await post('gofrm_import_upload', fields);
				state.uploadId = data.upload_id;
				status.textContent = `${file.name} uploaded.`;
				const radio = root.querySelector(
					'input[name="gofrm_import_source"][value="wxr"]'
				);
				if (radio) {
					radio.checked = true;
				}
				showNotice('');
			} catch (error) {
				status.textContent = '';
				showNotice(error.message);
			}
			target.disabled = false;
			return;
		}

		if (target.matches('[data-gofrm-import-preview-button]')) {
			const checked = root.querySelector(
				'input[name="gofrm_import_source"]:checked'
			);
			if (!checked) {
				showNotice('Choose a source.');
				return;
			}
			if ('wxr' === checked.value && !state.uploadId) {
				showNotice('Upload the export file first.');
				return;
			}
			const board = find('board');
			state.source = {
				type: checked.value,
				upload_id: 'wxr' === checked.value ? state.uploadId : '',
				board: 'wpforo' === checked.value && board ? board.value : '',
			};
			find('report').innerHTML = '';
			await loadPreview(sourceFields());
			return;
		}

		if (target.matches('[data-gofrm-import-refresh]')) {
			const fields = new FormData(find('options'));
			Object.entries(sourceFields()).forEach(([key, value]) =>
				fields.append(key, value)
			);
			await loadPreview(fields);
			return;
		}

		if (target.matches('[data-gofrm-import-start]')) {
			if (state.running) {
				return;
			}
			const fields = new FormData(find('options'));
			Object.entries(sourceFields()).forEach(([key, value]) =>
				fields.append(key, value)
			);
			find('report').innerHTML = '';
			find('progress-warnings').innerHTML = '';
			setRunning(true);
			let started = false;
			try {
				const status = await post('gofrm_import_start', fields);
				state.jobId = status.job_id;
				started = true;
				renderStatus(status);
				showNotice('');
			} catch (error) {
				showNotice(error.message);
			}
			setRunning(false);
			if (started) {
				await runJob();
			}
			return;
		}

		if (target.matches('[data-gofrm-import-continue]')) {
			find('source-card').hidden = false;
			await runJob();
			return;
		}

		if (target.matches('[data-gofrm-import-pause]')) {
			state.paused = true;
			target.hidden = true;
			return;
		}

		if (target.matches('[data-gofrm-import-resume-button]')) {
			await runJob();
			return;
		}

		if (target.matches('[data-gofrm-import-cancel]')) {
			const jobId = state.jobId;
			if (
				!jobId ||
				// eslint-disable-next-line no-alert
				!window.confirm(
					'Cancel this import? Content already imported is kept.'
				)
			) {
				return;
			}
			state.paused = true;
			try {
				await post('gofrm_import_cancel', { job_id: jobId });
				state.jobId = '';
				find('progress').hidden = true;
				find('source-card').hidden = false;
				const resume = find('resume');
				if (resume) {
					resume.hidden = true;
				}
				showNotice('Import cancelled.', 'success');
			} catch (error) {
				showNotice(error.message);
			}
		}
	});
})();
