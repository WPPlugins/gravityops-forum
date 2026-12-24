(function () {
	const recentlyModifiedSlugs = new Set();
	const inFlightSlugs = new Set();
	let backgroundRefreshXhr = null;

	function qs(s, c) {
		return (c || document).querySelector(s);
	}
	function qsa(s, c) {
		return Array.prototype.slice.call((c || document).querySelectorAll(s));
	}
	function getAdminConfig() {
		const root = qs('.gops-admin');
		const fallback = {};
		if (root) {
			fallback.nonce = root.getAttribute('data-gops-nonce') || '';
			fallback.ajaxUrl = root.getAttribute('data-gops-ajax') || '';
			fallback.coreVersion =
				root.getAttribute('data-gops-core-version') || '';
		}
		return Object.assign({}, fallback, window.gopsAdmin || {});
	}

	function showNotice(type, message) {
		const wrap = qs('.gops-admin') || document;
		const header = qs('.gops-header', wrap) || qs('.gops-header');
		const box = ensureNoticesContainer(
			wrap,
			header || wrap.firstElementChild
		);
		if (!box) {
			return;
		}
		const notice = document.createElement('div');
		notice.className = 'notice notice-' + type + ' is-dismissible';
		const p = document.createElement('p');
		p.textContent = message;
		notice.appendChild(p);
		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'notice-dismiss';
		btn.innerHTML =
			'<span class="screen-reader-text">Dismiss this notice.</span>';
		btn.addEventListener('click', function () {
			notice.remove();
		});
		notice.appendChild(btn);
		box.appendChild(notice);
	}

	function setButtonLoading(btn, isLoading) {
		if (!btn) {
			return;
		}
		if (isLoading) {
			if (!btn.dataset.gopsOriginalText) {
				btn.dataset.gopsOriginalText = btn.textContent.trim();
			}
			btn.classList.add('is-loading');
			btn.disabled = true;
			if (!qs('.gops-spinner', btn)) {
				const spinner = document.createElement('span');
				spinner.className = 'gops-spinner';
				btn.appendChild(spinner);
			}
		} else {
			btn.classList.remove('is-loading');
			btn.disabled = false;
			const spinner = qs('.gops-spinner', btn);
			if (spinner) {
				spinner.remove();
			}
		}
	}

	// Blocks the whole screen while a plugin is updated, activated or deactivated.
	// A request that boots while WordPress is still replacing a plugin's files
	// loads a half-written copy and can fatal, so nothing else may start meanwhile.
	let dashboardBusy = false;

	function warnBeforeLeaving(e) {
		e.preventDefault();
		e.returnValue = '';
	}

	function setDashboardBusy(isBusy, label) {
		dashboardBusy = isBusy;
		let overlay = qs('.gops-busy-overlay');
		if (isBusy) {
			if (!overlay) {
				overlay = document.createElement('div');
				overlay.className = 'gops-busy-overlay';
				overlay.setAttribute('role', 'status');
				overlay.setAttribute('aria-live', 'polite');
				const box = document.createElement('div');
				box.className = 'gops-busy-overlay__box';
				const spinner = document.createElement('span');
				spinner.className = 'gops-spinner gops-busy-overlay__spinner';
				const text = document.createElement('p');
				text.className = 'gops-busy-overlay__label';
				const hint = document.createElement('p');
				hint.className = 'gops-busy-overlay__hint';
				hint.textContent =
					'Please stay on this page until it finishes.';
				box.appendChild(spinner);
				box.appendChild(text);
				box.appendChild(hint);
				overlay.appendChild(box);
				document.body.appendChild(overlay);
			}
			qs('.gops-busy-overlay__label', overlay).textContent =
				label || 'Working…';
			window.addEventListener('beforeunload', warnBeforeLeaving);
		} else {
			if (overlay) {
				overlay.remove();
			}
			window.removeEventListener('beforeunload', warnBeforeLeaving);
		}
	}

	function ajaxRequest(action, data) {
		const cfg = getAdminConfig();
		const url = cfg.ajaxUrl || window.ajaxurl || '';
		const payload = Object.assign(
			{
				action,
				nonce: cfg.nonce || '',
				gops_filter:
					new URLSearchParams(window.location.search).get(
						'gops_filter'
					) || 'all',
			},
			data || {}
		);
		// Names the core version that drew this page, so the same copy answers the request.
		if (cfg.coreVersion) {
			payload.gops_core_version = cfg.coreVersion;
		}
		return jQuery.post(url, payload);
	}

	function getAjaxErrorMessage(resp, fallback) {
		if (resp && resp.responseJSON && resp.responseJSON.data) {
			return resp.responseJSON.data.message || fallback;
		}
		if (resp && resp.responseText) {
			const text = resp.responseText.trim();
			if (text === '-1') {
				return 'Security check failed. Refresh and try again.';
			}
			// A PHP fatal returns WordPress's HTML "critical error" page, not JSON.
			if (text.startsWith('<') || resp.status >= 500) {
				return 'The server ran into an error before it could finish. Reload the page to see the current status, and check the site error log for details.';
			}
			return text;
		}
		return fallback;
	}

	function initTableFilters() {
		qsa('[data-gops-table-filter]').forEach(function (root) {
			const rows = qsa('[data-gops-filter-row]', root);
			const search = qs('[data-gops-filter-search]', root);
			const selects = qsa('[data-gops-filter-select]', root);
			const count = qs('[data-gops-filter-count]', root);
			const empty = qs('[data-gops-filter-empty]', root);
			const itemLabel =
				root.getAttribute('data-gops-item-label') || 'item';

			function applyFilters() {
				const query = search ? search.value.trim().toLowerCase() : '';
				let visible = 0;

				rows.forEach(function (row) {
					const matchesSearch =
						!query || row.textContent.toLowerCase().includes(query);
					const matchesSelects = selects.every(function (select) {
						const value = select.value;
						const key = select.getAttribute(
							'data-gops-filter-select'
						);
						return (
							!value ||
							row.getAttribute('data-gops-filter-' + key) ===
								value
						);
					});
					const matches = matchesSearch && matchesSelects;
					row.hidden = !matches;
					if (matches) {
						visible += 1;
					}
				});

				if (count) {
					count.textContent =
						visible +
						' ' +
						(visible === 1 ? itemLabel : itemLabel + 's');
				}
				if (empty) {
					empty.hidden = visible !== 0;
				}
			}

			if (search) {
				search.addEventListener('input', applyFilters);
			}
			selects.forEach(function (select) {
				select.addEventListener('change', applyFilters);
			});
			applyFilters();
		});
	}

	document.addEventListener('submit', function (event) {
		const form = event.target.closest('.gops-feed-toggle');
		if (!form || !window.fetch || !window.FormData) {
			return;
		}

		event.preventDefault();
		const button = qs('button[type="submit"]', form);
		const row = form.closest('tr');
		const badge = row ? qs('.gops-feed-status .gops-badge', row) : null;
		const payload = new FormData(form);
		payload.set('action', form.getAttribute('data-gops-ajax-action'));
		setButtonLoading(button, true);

		fetch(form.getAttribute('data-gops-ajax-url'), {
			method: 'POST',
			credentials: 'same-origin',
			body: payload,
		})
			.then(function (response) {
				// admin-ajax answers -1 for a failed nonce and an HTML page for a PHP fatal;
				// neither is JSON, so read text and explain it instead of a parse error.
				return response.text().then(function (text) {
					let data = null;
					try {
						data = JSON.parse(text);
					} catch (parseError) {
						data = null;
					}
					// "-1" parses as a number, so require an object.
					if (data && typeof data === 'object') {
						return data;
					}
					throw new Error(
						getAjaxErrorMessage(
							{ responseText: text, status: response.status },
							'The feed status could not be updated.'
						)
					);
				});
			})
			.then(function (response) {
				if (!response || !response.success) {
					throw new Error(
						response && response.data && response.data.message
							? response.data.message
							: 'The feed status could not be updated.'
					);
				}

				button.textContent = response.data.action_label;
				button.classList.toggle(
					'button-primary',
					!response.data.active
				);
				if (badge) {
					badge.textContent = response.data.status_label;
					badge.classList.toggle(
						'gops-badge--ok',
						response.data.active
					);
					badge.classList.toggle(
						'gops-badge--warn',
						!response.data.active
					);
				}
			})
			.catch(function (error) {
				showNotice(
					'error',
					error && error.message
						? error.message
						: 'The feed status could not be updated.'
				);
			})
			.finally(function () {
				setButtonLoading(button, false);
			});
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initTableFilters);
	} else {
		initTableFilters();
	}

	// The number of the last article request, and the article the server put on the page.
	let docsRequest = 0;
	let firstDocsButton = null;

	function setDocsLoading(docsRoot, isLoading) {
		if (!docsRoot) {
			return;
		}
		docsRoot.classList.toggle('is-loading', !!isLoading);
		const buttons = qsa('.gops-docs__nav-link', docsRoot);
		buttons.forEach(function (button) {
			button.disabled = !!isLoading;
		});
	}

	function renderDocsArticle(docsRoot, data) {
		const wrap = qs('.gops-docs__article-wrap', docsRoot);
		if (!wrap || !data) {
			return;
		}

		const article = document.createElement('article');
		article.id = data.id || '';
		article.className = 'gops-docs__article';
		article.setAttribute('data-gops-doc-active', data.path || '');
		article.setAttribute('tabindex', '-1');

		const header = document.createElement('header');
		header.className = 'gops-docs__article-header';

		const title = document.createElement('h2');
		title.className = 'gops-docs__article-title';
		title.textContent = data.title || 'Docs';

		const body = document.createElement('div');
		body.className = 'gops-docs__body';
		body.innerHTML = data.html || '';

		// Docs that sit in the docs root have no category, so they get no kicker.
		if (data.category) {
			const kicker = document.createElement('span');
			kicker.className = 'gops-docs__category-kicker';
			kicker.textContent = data.category;
			header.appendChild(kicker);
		}

		header.appendChild(title);
		article.appendChild(header);
		article.appendChild(body);
		wrap.innerHTML = '';
		wrap.appendChild(article);
		try {
			article.focus({ preventScroll: true });
		} catch (err) {
			article.focus();
		}
	}

	function getDocsScrollTop(element) {
		// Matches the sticky offset used by the docs nav/TOC.
		const offset = 42;
		return Math.max(
			0,
			element.getBoundingClientRect().top + window.pageYOffset - offset
		);
	}

	function scrollDocsArticleIntoView(docsRoot) {
		const article = qs('.gops-docs__article', docsRoot);
		if (!article) {
			return;
		}

		// Only pull the page up when the new article starts above the viewport;
		// otherwise the whole doc is already visible and scrolling would jar.
		const top = getDocsScrollTop(article);
		if (window.pageYOffset > top) {
			scrollDocsTo(top);
		}
	}

	// What GitHub makes of a heading, without the difference one or two hyphens make.
	function getDocsHeadingKey(text) {
		return text
			.trim()
			.toLowerCase()
			.replace(/[^\p{L}\p{M}\p{N}_\s-]/gu, '')
			.replace(/[\s-]+/g, '-')
			.replace(/^-|-$/g, '');
	}

	// Find a heading in the open article by its ID, or by the anchor GitHub gives it: "1.2 Setup" has the
	// ID "1-2-setup" here and "12-setup" there.
	function findDocsHeading(docsRoot, anchor) {
		if (!anchor) {
			return null;
		}
		const key = getDocsHeadingKey(anchor);
		return (
			qsa('.gops-docs__body [id]', docsRoot).find(function (item) {
				return item.id === anchor;
			}) ||
			qsa(
				'.gops-docs__body h2[id], .gops-docs__body h3[id], .gops-docs__body h4[id]',
				docsRoot
			).find(function (item) {
				return key && getDocsHeadingKey(item.textContent) === key;
			}) ||
			null
		);
	}

	// Move to a heading in the open article. Returns false when it has no such heading.
	function revealDocsAnchor(docsRoot, anchor) {
		const heading = findDocsHeading(docsRoot, anchor);
		if (!heading) {
			return false;
		}
		heading.setAttribute('tabindex', '-1');
		heading.focus({ preventScroll: true });
		scrollDocsTo(getDocsScrollTop(heading));
		return true;
	}

	function scrollDocsTo(top) {
		const reduceMotion =
			window.matchMedia &&
			window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		try {
			window.scrollTo({
				top,
				behavior: reduceMotion ? 'auto' : 'smooth',
			});
		} catch (err) {
			window.scrollTo(0, top);
		}
	}

	function renderDocsToc(docsRoot, data) {
		const toc = qs('.gops-docs__toc', docsRoot);
		if (!toc) {
			return;
		}

		const items = data && data.toc ? data.toc : [];
		if (!items.length) {
			toc.classList.add('is-empty');
			toc.innerHTML = '';
			return;
		}

		toc.classList.remove('is-empty');
		const title = document.createElement('h2');
		title.className = 'gops-docs__toc-title';
		title.textContent = 'On this page';

		const list = document.createElement('ul');
		list.className = 'gops-docs__toc-list';
		items.forEach(function (item) {
			const li = document.createElement('li');
			li.className =
				'gops-docs__toc-item gops-docs__toc-item--level-' +
				(item.level || 2);

			const a = document.createElement('a');
			a.href = '#' + (item.id || '');
			a.textContent = item.title || '';
			li.appendChild(a);
			list.appendChild(li);
		});

		toc.innerHTML = '';
		toc.appendChild(title);
		toc.appendChild(list);
	}

	function activateDocsButton(docsRoot, activeButton) {
		qsa('.gops-docs__nav-link', docsRoot).forEach(function (button) {
			const isActive = button === activeButton;
			button.classList.toggle('is-active', isActive);
			button.setAttribute('aria-current', isActive ? 'page' : 'false');
		});

		const group = activeButton.closest('.gops-docs__nav-group');
		const toggle = group ? qs('.gops-docs__nav-title', group) : null;
		const list = group ? qs('.gops-docs__nav-list', group) : null;
		if (toggle && list) {
			toggle.setAttribute('aria-expanded', 'true');
			list.classList.add('is-open');
		}
	}

	// Add an article to the browser's history, so Back returns to the one before it.
	function pushDocsAddress(docId, anchor) {
		const hash = '#' + (docId || '') + (anchor ? '/' + anchor : '');
		if (hash !== window.location.hash) {
			window.history.pushState(
				null,
				'',
				window.location.pathname + window.location.search + hash
			);
		}
	}

	function loadDocsButton(button, updateHash, anchor) {
		const docsRoot = button.closest('.gops-docs');
		if (!docsRoot) {
			return;
		}
		// Back can ask for another article while one is loading. Only the last one asked for is shown.
		docsRequest += 1;
		const request = docsRequest;
		if (button.classList.contains('is-active')) {
			setDocsLoading(docsRoot, false);
			if (updateHash && findDocsHeading(docsRoot, anchor)) {
				pushDocsAddress(
					button.getAttribute('data-gops-doc-id'),
					anchor
				);
			}
			revealDocsAnchor(docsRoot, anchor);
			return;
		}

		const page = docsRoot.getAttribute('data-gops-docs-page') || '';
		const token = docsRoot.getAttribute('data-gops-docs-token') || '';
		const doc = button.getAttribute('data-gops-doc-path') || '';
		if (!page || !doc) {
			showNotice('error', 'Missing documentation data.');
			return;
		}

		setDocsLoading(docsRoot, true);
		ajaxRequest('gops_load_doc', {
			page,
			doc,
			token,
		})
			.done(function (resp) {
				if (request !== docsRequest) {
					return;
				}
				if (resp && resp.success) {
					if (updateHash) {
						pushDocsAddress(resp.data.id, anchor);
					}
					renderDocsArticle(docsRoot, resp.data || {});
					renderDocsToc(docsRoot, resp.data || {});
					activateDocsButton(docsRoot, button);
					if (!revealDocsAnchor(docsRoot, anchor)) {
						scrollDocsArticleIntoView(docsRoot);
					}
				} else {
					const msg =
						(resp && resp.data && resp.data.message) ||
						'Unable to load documentation.';
					showNotice('error', msg);
				}
			})
			.fail(function (resp) {
				if (request !== docsRequest) {
					return;
				}
				showNotice(
					'error',
					getAjaxErrorMessage(resp, 'Unable to load documentation.')
				);
			})
			.always(function () {
				if (request === docsRequest) {
					setDocsLoading(docsRoot, false);
				}
			});
	}

	function upsertTileHtml(slug, html) {
		if (!slug || !html) {
			return;
		}

		const template = document.createElement('template');
		template.innerHTML = html;
		const tile = template.content.firstElementChild;
		if (!tile || tile.dataset.gopsTile !== slug) {
			return;
		}
		const existing = qsa('[data-gops-tile]').find(function (candidate) {
			return candidate.dataset.gopsTile === slug;
		});
		const category = tile.dataset.gopsCategory;
		const group = qsa('[data-gops-category-group]').find(function (item) {
			return item.dataset.gopsCategoryGroup === category;
		});
		const grid = group ? qs('.gops-grid', group) : qs('.gops-grid');
		if (existing) {
			existing.replaceWith(tile);
		} else if (grid) {
			grid.appendChild(tile);
		}
	}

	function reconcileTiles(data) {
		const wrapper = qs('.gops-catalog-groups');
		if (wrapper && data.categories) {
			data.categories.forEach(function (category) {
				let group = qsa('[data-gops-category-group]', wrapper).find(
					function (item) {
						return item.dataset.gopsCategoryGroup === category.id;
					}
				);
				if (!group) {
					group = document.createElement('section');
					group.className = 'gops-catalog-group';
					group.dataset.gopsCategoryGroup = category.id;
					const title = document.createElement('h2');
					title.className = 'gops-catalog-group__title';
					const grid = document.createElement('div');
					grid.className = 'gops-grid';
					group.append(title, grid);
				}
				qs('.gops-catalog-group__title', group).textContent =
					category.label;
				wrapper.appendChild(group);
			});
		}
		const order = data.ordered_slugs || Object.keys(data.tiles || {});
		order.forEach(function (slug) {
			if (recentlyModifiedSlugs.has(slug) || inFlightSlugs.has(slug)) {
				return;
			}
			if (data.tiles && data.tiles[slug]) {
				upsertTileHtml(slug, data.tiles[slug]);
			}
			const tile = qsa('[data-gops-tile]').find(function (item) {
				return item.dataset.gopsTile === slug;
			});
			if (!tile) {
				return;
			}
			const group = qsa('[data-gops-category-group]').find(
				function (item) {
					return (
						item.dataset.gopsCategoryGroup ===
						tile.dataset.gopsCategory
					);
				}
			);
			if (group) {
				qs('.gops-grid', group).appendChild(tile);
			}
			if (data.visible_slugs) {
				tile.hidden = !data.visible_slugs.includes(slug);
			}
		});
		if (data.fresh_catalog && data.ordered_slugs) {
			qsa('[data-gops-tile]').forEach(function (tile) {
				const slug = tile.dataset.gopsTile;
				if (
					!order.includes(slug) &&
					!recentlyModifiedSlugs.has(slug) &&
					!inFlightSlugs.has(slug)
				) {
					tile.remove();
				}
			});
		}
		qsa('[data-gops-category-group]').forEach(function (group) {
			group.hidden = !qsa('[data-gops-tile]', group).some(
				function (tile) {
					return !tile.hidden;
				}
			);
		});
		const empty = qs('[data-gops-empty]');
		if (empty) {
			empty.hidden = qsa('[data-gops-tile]').some(function (tile) {
				return !tile.hidden;
			});
		}
	}

	function updateUpdatesCount(count, updatableCount) {
		const tabs = qs('.gops-tabs');
		if (tabs) {
			let updatesTab = qs('[data-gops-tab="updates"]', tabs);
			if (count > 0) {
				if (!updatesTab) {
					const cfg = getAdminConfig();
					const href = cfg.updatesUrl || '';
					if (href) {
						updatesTab = document.createElement('a');
						updatesTab.className = 'gops-tab';
						updatesTab.setAttribute('data-gops-tab', 'updates');
						updatesTab.href = href;
						updatesTab.textContent = 'Updates';
						if (
							new URLSearchParams(window.location.search).get(
								'gops_filter'
							) === 'updates'
						) {
							updatesTab.classList.add('is-active');
						}
						const badge = document.createElement('span');
						badge.className = 'gops-tab__badge';
						badge.setAttribute('data-gops-updates-count', count);
						badge.textContent = String(count);
						updatesTab.appendChild(badge);
						const allTab = qs('[data-gops-tab="all"]', tabs);
						if (allTab && allTab.nextSibling) {
							tabs.insertBefore(updatesTab, allTab.nextSibling);
						} else {
							tabs.appendChild(updatesTab);
						}
					}
				} else {
					let badge = qs('.gops-tab__badge', updatesTab);
					if (!badge) {
						badge = document.createElement('span');
						badge.className = 'gops-tab__badge';
						updatesTab.appendChild(badge);
					}
					badge.setAttribute('data-gops-updates-count', count);
					badge.textContent = String(count);
				}
			} else if (updatesTab) {
				updatesTab.remove();
			}
		}

		const actionsWrap = qs('.gops-actions');
		if (actionsWrap) {
			const updateAllBtn = qs('.gops-update-all', actionsWrap);
			const effectiveUpdatableCount =
				typeof updatableCount !== 'undefined' ? updatableCount : count;
			if (effectiveUpdatableCount > 0) {
				actionsWrap.style.display = '';
				if (updateAllBtn) {
					updateAllBtn.textContent =
						'Update All (' + effectiveUpdatableCount + ')';
				}
			} else {
				actionsWrap.style.display = 'none';
			}
		}

		// Update WordPress sidebar menu badge
		const menuBadge = document.querySelector(
			'#toplevel_page_gravity_ops .update-plugins'
		);
		if (menuBadge) {
			if (count > 0) {
				menuBadge.className = 'update-plugins count-' + count;
				const inner = menuBadge.querySelector('.plugin-count');
				if (inner) {
					inner.textContent = String(count);
				}
			} else {
				menuBadge.remove();
			}
		}
	}

	function openChangelogModal(data) {
		const modal = qs('#gops-changelog-modal');
		if (!modal) {
			return;
		}
		const title = qs('.gops-modal__title', modal);
		const content = qs('.gops-modal__content', modal);
		const link = qs('.gops-modal__full-link', modal);
		if (title) {
			title.textContent = data.title || 'Changelog';
		}
		if (content) {
			content.innerHTML = data.changelog || 'Changelog not available.';
		}
		if (link) {
			if (data.full_url) {
				link.href = data.full_url;
				link.style.display = '';
			} else {
				link.style.display = 'none';
			}
		}
		modal.style.display = '';
		modal.classList.add('is-open');
		modal.setAttribute('aria-hidden', 'false');
	}

	function closeChangelogModal() {
		const modal = qs('#gops-changelog-modal');
		if (!modal) {
			return;
		}
		modal.classList.remove('is-open');
		modal.style.display = 'none';
		modal.setAttribute('aria-hidden', 'true');
	}

	// Relocate admin notices to appear just below our header on our pages and FS pages
	function ensureNoticesContainer(root, header) {
		if (!root || !header) {
			return null;
		}
		let box = qs('.gops-notices', root);
		if (!box) {
			box = document.createElement('div');
			box.className = 'gops-notices';
			box.setAttribute('aria-live', 'polite');
			header.insertAdjacentElement('afterend', box);
		}
		return box;
	}

	function moveNotices() {
		// GravityOps pages
		const wrap = qs('.gops-admin');
		if (wrap) {
			const header = qs('.gops-header', wrap);
			const box = ensureNoticesContainer(wrap, header);
			if (box) {
				const notices = qsa(
					'#wpbody-content div.notice, #wpbody-content div.updated, #wpbody-content div.error, #wpbody-content div.fs-notice, #wpbody-content div.update-nag'
				);
				notices.forEach((n) => {
					if (n.parentElement !== box) {
						box.appendChild(n);
						n.classList.add('inline');
					}
				});
			}
		}

		// Freemius containers
		const fsWrap =
			qs('#fs_account') ||
			qs('.fs-section.fs-full-size-wrapper') ||
			qs('.wrap .fs-section');
		if (fsWrap) {
			const fsHeader = qs('.gops-header', fsWrap) || qs('.gops-header');
			const box = ensureNoticesContainer(
				fsWrap,
				fsHeader || fsWrap.firstElementChild
			);
			if (box) {
				qsa(
					'#wpbody-content div.notice, #wpbody-content div.updated, #wpbody-content div.error, #wpbody-content div.fs-notice, #wpbody-content div.update-nag'
				).forEach(function (n) {
					if (n.parentElement !== box) {
						box.appendChild(n);
						n.classList.add('inline');
					}
				});
			}
		}
	}

	document.addEventListener('click', function (e) {
		const categoryToggle = e.target.closest('.gops-docs__nav-title');
		if (categoryToggle) {
			e.preventDefault();
			const group = categoryToggle.closest('.gops-docs__nav-group');
			const list = group ? qs('.gops-docs__nav-list', group) : null;
			if (!list) {
				return;
			}
			const isOpen =
				categoryToggle.getAttribute('aria-expanded') === 'true';
			categoryToggle.setAttribute(
				'aria-expanded',
				isOpen ? 'false' : 'true'
			);
			list.classList.toggle('is-open', !isOpen);
			return;
		}

		const docLink = e.target.closest('a[data-gops-doc-link]');
		if (docLink) {
			// Leave "open in a new tab" clicks to the browser; the link's hash opens the doc there.
			if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
				return;
			}
			const root = docLink.closest('.gops-docs');
			const path = docLink.getAttribute('data-gops-doc-link');
			const navLink = qsa('.gops-docs__nav-link', root).find(
				function (item) {
					return item.getAttribute('data-gops-doc-path') === path;
				}
			);
			if (!navLink) {
				return;
			}
			e.preventDefault();
			if (!root.classList.contains('is-loading')) {
				loadDocsButton(
					navLink,
					true,
					docLink.getAttribute('data-gops-doc-anchor')
				);
			}
			return;
		}

		// A link to a heading of the open article. Its own address would name the heading but not the article,
		// so a reload or Back could not tell which article to show.
		const headingLink = e.target.closest(
			'.gops-docs__toc a[href^="#"], .gops-docs__body a[href^="#"]'
		);
		if (headingLink) {
			if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
				return;
			}
			const root = headingLink.closest('.gops-docs');
			const anchor = headingLink.getAttribute('href').slice(1);
			if (findDocsHeading(root, anchor)) {
				e.preventDefault();
				pushDocsAddress(qs('.gops-docs__article', root).id, anchor);
				revealDocsAnchor(root, anchor);
			}
			return;
		}

		const button = e.target.closest('.gops-docs__nav-link');
		if (!button) {
			return;
		}

		const docsRoot = button.closest('.gops-docs');
		if (!docsRoot || button.classList.contains('is-active')) {
			return;
		}

		e.preventDefault();
		loadDocsButton(button, true);
	});

	// Tile navigation and state handling
	document.addEventListener('click', function (e) {
		const tile = e.target.closest('.gops-tile');
		if (!tile) {
			return;
		}

		// FIX: Don't navigate if the user is selecting text
		const ownerWindow = e.target.ownerDocument.defaultView;
		if (ownerWindow.getSelection().toString().length > 0) {
			return;
		}

		// If click originated in a form/button/link inside actions, don't navigate
		if (
			e.target.closest('form') ||
			e.target.closest('button') ||
			e.target.closest('a') // FIX: Exclude ALL links, not just buttons
		) {
			return; // allow normal action
		}
		const state = tile.getAttribute('data-gops-state');
		const marketing = tile.getAttribute('data-gops-marketing-url') || '';
		if (state === 'not-installed') {
			// Open the canonical Learn More destination in a new tab
			const url = marketing || '';
			if (url && url !== '#') {
				window.open(url, '_blank', 'noopener,noreferrer');
			}
			return;
		}
		if (state === 'inactive') {
			// Show a one-time inline notice under our header
			const wrap = qs('.gops-admin') || document;
			const header = qs('.gops-header', wrap) || qs('.gops-header');
			const box = ensureNoticesContainer(
				wrap,
				header || wrap.firstElementChild
			);
			if (box && !qs('.gops-inline-notice', wrap)) {
				const notice = document.createElement('div');
				notice.className =
					'notice notice-warning is-dismissible gops-inline-notice';
				notice.innerHTML =
					'<p>This plugin is installed but not active. Use the Activate button on the card to enable it.</p>';
				box.appendChild(notice);
			}
			return; // Do not navigate
		}

		const link = tile.querySelector('.gops-tile__link');
		if (link && link.href) {
			// Same tab as the title link, keeping Ctrl/Cmd-click for a new one.
			if (e.ctrlKey || e.metaKey) {
				window.open(link.href, '_blank', 'noopener,noreferrer');
			} else {
				window.location.assign(link.href);
			}
		}
	});

	// Action buttons (update/activate/deactivate/changelog)
	document.addEventListener('click', function (e) {
		const btn = e.target.closest('button[data-gops-action]');
		if (!btn) {
			return;
		}

		const action = btn.getAttribute('data-gops-action') || '';
		if (!action) {
			return;
		}

		e.preventDefault();
		e.stopPropagation();

		// The overlay stops the mouse; this also stops keyboard activation.
		if (dashboardBusy) {
			return;
		}

		if (action === 'load-catalog') {
			setButtonLoading(btn, true);
			ajaxRequest('gops_check_suite_updates', { manual: '1' })
				.done(function (response) {
					if (
						response &&
						response.success &&
						response.data &&
						response.data.fresh_catalog
					) {
						window.location.reload();
						return;
					}
					setButtonLoading(btn, false);
					showNotice(
						'warning',
						'The catalog could not be loaded. Please try again later.'
					);
				})
				.fail(function () {
					setButtonLoading(btn, false);
					showNotice('error', 'The catalog could not be loaded.');
				});
			return;
		}

		if (action === 'revoke-catalog') {
			setButtonLoading(btn, true);
			ajaxRequest('gops_revoke_catalog')
				.done(function (response) {
					if (response && response.success) {
						window.location.reload();
						return;
					}
					setButtonLoading(btn, false);
					showNotice(
						'error',
						'The product catalog setting could not be changed.'
					);
				})
				.fail(function () {
					setButtonLoading(btn, false);
					showNotice(
						'error',
						'The product catalog setting could not be changed.'
					);
				});
			return;
		}

		if (action === 'refresh-catalog') {
			setButtonLoading(btn, true);
			ajaxRequest('gops_check_suite_updates', { manual: '1' })
				.done(function (response) {
					applyRefreshResponse(response);
					if (
						!response ||
						!response.success ||
						!response.data ||
						!response.data.fresh_catalog
					) {
						showNotice(
							'warning',
							'The catalog could not be refreshed. Please try again later.'
						);
					}
				})
				.fail(function () {
					showNotice('error', 'The catalog could not be refreshed.');
				})
				.always(function () {
					setButtonLoading(btn, false);
				});
			return;
		}

		const slug = btn.getAttribute('data-gops-slug') || '';
		const pluginFile = btn.getAttribute('data-gops-plugin-file') || '';

		if (action === 'changelog') {
			if (!slug) {
				showNotice('error', 'Missing plugin data.');
				return;
			}
			setButtonLoading(btn, true);
			ajaxRequest('gops_get_changelog', {
				slug,
				plugin: pluginFile,
			})
				.done(function (resp) {
					if (resp && resp.success) {
						openChangelogModal(resp.data || {});
					} else {
						const msg =
							(resp && resp.data && resp.data.message) ||
							'Unable to load changelog.';
						showNotice('error', msg);
					}
				})
				.fail(function () {
					showNotice('error', 'Unable to load changelog.');
				})
				.always(function () {
					setButtonLoading(btn, false);
				});
			return;
		}

		if (btn.classList.contains('is-loading')) {
			return;
		}

		const actionSlugs =
			action === 'update-all'
				? qsa('[data-gops-tile]').map(function (tile) {
						return tile.dataset.gopsTile;
					})
				: [slug];
		actionSlugs.forEach(function (item) {
			inFlightSlugs.add(item);
		});

		let request = null;
		if (action === 'update') {
			request = ajaxRequest('gops_update_plugin', {
				slug,
				plugin: pluginFile,
			});
		} else if (action === 'update-all') {
			request = ajaxRequest('gops_update_all', {});
		} else if (action === 'activate' || action === 'deactivate') {
			request = ajaxRequest('gops_toggle_plugin', {
				slug,
				plugin: pluginFile,
				toggle: action,
			});
		}

		if (!request) {
			actionSlugs.forEach(function (item) {
				inFlightSlugs.delete(item);
			});
			return;
		}

		// Abort any in-flight background refresh so it doesn't race with this action
		// or hold a PHP worker that would block this request from being processed.
		if (backgroundRefreshXhr) {
			backgroundRefreshXhr.abort();
			backgroundRefreshXhr = null;
		}

		setButtonLoading(btn, true);
		const busyLabels = {
			update: 'Updating plugin…',
			'update-all': 'Updating plugins…',
			activate: 'Activating plugin…',
			deactivate: 'Deactivating plugin…',
		};
		setDashboardBusy(true, busyLabels[action]);

		request
			.done(function (resp) {
				if (resp && resp.success) {
					const data = resp.data || {};
					if (data.tile_html && data.slug) {
						upsertTileHtml(data.slug, data.tile_html);
						recentlyModifiedSlugs.add(data.slug);
					}
					if (data.tiles) {
						Object.keys(data.tiles).forEach(function (tileSlug) {
							upsertTileHtml(tileSlug, data.tiles[tileSlug]);
							recentlyModifiedSlugs.add(tileSlug);
						});
					}
					if (typeof data.updates_count === 'number') {
						updateUpdatesCount(
							data.updates_count,
							data.updatable_count
						);
					}
					if (data.message) {
						showNotice(
							data.errors && data.errors.length
								? 'warning'
								: 'success',
							data.message
						);
					}
					if (data.errors && data.errors.length) {
						data.errors.forEach(function (err) {
							showNotice('error', err);
						});
					}
				} else {
					const msg =
						(resp && resp.data && resp.data.message) ||
						'Action failed.';
					showNotice('error', msg);
				}
			})
			.fail(function (resp) {
				showNotice(
					'error',
					getAjaxErrorMessage(resp, 'Action failed.')
				);
			})
			.always(function () {
				actionSlugs.forEach(function (item) {
					inFlightSlugs.delete(item);
				});
				setButtonLoading(btn, false);
				if (inFlightSlugs.size === 0) {
					setDashboardBusy(false);
					triggerBackgroundRefresh();
				}
			});
	});

	// Modal close actions
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-gops-modal-close]')) {
			e.preventDefault();
			closeChangelogModal();
		}
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			closeChangelogModal();
		}
	});

	// Freemius styling shim: hide native tabs and inject our header + full GravityOps pills
	function styleFreemius() {
		const pageParam =
			new URLSearchParams(window.location.search).get('page') || '';
		const isFreemius = /-(account|pricing|affiliation)$/.test(pageParam);
		if (!isFreemius) {
			return;
		}

		const fsWrap =
			qs(
				'#fs_account, .fs-section.fs-full-size-wrapper, .wrap .fs-section'
			) || qs('.wrap');
		if (!fsWrap) {
			return;
		}

		// Derive base slug (strip -account/-pricing/-affiliation)
		const baseSlug = pageParam.replace(
			/-(account|pricing|affiliation)$/,
			''
		);
		if (!baseSlug) {
			return;
		}

		// Only restyle Freemius pages the server matched to a registered plugin. Every
		// Freemius-powered plugin shares these suffixes, so without config it is not ours.
		const config = window.gops_admin_config || null;
		if (!config || !config.slug) {
			return;
		}

		// Header injection
		if (!qs('.gops-header', fsWrap)) {
			const header = document.createElement('header');
			header.className = 'gops-header';
			const h1 = qs('h1, .fs-plugin-title', fsWrap);
			const raw = h1
				? h1.textContent.trim()
				: baseSlug.replace(/-/g, ' ');

			const titleText = (config && config.title) || raw;

			if (config && config.coupon && pageParam.endsWith('-pricing')) {
				const couponBanner = document.createElement('div');
				couponBanner.className = 'gops-coupon-banner';
				couponBanner.style.background = '#f0f6fa';
				couponBanner.style.border = '1px dashed #2271b1';
				couponBanner.style.padding = '10px';
				couponBanner.style.marginBottom = '15px';
				couponBanner.style.borderRadius = '4px';
				couponBanner.innerHTML = `<p style="margin:0; font-weight:600; color:#2271b1;">Special Gift: Get 10% Off Premium!</p>
                    <p style="margin:5px 0 0;">Use coupon code <code style="background:#fff; padding:2px 5px; border:1px solid #ccc; border-radius:3px;">${config.coupon}</code> at checkout.</p>`;
				fsWrap.insertBefore(couponBanner, fsWrap.firstChild);
			}

			header.innerHTML = `<div class="gops-header__left">
                           <a class="gops-logo-chip" href="admin.php?page=gravity_ops">GravityOps</a>
                           <div class="gops-headings">
                               <h1 class="gops-title">${titleText}</h1>
                           </div>
                       </div>`;
			fsWrap.insertBefore(header, fsWrap.firstChild);
			// Ensure a notices container exists after header
			ensureNoticesContainer(fsWrap, header);
		}

		// Pills injection: remove any existing .gops-tabs first to avoid wrong items
		qsa('.gops-tabs', fsWrap).forEach(function (el) {
			el.parentNode.removeChild(el);
		});

		// Run on DOM ready
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', function () {
				moveNotices();
			});
		} else {
			moveNotices();
		}
		const nav = document.createElement('nav');
		nav.className = 'gops-tabs';

		// Determine core tabs per config
		const tabs = config.tabs || [];

		tabs.forEach(function (t) {
			const a = document.createElement('a');
			const isActive = pageParam.endsWith('-' + t.id);
			a.className = 'gops-tab' + (isActive ? ' is-active' : '');
			a.href = t.url || t.href;
			// Tabs stay in place; only a tab that leaves the site opens a new one.
			if (a.host !== window.location.host) {
				a.target = '_blank';
				a.rel = 'noopener noreferrer';
			}
			a.textContent = t.label;
			nav.appendChild(a);
		});
		fsWrap.insertBefore(nav, fsWrap.firstChild.nextSibling);

		// Hide native freemius tab wrappers (CSS also hides, this is extra safety)
		qsa('.nav-tab-wrapper, .fs-tabs, .fs-submenu', fsWrap).forEach(
			function (el) {
				el.style.display = 'none';
			}
		);
	}

	// Open the article the address names, on page load and on Back or Forward.
	function restoreDocsFromHash() {
		if (!window.location.hash) {
			// The address before the first click: the article the page came with.
			if (firstDocsButton) {
				loadDocsButton(firstDocsButton, false);
			}
			return;
		}
		// "#doc-id", or "#doc-id/heading" from a link in another doc.
		const target = window.location.hash.replace(/^#/, '').split('/');
		const docId = target[0];
		if (!docId) {
			return;
		}
		const button = qsa('.gops-docs__nav-link').find(function (item) {
			return item.getAttribute('data-gops-doc-id') === docId;
		});
		if (button) {
			loadDocsButton(button, false, target[1]);
			return;
		}
		// A plugin with a single doc has no list to choose from.
		const article = qs('.gops-docs__article');
		if (article && article.id === docId) {
			revealDocsAnchor(article.closest('.gops-docs'), target[1]);
		}
	}

	function initDocs() {
		if (!qs('.gops-docs')) {
			return;
		}
		firstDocsButton = qs('.gops-docs__nav-link.is-active');
		window.addEventListener('popstate', function () {
			restoreDocsFromHash();
			// Back from a heading to the article it is in. On page load the browser keeps the position itself.
			const docsRoot = qs('.gops-docs');
			const hash = window.location.hash;
			const isArticle =
				!hash || hash === '#' + qs('.gops-docs__article').id;
			if (isArticle && !docsRoot.classList.contains('is-loading')) {
				scrollDocsArticleIntoView(docsRoot);
			}
		});
		restoreDocsFromHash();
	}

	// Run DOM adjustments
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			styleFreemius();
			moveNotices();
			initDocs();
			triggerBackgroundRefresh();
		});
	} else {
		styleFreemius();
		moveNotices();
		initDocs();
		triggerBackgroundRefresh();
	}

	function applyRefreshResponse(resp) {
		if (!qs('.gops-admin[data-gops-refresh="1"]')) {
			return;
		}
		if (resp && resp.success && resp.data) {
			const data = resp.data;
			if (data.catalog_status && data.catalog_status.state === 'absent') {
				return;
			}
			reconcileTiles(data);
			const notice = qs('[data-gops-catalog-notice]');
			if (notice && data.fresh_catalog) {
				notice.remove();
			}
			if (typeof data.updates_count === 'number') {
				updateUpdatesCount(data.updates_count, data.updatable_count);
			}
		}
	}

	function triggerBackgroundRefresh() {
		// Don't stack refreshes.
		if (backgroundRefreshXhr) {
			return;
		}
		const root = qs('.gops-admin');
		if (!root || root.dataset.gopsRefresh !== '1') {
			return;
		}
		const loader = qs('.gops-header-loader', root);
		if (loader) {
			loader.style.display = 'block';
		}
		recentlyModifiedSlugs.clear();
		// Reconcile the catalog before refreshing local package providers.
		backgroundRefreshXhr = ajaxRequest('gops_check_suite_updates')
			.done(applyRefreshResponse)
			.always(function (_data, status) {
				backgroundRefreshXhr = null;
				if (status === 'abort') {
					if (loader) {
						loader.style.display = 'none';
					}
					return;
				}
				// Refresh package providers against the accepted catalog.
				backgroundRefreshXhr = ajaxRequest('gops_refresh_updates')
					.done(applyRefreshResponse)
					.always(function () {
						backgroundRefreshXhr = null;
						if (loader) {
							loader.style.display = 'none';
						}
					});
			});
	}
	jQuery(document).on('wp-notice-added', moveNotices);
})();

document.addEventListener('click', function (event) {
	const button = event.target.closest('.gops-campaign-dismiss');
	if (!button || button.disabled) {
		return;
	}
	const notice = button.closest('[data-gops-campaign]');
	const root = button.closest('.gops-admin');
	if (!notice || !root || !root.dataset.gopsAjax) {
		return;
	}
	const payload = {
		action: 'gops_dismiss_campaign',
		nonce: root.dataset.gopsNonce,
		slug: notice.dataset.gopsCampaignSlug,
		campaign: notice.dataset.gopsCampaign,
	};
	if (root.dataset.gopsCoreVersion) {
		payload.gops_core_version = root.dataset.gopsCoreVersion;
	}
	const url = root.dataset.gopsAjax;
	const status = notice.querySelector('.gops-campaign-status');
	const showError = function (message) {
		status.textContent = message;
		status.hidden = false;
	};
	status.hidden = true;
	button.disabled = true;
	jQuery
		.post(url, payload)
		.done(function (response) {
			if (response && response.success) {
				notice.remove();
			} else {
				showError('Could not save dismissal. Please try again.');
			}
		})
		.fail(function () {
			showError('Could not save dismissal. Please try again.');
		})
		.always(function () {
			button.disabled = false;
		});
});

// Also expire notices on a settings page left open across the campaign boundary.
(function () {
	let expiryTimer;
	const scheduleExpiry = function () {
		window.clearTimeout(expiryTimer);
		let delay = Infinity;
		document
			.querySelectorAll('[data-gops-campaign-end]')
			.forEach(function (notice) {
				const remaining =
					Date.parse(notice.dataset.gopsCampaignEnd) - Date.now();
				if (!Number.isFinite(remaining) || remaining <= 0) {
					notice.remove();
				} else {
					delay = Math.min(delay, remaining);
				}
			});
		if (Number.isFinite(delay)) {
			expiryTimer = window.setTimeout(
				scheduleExpiry,
				Math.min(delay, 2147483647)
			);
		}
	};
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', scheduleExpiry);
	} else {
		scheduleExpiry();
	}
	document.addEventListener('visibilitychange', function () {
		if (!document.hidden) {
			scheduleExpiry();
		}
	});
})();

document.addEventListener('click', function (event) {
	const button = event.target.closest('.gops-newsletter-dismiss');
	if (!button || button.disabled) {
		return;
	}
	const panel = button.closest('[data-gops-newsletter]');
	const root = button.closest('.gops-admin');
	if (!panel || !root) {
		return;
	}
	const payload = {
		action: 'gops_dismiss_newsletter',
		nonce: root.dataset.gopsNonce,
		slug: panel.dataset.gopsNewsletterSlug,
	};
	if (root.dataset.gopsCoreVersion) {
		payload.gops_core_version = root.dataset.gopsCoreVersion;
	}
	const url = root.dataset.gopsAjax;
	if (!url) {
		return;
	}
	button.disabled = true;
	jQuery
		.post(url, payload)
		.done(function (response) {
			if (response && response.success) {
				panel.remove();
			}
		})
		.always(function () {
			button.disabled = false;
		});
});

document.addEventListener(
	'error',
	function (event) {
		const image = event.target;
		if (image && image.dataset && image.dataset.gopsIconFallback) {
			const fallback = image.dataset.gopsIconFallback;
			delete image.dataset.gopsIconFallback;
			image.src = fallback;
		}
	},
	true
);
