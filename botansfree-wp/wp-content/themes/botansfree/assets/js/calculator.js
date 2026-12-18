/**
 * BotansFree cost calculator.
 * calc() mirrors BotansFree\Core\Modules\Pricing::quote() — the server
 * recomputes every price before saving a lead or starting a payment.
 */
(() => {
	'use strict';

	const root = document.querySelector('[data-calc]');
	if (!root) return;

	const cfg = JSON.parse(root.querySelector('[data-calc-config]').textContent);
	const form = root.querySelector('[data-calc-form]');
	const $ = (sel) => root.querySelector(sel);
	const $$ = (sel) => Array.from(root.querySelectorAll(sel));
	const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	const money = (n) => Math.round(n).toLocaleString('ru-RU').replace(/\s/g, '\u00A0') + '\u00A0₽';
	const plural = (n, one, few, many) => {
		const n10 = n % 10, n100 = n % 100;
		if (n10 === 1 && n100 !== 11) return one;
		if (n10 >= 2 && n10 <= 4 && (n100 < 12 || n100 > 14)) return few;
		return many;
	};
	const daysText = (n) => (n ? `+${n}\u00A0${plural(n, 'день', 'дня', 'дней')}` : '');
	const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const icon = (name, cls = '') => `<svg class="icon ${cls}" aria-hidden="true" focusable="false"><use href="#i-${name}"/></svg>`;
	const sum = (items) => items.reduce((a, i) => a + i.price, 0);
	const sumDays = (items) => items.reduce((a, i) => a + i.days, 0);

	/* ---- state ---------------------------------------------------------- */
	const defaults = () => ({ bot: cfg.bots[0] ? cfg.bots[0].id : 0, tier: 1, addons: [], integrations: [], extras: [], urgency: 0, support: 0 });
	let state = defaults();

	const botById = (id) => cfg.bots.find((b) => b.id === Number(id)) || cfg.bots[0];

	function readUrl() {
		const params = new URLSearchParams(location.search);
		const slug = params.get('bot');
		const m = location.hash.match(/^#calc=([A-Za-z0-9_-]+)$/);
		if (m) {
			try {
				const json = decodeURIComponent(escape(atob(m[1].replace(/-/g, '+').replace(/_/g, '/'))));
				state = Object.assign(defaults(), JSON.parse(json));
			} catch (e) { /* ignore a broken link */ }
		} else if (slug) {
			const bot = cfg.bots.find((b) => b.slug === slug);
			if (bot) state.bot = bot.id;
		}
	}

	function writeUrl() {
		const b64 = btoa(unescape(encodeURIComponent(JSON.stringify(state)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
		history.replaceState(null, '', `${location.pathname}${location.search.replace(/[?&]bot=[^&]*/, '').replace(/^&/, '?')}#calc=${b64}`);
		return location.href;
	}

	/* ---- pricing (same formula as the server) --------------------------- */
	function calc(s) {
		const bot = botById(s.bot);
		const isMax = s.tier === 'max' && bot.addons.length > 0;
		const tierIndex = isMax ? bot.tiers.length - 1 : Math.max(0, Math.min(Number(s.tier) || 0, bot.tiers.length - 1));
		const tier = bot.tiers[tierIndex];
		const pick = (list, idx) => [...new Set(idx.map(Number))].filter((i) => list[i]).map((i) => list[i]);
		const addons = isMax ? bot.addons : pick(bot.addons, s.addons);
		const integr = pick(cfg.integrations, s.integrations);
		const extras = pick(cfg.extras, s.extras);
		const urg = cfg.urgency[s.urgency] || cfg.urgency[0];
		const sup = cfg.support[s.support] || cfg.support[0] || { label: '', price: 0 };

		const lines = [[`${bot.title} — ${isMax ? 'Максимум' : tier.label}`, tier.price], ...[...addons, ...integr, ...extras].map((i) => [i.label, i.price])];
		const discounts = [];
		if (isMax) discounts.push([`Комплектация «Максимум» −${cfg.maxPct}%`, Math.round((tier.price + sum(addons)) * cfg.maxPct / 100)]);
		if (integr.length >= cfg.bundleFrom && cfg.bundlePct > 0) discounts.push([`Скидка за ${integr.length} интеграции −${cfg.bundlePct}%`, Math.round(sum(integr) * cfg.bundlePct / 100)]);

		const subtotal = tier.price + sum(addons) + sum(integr) + sum(extras) - discounts.reduce((a, d) => a + d[1], 0);
		const urgent = Math.round(subtotal * urg.pct / 100);
		const total = Math.ceil((subtotal + urgent) / 100) * 100;
		const work = tier.days + sumDays(addons) + sumDays(integr) + sumDays(extras);
		return {
			bot, isMax, tier, lines, discounts, urgency: [urg.label, urgent], total,
			days: Math.max(1, Math.ceil(work * urg.factor)),
			support: [sup.label, sup.price],
			prepay: Math.ceil(total * cfg.prepayPct / 100 / 100) * 100,
		};
	}

	/* ---- rendering ------------------------------------------------------ */
	function renderBotParts() {
		const bot = botById(state.bot);
		const std = bot.tiers[bot.tiers.length - 1];
		const tiers = bot.tiers.map((t, i) => ({ key: String(i), label: t.label, price: t.price, days: t.days, text: t.text, tag: i === bot.tiers.length - 1 && bot.tiers.length > 1 ? 'Рекомендуем' : '' }));
		if (bot.addons.length) {
			const full = std.price + sum(bot.addons);
			tiers.push({ key: 'max', label: 'Максимум', price: Math.round(full * (1 - cfg.maxPct / 100)), old: full, days: std.days + sumDays(bot.addons), text: `«${std.label}» и все возможности ниже`, tag: `−${cfg.maxPct}%` });
		}
		if (!tiers.some((t) => t.key === String(state.tier))) state.tier = tiers.length > 1 ? String(bot.tiers.length - 1) : '0';

		$('[data-calc-tiers]').innerHTML = tiers.map((t) => `
			<label class="calc-tier">
				<input type="radio" name="tier" value="${t.key}" ${String(state.tier) === t.key ? 'checked' : ''}>
				<span class="calc-tier__card">
					${t.tag ? `<span class="calc-tier__tag">${esc(t.tag)}</span>` : ''}
					<strong class="calc-tier__name">${esc(t.label)}</strong>
					<span class="calc-tier__price">${t.old ? `<s>${money(t.old)}</s> ` : ''}${money(t.price)}</span>
					<span class="calc-tier__days">${icon('clock')} от ${Math.max(1, Math.ceil(t.days))} ${plural(Math.max(1, Math.ceil(t.days)), 'дня', 'дней', 'дней')}</span>
					${t.text ? `<small class="calc-tier__text">${esc(t.text)}</small>` : ''}
				</span>
			</label>`).join('');

		const step = $('[data-calc-addons-step]');
		step.hidden = bot.addons.length === 0;
		const isMax = String(state.tier) === 'max';
		$('[data-calc-addons-hint]').textContent = isMax ? 'Всё уже входит в комплектацию «Максимум».' : 'Отметьте, что нужно добавить к выбранной комплектации.';
		$('[data-calc-addons]').innerHTML = bot.addons.map((a, i) => `
			<label class="calc-check">
				<input type="checkbox" name="addons" value="${i}" ${isMax || state.addons.map(Number).includes(i) ? 'checked' : ''} ${isMax ? 'disabled' : ''}>
				<span class="calc-check__box" aria-hidden="true">${icon('check')}</span>
				<span class="calc-check__label">${esc(a.label)}</span>
				<span class="calc-check__meta">+${money(a.price)} <small>${daysText(a.days)}</small></span>
			</label>`).join('');
	}

	function syncInputs() {
		const set = (name, values) => $$(`input[name="${name}"]`).forEach((el) => { el.checked = values.map(String).includes(el.value); });
		set('bot', [state.bot]);
		set('integrations', state.integrations);
		set('extras', state.extras);
		set('urgency', [state.urgency]);
		set('support', [state.support]);
	}

	// The whole estimate as a ready Telegram message (used when the form is off).
	function telegramText(q) {
		const days = `${q.days} ${plural(q.days, 'рабочий день', 'рабочих дня', 'рабочих дней')}`;
		const rows = q.lines.map(([l, p]) => `• ${l}: ${money(p)}`);
		q.discounts.forEach(([l, a]) => rows.push(`• ${l}: −${money(a)}`));
		if (q.urgency[1] > 0) rows.push(`• Сроки «${q.urgency[0]}»: +${money(q.urgency[1])}`);
		if (q.support[1] > 0) rows.push(`• Поддержка «${q.support[0]}»: ${money(q.support[1])} в месяц`);
		return ['Здравствуйте! Хочу заказать бота, вот расчёт с сайта:', ...rows, `Итого: ${money(q.total)}, срок ≈ ${days}`].join('\n').replace(/\u00A0/g, ' ');
	}

	let shown = 0;
	let raf = 0;
	function animateTotal(to) {
		const el = $('[data-calc-total]');
		cancelAnimationFrame(raf);
		if (reduce || !shown) {
			shown = to;
			el.textContent = money(to);
			return;
		}
		const from = shown;
		const start = performance.now();
		const step = (now) => {
			const p = Math.min((now - start) / 450, 1);
			shown = from + (to - from) * (1 - Math.pow(1 - p, 3));
			el.textContent = money(shown);
			if (p < 1) raf = requestAnimationFrame(step);
			else { shown = to; el.textContent = money(to); }
		};
		raf = requestAnimationFrame(step);
		el.parentElement.classList.remove('is-bump');
		void el.offsetWidth;
		el.parentElement.classList.add('is-bump');
	}

	function renderSummary() {
		const q = calc(state);
		animateTotal(q.total);
		const mini = $('[data-calc-total-mini]');
		if (mini) mini.textContent = money(q.total);
		$('[data-calc-days]').innerHTML = `${icon('clock')} Срок ≈ ${q.days} ${plural(q.days, 'рабочий день', 'рабочих дня', 'рабочих дней')}`;
		const rows = q.lines.map(([l, p]) => `<li><span>${esc(l)}</span><span>${money(p)}</span></li>`);
		q.discounts.forEach(([l, a]) => rows.push(`<li class="is-discount"><span>${esc(l)}</span><span>−${money(a)}</span></li>`));
		if (q.urgency[1] > 0) rows.push(`<li><span>Сроки «${esc(q.urgency[0])}»</span><span>+${money(q.urgency[1])}</span></li>`);
		$('[data-calc-lines]').innerHTML = rows.join('');
		const monthly = $('[data-calc-monthly]');
		monthly.hidden = !(q.support[1] > 0);
		monthly.innerHTML = q.support[1] > 0 ? `${icon('headset')} + поддержка «${esc(q.support[0])}»: ${money(q.support[1])} в месяц` : '';
		$$('[data-calc-prepay]').forEach((el) => { el.textContent = money(q.prepay); });
		$$('[data-calc-telegram]').forEach((a) => { a.href = `${a.href.split('?')[0]}?text=${encodeURIComponent(telegramText(q))}`; });
		$$('[data-calc-dialog-sum]').forEach((el) => { el.textContent = `${q.bot.title}, «${q.isMax ? 'Максимум' : q.tier.label}» — ${money(q.total)}, срок ≈ ${q.days} ${plural(q.days, 'день', 'дня', 'дней')}`; });
	}

	function render(full) {
		if (full) renderBotParts();
		renderSummary();
		writeUrl();
	}

	/* ---- events --------------------------------------------------------- */
	form.addEventListener('change', (e) => {
		const el = e.target;
		const checked = (name) => $$(`input[name="${name}"]:checked`).map((i) => Number(i.value));
		switch (el.name) {
			case 'bot':
				state.bot = Number(el.value);
				state.addons = [];
				state.tier = null;
				render(true);
				return;
			case 'tier':
				state.tier = el.value === 'max' ? 'max' : Number(el.value);
				render(true);
				return;
			case 'addons': state.addons = checked('addons'); break;
			case 'integrations': state.integrations = checked('integrations'); break;
			case 'extras': state.extras = checked('extras'); break;
			case 'urgency': state.urgency = Number(el.value); break;
			case 'support': state.support = Number(el.value); break;
		}
		render(false);
	});

	// Dialogs (native <dialog>: focus trap, Esc and backdrop for free).
	$$('[data-calc-open]').forEach((btn) => btn.addEventListener('click', () => {
		const dialog = $(`[data-calc-dialog="${btn.dataset.calcOpen}"]`);
		if (dialog && dialog.showModal) dialog.showModal();
	}));
	$$('[data-calc-dialog]').forEach((dialog) => {
		dialog.addEventListener('click', (e) => {
			if (e.target === dialog || e.target.closest('[data-calc-close]')) dialog.close();
		});
	});

	$('[data-calc-share]').addEventListener('click', async () => {
		const url = writeUrl();
		try {
			await navigator.clipboard.writeText(url);
			document.dispatchEvent(new CustomEvent('bf:toast', { detail: 'Ссылка на расчёт скопирована' }));
		} catch (e) {
			window.prompt('Скопируйте ссылку на расчёт:', url);
		}
	});

	// Forms in the dialogs send the current configuration with them.
	window.BFCalc = { state: () => JSON.parse(JSON.stringify(state)) };

	// Phones: a slim bar with the running total until the summary itself is on screen.
	const bar = $('[data-calc-bar]');
	if (bar && 'IntersectionObserver' in window) {
		new IntersectionObserver(([entry]) => bar.classList.toggle('is-hidden', entry.isIntersecting), { threshold: 0.15 })
			.observe($('#calc-summary'));
	}

	readUrl();
	syncInputs();
	render(true);
})();
