/* Contact and testimonial forms. The server checks every field and says what to fix. */
(() => {
	const { rest, lang, motion, t } = window.KAVI;
	document.querySelectorAll('[data-form]').forEach((form) => {
		const error = form.querySelector('[data-form-error]');
		const button = form.querySelector('[type="submit"]');

		const clear = (wrapper) => {
			wrapper.querySelector('.field__error')?.remove();
			wrapper.querySelectorAll('[aria-invalid]').forEach((input) => {
				input.removeAttribute('aria-invalid');
				input.removeAttribute('aria-describedby');
			});
		};

		const mark = (name, message) => {
			const input = form.querySelector(`[name="${name}"]`);
			const wrapper = input?.closest('.field');
			if (!wrapper) return null;
			const note = document.createElement('span');
			note.className = 'field__error';
			note.id = `${form.dataset.form}-${name}-error`;
			note.textContent = message;
			wrapper.append(note);
			input.setAttribute('aria-invalid', 'true');
			input.setAttribute('aria-describedby', note.id);
			return input;
		};

		form.addEventListener('input', (event) => {
			const wrapper = event.target.closest('.field');
			if (wrapper) clear(wrapper);
		});

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			if (button.getAttribute('aria-busy')) return;
			form.querySelectorAll('.field').forEach(clear);
			error.hidden = true;
			button.setAttribute('aria-busy', 'true');
			try {
				const response = await fetch(`${rest}${form.dataset.form}?lang=${lang}`, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify(Object.fromEntries(new FormData(form))),
				});
				const data = await response.json().catch(() => ({}));
				if (!response.ok) {
					const inputs = Object.entries(data.data?.fields || {}).map(([name, message]) => mark(name, message)).filter(Boolean);
					if (inputs.length) {
						inputs[0].focus();
						return;
					}
					throw new Error(data.message || t('That did not work. Try again, or call us.'));
				}
				const done = document.createElement('p');
				done.className = 'form-done';
				done.tabIndex = -1;
				done.textContent = form.dataset.success;
				form.replaceChildren(done);
				done.focus({ preventScroll: true });
				if (motion) gsap.from(done, { y: 24, opacity: 0, duration: 0.7, ease: 'power3.out' });
			} catch (problem) {
				error.textContent = problem instanceof TypeError ? t('The connection dropped. Check your internet and try again.') : problem.message;
				error.hidden = false;
			} finally {
				button.removeAttribute('aria-busy');
			}
		});
	});
})();
