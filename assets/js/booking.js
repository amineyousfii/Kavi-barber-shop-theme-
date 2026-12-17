/* Booking: service, then day and time, then contact details.
 * Availability always comes from the server, which also has the last word when booking.
 */
(() => {
	const { rest, lang, motion, address, scrollTo, t } = window.KAVI;
	const locale = lang === 'pt' ? 'pt-PT' : 'en-GB';
	const $ = (selector, scope = document) => scope.querySelector(selector);
	const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];
	const pad = (number) => String(number).padStart(2, '0');

	// Dates are plain "YYYY-MM-DD" strings in shop time. UTC keeps them from shifting in other time zones.
	const asDate = (iso) => new Date(`${iso}T12:00:00Z`);
	const dayFormat = new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' });
	const monthFormat = new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric', timeZone: 'UTC' });
	// "Wednesday 16 December", "quarta-feira, 16 de dezembro".
	const dayName = (iso) => (lang === 'pt' ? dayFormat.format(asDate(iso)) : dayFormat.format(asDate(iso)).replace(',', ''));
	const capital = (text) => text.charAt(0).toUpperCase() + text.slice(1);
	const addMonths = (month, step) => {
		const [year, number] = month.split('-').map(Number);
		const date = new Date(Date.UTC(year, number - 1 + step, 1));
		return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}`;
	};

	async function api(path, body) {
		let response;
		try {
			const url = new URL(rest + path);
			url.searchParams.set('lang', lang);
			response = await fetch(url, body ? {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(body),
			} : { cache: 'no-store' });
		} catch {
			throw { message: t('The connection dropped. Check your internet and try again.') };
		}
		const data = await response.json().catch(() => ({}));
		if (!response.ok) throw { status: response.status, code: data.code, fields: data.data?.fields, message: data.message || t('That did not work. Try again, or call us.') };
		return data;
	}

	/* ------------------------------------------------------- Cancel a booking */

	const cancel = $('[data-cancel]');
	if (cancel) {
		const error = $('[data-cancel-error]');
		let sure = false;
		cancel.addEventListener('click', async () => {
			if (!sure) {
				sure = true;
				cancel.textContent = t('Yes, cancel it');
				return;
			}
			cancel.setAttribute('aria-busy', 'true');
			error.hidden = true;
			try {
				await api('bookings/cancel', { token: cancel.dataset.cancel });
				location.reload();
			} catch (problem) {
				cancel.removeAttribute('aria-busy');
				error.textContent = problem.message;
				error.hidden = false;
			}
		});
	}

	/* ---------------------------------------------------------- Make a booking */

	const booking = $('[data-booking]');
	if (!booking) return;

	const form = $('[data-booking-form]', booking);
	const steps = {
		service: $('[data-step="service"]', form),
		when: $('[data-step="when"]', form),
		details: $('[data-step="details"]', form),
	};
	const calendar = $('[data-calendar]', form);
	const days = $('[data-days]', form);
	const board = $('[data-board]', form);
	const dayTitle = $('[data-times-day]', form);
	const whenError = $('[data-when-error]', form);
	const formError = $('[data-form-error]', form);
	const submit = $('[data-submit]', form);
	const previous = $('[data-month-prev]', form);
	const following = $('[data-month-next]', form);
	const { first, last } = booking.dataset;
	const query = new URLSearchParams(location.search);

	const state = {
		service: null,
		month: first.slice(0, 7),
		date: /^\d{4}-\d{2}-\d{2}$/.test(query.get('date') || '') ? query.get('date') : null,
		time: /^\d{2}:\d{2}$/.test(query.get('time') || '') ? query.get('time') : null,
	};
	if (state.date && (state.date < first || state.date > last)) state.date = state.time = null;
	if (state.date) state.month = state.date.slice(0, 7);
	else state.time = null;

	let byPointer = false;
	let request = 0;
	const guided = new Set();
	addEventListener('pointerdown', () => { byPointer = true; }, true);
	addEventListener('keydown', () => { byPointer = false; }, true);

	/* Ticket */

	const ticketRow = (name, value) => {
		const row = $(`[data-ticket-row="${name}"]`, booking);
		const text = value || t('Not chosen yet');
		if (row.textContent === text) return;
		row.textContent = text;
		if (motion && value) gsap.fromTo(row, { y: 10, opacity: 0 }, { y: 0, opacity: 1, duration: 0.4, ease: 'power3.out' });
	};

	const endTime = () => {
		const [hour, minute] = state.time.split(':').map(Number);
		const end = hour * 60 + minute + state.service.duration;
		return `${pad(Math.floor(end / 60))}:${pad(end % 60)}`;
	};

	const updateTicket = () => {
		ticketRow('service', state.service && `${state.service.name}, ${state.service.duration} min`);
		ticketRow('day', state.date && capital(dayName(state.date)));
		ticketRow('time', state.time && (state.service ? t('{from} to {until}', { from: state.time, until: endTime() }) : state.time));
		$('[data-ticket-price]', booking).hidden = !state.service?.price;
		if (state.service?.price) ticketRow('price', state.service.price);
	};

	/* Steps */

	const showError = (element, message) => {
		element.textContent = message || '';
		element.hidden = !message;
	};

	// Open a step. The first time, bring it into view for people using a mouse or finger.
	const openStep = (name) => {
		const step = steps[name];
		if (step.inert) {
			step.inert = false;
			step.classList.remove('is-waiting');
			if (motion) gsap.from([...step.children].slice(1), { y: 30, opacity: 0, duration: 0.7, ease: 'power3.out', clearProps: 'all' });
		}
		if (byPointer && !guided.has(name)) {
			guided.add(name);
			if (step.getBoundingClientRect().top > innerHeight * 0.45) requestAnimationFrame(() => scrollTo(step));
		}
	};

	/* Calendar */

	const labels = { open: 'free', full: 'full', closed: 'closed', out: 'not available' };

	const drawMonth = (data) => {
		const [year, month] = state.month.split('-').map(Number);
		const total = new Date(Date.UTC(year, month, 0)).getUTCDate();
		const offset = (new Date(Date.UTC(year, month - 1, 1)).getUTCDay() + 6) % 7;
		$('[data-month-name]', form).textContent = capital(monthFormat.format(asDate(`${state.month}-01`)));
		previous.disabled = state.month <= first.slice(0, 7);
		following.disabled = state.month >= last.slice(0, 7);

		const cells = [];
		for (let number = 1; number <= total; number++) {
			const iso = `${state.month}-${pad(number)}`;
			const kind = data[iso]?.state || 'out';
			const day = document.createElement('button');
			day.type = 'button';
			day.className = `day day--${kind}`;
			day.dataset.date = iso;
			day.textContent = number;
			day.disabled = kind !== 'open';
			day.setAttribute('aria-label', `${dayName(iso)}, ${t(labels[kind])}`);
			day.setAttribute('aria-pressed', String(iso === state.date));
			if (iso === booking.dataset.first && kind !== 'out') day.classList.add('day--today');
			if (number === 1) day.style.gridColumnStart = offset + 1;
			cells.push(day);
		}
		days.replaceChildren(...cells);
	};

	async function loadMonth({ pick = false } = {}) {
		const ticket = ++request;
		calendar.classList.add('is-loading');
		try {
			const { days: data } = await api(`month?service=${state.service.id}&month=${state.month}`);
			if (ticket !== request) return;
			const firstOpen = Object.keys(data).find((iso) => data[iso].state === 'open');
			// Nothing left this month: go straight to the next one.
			if (pick && !state.date && !firstOpen && state.month < last.slice(0, 7)) {
				state.month = addMonths(state.month, 1);
				loadMonth({ pick });
				return;
			}
			if (state.date?.startsWith(state.month) && data[state.date]?.state !== 'open') {
				if (state.time) showError(whenError, t('{when} is no longer free. Choose another time.', { when: capital(t('{day} at {time}', { day: dayName(state.date), time: state.time })) }));
				state.date = state.time = null;
			}
			if (pick && !state.date && firstOpen) state.date = firstOpen;
			drawMonth(data);
			updateTicket();
			if (pick) loadDay();
		} catch (problem) {
			if (ticket === request) showError(whenError, problem.message);
		} finally {
			if (ticket === request) calendar.classList.remove('is-loading');
		}
	}

	/* Times: one row per hour, its minutes beside it */

	const drawTimes = (slots) => {
		const hours = new Map();
		slots.forEach((slot) => {
			const hour = slot.time.slice(0, 2);
			if (!hours.has(hour)) hours.set(hour, new Map());
			hours.get(hour).set(slot.time.slice(3), slot);
		});
		const minutes = [...new Set(slots.map((slot) => slot.time.slice(3)))].sort();
		board.style.setProperty('--cols', Math.max(minutes.length, 1));
		board.replaceChildren(...[...hours].map(([hour, row]) => {
			const line = document.createElement('div');
			line.className = 'hour';
			line.setAttribute('role', 'group');
			line.setAttribute('aria-label', t('From {hour}:00', { hour }));
			const label = document.createElement('span');
			label.className = 'hour__label';
			label.setAttribute('aria-hidden', 'true');
			label.textContent = Number(hour);
			const cells = document.createElement('div');
			cells.className = 'hour__minutes';
			minutes.forEach((minute) => {
				const slot = row.get(minute);
				if (!slot) {
					cells.append(document.createElement('span'));
					return;
				}
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'minute';
				button.dataset.time = slot.time;
				button.textContent = `:${minute}`;
				button.disabled = !slot.free;
				button.setAttribute('aria-label', slot.free ? slot.time : t('{time}, taken', { time: slot.time }));
				button.setAttribute('aria-pressed', String(slot.time === state.time));
				cells.append(button);
			});
			line.append(label, cells);
			return line;
		}));
	};

	let dayRequest = 0;
	async function loadDay() {
		if (!state.date) {
			dayTitle.textContent = t('Choose a day first');
			board.replaceChildren();
			return;
		}
		const ticket = ++dayRequest;
		const { date } = state;
		dayTitle.textContent = capital(dayName(date));
		board.classList.add('is-loading');
		try {
			const { slots } = await api(`day?service=${state.service.id}&date=${date}`);
			if (ticket !== dayRequest) return;
			if (state.time && !slots.some((slot) => slot.free && slot.time === state.time)) {
				showError(whenError, t('{time} does not leave enough time for this service. Choose another time.', { time: state.time }));
				state.time = null;
			}
			drawTimes(slots);
			updateTicket();
			if (state.time) openStep('details');
		} catch (problem) {
			if (ticket === dayRequest) showError(whenError, problem.message);
		} finally {
			if (ticket === dayRequest) board.classList.remove('is-loading');
		}
	}

	/* Choosing */

	const chooseService = (input) => {
		state.service = {
			id: input.value,
			name: input.dataset.name,
			duration: Number(input.dataset.duration),
			price: input.dataset.price,
		};
		showError(whenError);
		updateTicket();
		openStep('when');
		loadMonth({ pick: true });
	};

	form.addEventListener('change', (event) => {
		if (event.target.name === 'service') chooseService(event.target);
	});

	days.addEventListener('click', (event) => {
		const day = event.target.closest('[data-date]');
		if (!day || day.disabled) return;
		state.date = day.dataset.date;
		state.time = null;
		showError(whenError);
		$$('.day', days).forEach((other) => other.setAttribute('aria-pressed', String(other === day)));
		updateTicket();
		loadDay().then(() => {
			const times = $('[data-times]', form);
			if (byPointer && times.getBoundingClientRect().top > innerHeight * 0.75) scrollTo(times);
		});
	});

	board.addEventListener('click', (event) => {
		const button = event.target.closest('[data-time]');
		if (!button || button.disabled) return;
		state.time = button.dataset.time;
		showError(whenError);
		$$('.minute', board).forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
		updateTicket();
		openStep('details');
	});

	const changeMonth = (step) => {
		state.month = addMonths(state.month, step);
		loadMonth();
	};
	previous.addEventListener('click', () => changeMonth(-1));
	following.addEventListener('click', () => changeMonth(1));

	/* Sending */

	const field = (name) => form.elements[name];

	const fieldError = (name, message) => {
		const input = field(name);
		const id = `${input.id}-error`;
		$(`#${id}`)?.remove();
		if (!message) {
			input.removeAttribute('aria-invalid');
			input.removeAttribute('aria-describedby');
			return;
		}
		const note = document.createElement('span');
		note.className = 'field__error';
		note.id = id;
		note.textContent = message;
		input.after(note);
		input.setAttribute('aria-invalid', 'true');
		input.setAttribute('aria-describedby', id);
	};

	const check = {
		name: (value) => (value.length > 1 ? '' : t('Tell us who to expect.')),
		phone: (value) => (value.replace(/\D/g, '').length >= 9 ? '' : t('Enter a phone number with at least 9 digits.')),
		email: (value) => (/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value) ? '' : t('Enter an email address, like name@example.com.')),
	};

	Object.keys(check).forEach((name) => {
		field(name).addEventListener('input', () => {
			if (field(name).getAttribute('aria-invalid')) fieldError(name, check[name](field(name).value.trim()));
		});
	});

	const showFieldErrors = (errors) => {
		Object.keys(check).forEach((name) => fieldError(name, errors[name]));
		const wrong = Object.keys(check).find((name) => errors[name]);
		if (wrong) field(wrong).focus();
		return Boolean(wrong);
	};

	const backToTimes = (message) => {
		state.time = null;
		showError(whenError, message);
		loadMonth({ pick: true });
		updateTicket();
		scrollTo(steps.when);
		steps.when.querySelector('.step__title').focus({ preventScroll: true });
	};

	form.addEventListener('submit', async (event) => {
		event.preventDefault();
		if (submit.getAttribute('aria-busy')) return;
		showError(formError);
		if (!state.time) {
			showError(whenError, t('Choose a time first.'));
			scrollTo(steps.when);
			return;
		}
		const values = Object.fromEntries(['name', 'phone', 'email', 'note', 'website'].map((name) => [name, field(name).value.trim()]));
		const errors = Object.fromEntries(Object.entries(check).map(([name, test]) => [name, test(values[name])]));
		if (showFieldErrors(errors)) return;

		submit.setAttribute('aria-busy', 'true');
		submit.textContent = t('Booking…');
		let result;
		try {
			result = await api('bookings', { ...values, service: Number(state.service.id), date: state.date, time: state.time });
		} catch (problem) {
			if (problem.fields && showFieldErrors(problem.fields)) return;
			if (['kavi_taken', 'kavi_date'].includes(problem.code) || problem.fields?.time || problem.fields?.date) {
				backToTimes(problem.fields?.time || problem.fields?.date || problem.message);
				return;
			}
			showError(formError, problem.message);
			return;
		} finally {
			submit.removeAttribute('aria-busy');
			submit.textContent = t('Confirm booking');
		}
		finish(result, values);
	});

	/* Done */

	const calendarFile = (result) => {
		const clean = (text) => String(text).replace(/[\\;,]/g, '\\$&').replace(/\n/g, '\\n');
		const lines = [
			'BEGIN:VCALENDAR', 'VERSION:2.0', `PRODID:-//Kavi Kavi//Booking//${lang.toUpperCase()}`, 'BEGIN:VEVENT',
			`UID:${result.ref}@${location.hostname}`,
			`DTSTAMP:${new Date().toISOString().replace(/[-:]|\.\d+/g, '')}`,
			`DTSTART:${result.start_utc}`,
			`DTEND:${result.end_utc}`,
			`SUMMARY:${clean(t('{service} at Kavi Kavi', result))}`,
			`LOCATION:${clean(address)}`,
			`DESCRIPTION:${clean(`${t('Booking {ref}', result)}\n${t('Change or cancel: {link}', { link: result.manage })}`)}`,
			'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:Kavi Kavi', 'END:VALARM',
			'END:VEVENT', 'END:VCALENDAR',
		];
		return URL.createObjectURL(new Blob([lines.join('\r\n')], { type: 'text/calendar' }));
	};

	const finish = (result, values) => {
		const waiting = result.status === 'pending';
		const done = $('[data-done]', booking);
		const title = $('[data-done-title]', done);
		const stamp = $('[data-stamp]', booking);
		const when = t('{day} at {time}', { day: dayName(result.date), time: result.time });
		form.hidden = true;
		done.hidden = false;
		title.textContent = waiting ? t('We have your request') : t('See you soon, {name}', { name: values.name.split(' ')[0] });
		$('[data-done-text]', done).textContent = t(waiting
			? '{service}, {when}. We will confirm it by email at {email}.'
			: '{service}, {when}. The details are on their way to {email}.', { service: result.service, when, email: values.email });
		$('[data-done-calendar]', done).href = calendarFile(result);
		$('[data-done-manage]', done).href = result.manage;
		$('[data-ticket-foot]', booking).textContent = t('Booking {ref}', result);
		$('.booking__help', booking).hidden = true;
		scrollTo(booking, -60);
		title.focus({ preventScroll: true });

		stamp.textContent = t(waiting ? 'Waiting' : 'Booked');
		stamp.classList.add('is-on');
		if (motion) {
			gsap.fromTo(stamp, { scale: 2.4, opacity: 0, rotation: -24 }, { scale: 1, opacity: 0.92, rotation: -11, duration: 0.45, delay: 0.7, ease: 'power4.in' });
			gsap.fromTo($('.ticket', booking), { rotation: 0 }, { rotation: -0.8, duration: 0.07, delay: 1.13, yoyo: true, repeat: 3 });
			ScrollTrigger.refresh();
		}
	};

	/* Start, with whatever the link already chose */

	updateTicket();
	const chosen = $('input[name="service"]:checked', form);
	if (chosen) chooseService(chosen);
})();
