let locks = 0;

function lockScroll() {
    if (locks++ === 0) {
        document.documentElement.classList.add('overflow-hidden');
        window.docoraLenis?.stop();
    }
}

function unlockScroll() {
    if (locks > 0 && --locks === 0) {
        document.documentElement.classList.remove('overflow-hidden');
        window.docoraLenis?.start();
    }
}

const focusable = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])';

export function overlay({ minWidth = 0 } = {}) {
    return {
        open: false,
        trigger: null,

        show(event) {
            if (this.open) {
                return;
            }

            this.trigger = event?.detail?.trigger ?? document.activeElement;
            this.open = true;
            lockScroll();
            this.$nextTick(() => this.$refs.close?.focus());
        },

        hide() {
            if (!this.open) {
                return;
            }

            this.open = false;
            unlockScroll();
            const trigger = this.trigger;
            this.trigger = null;
            this.$nextTick(() => trigger?.focus?.());
        },

        escape() {
            if (!this.open || this.$el.querySelector('[aria-expanded="true"][aria-haspopup]')) {
                return;
            }

            this.hide();
        },

        resized() {
            if (minWidth && window.innerWidth >= minWidth) {
                this.hide();
            }
        },

        trap(event) {
            if (event.key !== 'Tab' || !this.$refs.panel) {
                return;
            }

            const nodes = [...this.$refs.panel.querySelectorAll(focusable)].filter((node) => node.offsetParent !== null);

            if (nodes.length === 0) {
                return;
            }

            const first = nodes[0];
            const last = nodes[nodes.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}
