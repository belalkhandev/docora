const LAYERS = ['front', 'second', 'third', 'fourth'];
const DURATION = 700;

const afterPaint = (callback) => requestAnimationFrame(() => requestAnimationFrame(callback));

const without = (list, index) => list.filter((item) => item !== index);

export default function doctorDeck({ count, interval = 4000 }) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    return {
        current: 0,
        out: [],
        parked: [],
        exits: {},
        hovering: false,
        tiltX: 0,
        tiltY: 0,
        focused: false,
        timer: null,
        onVisibility: null,

        init() {
            this.onVisibility = () => this.schedule();
            document.addEventListener('visibilitychange', this.onVisibility);
            this.schedule();
        },

        destroy() {
            clearTimeout(this.timer);
            Object.values(this.exits).forEach((exit) => clearTimeout(exit));
            document.removeEventListener('visibilitychange', this.onVisibility);
        },

        depth(index) {
            return (index - this.current + count) % count;
        },

        pose(index) {
            return this.out.includes(index) ? 'out' : (LAYERS[this.depth(index)] ?? 'rest');
        },

        move(index) {
            return this.parked.includes(index) ? 'fade' : null;
        },

        advance() {
            if (!reduced.matches) {
                this.leave(this.current);
            }

            this.current = (this.current + 1) % count;
        },

        leave(index) {
            this.out.push(index);
            this.exits[index] = setTimeout(() => {
                this.out = without(this.out, index);
                this.parked.push(index);
                afterPaint(() => (this.parked = without(this.parked, index)));
            }, DURATION);
        },

        tilt(event) {
            if (reduced.matches || event.pointerType !== 'mouse') {
                return;
            }

            const box = this.$root.getBoundingClientRect();
            this.tiltY = ((event.clientX - box.left) / box.width - 0.5) * 12;
            this.tiltX = ((event.clientY - box.top) / box.height - 0.5) * -8;
        },

        hover(inside) {
            this.hovering = inside;

            if (!inside) {
                this.tiltX = 0;
                this.tiltY = 0;
            }
            this.schedule();
        },

        focus(event) {
            this.focused = event.type === 'focusin'
                ? event.target.matches(':focus-visible')
                : this.$root.contains(event.relatedTarget) && event.relatedTarget.matches(':focus-visible');
            this.schedule();
        },

        schedule() {
            clearTimeout(this.timer);

            if (this.hovering || this.focused || document.visibilityState === 'hidden') {
                return;
            }

            this.timer = setTimeout(() => {
                this.advance();
                this.schedule();
            }, interval);
        },
    };
}
