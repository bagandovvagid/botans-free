/**
 * Client cabinet: requests to the team, bot status check, support renewal.
 * Online renewal itself is handled by the shared [data-pay-form] code in main.js.
 */
(() => {
	'use strict';

	const cfg = window.BF || {};
	const $ = (sel, ctx = document) => ctx.querySelector(sel);
	const money = (n) => Math.round(n).toLocaleString('ru-RU').replace(/\s/g, '\u00A0') + '\u00A0₽';
	const plural = (n, one, few, many) => {
		const n10 = n % 10, n100 = n % 100;
		if (n10 === 1 && n100 !== 11) return one;
		if (n10 >= 2 && n10 <= 4 && (n100 < 12 || n100 > 14)) return few;
		return many;
	};

	async function api(endpoint, body) {
		const res = await fetch(cfg.api + endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
			body: JSON.stringify(body || {}),
		});
		let json = {};
		try { json = await res.json(); } catch (e) { /* empty */ }
		return { ok: res.ok, json };
	}

	function busy(btn, on) {
		btn.classList.toggle('is-loading', on);
		if (on) btn.setAttribute('aria-busy', 'true'); else btn.removeAttribute('aria-busy');
	}

	/* ---- Requests to the team ------------------------------------------- */
	document.querySelectorAll('[data-account-request]').forEach((form) => {
		const status = $('[data-form-status]', form);
		const btn = $('[type="submit"]', form);
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const data = Object.fromEntries(new FormData(form).entries());
			const err = $('[data-error-for="message"]', form);
			err.textContent = '';
			if ((data.message || '').trim().length < 5) {
				err.textContent = 'Опишите запрос чуть подробнее.';
				form.elements.message.focus();
				return;
			}
			busy(btn, true);
			const { ok, json } = await api('account/request', { project: Number(data.project), kind: data.kind, message: data.message });
			busy(btn, false);
			status.style.color = ok ? 'var(--success)' : '';
			status.textContent = ok ? json.message : (json.message || 'Не получилось отправить. Напишите нам в Telegram.');
			if (ok) form.reset();
		});
	});

	/* ---- Bot status ----------------------------------------------------- */
	document.querySelectorAll('[data-bot-panel]').forEach((panel) => {
		const btn = $('[data-bot-check]', panel);
		if (!btn) return;
		btn.addEventListener('click', async () => {
			busy(btn, true);
			const { ok, json } = await api(`account/projects/${panel.dataset.project}/check`);
			busy(btn, false);
			if (!ok) return;
			const el = $('[data-bot-status]', panel);
			el.className = `bot-status bot-status--${json.status}`;
			$('[data-bot-status-label]', panel).textContent = json.label;
			$('[data-bot-checked]', panel).textContent = json.checked ? `проверено ${json.checked}` : '';
		});
	});

	/* ---- Support renewal price ------------------------------------------ */
	const renew = $('[data-renew]');
	if (renew) {
		const update = () => {
			const plan = $('input[name="plan"]:checked', renew);
			const period = $('input[name="months"]:checked', renew);
			if (!plan || !period) return;
			const months = Number(period.value);
			const full = Number(plan.dataset.price) * months;
			const total = Math.ceil(full * (100 - Number(period.dataset.pct)) / 100 / 10) * 10;
			$('[data-renew-total]', renew).textContent = money(total);
			$('[data-renew-full]', renew).textContent = total < full ? money(full) : '';
			const opt = renew.elements.project.selectedOptions[0];
			$('[data-renew-until]', renew).textContent = opt && opt.dataset.until
				? `Сейчас оплачено до ${opt.dataset.until}. Новый срок добавится к нему.`
				: `Поддержка начнётся с даты оплаты и продлится ${months} ${plural(months, 'месяц', 'месяца', 'месяцев')}.`;
			renew.dataset.summary = `Тариф «${plan.dataset.label}» на ${months} ${plural(months, 'месяц', 'месяца', 'месяцев')} — ${money(total)}`;
		};
		renew.addEventListener('change', update);
		update();

		// Without online payments: request an invoice instead.
		if (renew.hasAttribute('data-renew-invoice')) {
			renew.addEventListener('submit', async (e) => {
				e.preventDefault();
				const btn = $('[type="submit"]', renew);
				const status = $('[data-form-status]', renew);
				busy(btn, true);
				const { ok, json } = await api('account/request', {
					project: Number(renew.elements.project.value),
					kind: 'invoice',
					message: `Прошу выставить счёт: ${renew.dataset.summary}.`,
				});
				busy(btn, false);
				status.style.color = ok ? 'var(--success)' : '';
				status.textContent = ok ? 'Запрос отправлен — пришлём счёт в течение суток.' : (json.message || 'Не получилось отправить запрос.');
			});
		}
	}
})();
