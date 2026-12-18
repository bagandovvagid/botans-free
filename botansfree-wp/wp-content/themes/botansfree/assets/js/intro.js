/**
 * BotansFree brand intro (GSAP).
 *
 * The <head> script adds html.bf-intro once per session (never with
 * prefers-reduced-motion). This file loads GSAP only in that case and plays:
 *   1. the ribbon folds into the «B» (a mask brush runs along the ribbon,
 *      a light streak leads it, the mark settles out of a 3D turn);
 *   2. a sheen crosses the ribbon, the wordmark and tagline rise;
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
		const trace = q('[data-intro-trace]');
		const fill = q('[data-intro-fill]');
		const streak = q('[data-intro-streak]');
		const comet = q('[data-intro-comet]');
		const sheen = q('[data-intro-sheen]');
		const glow = q('[data-intro-glow]');
		const chars = intro.querySelectorAll('.intro__char');
		const tagline = q('[data-intro-tagline]');
		const skip = q('[data-intro-skip]');
		const bg = q('.intro__bg');
		const length = trace.getTotalLength();

		// One progress value drives the mask brush, the light streak and the comet,
		// so they can never drift apart.
		const brush = { p: 0 };
		const drawAt = (p) => {
			trace.style.strokeDashoffset = String(1 - p);
			streak.style.strokeDashoffset = String(0.07 - (p + 0.012));
			const pt = trace.getPointAtLength(Math.min(p + 0.012, 1) * length);
			comet.setAttribute('cx', pt.x.toFixed(1));
			comet.setAttribute('cy', pt.y.toFixed(1));
		};

		// Where the mark lands: the logo in the header. Tracked on every frame, so
		// layout changes during the flight (scrollbar, admin bar) cannot throw it off.
		const target = document.querySelector('.site-header .logo__mark');
		const fly = { t: 0 };
		let from = null;
		const flyStart = () => {
			gsap.set(mark, { x: 0, y: 0, scale: 1 });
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

		gsap.set(mark, { rotationY: -34, rotationX: 16, rotation: -6, scale: 0.84, transformPerspective: 900 });
		gsap.set(chars, { yPercent: 115 });
		gsap.set(tagline, { autoAlpha: 0, y: 14 });

		const tl = gsap.timeline({
			defaults: { ease: 'power3.out' },
			onComplete: finish,
		});

		tl.addLabel('draw', 0.2)
			.to(glow, { opacity: 1, scale: 1, duration: 1.4, ease: 'power2.out' }, 0)
			.to(comet, { attr: { opacity: 1 }, duration: 0.2 }, 'draw')
			.to(brush, { p: 1, duration: 1.7, ease: 'power2.inOut', onUpdate: () => drawAt(brush.p) }, 'draw')
			.to(mark, { rotationY: 0, rotationX: 0, rotation: 0, scale: 1, duration: 2.1, ease: 'power3.out' }, 'draw-=0.1')
			.to(fill, { attr: { opacity: 1 }, duration: 0.45, ease: 'power1.out' }, 'draw+=1.5')
			.to(comet, { attr: { opacity: 0, r: 22 }, duration: 0.45, ease: 'power2.out' }, 'draw+=1.6')
			.to(streak, { opacity: 0, duration: 0.3 }, 'draw+=1.65')

			.addLabel('shine', 'draw+=1.7')
			.to(sheen, { backgroundPosition: '-40% 0', duration: 1, ease: 'power2.inOut' }, 'shine')
			.to(glow, { scale: 1.18, duration: 0.6, ease: 'sine.inOut', yoyo: true, repeat: 1 }, 'shine')
			.to(chars, { yPercent: 0, duration: 0.8, stagger: 0.035, ease: 'power4.out' }, 'shine-=0.15')
			.to(tagline, { autoAlpha: 1, y: 0, duration: 0.7 }, 'shine+=0.35')

			.addLabel('exit', 'shine+=1.35')
			.to([q('[data-intro-word]'), tagline, skip], { autoAlpha: 0, y: -16, duration: 0.45, ease: 'power2.in' }, 'exit')
			.to(glow, { opacity: 0, duration: 0.5, ease: 'power1.in' }, 'exit')
			.to(fly, { t: 1, duration: 1, ease: 'power3.inOut', onStart: flyStart, onUpdate: flyUpdate }, 'exit+=0.05')
			// The page fades in under the flying mark; the hero starts its own entrance.
			.call(() => root.classList.remove('bf-intro'), [], 'exit+=0.35')
			.to(bg, { opacity: 0, duration: 0.8, ease: 'power2.inOut' }, 'exit+=0.3');

		// Preview mode (?bf_intro=1) exposes the timeline for frame-by-frame review.
		if (/[?&]bf_intro=1/.test(location.search)) window.bfIntroTimeline = tl;

		// Skip: jump to the hand-off and play it fast.
		const skipIntro = () => {
			if (tl.time() < tl.labels.exit) {
				drawAt(1);
				tl.seek('exit', false);
			}
			tl.timeScale(1.8);
		};
		skip.addEventListener('click', skipIntro);
		document.addEventListener('keydown', function onKey(e) {
			if (e.key === 'Escape') {
				skipIntro();
				document.removeEventListener('keydown', onKey);
			}
		});
	}

	// If GSAP cannot be loaded quickly, skip the intro instead of keeping the visitor waiting.
	const failsafe = setTimeout(finish, 5000);
	loadGsap().then(play).catch(finish);
})();
