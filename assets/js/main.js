/* Kavi Kavi: header, slideshow and scroll motion.
 *
 * Motion runs for everyone: inc/setup.php puts the class "motion" on <html>.
 * Take that class away and the site still works, standing still.
 */
(() => {
	const root = document.documentElement;
	const motion = root.classList.contains('motion');
	const $ = (selector, scope = document) => scope.querySelector(selector);
	const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];

	gsap.registerPlugin(ScrollTrigger, SplitText);
	gsap.config({ nullTargetWarn: false });

	/* --------------------------------------------------------------- Scrolling */

	let lenis = null;
	if (motion) {
		lenis = new Lenis({ lerp: 0.12, anchors: true, respectReducedMotion: false });
		lenis.on('scroll', ScrollTrigger.update);
		gsap.ticker.add((time) => lenis.raf(time * 1000));
		gsap.ticker.lagSmoothing(0);
	}

	const lockScroll = (locked) => {
		if (lenis) lenis[locked ? 'stop' : 'start']();
		document.body.style.overflow = locked ? 'hidden' : '';
	};

	/** Translate a text and fill in its {values}. window.KAVI.words is empty on English pages. */
	const t = (text, values = {}) => (window.KAVI.words[text] || text).replace(/\{(\w+)\}/g, (_, name) => values[name] ?? '');

	Object.assign(window.KAVI, {
		motion,
		lockScroll,
		t,
		scrollTo(target, offset = -96) {
			// A number, because Lenis adds the CSS scroll padding itself when it gets an element.
			const top = target.getBoundingClientRect().top + window.scrollY + offset;
			if (lenis) lenis.scrollTo(top, { duration: 1.1 });
			else window.scrollTo({ top });
		},
	});

	/* ------------------------------------------------------------------ Header */

	const header = $('[data-header]');
	const nav = $('[data-nav]');
	const toggle = $('[data-nav-toggle]');
	let lastY = window.scrollY;

	const onScroll = () => {
		const y = window.scrollY;
		header.classList.toggle('is-solid', y > 40);
		if (Math.abs(y - lastY) > 6) {
			header.classList.toggle('is-hidden', y > lastY && y > 480);
			lastY = y;
		}
	};
	addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	const setNav = (open) => {
		nav.classList.toggle('is-open', open);
		header.classList.remove('is-hidden');
		toggle.setAttribute('aria-expanded', String(open));
		$('.nav-toggle__label', toggle).textContent = t(open ? 'Close' : 'Menu');
		$$('#main, .site-footer').forEach((part) => { part.inert = open; });
		lockScroll(open);
		if (open && motion) {
			gsap.fromTo($$('.site-nav__list li, .site-nav__extra', nav), { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: 0.7, stagger: 0.05, delay: 0.12, ease: 'power3.out', clearProps: 'all' });
		}
	};
	const navOpen = () => nav.classList.contains('is-open');

	toggle.addEventListener('click', () => setNav(!navOpen()));
	addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && navOpen()) {
			setNav(false);
			toggle.focus();
		}
	});
	matchMedia('(min-width: 52.01rem)').addEventListener('change', (query) => {
		if (query.matches && navOpen()) setNav(false);
	});
	nav.addEventListener('click', (event) => {
		if (event.target.closest('a') && navOpen()) setNav(false);
	});

	/* --------------------------------------------------------------- Slideshow */

	const splitLines = (element) => new SplitText(element, {
		type: 'lines',
		mask: 'lines',
		linesClass: 'line',
		aria: /^H\d$/.test(element.tagName) ? 'auto' : 'none',
	});

	function startHero(hero) {
		const photos = $$('[data-hero-photo]', hero);
		const texts = $$('[data-hero-text]', hero);
		const bars = $$('[data-hero-bar]', hero);
		const seconds = Math.max(3, Number(hero.dataset.seconds) || 7);
		let current = 0;
		let change = null;
		let timer = null;
		const holds = new Set();

		const parts = (text) => ({
			headline: $('[data-hero-headline]', text),
			rest: $$('[data-hero-lead], [data-hero-action]', text),
		});

		const enter = (text, timeline, at) => {
			const { headline, rest } = parts(text);
			const split = splitLines(headline);
			timeline
				.from(split.lines, { yPercent: 115, duration: 1.1, stagger: 0.09, ease: 'power4.out', onComplete: () => split.revert() }, at)
				.fromTo(rest, { y: 26, opacity: 0 }, { y: 0, opacity: 1, duration: 0.8, stagger: 0.1, ease: 'power3.out', clearProps: 'transform,opacity' }, at + 0.3);
		};

		const leave = (text, timeline) => {
			const { headline, rest } = parts(text);
			const split = splitLines(headline);
			timeline
				.to(split.lines, { yPercent: -115, duration: 0.5, stagger: 0.04, ease: 'power2.in', onComplete: () => split.revert() }, 0)
				.to(rest, { opacity: 0, duration: 0.3 }, 0)
				.set(rest, { clearProps: 'opacity' });
		};

		const showText = (index) => {
			texts.forEach((text, i) => {
				text.classList.toggle('is-active', i === index);
				text.inert = i !== index;
			});
		};

		const run = () => {
			timer?.kill();
			bars.forEach((bar, i) => { if (i !== current) bar.style.removeProperty('--done'); });
			if (!bars.length || !motion) return;
			timer = gsap.fromTo(bars[current], { '--done': 0 }, {
				'--done': 1,
				duration: seconds,
				ease: 'none',
				onComplete: () => go(current + 1),
			});
			timer.paused(holds.size > 0);
		};

		const hold = (reason, on) => {
			holds[on ? 'add' : 'delete'](reason);
			timer?.paused(holds.size > 0);
		};

		function go(target) {
			const next = (target + photos.length) % photos.length;
			if (next === current) return;
			change?.progress(1);
			const from = current;
			current = next;

			bars.forEach((bar, i) => {
				if (i === next) bar.setAttribute('aria-current', 'true');
				else bar.removeAttribute('aria-current');
			});

			if (!motion) {
				photos[from].classList.remove('is-active');
				photos[next].classList.add('is-active');
				showText(next);
				run();
				return;
			}

			const photo = photos[next];
			photos[from].style.zIndex = 1;
			photo.style.zIndex = 2;
			photo.classList.add('is-active', 'is-wiping');
			change = gsap.timeline({
				onComplete() {
					photo.classList.remove('is-wiping');
					photos[from].classList.remove('is-active');
					change = null;
				},
			});
			change
				.fromTo(photo, { '--p': 0 }, { '--p': 1, duration: 1.25, ease: 'power2.inOut' }, 0)
				.fromTo($('img', photo), { scale: 1.14 }, { scale: 1, duration: 1.9, ease: 'power3.out' }, 0);
			leave(texts[from], change);
			change.add(() => showText(next), 0.62);
			enter(texts[next], change, 0.62);
			run();
		}

		if (motion) {
			const intro = gsap.timeline();
			intro.from($('img', photos[0]), { scale: 1.16, duration: 2.2, ease: 'power3.out' }, 0);
			enter(texts[0], intro, 0.15);
			intro.from($$('.hero__controls', hero), { opacity: 0, duration: 0.8 }, 0.9);
			change = intro;
			intro.eventCallback('onComplete', () => { change = null; });
		}
		hero.classList.add('is-ready');

		if (bars.length) {
			run();
			bars.forEach((bar, i) => bar.addEventListener('click', () => go(i)));
			$('[data-hero-prev]', hero).addEventListener('click', () => go(current - 1));
			$('[data-hero-next]', hero).addEventListener('click', () => go(current + 1));

			// It never stops for a mouse or a finger. It only waits for someone moving through
			// the slide with the keyboard, and while nobody can see it.
			hero.addEventListener('focusin', (event) => hold('focus', event.target.matches(':focus-visible')));
			hero.addEventListener('focusout', () => hold('focus', false));
			document.addEventListener('visibilitychange', () => hold('tab', document.hidden));
			new IntersectionObserver(([entry]) => hold('view', !entry.isIntersecting)).observe(hero);

			let startX = null;
			let startY = 0;
			hero.addEventListener('touchstart', (event) => {
				startX = event.touches[0].clientX;
				startY = event.touches[0].clientY;
			}, { passive: true });
			hero.addEventListener('touchend', (event) => {
				if (startX === null) return;
				const dx = event.changedTouches[0].clientX - startX;
				const dy = event.changedTouches[0].clientY - startY;
				startX = null;
				if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) go(current + (dx < 0 ? 1 : -1));
			}, { passive: true });

			// Have the other photos ready before their turn.
			addEventListener('load', () => photos.forEach((photo) => { $('img', photo).loading = 'eager'; }));
		}
	}

	/* ------------------------------------------------------------------ Banner */

	function startBanner(banner) {
		const photo = $('[data-banner-photo]', banner);
		const image = $('img', photo);
		const title = splitLines($('[data-banner-title]', banner));
		const timeline = gsap.timeline();

		// The photo slides in behind its slanted edge.
		if (image && photo.offsetWidth) {
			const stacked = matchMedia('(max-width: 52rem)').matches;
			const axis = stacked ? 'y' : 'x';
			const distance = stacked ? -photo.offsetHeight - 60 : photo.offsetWidth;
			const sweep = { duration: 1.35, ease: 'expo.inOut', clearProps: 'transform' };
			timeline
				.from(photo, { [axis]: distance, ...sweep }, 0)
				.from(image, { [axis]: -distance, ...sweep }, 0)
				.from(image, { scale: 1.12, duration: 2, ease: 'power3.out' }, 0.2);
		}
		timeline
			.from(title.lines, { yPercent: 115, duration: 1.1, stagger: 0.09, ease: 'power4.out', onComplete: () => title.revert() }, 0.35)
			.from($$('[data-banner-lead]', banner), { y: 24, opacity: 0, duration: 0.8, ease: 'power3.out', clearProps: 'all' }, 0.7);
		banner.classList.add('is-ready');
	}

	/* ------------------------------------------------------------ Scroll motion */

	function startScrollMotion() {
		$$('[data-lines]').forEach((element) => {
			SplitText.create(element, {
				type: 'lines',
				mask: 'lines',
				linesClass: 'line',
				autoSplit: true,
				onSplit: (self) => gsap.from(self.lines, {
					yPercent: 115,
					duration: 1.05,
					stagger: 0.1,
					ease: 'power4.out',
					scrollTrigger: { trigger: element, start: 'top 94%', once: true },
				}),
			});
		});

		// Read along: each word gains its full colour as it reaches reading height.
		$$('[data-read]').forEach((element) => {
			SplitText.create(element, {
				type: 'words',
				autoSplit: true,
				aria: /^H\d$/.test(element.tagName) ? 'auto' : 'none',
				onSplit: (self) => gsap.fromTo(self.words, { opacity: 0.16 }, {
					opacity: 1,
					stagger: 0.12,
					ease: 'none',
					scrollTrigger: { trigger: element, start: 'top 86%', end: 'bottom 72%', scrub: 0.4 },
				}),
			});
		});

		$$('[data-parallax]').forEach((frame) => {
			gsap.fromTo($('img', frame), { yPercent: -15.2 }, {
				yPercent: 0,
				ease: 'none',
				scrollTrigger: { trigger: frame, start: 'top bottom', end: 'bottom top', scrub: true },
			});
		});

		$$('[data-mirror] img').forEach((image) => {
			gsap.fromTo(image, { scale: 1.32 }, {
				scale: 1,
				ease: 'none',
				scrollTrigger: { trigger: image, start: 'top bottom', end: 'bottom 55%', scrub: true },
			});
		});

		gsap.from($$('[data-wordmark] span'), {
			yPercent: 102,
			stagger: 0.12,
			ease: 'power2.out',
			scrollTrigger: { trigger: '[data-wordmark]', start: 'top 98%', end: 'max', scrub: 0.5 },
		});
	}

	function startServices() {
		if (!matchMedia('(hover: hover) and (min-width: 60rem)').matches) return;
		$$('a[data-service]').forEach((row) => {
			// The opened photo drifts with the pointer. CSS opens and closes it.
			const photo = $('.service__photo', row);
			const moveY = gsap.quickTo(photo, 'y', { duration: 0.6, ease: 'power3.out' });
			row.addEventListener('pointermove', (event) => {
				const box = row.getBoundingClientRect();
				moveY((event.clientY - box.top - box.height / 2) * 0.5);
			});
			row.addEventListener('pointerleave', () => moveY(0));
		});
	}

	/* ---------------------------------------------------------------- 3D pieces */

	// Three.js is only downloaded when a 3D scene comes near the screen.
	function whenNear(element, url) {
		if (!element) return;
		const failed = () => element.closest('.banner, .work, .about')?.classList.add('is-flat');
		const observer = new IntersectionObserver(([entry]) => {
			if (!entry.isIntersecting) return;
			observer.disconnect();
			import(url).then((scene) => scene.default(element, { motion })).catch(failed);
		}, { rootMargin: '1400px' });
		observer.observe(element);
	}

	/* ------------------------------------------------------------------- Start */

	const fonts = Promise.race([document.fonts.ready, new Promise((resolve) => setTimeout(resolve, 1200))]);
	fonts.then(() => {
		const hero = $('[data-hero]');
		const banner = $('[data-banner]');
		if (hero && $('[data-hero-photo]', hero)) startHero(hero);
		else hero?.classList.add('is-ready');
		if (motion) {
			if (banner) startBanner(banner);
			startScrollMotion();
			startServices();
		}
		whenNear($('[data-shears]'), window.KAVI.shears);
		whenNear($('[data-drum]'), window.KAVI.drum);
	});
	addEventListener('load', () => ScrollTrigger.refresh());
})();
