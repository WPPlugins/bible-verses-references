(function () {
	'use strict';

	const config = Object.assign(
		{
			apiUrl: 'https://blogdosemeador.com/wp-json/bible/v1/reference',
			translation: 'almeida',
			lang: 'pt_BR',
			theme: 'light',
			i18n: {
				loading: 'Loading...',
				error: 'Could not load the biblical text. Please try again.',
				notFound: 'Reference not found in this translation.',
				copy: 'Copy',
				copied: 'Copied!',
				close: 'Close',
			},
		},
		window.bible_verses_refs || {}
	);

	const memoryCache = new Map();
	const OPEN_DELAY_MS = 250;
	const CLOSE_DELAY_MS = 150;

	let tooltipEl = null;
	let titleEl = null;
	let bodyEl = null;
	let footerEl = null;
	let copyBtnEl = null;
	let closeBtnEl = null;
	let arrowEl = null;

	let activeTarget = null;
	let openTimer = null;
	let closeTimer = null;
	let copyFeedbackTimer = null;
	let activeController = null;
	let currentPlainText = '';
	let currentTranslationName = '';

	function getCacheKey(ref) {
		return `bvr:v1:${config.lang}:${config.translation}:${ref}`;
	}

	function readCache(ref) {
		const key = getCacheKey(ref);
		if (memoryCache.has(key)) {
			return memoryCache.get(key);
		}
		try {
			const raw = window.sessionStorage.getItem(key);
			if (raw) {
				const parsed = JSON.parse(raw);
				memoryCache.set(key, parsed);
				return parsed;
			}
		} catch (e) {
			// Ignora falhas de sessionStorage (modo privado / quota excedida).
		}
		return null;
	}

	function writeCache(ref, value) {
		const key = getCacheKey(ref);
		memoryCache.set(key, value);
		try {
			window.sessionStorage.setItem(key, JSON.stringify(value));
		} catch (e) {
			// Ignora falhas de sessionStorage.
		}
	}

	function ensureTooltip() {
		if (tooltipEl) {
			return tooltipEl;
		}

		tooltipEl = document.createElement('div');
		tooltipEl.id = 'bvr-tooltip';
		tooltipEl.className = `bvr-tooltip bvr-theme-${config.theme || 'light'}`;
		tooltipEl.setAttribute('role', 'tooltip');
		tooltipEl.setAttribute('aria-hidden', 'true');

		arrowEl = document.createElement('div');
		arrowEl.className = 'bvr-tooltip__arrow';

		const container = document.createElement('div');
		container.className = 'bvr-tooltip__container';

		const header = document.createElement('div');
		header.className = 'bvr-tooltip__header';

		titleEl = document.createElement('span');
		titleEl.className = 'bvr-tooltip__title';

		const actions = document.createElement('div');
		actions.className = 'bvr-tooltip__actions';

		copyBtnEl = document.createElement('button');
		copyBtnEl.type = 'button';
		copyBtnEl.className = 'bvr-tooltip__btn bvr-tooltip__btn-copy';
		copyBtnEl.textContent = config.i18n.copy;
		copyBtnEl.hidden = true;
		copyBtnEl.addEventListener('click', handleCopy);

		closeBtnEl = document.createElement('button');
		closeBtnEl.type = 'button';
		closeBtnEl.className = 'bvr-tooltip__btn bvr-tooltip__btn-close';
		closeBtnEl.setAttribute('aria-label', config.i18n.close);
		closeBtnEl.textContent = '×';
		closeBtnEl.addEventListener('click', function (event) {
			event.stopPropagation();
			hideTooltip(true);
		});

		actions.appendChild(copyBtnEl);
		actions.appendChild(closeBtnEl);
		header.appendChild(titleEl);
		header.appendChild(actions);

		bodyEl = document.createElement('div');
		bodyEl.className = 'bvr-tooltip__body';

		footerEl = document.createElement('div');
		footerEl.className = 'bvr-tooltip__footer';

		container.appendChild(header);
		container.appendChild(bodyEl);
		container.appendChild(footerEl);

		tooltipEl.appendChild(arrowEl);
		tooltipEl.appendChild(container);

		tooltipEl.addEventListener('mouseenter', clearCloseTimer);
		tooltipEl.addEventListener('mouseleave', scheduleClose);

		document.body.appendChild(tooltipEl);
		return tooltipEl;
	}

	function clearOpenTimer() {
		if (openTimer) {
			clearTimeout(openTimer);
			openTimer = null;
		}
	}

	function clearCloseTimer() {
		if (closeTimer) {
			clearTimeout(closeTimer);
			closeTimer = null;
		}
	}

	function scheduleClose() {
		clearCloseTimer();
		closeTimer = setTimeout(function () {
			hideTooltip(false);
		}, CLOSE_DELAY_MS);
	}

	function positionTooltip(target) {
		if (!tooltipEl || !target) {
			return;
		}

		const rect = target.getBoundingClientRect();
		const scrollX = window.scrollX || window.pageXOffset || 0;
		const scrollY = window.scrollY || window.pageYOffset || 0;
		const viewportW = document.documentElement.clientWidth || window.innerWidth;
		const margin = 8;
		const gap = 10;

		const tooltipW = tooltipEl.offsetWidth;
		const tooltipH = tooltipEl.offsetHeight;

		const targetCenterX = rect.left + rect.width / 2;
		let left = targetCenterX - tooltipW / 2 + scrollX;

		const minLeft = scrollX + margin;
		const maxLeft = scrollX + viewportW - tooltipW - margin;
		left = Math.max(minLeft, Math.min(left, maxLeft));

		const spaceAbove = rect.top;
		let top;
		if (spaceAbove >= tooltipH + gap + margin) {
			top = rect.top + scrollY - tooltipH - gap;
			tooltipEl.classList.remove('bvr-tooltip--bottom');
			tooltipEl.classList.add('bvr-tooltip--top');
		} else {
			top = rect.bottom + scrollY + gap;
			tooltipEl.classList.remove('bvr-tooltip--top');
			tooltipEl.classList.add('bvr-tooltip--bottom');
		}

		tooltipEl.style.left = `${Math.round(left)}px`;
		tooltipEl.style.top = `${Math.round(top)}px`;

		if (arrowEl) {
			const arrowLeft = Math.max(14, Math.min(targetCenterX + scrollX - left, tooltipW - 14));
			arrowEl.style.left = `${Math.round(arrowLeft)}px`;
		}
	}

	function renderLoading(refLabel) {
		ensureTooltip();
		titleEl.textContent = refLabel;
		bodyEl.textContent = '';
		const loadingP = document.createElement('p');
		loadingP.className = 'bvr-tooltip__status';
		loadingP.textContent = config.i18n.loading;
		bodyEl.appendChild(loadingP);
		footerEl.textContent = '';
		copyBtnEl.hidden = true;
		currentPlainText = '';
		currentTranslationName = '';
	}

	function renderError(message) {
		bodyEl.textContent = '';
		const errP = document.createElement('p');
		errP.className = 'bvr-tooltip__error';
		errP.textContent = message;
		bodyEl.appendChild(errP);
		footerEl.textContent = '';
		copyBtnEl.hidden = true;
		currentPlainText = '';
	}

	function renderData(data) {
		bodyEl.textContent = '';
		const plainParts = [];

		const chapters = data && data.verses ? Object.entries(data.verses) : [];
		if (chapters.length === 0) {
			renderError(config.i18n.notFound);
			return;
		}

		chapters.forEach(function ([chapter, versesObj]) {
			Object.entries(versesObj).forEach(function ([verse, text]) {
				const sup = document.createElement('sup');
				sup.className = 'bvr-tooltip__verse-num';
				sup.textContent = `(${chapter}:${verse}) `;
				bodyEl.appendChild(sup);

				const cleanText = String(text).trim();
				bodyEl.appendChild(document.createTextNode(`${cleanText} `));
				plainParts.push(`(${chapter}:${verse}) ${cleanText}`);
			});
		});

		currentTranslationName = data.translation_name || data.translation_id || config.translation || '';
		currentPlainText = plainParts.join(' ');
		footerEl.textContent = currentTranslationName;

		copyBtnEl.textContent = config.i18n.copy;
		copyBtnEl.hidden = false;
	}

	async function fetchVerses(ref) {
		const cached = readCache(ref);
		if (cached) {
			return cached;
		}

		if (activeController) {
			activeController.abort();
		}
		activeController = new AbortController();

		const params = new URLSearchParams({
			ref: ref,
			lang: config.lang,
			translation: config.translation,
		});

		const response = await fetch(`${config.apiUrl}?${params.toString()}`, {
			signal: activeController.signal,
		});

		if (!response.ok) {
			const error = new Error(`HTTP ${response.status}`);
			error.status = response.status;
			throw error;
		}

		const json = await response.json();
		writeCache(ref, json);
		return json;
	}

	async function showTooltip(target) {
		clearCloseTimer();
		ensureTooltip();

		if (activeTarget && activeTarget !== target) {
			activeTarget.removeAttribute('aria-describedby');
		}

		activeTarget = target;
		activeTarget.setAttribute('aria-describedby', 'bvr-tooltip');

		const ref = target.dataset.ref || target.textContent.trim();
		const displayTitle = target.textContent.trim();

		renderLoading(displayTitle);
		tooltipEl.classList.add('is-visible');
		tooltipEl.setAttribute('aria-hidden', 'false');
		positionTooltip(target);

		try {
			const data = await fetchVerses(ref);
			if (activeTarget !== target) {
				return;
			}
			renderData(data);
			positionTooltip(target);
		} catch (err) {
			if (err && err.name === 'AbortError') {
				return;
			}
			if (activeTarget !== target) {
				return;
			}
			const msg = err && err.status === 404 ? config.i18n.notFound : config.i18n.error;
			renderError(msg);
			positionTooltip(target);
		}
	}

	function hideTooltip(restoreFocus) {
		clearOpenTimer();
		clearCloseTimer();

		if (activeController) {
			activeController.abort();
			activeController = null;
		}

		if (tooltipEl) {
			tooltipEl.classList.remove('is-visible');
			tooltipEl.setAttribute('aria-hidden', 'true');
		}

		if (activeTarget) {
			activeTarget.removeAttribute('aria-describedby');
			if (restoreFocus) {
				activeTarget.focus();
			}
			activeTarget = null;
		}
	}

	function handleCopy(event) {
		event.stopPropagation();
		if (!currentPlainText || !activeTarget) {
			return;
		}

		const refTitle = activeTarget.textContent.trim();
		const header = currentTranslationName ? `${refTitle} (${currentTranslationName})` : refTitle;
		const fullText = `${header}\n${currentPlainText}`;

		const markCopied = function () {
			copyBtnEl.textContent = config.i18n.copied;
			clearTimeout(copyFeedbackTimer);
			copyFeedbackTimer = setTimeout(function () {
				copyBtnEl.textContent = config.i18n.copy;
			}, 1800);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(fullText).then(markCopied).catch(function () {
				fallbackCopy(fullText, markCopied);
			});
		} else {
			fallbackCopy(fullText, markCopied);
		}
	}

	function fallbackCopy(text, onSuccess) {
		const textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.setAttribute('readonly', '');
		textarea.style.position = 'fixed';
		textarea.style.opacity = '0';
		document.body.appendChild(textarea);
		textarea.select();
		try {
			if (document.execCommand('copy')) {
				onSuccess();
			}
		} catch (e) {
			// Ignora erro de cópia.
		}
		document.body.removeChild(textarea);
	}

	function getRefTarget(node) {
		return node && node.closest ? node.closest('.bvr-ref') : null;
	}

	document.addEventListener('mouseover', function (event) {
		const refEl = getRefTarget(event.target);
		if (!refEl) {
			return;
		}
		if (event.relatedTarget && refEl.contains(event.relatedTarget)) {
			return;
		}

		clearCloseTimer();
		if (activeTarget === refEl && tooltipEl && tooltipEl.classList.contains('is-visible')) {
			return;
		}

		clearOpenTimer();
		openTimer = setTimeout(function () {
			showTooltip(refEl);
		}, OPEN_DELAY_MS);
	});

	document.addEventListener('mouseout', function (event) {
		const refEl = getRefTarget(event.target);
		if (!refEl) {
			return;
		}
		if (event.relatedTarget && refEl.contains(event.relatedTarget)) {
			return;
		}

		clearOpenTimer();
		scheduleClose();
	});

	document.addEventListener('click', function (event) {
		const refEl = getRefTarget(event.target);
		if (refEl) {
			event.preventDefault();
			clearOpenTimer();
			if (activeTarget === refEl && tooltipEl && tooltipEl.classList.contains('is-visible')) {
				hideTooltip(false);
			} else {
				showTooltip(refEl);
			}
			return;
		}

		if (tooltipEl && tooltipEl.classList.contains('is-visible') && !tooltipEl.contains(event.target)) {
			hideTooltip(false);
		}
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && tooltipEl && tooltipEl.classList.contains('is-visible')) {
			hideTooltip(true);
			return;
		}

		if (event.key === 'Enter' || event.key === ' ') {
			const refEl = getRefTarget(event.target);
			if (refEl) {
				event.preventDefault();
				clearOpenTimer();
				showTooltip(refEl);
			}
		}
	});

	function handleViewportChange() {
		if (activeTarget && tooltipEl && tooltipEl.classList.contains('is-visible')) {
			positionTooltip(activeTarget);
		}
	}

	window.addEventListener('resize', handleViewportChange, { passive: true });
	window.addEventListener('scroll', handleViewportChange, { passive: true });
})();
