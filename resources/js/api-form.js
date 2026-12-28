const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function clearErrors(form) {
    form.querySelectorAll('[data-api-error]').forEach((node) => node.remove());
    form.querySelectorAll('[data-error-for]').forEach((node) => {
        node.textContent = '';
    });
    form.querySelectorAll('.border-rose-400[name]').forEach((node) => node.classList.remove('border-rose-400'));
}

function addMessage(form, field, text) {
    const slot = form.querySelector(`[data-error-for="${field}"]`);

    if (slot) {
        slot.textContent = text;

        return true;
    }

    const input = form.querySelector(`[name="${field}"]`);
    const box = input?.closest('[data-field], fieldset, .space-y-1\\.5');

    if (!input || !box) {
        return false;
    }

    input.classList.add('border-rose-400');

    const note = document.createElement('p');
    note.dataset.apiError = '';
    note.className = 'text-xs text-rose-600';
    note.textContent = text;
    box.appendChild(note);

    return true;
}

function jsonPayload(data) {
    const payload = {};

    data.forEach((value, key) => {
        if (!(value instanceof File)) {
            payload[key] = value;
        }
    });

    return payload;
}

function alertBox(form, text) {
    const note = document.createElement('p');
    note.dataset.apiError = '';
    note.setAttribute('role', 'alert');
    note.className = 'flex items-center gap-2 rounded-md bg-rose-50 px-3 py-2.5 text-sm text-rose-700';
    note.textContent = text;
    form.prepend(note);
}

const words = {
    en: {
        failed: 'Something went wrong. Please try again.',
        large: 'The file is too large. Choose a smaller one and try again.',
        often: 'Too many attempts. Please wait a moment and try again.',
        expired: 'Your session expired. Reload the page and try again.',
    },
    bn: {
        failed: 'কিছু একটা সমস্যা হয়েছে। আবার চেষ্টা করুন।',
        large: 'ফাইলটি অনেক বড়। ছোট একটি ফাইল বেছে আবার চেষ্টা করুন।',
        often: 'অনেকবার চেষ্টা হয়েছে। একটু পরে আবার চেষ্টা করুন।',
        expired: 'আপনার সেশনের মেয়াদ শেষ। পেজটি রিলোড করে আবার চেষ্টা করুন।',
    },
};
const says = (name) => (words[document.documentElement.lang] ?? words.en)[name];

/**
 * Submits a form to a JSON API endpoint instead of reloading the page.
 * Falls back to a normal form post if the request itself cannot be made.
 */
export function apiForm({ url = '' } = {}) {
    return {
        busy: false,

        async submit(event) {
            const form = event.target.closest('form');

            if (this.busy || !form) {
                return;
            }

            clearErrors(form);
            this.busy = true;
            let redirecting = false;

            try {
                const data = new FormData(form);
                data.delete('_token');
                const multipart = [...data.values()].some((value) => value instanceof File && value.name !== '');

                const response = await fetch(form.dataset.api || url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Accept-Language': document.documentElement.lang,
                        ...(multipart ? {} : { 'Content-Type': 'application/json' }),
                        'X-CSRF-TOKEN': csrf(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: multipart ? data : JSON.stringify(jsonPayload(data)),
                });
                const json = await response.json().catch(() => ({}));

                if (response.ok) {
                    if (json.data?.redirect) {
                        redirecting = true;
                        window.location.assign(json.data.redirect);

                        return;
                    }

                    this.status(json.data?.message ?? '');
                } else if (response.status === 422) {
                    const errors = json.errors ?? {};
                    const unplaced = Object.entries(errors).filter(([field, messages]) => !addMessage(form, field, messages[0]));

                    if (unplaced.length > 0 || Object.keys(errors).length === 0) {
                        alertBox(form, unplaced[0]?.[1][0] ?? json.message ?? says('failed'));
                    }

                    window.dispatchEvent(new CustomEvent('api-form-error', { detail: { form } }));
                } else if (response.status === 413) {
                    alertBox(form, says('large'));
                } else if (response.status === 429) {
                    alertBox(form, says('often'));
                } else if (response.status === 419) {
                    alertBox(form, says('expired'));
                } else {
                    alertBox(form, json.message ?? says('failed'));
                }
            } catch {
                HTMLFormElement.prototype.submit.call(form);
                redirecting = true;
            } finally {
                if (!redirecting) {
                    this.busy = false;
                }
            }
        },

        status(text) {
            const slot = document.querySelector('[data-form-status]');

            if (slot) {
                slot.textContent = text;
                slot.classList.toggle('hidden', text === '');
            }
        },
    };
}
