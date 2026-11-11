const pad = (value) => String(value).padStart(2, '0');

const toYmd = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

const parseYmd = (value) => {
    const match = String(value || '').slice(0, 10).match(/^(\d{4})-(\d{2})-(\d{2})$/);

    return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : null;
};

const locale = () => (document.documentElement.lang === 'bn' ? 'bn-BD' : 'en');

const YEAR_WINDOW = 12;

export default function datePicker({ get, set, isDisabled = () => false, min = () => null, max = () => null, disablePast = true }) {
    return {
        open: false,
        panel: 'days',
        year: new Date().getFullYear(),
        month: new Date().getMonth(),

        init() {
            this.$watch('open', (isOpen) => {
                if (isOpen) {
                    this.focusSelected();
                }
            });
        },

        focusSelected() {
            const anchor = parseYmd(get()) ?? parseYmd(min()) ?? new Date();

            this.year = anchor.getFullYear();
            this.month = anchor.getMonth();
            this.panel = 'days';
        },

        toggle() {
            this.open = !this.open;
        },

        close() {
            this.open = false;
        },

        get display() {
            const date = parseYmd(get());

            return date ? new Intl.DateTimeFormat(locale(), { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }).format(date) : '';
        },

        get weekdays() {
            return Array.from({ length: 7 }, (_, index) => new Intl.DateTimeFormat(locale(), { weekday: 'short' }).format(new Date(2023, 0, 1 + index)));
        },

        get monthName() {
            return new Intl.DateTimeFormat(locale(), { month: 'long' }).format(new Date(this.year, this.month, 1));
        },

        get yearLabel() {
            return new Intl.NumberFormat(locale(), { useGrouping: false }).format(this.year);
        },

        get monthNames() {
            return Array.from({ length: 12 }, (_, index) => new Intl.DateTimeFormat(locale(), { month: 'short' }).format(new Date(2000, index, 1)));
        },

        get yearStart() {
            return this.year - Math.floor(YEAR_WINDOW / 2) + 1;
        },

        get years() {
            const lowest = parseYmd(min())?.getFullYear() ?? (disablePast ? new Date().getFullYear() : -Infinity);
            const highest = parseYmd(max())?.getFullYear() ?? Infinity;

            return Array.from({ length: YEAR_WINDOW }, (_, index) => {
                const value = this.yearStart + index;

                return { value, label: new Intl.NumberFormat(locale(), { useGrouping: false }).format(value), disabled: value < lowest || value > highest };
            });
        },

        get yearRange() {
            const format = new Intl.NumberFormat(locale(), { useGrouping: false });

            return `${format.format(this.yearStart)} – ${format.format(this.yearStart + YEAR_WINDOW - 1)}`;
        },

        blocked(date) {
            const ymd = toYmd(date);
            const lowest = min();
            const highest = max();

            if (disablePast && ymd < toYmd(new Date())) {
                return true;
            }

            if ((lowest && ymd < lowest) || (highest && ymd > highest)) {
                return true;
            }

            return Boolean(isDisabled(ymd));
        },

        get cells() {
            const first = new Date(this.year, this.month, 1);
            const start = new Date(this.year, this.month, 1 - first.getDay());
            const today = toYmd(new Date());
            const selected = get();

            return Array.from({ length: 42 }, (_, index) => {
                const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index);
                const ymd = toYmd(date);

                return {
                    ymd,
                    label: new Intl.NumberFormat(locale(), { useGrouping: false }).format(date.getDate()),
                    outside: date.getMonth() !== this.month,
                    disabled: this.blocked(date),
                    today: ymd === today,
                    selected: ymd === selected,
                    aria: new Intl.DateTimeFormat(locale(), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(date),
                };
            });
        },

        get canGoBack() {
            if (this.panel === 'years') {
                return true;
            }

            const lowest = parseYmd(min()) ?? (disablePast ? new Date() : null);

            return !lowest || new Date(this.year, this.month, 1) > new Date(lowest.getFullYear(), lowest.getMonth(), 1);
        },

        get canGoForward() {
            const highest = parseYmd(max());

            return this.panel === 'years' || !highest || new Date(this.year, this.month, 1) < new Date(highest.getFullYear(), highest.getMonth(), 1);
        },

        previous() {
            if (this.panel === 'years') {
                this.year -= YEAR_WINDOW;

                return;
            }

            if (this.panel === 'months') {
                this.year -= 1;

                return;
            }

            const date = new Date(this.year, this.month - 1, 1);
            this.year = date.getFullYear();
            this.month = date.getMonth();
        },

        next() {
            if (this.panel === 'years') {
                this.year += YEAR_WINDOW;

                return;
            }

            if (this.panel === 'months') {
                this.year += 1;

                return;
            }

            const date = new Date(this.year, this.month + 1, 1);
            this.year = date.getFullYear();
            this.month = date.getMonth();
        },

        pickMonth(index) {
            this.month = index;
            this.panel = 'days';
        },

        pickYear(year) {
            this.year = year;
            this.panel = 'days';
        },

        pickDay(cell) {
            if (cell.disabled) {
                return;
            }

            set(cell.ymd);
            this.close();
        },
    };
}
