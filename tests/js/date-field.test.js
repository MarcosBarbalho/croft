import { describe, expect, it } from 'vitest';
import dateField, { maskDate, parseDate } from '../../resources/js/components/date-field';

const messages = { invalid: 'invalid', min: 'min', max: 'max' };
const months = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

function field(value = '', options = {}) {
    const input = document.createElement('input');
    input.value = value;
    const component = dateField({ min: null, max: null, months, messages, ...options });
    component.$refs = { input };
    component.init();

    return { component, input };
}

describe('dateField', () => {
    it('adds the slashes while typing', () => {
        expect(maskDate('2005')).toBe('20/05');
        expect(maskDate('20052027')).toBe('20/05/2027');
        expect(maskDate('1/2/2027')).toBe('01/02/2027');
    });

    it('reads day before month and rejects dates that do not exist', () => {
        expect(parseDate('03/12/2027')).toBe('2027-12-03');
        expect(parseDate('31/02/2027')).toBeNull();
        expect(parseDate('12/2027')).toBeNull();
    });

    it('reports invalid and out of range dates', () => {
        expect(field('31/02/2027').input.validationMessage).toBe('invalid');
        expect(field('01/01/2027', { min: '2027-03-10' }).input.validationMessage).toBe('min');
        expect(field('11/03/2027', { max: '2027-03-10' }).input.validationMessage).toBe('max');
        expect(field('10/03/2027', { min: '2027-03-10' }).input.validationMessage).toBe('');
        expect(field('').input.validationMessage).toBe('');
    });

    it('shows the month in Portuguese and fills the field with the chosen day', () => {
        const { component, input } = field('20/12/2027', { min: '2027-12-10' });
        component.toggle();

        expect(component.title).toBe('Dezembro 2027');
        // 01/12/2027 é quarta-feira: quarta coluna.
        expect(component.days[0]).toMatchObject({ number: 1, column: 4, disabled: true });
        expect(component.days).toHaveLength(31);

        component.move(1);
        expect(component.title).toBe('Janeiro 2028');

        component.choose(component.days[4]);
        expect(input.value).toBe('05/01/2028');
        expect(component.open).toBe(false);
    });
});
