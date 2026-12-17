/* Gallery: filter by type, and a full-screen viewer. */
(() => {
	const { motion, lockScroll } = window.KAVI;
	const grid = document.querySelector('[data-gallery]');
	if (!grid) return;
	gsap.registerPlugin(Flip);

	const items = [...grid.children];
	const landscape = new Set(items.filter((item) => item.dataset.wide));

	// Landscape photos take two columns. Change as few as possible so the photos on
	// show always fill whole rows of four. kavi_wide_photos() does this for the first view.
	const fillRows = () => {
		const shown = items.filter((item) => !item.hidden);
		const wide = new Set(shown.filter((item) => landscape.has(item)));
		const over = (shown.length + wide.size) % 4;
		const narrow = over <= wide.size && over < 3;
		const last = [...shown].reverse().filter((item) => wide.has(item) === narrow);
		last.slice(0, narrow ? over : (4 - over) % 4).forEach((item) => wide[narrow ? 'delete' : 'add'](item));
		shown.forEach((item) => item.classList.toggle('is-wide', wide.has(item)));
	};
	const filters = document.querySelector('[data-filters]');

	/* Filter */

	if (filters) {
		filters.hidden = false;
		filters.addEventListener('click', (event) => {
			const button = event.target.closest('[data-filter]');
			if (!button) return;
			filters.querySelectorAll('[data-filter]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
			const type = button.dataset.filter;
			const before = motion && Flip.getState(items);
			items.forEach((item) => { item.hidden = Boolean(type) && !item.dataset.types.split(' ').includes(type); });
			fillRows();
			if (motion) {
				Flip.from(before, {
					duration: 0.65,
					ease: 'power3.inOut',
					absolute: true,
					onEnter: (entering) => gsap.fromTo(entering, { opacity: 0 }, { opacity: 1, duration: 0.45, delay: 0.25 }),
					onComplete: () => {
						gsap.set(items, { clearProps: 'all' });
						ScrollTrigger.refresh();
					},
				});
			}
		});
	}

	/* Viewer */

	const viewer = document.querySelector('[data-lightbox]');
	const image = viewer.querySelector('[data-lightbox-image]');
	const caption = viewer.querySelector('[data-lightbox-caption]');
	let current = null;

	const visible = () => items.filter((item) => !item.hidden).map((item) => item.querySelector('[data-photo]'));

	const show = async (link) => {
		current = link;
		const next = new Image();
		next.src = link.href;
		await next.decode().catch(() => {});
		if (current !== link) return;
		image.src = link.href;
		image.alt = link.querySelector('img').alt;
		caption.textContent = link.dataset.caption;
		if (motion) {
			image.style.setProperty('--w', '7vw');
			image.classList.add('is-wiping');
			gsap.fromTo(image, { '--p': 0 }, { '--p': 1, duration: 0.6, ease: 'power2.inOut', overwrite: true, onComplete: () => image.classList.remove('is-wiping') });
		}
		const links = visible();
		new Image().src = links[(links.indexOf(link) + 1) % links.length].href;
	};

	const step = (by) => {
		const links = visible();
		show(links[(links.indexOf(current) + by + links.length) % links.length]);
	};

	grid.addEventListener('click', (event) => {
		const link = event.target.closest('[data-photo]');
		if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
		event.preventDefault();
		viewer.showModal();
		lockScroll(true);
		show(link);
	});

	viewer.querySelector('[data-lightbox-close]').addEventListener('click', () => viewer.close());
	viewer.querySelector('[data-lightbox-prev]').addEventListener('click', () => step(-1));
	viewer.querySelector('[data-lightbox-next]').addEventListener('click', () => step(1));
	viewer.addEventListener('click', (event) => { if (event.target.matches('figure, dialog')) viewer.close(); });
	viewer.addEventListener('keydown', (event) => {
		if (event.key === 'ArrowLeft') step(-1);
		if (event.key === 'ArrowRight') step(1);
	});
	viewer.addEventListener('close', () => {
		lockScroll(false);
		current?.focus({ preventScroll: true });
		current = null;
	});

	let startX = 0;
	viewer.addEventListener('touchstart', (event) => { startX = event.touches[0].clientX; }, { passive: true });
	viewer.addEventListener('touchend', (event) => {
		const moved = event.changedTouches[0].clientX - startX;
		if (Math.abs(moved) > 50) step(moved < 0 ? 1 : -1);
	}, { passive: true });
})();
