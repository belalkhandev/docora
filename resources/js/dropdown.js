import { bestMatchFirst, searchIn } from '../../src/lib/search';

function scrollActive(root) {
    root.$nextTick(() => root.$refs.list?.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }));
}

/**
 * Plain custom select. items: [{ value, text }].
 */
export function dropdown({ items, value = null, searchable = false, clearable = false }) {
    return {
        open: false,
        query: '',
        active: 0,
        items,
        value,
        searchable,
        clearable,

        get current() {
            return this.items.find((item) => item.value === this.value);
        },

        get filtered() {
            if (!this.open) {
                return [];
            }

            return searchIn(this.items, this.query, (item) => [item.text]);
        },

        toggle() {
            this.open = !this.open;

            if (this.open) {
                this.query = '';
                this.active = Math.max(0, this.items.findIndex((item) => item.value === this.value));
                this.$nextTick(() => (this.searchable ? this.$refs.search?.focus() : null));
                scrollActive(this);
            }
        },

        pick(item) {
            this.value = item ? item.value : null;
            this.open = false;
            this.$refs.button?.focus();
        },

        move(step) {
            if (!this.open) {
                this.toggle();

                return;
            }

            const total = this.filtered.length;

            if (total > 0) {
                this.active = (this.active + step + total) % total;
                scrollActive(this);
            }
        },

        choose() {
            const item = this.filtered[this.active];

            if (item) {
                this.pick(item);
            }
        },
    };
}

/**
 * Hierarchical area select: cities are parents, areas are children.
 * Searching a city shows all of its areas; searching an area shows it under its city.
 * areas: [{ slug, name, city, citySlug, count }]
 */
export function areaPicker({ areas, area = null, city = null, parentSelectable = true, allText = 'All areas in {city}', cityCounts = {} }) {
    return {
        open: false,
        query: '',
        active: 0,
        areas,
        area,
        city,
        parentSelectable,
        allText,
        cityCounts,

        get cities() {
            const map = new Map();

            this.areas.forEach((item) => {
                if (!map.has(item.citySlug)) {
                    map.set(item.citySlug, { slug: item.citySlug, name: item.city, terms: [item.city, ...(item.cityTerms ?? [])], children: [] });
                }

                map.get(item.citySlug).children.push(item);
            });

            return [...map.values()];
        },

        get rows() {
            if (!this.open) {
                return [];
            }

            const rows = [];
            const named = (child) => [child.name, ...(child.terms ?? [])];
            const cities = searchIn(this.cities, this.query, (group) => [...group.terms, ...group.children.flatMap(named)]);

            cities.forEach((group) => {
                const cityMatches = searchIn([group], this.query, () => group.terms).length > 0;
                const children = cityMatches ? bestMatchFirst(group.children, this.query, named) : searchIn(group.children, this.query, named);

                rows.push({ kind: 'city', key: `c:${group.slug}`, slug: group.slug, text: group.name, count: this.cityCounts[group.slug] ?? '', selectable: this.parentSelectable });
                children.forEach((child) => rows.push({ kind: 'area', key: `a:${child.slug}`, slug: child.slug, text: child.name, count: child.count, selectable: true }));
            });

            return rows;
        },

        get choices() {
            return this.rows.filter((row) => row.selectable);
        },

        get label() {
            if (this.area) {
                const found = this.areas.find((item) => item.slug === this.area);

                return found ? `${found.name}, ${found.city}` : null;
            }

            if (this.city) {
                const found = this.cities.find((item) => item.slug === this.city);

                return found ? this.allText.replace('{city}', found.name) : null;
            }

            return null;
        },

        isSelected(row) {
            return row.kind === 'city' ? this.area === null && this.city === row.slug : this.area === row.slug;
        },

        isActive(row) {
            return row.selectable && this.choices[this.active]?.key === row.key;
        },

        toggle() {
            this.open = !this.open;

            if (this.open) {
                this.query = '';
                const index = this.choices.findIndex((row) => this.isSelected(row));
                this.active = Math.max(0, index);
                this.$nextTick(() => this.$refs.search?.focus());
                scrollActive(this);
            }
        },

        pick(row) {
            if (row === null) {
                this.area = null;
                this.city = null;
            } else if (row.kind === 'city') {
                this.area = null;
                this.city = row.slug;
            } else {
                this.area = row.slug;
                this.city = null;
            }

            this.open = false;
            this.$refs.button?.focus();
        },

        move(step) {
            if (!this.open) {
                this.toggle();

                return;
            }

            const total = this.choices.length;

            if (total > 0) {
                this.active = (this.active + step + total) % total;
                scrollActive(this);
            }
        },

        choose() {
            const row = this.choices[this.active];

            if (row) {
                this.pick(row);
            }
        },
    };
}
