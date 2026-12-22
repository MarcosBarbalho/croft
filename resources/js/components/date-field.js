/**
 * Campo de data em dd/mm/aaaa: coloca as barras enquanto a pessoa digita, valida o
 * período e oferece um calendário nos textos do site.
 */

const pad = (number) => String(number).padStart(2, '0');

const toIso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

/** "1/2/2027" → "01/02/2027"; "01022027" → "01/02/2027". */
export function maskDate(value) {
    const digits = value
        .replace(/^(\d)\//, '0$1/')
        .replace(/^(\d{2}\/)(\d)\//, '$10$2/')
        .replace(/\D/g, '')
        .slice(0, 8);

    return [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4)].filter(Boolean).join('/');
}

/** Data digitada como "aaaa-mm-dd", ou null quando não existe (ex.: 31/02). */
export function parseDate(value) {
    const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value);

    if (!match) {
        return null;
    }

    const iso = `${match[3]}-${match[2]}-${match[1]}`;
    const date = new Date(`${iso}T12:00:00`);

    return !Number.isNaN(date.getTime()) && toIso(date) === iso ? iso : null;
}

/**
 * @param {{min: string|null, max: string|null, months: string[], messages: {invalid: string, min: string, max: string}}} options
 */
export default function dateField({ min, max, months, messages }) {
    return {
        open: false,
        year: 0,
        month: 0,
        selected: null,

        init() {
            this.validate();
        },

        get title() {
            return `${months[this.month]} ${this.year}`;
        },

        get days() {
            const today = toIso(new Date());
            const first = new Date(this.year, this.month, 1).getDay();
            const count = new Date(this.year, this.month + 1, 0).getDate();

            return Array.from({ length: count }, (_, index) => {
                const number = index + 1;
                const iso = toIso(new Date(this.year, this.month, number));

                return {
                    iso,
                    number,
                    column: index === 0 ? first + 1 : null,
                    label: `${number} ${months[this.month]} ${this.year}`,
                    disabled: this.outOfRange(iso) !== null,
                    selected: iso === this.selected,
                    today: iso === today,
                };
            });
        },

        outOfRange(iso) {
            if (min && iso < min) {
                return messages.min;
            }

            return max && iso > max ? messages.max : null;
        },

        /** Só completa as barras ao digitar no fim: não atrapalha apagar nem corrigir no meio. */
        mask(event) {
            const input = this.$refs.input;

            if (!event.inputType?.startsWith('delete') && input.selectionStart === input.value.length) {
                input.value = maskDate(input.value);
            }

            this.validate();
        },

        validate() {
            const input = this.$refs.input;

            this.selected = parseDate(input.value);

            const error = this.selected ? this.outOfRange(this.selected) : messages.invalid;

            input.setCustomValidity(input.value === '' ? '' : (error ?? ''));
        },

        toggle() {
            const shown = this.selected ? new Date(`${this.selected}T12:00:00`) : new Date();

            this.year = shown.getFullYear();
            this.month = shown.getMonth();
            this.open = !this.open;
        },

        move(months) {
            const shown = new Date(this.year, this.month + months, 1);

            this.year = shown.getFullYear();
            this.month = shown.getMonth();
        },

        choose(day) {
            const input = this.$refs.input;

            input.value = day.iso.split('-').reverse().join('/');
            this.validate();
            input.dispatchEvent(new Event('change', { bubbles: true }));
            this.open = false;
        },
    };
}
