export default function symptoms({ url }) {
    return {
        text: '',
        error: '',
        pending: false,
        exchanges: [],

        async ask(question) {
            if (!question.trim() || this.pending) {
                return;
            }

            this.error = '';
            this.pending = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'Accept-Language': document.documentElement.lang,
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ symptoms: question }),
                });
                const body = await response.json();

                if (!response.ok) {
                    this.error = body.errors?.symptoms?.[0] ?? body.message ?? 'Something went wrong.';

                    return;
                }

                this.exchanges.unshift({ id: Date.now(), html: body.html });
                this.text = '';
            } catch {
                this.error = 'Something went wrong. Please try again.';
            } finally {
                this.pending = false;
            }
        },
    };
}
