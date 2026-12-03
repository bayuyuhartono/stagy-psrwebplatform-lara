// Emit the theme's static images so Blade can reference them with Vite::asset().
// Eager URL imports survive tree-shaking; vite.config.js keeps them from being inlined.
import.meta.glob('./assets/images/**', { eager: true, query: '?url', import: 'default' });

/**
 * Demo request form (demo_form block): posts to the public contact API as a
 * "demo" submission and shows the theme's translated messages.
 */
document.querySelectorAll('[data-demo-form]').forEach((form) => {
    const messages = JSON.parse(form.dataset.messages || '{}');
    // The success dialog sits beside the form (a <dialog> can't nest in a <form>), inside the same block.
    const success = form.parentElement.querySelector('dialog[data-demo-success]');
    const error = form.querySelector('[data-demo-error]');
    const submit = form.querySelector('[data-demo-submit]');
    const submitLabel = submit.textContent;
    const requiresRecaptcha = Boolean(form.dataset.recaptchaSiteKey);
    // Browsers draw an empty date input's "dd/mm/yyyy" in the text colour, so it reads as filled in.
    // data-empty mutes it like a placeholder until a date is picked.
    const dateInputs = form.querySelectorAll('input[type="date"]');
    const syncEmptyDates = () => dateInputs.forEach((input) => input.toggleAttribute('data-empty', input.value === ''));
    dateInputs.forEach((input) => ['input', 'change'].forEach((type) => input.addEventListener(type, syncEmptyDates)));
    syncEmptyDates();

    const markInvalid = (fields) => {
        form.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));
        fields.forEach((name) => form.elements.namedItem(name)?.setAttribute('aria-invalid', 'true'));
        if (fields.length) form.elements.namedItem(fields[0])?.focus();
    };

    const showError = (fields, fallback) => {
        const details = fields.map((name) => messages.fields?.[name]).filter(Boolean);
        error.textContent = details.length ? `${messages.error} ${details.join(' ')}` : fallback;
        error.classList.remove('hidden');
        markInvalid(fields);
    };

    // Clicking the backdrop (the dialog element itself, outside its panel) closes it.
    success.addEventListener('click', (event) => {
        if (event.target === success) success.close();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.classList.add('hidden');

        const invalid = [...form.elements].filter((input) => input.name && input.willValidate && !input.checkValidity()).map((input) => input.name);
        if (invalid.length) {
            showError(invalid, messages.error);
            return;
        }

        const recaptchaToken = requiresRecaptcha ? window.grecaptcha?.getResponse() ?? '' : null;
        if (requiresRecaptcha && !recaptchaToken) {
            showError([], messages.captcha);
            return;
        }

        const data = new FormData(form);
        const body = { form_type: 'demo', consent: data.get('consent') === '1' };
        ['name', 'company', 'whatsapp', 'email', 'guest_estimate', 'event_date', 'interested_plan', 'message'].forEach((key) => {
            const value = String(data.get(key) ?? '').trim();
            if (value) body[key] = value;
        });
        if (recaptchaToken) body.recaptcha_token = recaptchaToken;

        submit.disabled = true;
        submit.textContent = messages.sending;
        try {
            const response = await fetch(form.dataset.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify(body),
            });
            if (response.ok) {
                form.reset();
                syncEmptyDates();
                markInvalid([]);
                window.grecaptcha?.reset();
                success.showModal();
            } else {
                const payload = await response.json().catch(() => ({}));
                showError(Object.keys(payload.errors ?? {}), messages.error);
            }
        } catch {
            showError([], messages.error);
        } finally {
            submit.disabled = false;
            submit.textContent = submitLabel;
        }
    });
});

/**
 * "Copy link" share button on articles.
 */
document.querySelectorAll('[data-copy-link]').forEach((button) => {
    const status = button.parentElement.querySelector('[data-copy-link-status]');
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copyLink);
            if (status) status.textContent = button.dataset.copiedLabel;
        } catch {
            window.prompt('', button.dataset.copyLink);
        }
    });
});

/**
 * Pricing comparison on phones (pricing_table block): a tab per plan, one
 * panel visible at a time. Arrow keys move between tabs.
 */
document.querySelectorAll('[data-pricing-tabs]').forEach((root) => {
    const tabs = [...root.querySelectorAll('[data-pricing-tab]')];
    const panels = [...root.querySelectorAll('[data-pricing-panel]')];

    const select = (index, focus = false) => {
        tabs.forEach((tab, i) => {
            const selected = i === index;
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.tabIndex = selected ? 0 : -1;
            panels[i]?.classList.toggle('hidden', !selected);
        });
        if (focus) tabs[index].focus();
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(index));
        tab.addEventListener('keydown', (event) => {
            const moves = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
            if (event.key in moves) {
                event.preventDefault();
                select((index + moves[event.key] + tabs.length) % tabs.length, true);
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                select(event.key === 'Home' ? 0 : tabs.length - 1, true);
            }
        });
    });
});
