/** Asks for a phone number, then for the code from the SMS and a new password, and logs in with it. */
export function passwordSteps({ send, reset, login, loginPage, text }) {
    return {
        phone: '',
        code: '',
        password: '',
        sent: false,
        busy: false,
        wait: 0,
        errors: {},
        problem: '',
        timer: null,

        async send() {
            const json = await this.post(send, { phone: this.phone });

            if (json) {
                this.sent = true;
                this.count(json.data?.resend_in ?? 0);
                this.$nextTick(() => this.$refs.code.focus());
            }
        },

        async save() {
            const saved = await this.post(reset, { phone: this.phone, code: this.code, password: this.password, password_confirmation: this.password });

            if (!saved) {
                return;
            }

            const json = await this.post(login, { email: this.phone, password: this.password });

            if (json?.data?.redirect) {
                window.location.assign(json.data.redirect);
            } else {
                // The code is used up, so only the login is left to do.
                this.problem = text.saved;
                window.setTimeout(() => window.location.assign(loginPage), 2500);
            }
        },

        change() {
            Object.assign(this, { sent: false, code: '', password: '', errors: {}, problem: '' });
        },

        count(seconds) {
            window.clearInterval(this.timer);
            this.wait = seconds;
            this.timer = window.setInterval(() => {
                this.wait = Math.max(0, this.wait - 1);

                if (this.wait === 0) {
                    window.clearInterval(this.timer);
                }
            }, 1000);
        },

        /** The answer, or null after showing what went wrong. */
        async post(url, body) {
            if (this.busy) {
                return null;
            }

            this.busy = true;
            this.errors = {};
            this.problem = '';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Accept-Language': document.documentElement.lang,
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(body),
                });
                const json = await response.json().catch(() => ({}));

                if (response.ok) {
                    return json;
                }

                if (response.status === 422) {
                    this.errors = Object.fromEntries(Object.entries(json.errors ?? {}).map(([field, messages]) => [field, messages[0]]));
                } else {
                    this.problem = response.status === 429 ? text.tooMany : text.failed;
                }
            } catch {
                this.problem = text.failed;
            } finally {
                this.busy = false;
            }

            return null;
        },
    };
}
