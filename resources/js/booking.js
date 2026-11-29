const intlLocale = () => (document.documentElement.lang === 'bn' ? 'bn-BD' : 'en');

const daysIn = (year, month) => (month ? new Date(year || 2000, month, 0).getDate() : 31);

function ageFromDob(iso) {
    const [year, month, day] = (iso || '').split('-').map(Number);

    if (!year || !month || !day) {
        return null;
    }

    const birth = new Date(year, month - 1, day);
    const today = new Date();

    if (Number.isNaN(birth.getTime()) || birth > today) {
        return null;
    }

    let years = today.getFullYear() - birth.getFullYear();
    let months = today.getMonth() - birth.getMonth();
    let days = today.getDate() - birth.getDate();

    if (days < 0) {
        months -= 1;
        days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
    }

    if (months < 0) {
        years -= 1;
        months += 12;
    }

    return { years, months, days };
}

function dobFromAge({ years, months, days }) {
    const date = new Date();
    date.setFullYear(date.getFullYear() - years);
    date.setMonth(date.getMonth() - months);
    date.setDate(date.getDate() - days);

    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

export default function booking({ doctor, chambers, initialChamberId, apiUrl, otpUrl, otpRequired, copy }) {
    return {
        doctor,
        chambers,
        copy,
        otpRequired,
        wait: 0,
        timer: null,
        sendingCode: false,
        codeNote: '',
        chamberId: initialChamberId,
        date: '',
        ageMode: 'age',
        session: null,
        values: { patient_name: '', patient_phone: '', patient_email: '', years: '', months: '', days: '', dob: '', patient_gender: 'female', weight: '', height: '', blood_group: '', reason: '', otp_code: '', website: '' },
        dobParts: { day: 0, month: 0, year: 0 },
        errors: {},
        message: '',
        submitting: false,
        confirmed: null,

        init() {
            this.date = this.firstOpen(this.chamber);
            this.session = this.sessions[0]?.index ?? null;
            this.$watch('date', () => {
                this.session = this.sessions[0]?.index ?? null;
            });
        },

        get sessions() {
            return this.chamber.dates.find((entry) => entry.date === this.date)?.sessions ?? [];
        },

        get chamber() {
            return this.chambers.find((item) => item.id === this.chamberId) ?? this.chambers[0];
        },

        firstOpen(chamber) {
            return chamber.dates.find((entry) => !entry.full)?.date ?? '';
        },

        pickChamber(chamber) {
            this.chamberId = chamber.id;
            this.date = this.firstOpen(chamber);
            this.message = '';
        },

        isOpenDate(ymd) {
            return this.chamber.dates.some((entry) => entry.date === ymd && !entry.full);
        },

        get firstDate() {
            return this.chamber.dates[0]?.date ?? null;
        },

        get lastDate() {
            return this.chamber.dates.at(-1)?.date ?? null;
        },

        get allFull() {
            return this.chamber.dates.every((entry) => entry.full);
        },

        fmt(value, options) {
            return new Intl.DateTimeFormat(intlLocale(), options).format(new Date(`${value}T00:00:00`));
        },

        money(amount) {
            return new Intl.NumberFormat(intlLocale(), { style: 'currency', currency: this.doctor.currency, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 0 }).format(amount);
        },

        number(value) {
            return new Intl.NumberFormat(intlLocale()).format(value);
        },

        time(value) {
            const [hours, minutes] = value.split(':').map(Number);

            return new Intl.DateTimeFormat(intlLocale(), { hour: 'numeric', minute: '2-digit', hour12: true }).format(new Date(2000, 0, 1, hours, minutes));
        },

        months() {
            return Array.from({ length: 12 }, (_, index) => new Intl.DateTimeFormat(intlLocale(), { month: 'long' }).format(new Date(2000, index, 1)));
        },

        get thisYear() {
            return new Date().getFullYear();
        },

        get maxDay() {
            return daysIn(this.dobParts.year || null, this.dobParts.month || null);
        },

        clampPart(key, max) {
            const digits = String(this.values[key]).replace(/\D/g, '');

            this.values[key] = digits === '' ? '' : String(Math.min(Number(digits), max));
        },

        updateDob() {
            const { day, month, year } = this.dobParts;

            if (day > daysIn(year || null, month || null)) {
                this.dobParts.day = 0;
            }

            this.values.dob = year && month && this.dobParts.day ? `${year}-${String(month).padStart(2, '0')}-${String(this.dobParts.day).padStart(2, '0')}` : '';
        },

        switchMode(mode) {
            if (mode === this.ageMode) {
                return;
            }

            if (mode === 'dob') {
                const empty = !this.values.years && !this.values.months && !this.values.days;
                this.values.dob = empty ? '' : dobFromAge({ years: Number(this.values.years) || 0, months: Number(this.values.months) || 0, days: Number(this.values.days) || 0 });
                const [year, month, day] = this.values.dob ? this.values.dob.split('-').map(Number) : [0, 0, 0];
                this.dobParts = { year, month, day };
            } else {
                const parts = ageFromDob(this.values.dob);

                if (parts) {
                    this.values.years = String(parts.years);
                    this.values.months = String(parts.months);
                    this.values.days = String(Math.min(parts.days, 29));
                }
            }

            this.ageMode = mode;
        },

        get derivedAge() {
            return this.ageMode === 'dob' && this.values.dob ? ageFromDob(this.values.dob) : null;
        },

        get dobInFuture() {
            return this.ageMode === 'dob' && Boolean(this.values.dob) && this.derivedAge === null;
        },

        get hasAge() {
            return Boolean(this.values.years || this.values.months || this.values.days);
        },

        describeAge(parts) {
            const items = [[parts.years, this.copy.years], [parts.months, this.copy.months], [parts.days, this.copy.days]];
            const shown = items.filter(([count]) => count > 0).map(([count, name]) => `${count} ${name.toLowerCase()}`);

            return shown.length ? shown.join(', ') : `0 ${this.copy.days.toLowerCase()}`;
        },

        payload() {
            const base = {
                chamber_id: this.chamberId,
                date: this.date,
                session: this.sessions.some((item) => item.index === this.session) ? this.session : null,
                patient_email: this.values.patient_email.trim() || null,
                patient_name: this.values.patient_name,
                patient_phone: this.values.patient_phone,
                patient_gender: this.values.patient_gender,
                patient_weight: this.values.weight.trim() || null,
                patient_height: this.values.height.trim() || null,
                patient_blood_group: this.values.blood_group || null,
                reason: this.values.reason || null,
                otp_code: this.values.otp_code.trim() || null,
                website: this.values.website || null,
            };

            if (this.ageMode === 'dob') {
                const parts = ageFromDob(this.values.dob);

                return { ...base, patient_age: parts ? parts.years : -1, patient_age_months: parts ? parts.months : 0, patient_age_days: parts ? parts.days : 0, patient_dob: this.values.dob || null };
            }

            const empty = !this.hasAge;

            return { ...base, patient_age: empty ? -1 : Number(this.values.years) || 0, patient_age_months: Number(this.values.months) || 0, patient_age_days: Number(this.values.days) || 0, patient_dob: null };
        },

        post(url, data) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'Accept-Language': document.documentElement.lang,
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(data),
            });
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

        async sendCode() {
            this.sendingCode = true;
            this.codeNote = '';
            this.errors = { ...this.errors, patient_phone: undefined, otp_code: undefined };

            try {
                const response = await this.post(otpUrl, { patient_phone: this.values.patient_phone });
                const body = await response.json();

                if (response.ok) {
                    this.codeNote = this.copy.codeSent;
                    this.countDown(body.data.resend_in);
                } else {
                    const first = Object.values(body.errors ?? {})[0]?.[0];
                    this.errors = { ...this.errors, otp_code: first ?? body.message };
                }
            } catch {
                this.codeNote = this.copy.networkError;
            } finally {
                this.sendingCode = false;
            }
        },

        async submit() {
            this.submitting = true;
            this.errors = {};
            this.message = '';

            try {
                const response = await this.post(apiUrl, this.payload());
                const body = await response.json();

                if (response.ok) {
                    this.confirmed = body.data;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    this.errors = Object.fromEntries(Object.entries(body.errors ?? {}).map(([key, messages]) => [key, messages[0]]));
                    this.message = body.message ?? '';
                }
            } catch {
                this.message = this.copy.networkError;
            } finally {
                this.submitting = false;
            }
        },
    };
}
