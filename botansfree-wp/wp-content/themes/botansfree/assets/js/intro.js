/**
 * BotansFree brand intro (GSAP).
 *
 * The <head> script adds html.bf-intro once per session (never with
 * prefers-reduced-motion). This file loads GSAP only in that case and plays:
 *   1. the ribbon folds into the «B», one face after another;
 *   2. the wordmark and tagline rise;
 *   3. the mark flies into the header logo while the page appears beneath.
 */
(() => {
	'use strict';

	const root = document.documentElement;
	const intro = document.querySelector('[data-intro]');
	if (!intro || !root.classList.contains('bf-intro')) {
		return;
	}

	const GSAP_SRC = (window.BF && window.BF.gsap) || 'https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js';
	let finished = false;

	function finish() {
		if (finished) return;
		finished = true;
		root.classList.remove('bf-intro', 'bf-intro-logo');
		intro.remove();
		document.dispatchEvent(new CustomEvent('bf:intro-exit')); // when the intro was cut short
		document.dispatchEvent(new CustomEvent('bf:intro-done'));
	}

	function loadGsap() {
		return new Promise((resolve, reject) => {
			if (window.gsap) return resolve(window.gsap);
			const s = document.createElement('script');
			s.src = GSAP_SRC;
			s.async = true;
			s.onload = () => (window.gsap ? resolve(window.gsap) : reject(new Error('gsap missing')));
			s.onerror = reject;
			document.head.appendChild(s);
		});
	}

	function play(gsap) {
		clearTimeout(failsafe);
		intro.classList.add('is-running'); // cancels the CSS failsafe

		const q = (sel) => intro.querySelector(sel);
		const mark = q('[data-intro-mark]');
		const faces = Array.from(intro.querySelectorAll('[data-intro-face]'));
		const fill = q('[data-intro-fill]');
		const chars = intro.querySelectorAll('.intro__char');
		const tagline = q('[data-intro-tagline]');
		const bg = q('.intro__bg');

		// One progress value unrolls the faces in turn, each for as long as its length.
		const lengths = faces.map((el) => Number(el.dataset.introFace));
		const total = lengths.reduce((sum, n) => sum + n, 0);
		const brush = { p: 0 };
		const drawAt = (p) => {
			let done = p * total;
			faces.forEach((el, i) => {
				const part = Math.min(Math.max(done / lengths[i], 0), 1);
				el.style.strokeDashoffset = String(1 - part);
				done -= lengths[i];
			});
		};

		// Where the mark lands: the logo in the header. Tracked on every frame, so
		// layout changes during the flight (scrollbar, admin bar) cannot throw it off.
		const target = document.querySelector('.site-header .logo__mark');
		const fly = { t: 0 };
		let from = null;
		const flyStart = () => {
			gsap.set(mark, { x: 0, y: 0, scale: 1, rotationX: 0, rotationY: 0 });
			from = mark.getBoundingClientRect();
		};
		const flyUpdate = () => {
			if (!from) flyStart();
			const to = target && target.getBoundingClientRect();
			const t = fly.t;
			if (!to || !to.width) {
				gsap.set(mark, { y: -60 * t, scale: 1 - 0.6 * t });
				return;
			}
			gsap.set(mark, {
				x: (to.left + to.width / 2 - (from.left + from.width / 2)) * t,
				y: (to.top + to.height / 2 - (from.top + from.height / 2)) * t,
				scale: 1 + (to.width / from.width - 1) * t,
			});
		};

		gsap.set(mark, { scale: 0.86, rotationY: -38, rotationX: 14, transformPerspective: 900 });
		gsap.set(chars, { yPercent: 115 });
		gsap.set(tagline, { autoAlpha: 0, y: 14 });

		const tl = gsap.timeline({
			defaults: { ease: 'power3.out' },
			onComplete: finish,
		});

		// About 5.5 seconds in all.
		tl.addLabel('draw', 0.15)
			.to(brush, { p: 1, duration: 2.3, ease: 'power1.inOut', onUpdate: () => drawAt(brush.p) }, 'draw')
			.to(mark, { scale: 1, rotationY: 0, rotationX: 0, duration: 2.9, ease: 'power2.out' }, 'draw')
			// The outlines of the faces are approximate: the whole logo replaces them.
			.to(fill, { attr: { opacity: 1 }, duration: 0.25, ease: 'none' }, 'draw+=2.25')

			.addLabel('word', 'draw+=2')
			.to(chars, { yPercent: 0, duration: 0.8, stagger: 0.045, ease: 'power4.out' }, 'word')
			.to(tagline, { autoAlpha: 1, y: 0, duration: 0.6 }, 'word+=0.55')

			.addLabel('exit', 'word+=2.25')
			.to([q('[data-intro-word]'), tagline], { autoAlpha: 0, y: -16, duration: 0.45, ease: 'power2.in' }, 'exit')
			.to(fly, { t: 1, duration: 0.95, ease: 'power3.inOut', onStart: flyStart, onUpdate: flyUpdate }, 'exit+=0.05')
			// The page fades in under the flying mark; the hero starts its own entrance.
			.call(() => {
				root.classList.remove('bf-intro');
				document.dispatchEvent(new CustomEvent('bf:intro-exit'));
			}, [], 'exit+=0.35')
			.to(bg, { opacity: 0, duration: 0.65, ease: 'power2.inOut' }, 'exit+=0.3');

		// Preview mode (?bf_intro=1) exposes the timeline for frame-by-frame review.
		if (/[?&]bf_intro=1/.test(location.search)) window.bfIntroTimeline = tl;

		// Escape still closes it for those who use the keyboard.
		document.addEventListener('keydown', function onKey(e) {
			if (e.key !== 'Escape') return;
			document.removeEventListener('keydown', onKey);
			if (tl.time() < tl.labels.exit) {
				drawAt(1);
				gsap.set(mark, { scale: 1, rotationY: 0, rotationX: 0 });
				tl.seek('exit', false);
			}
		});
	}

	// If GSAP cannot be loaded quickly, skip the intro instead of keeping the visitor waiting.
	const failsafe = setTimeout(finish, 5000);
	loadGsap().then(play).catch(finish);
})();
