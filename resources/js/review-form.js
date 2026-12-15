export default function reviewForm({ codeUrl, sendLabel, resendLabel, sentNote, networkNote }) {
    return {
        wait: 0,
        timer: null,
        sending: false,
        note: '',

        get buttonLabel() {
            return this.wait > 0 ? resendLabel.replace(':seconds', this.wait) : sendLabel;
        },

        countDown(seconds) {
            clearInterval(this.timer);
            this.wait = seconds;
            this.timer = setInterval(() => {
                this.wait = Math.max(0, this.wait - 1);

                if (this.wait === 0) {
                    clearInterval(this.timer);
                }
            }, 1000);
        },

        async sendCode(form) {
            this.sending = true;
            this.note = '';

            try {
                const response = await fetch(codeUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'Accept-Language': document.documentElement.lang,
                        'X-CSRF-TOKEN': form.querySelector('[name=_token]').value,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ phone: form.querySelector('[name=phone]').value }),
                });
                const body = await response.json();

                if (response.ok) {
                    this.note = sentNote;
                    this.countDown(body.data.resend_in);
                } else {
                    this.note = Object.values(body.errors ?? {})[0]?.[0] ?? body.message ?? networkNote;
                }
            } catch {
                this.note = networkNote;
            } finally {
                this.sending = false;
            }
        },
    };
}
