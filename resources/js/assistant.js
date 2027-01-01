const STORAGE_KEY = 'docora.assistant.v1';
const MAX_STORED = 30;
const CODE_LENGTH = 4;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function readStore() {
    try {
        return JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? 'null');
    } catch {
        return null;
    }
}

function writeStore(value) {
    try {
        sessionStorage.setItem(STORAGE_KEY, JSON.stringify(value));
    } catch {
        // Private mode or full storage: the chat simply will not survive navigation.
    }
}

async function post(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Accept-Language': document.documentElement.lang || 'en',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });

    const json = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw Object.assign(new Error(json.message ?? 'Request failed'), { status: response.status });
    }

    return json.data;
}

/**
 * Chat widget: text conversation with doctor cards, optional Gemini Live voice.
 */
export function assistantWidget(config) {
    const text = config.text_ui;
    const stored = readStore();
    let nextId = (stored?.messages ?? []).reduce((max, message) => Math.max(max, message.id), 0) + 1;

    return {
        open: stored?.open ?? false,
        messages: stored?.messages ?? [],
        draft: '',
        busy: false,
        voiceState: 'idle',
        level: 0,
        voice: null,
        config,
        locked: !config.authenticated,
        step: 'phone',
        phone: '',
        digits: Array(CODE_LENGTH).fill(''),
        loginBusy: false,
        loginError: '',
        resendIn: 0,
        timer: null,
        textOn: config.text,
        voiceOn: config.voice,
        statusText: text.online,

        init() {
            window.docoraAssistant = true;

            if (this.messages.length === 0) {
                this.push('assistant', config.greeting);
            }

            this.$watch('messages', () => this.persist());
            this.$watch('open', () => this.persist());
            this.$watch('busy', () => this.refreshStatus());
            this.$watch('voiceState', () => this.refreshStatus());

            if (this.open) {
                this.$nextTick(() => this.scroll());
            }
        },

        show(withVoice = false) {
            this.open = true;
            this.$nextTick(() => {
                this.scroll();
                this.$refs.input?.focus();

                if (withVoice && this.voiceOn && !this.locked) {
                    this.startVoice();
                }
            });
        },

        close() {
            this.stopVoice();
            this.open = false;
        },

        reset() {
            this.stopVoice();
            this.messages = [];
            this.push('assistant', config.greeting);
        },

        refreshStatus() {
            if (this.voiceState === 'connecting') {
                this.statusText = text.connecting;
            } else if (this.voiceState === 'listening') {
                this.statusText = text.listening;
            } else if (this.voiceState === 'thinking') {
                this.statusText = text.thinking;
            } else if (this.voiceState === 'speaking') {
                this.statusText = text.speaking;
            } else {
                this.statusText = this.busy ? text.thinking : text.online;
            }
        },

        push(role, body, extra = {}) {
            const message = { id: nextId++, role, text: body, ...extra };
            this.messages.push(message);
            this.$nextTick(() => this.scroll());

            return message;
        },

        scroll() {
            const box = this.$refs.scroller;

            if (box) {
                box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
            }
        },

        persist() {
            writeStore({
                open: this.open,
                messages: this.messages.slice(-MAX_STORED).map(({ id, role, text: body, cards, error }) => ({ id, role, text: body, cards, error })),
            });
        },

        grow(element) {
            element.style.height = 'auto';
            element.style.height = `${Math.min(element.scrollHeight, 112)}px`;
        },

        initials(name) {
            return name.replace(/^(dr|prof|assoc|asst)\.?\s+/gi, '').trim().split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
        },

        num(value, digits = 0) {
            return new Intl.NumberFormat(config.locale === 'bn' ? 'bn-BD' : 'en', { minimumFractionDigits: digits, maximumFractionDigits: digits }).format(value ?? 0);
        },

        go(url) {
            this.persist();
            window.location.assign(url);
        },

        async sendCode() {
            if (this.loginBusy || this.phone.trim() === '') {
                return;
            }

            this.loginBusy = true;
            this.loginError = '';

            try {
                const data = await post(config.endpoints.loginSend, { phone: this.phone });

                this.step = 'code';
                this.digits = Array(CODE_LENGTH).fill('');
                this.countdown(data.resend_in);
                this.$nextTick(() => this.box(0)?.focus());
            } catch (error) {
                this.loginError = error.message || text.error;
            } finally {
                this.loginBusy = false;
            }
        },

        async verifyCode() {
            if (this.loginBusy || this.digits.join('').length < CODE_LENGTH) {
                return;
            }

            this.loginBusy = true;
            this.loginError = '';

            try {
                const data = await post(config.endpoints.loginVerify, { code: this.digits.join('') });

                document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.csrf_token);

                clearInterval(this.timer);
                this.locked = false;
                this.step = 'phone';
                this.digits = Array(CODE_LENGTH).fill('');
                this.$nextTick(() => this.$refs.input?.focus());
            } catch (error) {
                this.loginError = error.message || text.error;
            } finally {
                this.loginBusy = false;
            }
        },

        box(index) {
            return this.$refs.otp?.querySelectorAll('input')[index];
        },

        fill(start, value) {
            const chars = value.replace(/\D/g, '').slice(0, CODE_LENGTH - start).split('');

            chars.forEach((char, offset) => (this.digits[start + offset] = char));
            this.box(Math.min(start + chars.length, CODE_LENGTH - 1))?.focus();

            if (this.digits.join('').length === CODE_LENGTH) {
                this.verifyCode();
            }
        },

        boxInput(index, event) {
            const value = event.target.value.replace(/\D/g, '');

            event.target.value = this.digits[index];

            if (value === '') {
                return;
            }

            this.fill(index, value);
        },

        boxKey(index, event) {
            if (event.key === 'Backspace' && this.digits[index] === '' && index > 0) {
                event.preventDefault();
                this.digits[index - 1] = '';
                this.box(index - 1)?.focus();
            } else if (event.key === 'ArrowLeft' && index > 0) {
                this.box(index - 1)?.focus();
            } else if (event.key === 'ArrowRight' && index < 5) {
                this.box(index + 1)?.focus();
            }
        },

        boxPaste(event) {
            event.preventDefault();
            this.fill(0, event.clipboardData.getData('text'));
        },

        changeNumber() {
            clearInterval(this.timer);
            this.step = 'phone';
            this.digits = Array(CODE_LENGTH).fill('');
            this.loginError = '';
            this.resendIn = 0;
        },

        countdown(seconds) {
            clearInterval(this.timer);
            this.resendIn = seconds;
            this.timer = setInterval(() => {
                this.resendIn = Math.max(0, this.resendIn - 1);

                if (this.resendIn === 0) {
                    clearInterval(this.timer);
                }
            }, 1000);
        },

        async send(preset = null) {
            const body = (preset ?? this.draft).trim();

            if (body === '' || this.busy || !this.textOn) {
                return;
            }

            this.draft = '';
            this.$refs.input && (this.$refs.input.style.height = 'auto');
            this.push('user', body);
            await this.ask();
        },

        async ask() {
            this.busy = true;

            try {
                const history = this.messages
                    .filter((message) => !message.error && message.text)
                    .slice(-20)
                    .map((message) => ({ role: message.role, text: message.text }));

                const data = await post(config.endpoints.chat, { messages: history, locale: config.locale });

                this.push('assistant', data.reply, { cards: data.cards });
                this.handleActions(data.actions ?? []);
            } catch (error) {
                if (error.status === 401) {
                    this.locked = true;

                    return;
                }

                this.push('assistant', error.status === 429 ? text.error : (error.message || text.error), { error: true });
            } finally {
                this.busy = false;
            }
        },

        handleActions(actions) {
            const navigate = actions.find((action) => action.type === 'navigate');

            if (navigate) {
                this.push('assistant', text.opening.replace('{label}', navigate.label));
                setTimeout(() => this.go(navigate.url), 1100);
            }
        },

        shareLocation() {
            if (!navigator.geolocation) {
                this.push('assistant', text.locationDenied);

                return;
            }

            navigator.geolocation.getCurrentPosition(
                ({ coords }) => {
                    document.cookie = `mp_near=${coords.latitude.toFixed(4)},${coords.longitude.toFixed(4)}; path=/; max-age=2592000; samesite=lax`;
                    this.push('assistant', text.locationSaved);
                },
                () => this.push('assistant', text.locationDenied),
                { timeout: 8000 },
            );
        },

        async startVoice() {
            if (this.voiceState !== 'idle') {
                return;
            }

            this.voiceState = 'connecting';

            try {
                const { LiveVoice } = await import('./assistant-voice.js');

                this.voice = new LiveVoice({
                    liveUrl: config.endpoints.live,
                    toolUrl: config.endpoints.tool,
                    locale: config.locale,
                    post,
                    onState: (state) => (this.voiceState = state),
                    onLevel: (level) => (this.level = level),
                    onTranscript: (role, body) => this.push(role, body),
                    onResult: ({ cards, actions }) => {
                        if (cards?.length) {
                            this.push('assistant', '', { cards });
                        }

                        this.handleActions(actions ?? []);
                    },
                    onError: (reason) => {
                        this.push('assistant', { mic: text.micDenied, insecure: text.micInsecure, nomic: text.micMissing }[reason] ?? text.voiceFailed, { error: true });
                        this.stopVoice();
                    },
                    onEnd: () => this.stopVoice(),
                });

                await this.voice.start();
            } catch (error) {
                if (error?.status === 401) {
                    this.locked = true;
                } else {
                    this.push('assistant', text.voiceFailed, { error: true });
                }

                this.stopVoice();
            }
        },

        stopVoice() {
            this.voice?.stop();
            this.voice = null;
            this.voiceState = 'idle';
            this.level = 0;
        },
    };
}
