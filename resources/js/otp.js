/**
 * Six single-digit boxes (grouped 2 · 2 · 2) that behave like one OTP field.
 */
export function otpInput({ length = 6 } = {}) {
    return {
        digits: Array(length).fill(''),

        get code() {
            return this.digits.join('');
        },

        box(index) {
            return this.$refs.boxes.querySelectorAll('input[data-box]')[index];
        },

        focus(index) {
            const target = this.box(Math.min(Math.max(index, 0), length - 1));
            target?.focus();
            target?.select();
        },

        input(index, event) {
            const value = event.target.value.replace(/\D/g, '');

            if (value.length > 1) {
                this.fill(value, index);

                return;
            }

            this.digits[index] = value;
            event.target.value = value;

            if (value !== '' && index < length - 1) {
                this.focus(index + 1);
            }

            this.maybeSubmit();
        },

        keydown(index, event) {
            if (event.key === 'Backspace' && this.digits[index] === '' && index > 0) {
                event.preventDefault();
                this.digits[index - 1] = '';
                this.box(index - 1).value = '';
                this.focus(index - 1);
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.focus(index - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.focus(index + 1);
            }
        },

        paste(index, event) {
            event.preventDefault();
            this.fill(event.clipboardData.getData('text'), index);
        },

        fill(text, from) {
            const chars = text.replace(/\D/g, '').slice(0, length - from).split('');

            chars.forEach((char, offset) => {
                this.digits[from + offset] = char;
                this.box(from + offset).value = char;
            });

            this.focus(from + chars.length);
            this.maybeSubmit();
        },

        reset() {
            this.digits = Array(length).fill('');
            this.$refs.boxes.querySelectorAll('input[data-box]').forEach((node) => {
                node.value = '';
            });
            this.focus(0);
        },

        maybeSubmit() {
            if (this.code.length === length) {
                this.$nextTick(() => this.$el.closest('form')?.requestSubmit());
            }
        },
    };
}
