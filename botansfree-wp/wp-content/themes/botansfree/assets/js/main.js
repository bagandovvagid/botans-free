/**
 * BotansFree — interactions. No dependencies; every feature is optional
 * and only starts when its markup is on the page.
 */
(() => {
	'use strict';

	const root = document.documentElement;
	const $ = (sel, ctx = document) => ctx.querySelector(sel);
	const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const canHover = window.matchMedia('(hover: hover) and (pointer: fine)');
	const cfg = window.BF || { api: '/wp-json/botansfree/v1/', i18n: {} };

	/* ------------------------------------------------------------------
	 * Theme: system → light → dark → system
	 * ---------------------------------------------------------------- */
	const systemLight = window.matchMedia('(prefers-color-scheme: light)');
	const themeLabels = { system: 'как в системе', light: 'светлая', dark: 'тёмная' };

	function applyTheme(pref) {
		const resolved = pref === 'system' ? (systemLight.matches ? 'light' : 'dark') : pref;
		root.dataset.theme = resolved;
		root.dataset.themePref = pref;
		$$('[data-theme-toggle]').forEach((btn) => {
			btn.setAttribute('aria-label', `Тема оформления: ${themeLabels[pref]}. Нажмите, чтобы сменить`);
			btn.title = `Тема: ${themeLabels[pref]}`;
		});
	}

	function currentPref() {
		try {
			return localStorage.getItem('bf-theme') || 'system';
		} catch (e) {
			return 'system';
		}
	}

	applyTheme(currentPref());

	$$('[data-theme-toggle]').forEach((btn) => {
		btn.addEventListener('click', () => {
			const order = ['system', 'light', 'dark'];
			const next = order[(order.indexOf(currentPref()) + 1) % order.length];
			try {
				if (next === 'system') localStorage.removeItem('bf-theme');
				else localStorage.setItem('bf-theme', next);
			} catch (e) { /* private mode */ }
			applyTheme(next);
			toast(`Тема: ${themeLabels[next]}`);
		});
	});

	systemLight.addEventListener('change', () => {
		if (currentPref() === 'system') applyTheme('system');
	});

	/* ------------------------------------------------------------------
	 * Toast
	 * ---------------------------------------------------------------- */
	document.addEventListener('bf:toast', (e) => toast(e.detail));

	let toastTimer;
	function toast(message) {
		const el = $('[data-toast]');
		if (!el) return;
		el.textContent = message;
		el.hidden = false;
		requestAnimationFrame(() => el.classList.add('is-visible'));
		clearTimeout(toastTimer);
		toastTimer = setTimeout(() => {
			el.classList.remove('is-visible');
			setTimeout(() => { el.hidden = true; }, 300);
		}, 1800);
	}

	/* ------------------------------------------------------------------
	 * Header state
	 * ---------------------------------------------------------------- */
	const header = $('[data-header]');
	let ticking = false;
	function onScroll() {
		if (ticking) return;
		ticking = true;
		requestAnimationFrame(() => {
			const y = window.scrollY;
			if (header) header.classList.toggle('is-scrolled', y > 12);
			ticking = false;
		});
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	/* ------------------------------------------------------------------
	 * Mobile menu
	 * ---------------------------------------------------------------- */
	const menuBtn = $('[data-menu-toggle]');
	const menu = $('[data-mobile-menu]');
	function setMenu(open) {
		if (!menuBtn || !menu) return;
		menuBtn.setAttribute('aria-expanded', String(open));
		menuBtn.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
		document.body.classList.toggle('menu-open', open);
		if (open) {
			menu.hidden = false;
			requestAnimationFrame(() => menu.classList.add('is-open'));
			const first = $('a, button', menu);
			if (first) setTimeout(() => first.focus(), 50);
		} else {
			menu.classList.remove('is-open');
			setTimeout(() => { if (!menu.classList.contains('is-open')) menu.hidden = true; }, 300);
		}
	}
	if (menuBtn && menu) {
		menuBtn.addEventListener('click', () => setMenu(menuBtn.getAttribute('aria-expanded') !== 'true'));
		menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
		document.addEventListener('keydown', (e) => {
			if (e.key === 'Escape' && menuBtn.getAttribute('aria-expanded') === 'true') {
				setMenu(false);
				menuBtn.focus();
			}
		});
		window.matchMedia('(min-width: 1101px)').addEventListener('change', (e) => { if (e.matches) setMenu(false); });
	}

	/* ------------------------------------------------------------------
	 * Reveal on scroll (with automatic stagger inside grids)
	 * ---------------------------------------------------------------- */
	$$('.grid-cards, .contact-cards').forEach((grid) => {
		Array.from(grid.children).forEach((child, i) => {
			if (!child.style.getPropertyValue('--i')) child.style.setProperty('--i', String(Math.min(i, 8)));
		});
	});

	const revealTargets = $$('.reveal, [data-steps]');
	if ('IntersectionObserver' in window && !reduceMotion.matches) {
		const io = new IntersectionObserver((entries) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-in');
					io.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		revealTargets.forEach((el) => io.observe(el));
	} else {
		revealTargets.forEach((el) => el.classList.add('is-in'));
	}

	/* ------------------------------------------------------------------
	 * Bot cards lean towards the pointer
	 * ---------------------------------------------------------------- */
	if (canHover.matches && !reduceMotion.matches) {
		$$('[data-tilt-card]').forEach((card) => {
			card.addEventListener('pointermove', (e) => {
				const r = card.getBoundingClientRect();
				card.style.setProperty('--rx', ((e.clientX - r.left) / r.width - 0.5).toFixed(3));
				card.style.setProperty('--ry', ((e.clientY - r.top) / r.height - 0.5).toFixed(3));
			}, { passive: true });
			card.addEventListener('pointerleave', () => {
				card.style.removeProperty('--rx');
				card.style.removeProperty('--ry');
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Hero chat demo: the dialogue plays once, then the chat can be put away
	 * ---------------------------------------------------------------- */
	const chat = $('[data-chat]');
	if (chat) {
		const messages = $$('.msg', chat);
		const typing = document.createElement('p');
		typing.className = 'msg msg--bot msg--typing';
		typing.innerHTML = '<i></i><i></i><i></i>';
		const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

		// The dialogue is over: the visitor may put the chat away to see the logo
		// and bring it back.
		const visual = chat.closest('.hero__visual');
		const closeBtn = $('[data-chat-close]');
		const openBtn = $('[data-chat-open]');
		const finished = () => {
			$('[data-chat-input]').hidden = true;
			closeBtn.hidden = false;
		};
		const setChat = async (open) => {
			visual.classList.toggle('is-chat-hidden', !open);
			if (open) openBtn.hidden = true;
			else {
				if (!reduceMotion.matches) await wait(260);
				openBtn.hidden = false;
			}
			(open ? closeBtn : openBtn).focus({ preventScroll: true });
			// On a phone the block gets shorter: keep the logo and the button in view.
			if (!open && openBtn.getBoundingClientRect().top < 80) visual.scrollIntoView({ block: 'start' });
		};
		closeBtn.addEventListener('click', () => setChat(false));
		openBtn.addEventListener('click', () => setChat(true));

		const play = async () => {
			for (const msg of messages) {
				if (msg.classList.contains('msg--bot')) {
					msg.before(typing);
					await wait(700 + Math.min(msg.textContent.length * 8, 700));
					typing.remove();
				} else {
					await wait(600);
				}
				msg.hidden = false;
			}
			await wait(900);
			finished();
		};

		if (messages.length && !reduceMotion.matches) {
			chat.style.minHeight = `${chat.offsetHeight}px`; // the page below must not jump as messages come
			messages.forEach((msg) => { msg.hidden = true; });
			// On a phone the chat is below the fold: wait until it is seen.
			const watch = () => {
				if (!('IntersectionObserver' in window)) { play(); return; }
				const io = new IntersectionObserver(([entry]) => {
					if (!entry.isIntersecting) return;
					io.disconnect();
					play();
				}, { threshold: 0.35 });
				io.observe($('[data-chat-box]'));
			};
			if (root.classList.contains('bf-intro')) document.addEventListener('bf:intro-done', watch, { once: true });
			else watch();
		} else {
			finished();
		}
	}

	/* ------------------------------------------------------------------
	 * Filters (catalog, FAQ)
	 * ---------------------------------------------------------------- */
	$$('[data-filter]').forEach((group) => {
		const items = () => $$(group.dataset.filter);
		const buttons = $$('[data-filter-value]', group);

		const apply = (value, animate = true) => {
			buttons.forEach((b) => {
				const on = b.dataset.filterValue === value;
				b.classList.toggle('is-active', on);
				if (b.tagName === 'A') { if (on) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); }
				else b.setAttribute('aria-pressed', String(on));
			});
			items().forEach((item) => {
				if (item.hasAttribute('data-always')) return;
				const cats = (item.dataset.cats || '').split(' ');
				const show = !value || cats.includes(value);
				const wasHidden = item.classList.contains('is-hidden');
				item.classList.toggle('is-hidden', !show);
				if (show && (wasHidden || animate)) {
					item.classList.remove('is-entering');
					void item.offsetWidth; // restart animation
					item.classList.add('is-entering', 'is-in');
				}
			});
		};

		buttons.forEach((btn) => {
			btn.addEventListener('click', (e) => {
				e.preventDefault();
				apply(btn.dataset.filterValue);
				if (btn.tagName === 'A' && btn.href !== window.location.href) {
					history.pushState({ filter: btn.dataset.filterValue }, '', btn.href);
				}
			});
		});

		window.addEventListener('popstate', () => {
			const match = buttons.find((b) => b.tagName === 'A' && b.href === window.location.href);
			if (match) apply(match.dataset.filterValue);
		});

		const host = $(group.dataset.filter.split(' ')[0]);
		const initial = host && host.dataset ? host.dataset.initialFilter : '';
		if (initial) apply(initial, false);
	});

	/* ------------------------------------------------------------------
	 * FAQ: open the question from the URL hash
	 * ---------------------------------------------------------------- */
	if (location.hash && /^#q-\d+$/.test(location.hash)) {
		const q = $(location.hash);
		if (q && q.tagName === 'DETAILS') q.open = true;
	}

	/* ------------------------------------------------------------------
	 * Forms
	 * ---------------------------------------------------------------- */
	const pageLoadedAt = Math.floor(Date.now() / 1000);

	function setErrors(form, errors) {
		$$('[data-error-for]', form).forEach((el) => { el.textContent = ''; });
		$$('[aria-invalid]', form).forEach((el) => el.removeAttribute('aria-invalid'));
		let first = null;
		Object.entries(errors || {}).forEach(([name, message]) => {
			const out = $(`[data-error-for="${name}"]`, form);
			const input = form.elements[name];
			if (out) out.textContent = message;
			if (input && input.setAttribute) {
				input.setAttribute('aria-invalid', 'true');
				if (out) {
					out.id = out.id || `${form.id || 'f'}-${name}-error`;
					input.setAttribute('aria-errormessage', out.id);
				}
				first = first || input;
			}
		});
		if (first && first.focus) first.focus();
		return !first;
	}

	async function post(endpoint, data) {
		const headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
		if (cfg.nonce) headers['X-WP-Nonce'] = cfg.nonce; // logged-in clients only
		const res = await fetch(cfg.api + endpoint, {
			method: 'POST',
			headers,
			body: JSON.stringify(data),
			credentials: 'same-origin',
		});
		let json = {};
		try { json = await res.json(); } catch (e) { /* empty body */ }
		return { ok: res.ok, status: res.status, json };
	}

	function formData(form) {
		const data = Object.fromEntries(new FormData(form).entries());
		data.consent = !!(form.elements.consent && form.elements.consent.checked);
		return data;
	}

	$$('[data-lead-form]').forEach((form) => {
		const ts = $('[data-ts]', form);
		if (ts) ts.value = String(pageLoadedAt);
		const submit = $('[type="submit"]', form);
		const status = $('[data-form-status]', form);

		// Clear an error as soon as the field is fixed.
		form.addEventListener('input', (e) => {
			if (e.target.getAttribute('aria-invalid')) {
				e.target.removeAttribute('aria-invalid');
				const out = $(`[data-error-for="${e.target.name}"]`, form);
				if (out) out.textContent = '';
			}
		});

		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			status.textContent = '';
			const data = formData(form);
			data.source = window.location.href;
			if (form.hasAttribute('data-with-calc') && window.BFCalc) data.calc = window.BFCalc.state();

			const errors = {};
			if (!data.name || data.name.trim().length < 2) errors.name = 'Укажите имя.';
			if (!data.contact || data.contact.trim().length < 5) errors.contact = 'Укажите Telegram (@username), телефон или e-mail.';
			if (!data.consent) errors.consent = 'Нужно согласие на обработку данных.';
			if (!setErrors(form, errors)) return;

			submit.classList.add('is-loading');
			submit.setAttribute('aria-busy', 'true');
			try {
				const { ok, json } = await post('leads', data);
				if (ok && json.ok) {
					const success = $('[data-form-success]', form);
					const text = $('[data-success-text]', form);
					if (text && json.message) text.textContent = json.message;
					form.classList.add('is-sent');
					success.hidden = false;
					success.focus();
					form.reset();
					document.dispatchEvent(new CustomEvent('bf:lead', { detail: { id: json.id } }));
				} else if (json.data && json.data.fields) {
					setErrors(form, json.data.fields);
				} else {
					status.textContent = json.message || cfg.i18n.error;
				}
			} catch (err) {
				status.textContent = cfg.i18n.error;
			} finally {
				submit.classList.remove('is-loading');
				submit.removeAttribute('aria-busy');
			}
		});
	});

	$$('[data-pay-form]').forEach((form) => {
		const submit = $('[type="submit"]', form);
		const status = $('[data-form-status]', form);
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			status.textContent = '';
			const data = formData(form);
			const errors = {};
			if (form.elements.email && !/^\S+@\S+\.\S+$/.test(data.email || '')) errors.email = 'Укажите корректный e-mail — на него придёт чек.';
			if (form.elements.consent && !data.consent) errors.consent = 'Нужно согласие с условиями.';
			if (!setErrors(form, errors)) return;
			if (data.bot_id) data.bot_id = parseInt(data.bot_id, 10);
			if (form.hasAttribute('data-with-calc') && window.BFCalc) data.calc = window.BFCalc.state();
			['project', 'plan', 'months'].forEach((k) => { if (data[k]) data[k] = parseInt(data[k], 10); });

			submit.classList.add('is-loading');
			try {
				const { ok, json } = await post('payments', data);
				if (ok && json.redirect) {
					status.style.color = 'var(--text-2)';
					status.textContent = cfg.i18n.paying;
					window.location.assign(json.redirect);
					return;
				}
				if (json.data && json.data.fields) setErrors(form, json.data.fields);
				else status.textContent = json.message || cfg.i18n.error;
			} catch (err) {
				status.textContent = cfg.i18n.error;
			}
			submit.classList.remove('is-loading');
		});
	});

	/* ------------------------------------------------------------------
	 * Drag to scroll (reviews)
	 * ---------------------------------------------------------------- */
	$$('[data-drag-scroll]').forEach((el) => {
		let down = false;
		let startX = 0;
		let startLeft = 0;
		el.addEventListener('pointerdown', (e) => {
			if (e.pointerType !== 'mouse') return;
			down = true;
			startX = e.clientX;
			startLeft = el.scrollLeft;
			el.classList.add('is-dragging');
		});
		window.addEventListener('pointerup', () => { down = false; el.classList.remove('is-dragging'); });
		el.addEventListener('pointermove', (e) => {
			if (!down) return;
			el.scrollLeft = startLeft - (e.clientX - startX);
		});
	});
})();
