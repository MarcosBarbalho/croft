import { describe, expect, it } from 'vitest';
import { applyChoiceLimits, applyConditions } from '../../resources/js/components/form-logic';

function render(html) {
    document.body.innerHTML = `<fieldset id="root">${html}</fieldset>`;

    return document.getElementById('root');
}

const conditions = (value) => JSON.stringify(value).replaceAll('"', '&quot;');

describe('formLogic', () => {
    const html = `
        <label><input type="radio" name="answers[terreno]" value="Sim"></label>
        <label><input type="radio" name="answers[terreno]" value="Não"></label>
        <fieldset id="area" data-conditions="${conditions({ match: 'all', rules: [{ key: 'terreno', kind: 'single', values: ['Sim'] }] })}">
            <input type="checkbox" name="answers[plano]" value="1">
        </fieldset>
        <fieldset id="topografia" data-conditions="${conditions({ match: 'all', rules: [{ key: 'plano', kind: 'checkbox', values: ['yes'] }] })}">
            <input name="answers[topografia]">
        </fieldset>`;

    it('hides and disables parts until the answers match', () => {
        const root = render(html);

        applyConditions(root);

        expect(root.querySelector('#area').hidden).toBe(true);
        expect(root.querySelector('#area').disabled).toBe(true);

        root.querySelector('[value="Sim"]').checked = true;
        root.querySelector('[name="answers[plano]"]').checked = true;
        applyConditions(root);

        expect(root.querySelector('#area').hidden).toBe(false);
        expect(root.querySelector('#topografia').hidden).toBe(false);
    });

    it('hides what depends on a question that was hidden', () => {
        const root = render(html);
        root.querySelector('[value="Sim"]').checked = true;
        root.querySelector('[name="answers[plano]"]').checked = true;
        applyConditions(root);

        root.querySelector('[value="Não"]').checked = true;
        applyConditions(root);

        expect(root.querySelector('#area').hidden).toBe(true);
        expect(root.querySelector('#topografia').hidden).toBe(true);
    });

    it('shows a part when any of its conditions matches', () => {
        const root = render(`
            <select name="answers[ocupado]"><option value=""></option><option value="Sim">Sim</option></select>
            <input type="checkbox" name="answers[tamanho][]" value="Tudo">
            <div id="prazo" data-conditions="${conditions({ match: 'any', rules: [
                { key: 'ocupado', kind: 'single', values: ['Sim'] },
                { key: 'tamanho', kind: 'multiple', values: ['Tudo'] },
            ] })}"></div>`);

        applyConditions(root);
        expect(root.querySelector('#prazo').hidden).toBe(true);

        root.querySelector('[name="answers[tamanho][]"]').checked = true;
        applyConditions(root);
        expect(root.querySelector('#prazo').hidden).toBe(false);
    });

    it('locks the remaining options when the limit is reached', () => {
        const root = render(`
            <fieldset data-max-choices="2">
                <input type="checkbox" name="answers[estilo][]" value="A" checked>
                <input type="checkbox" name="answers[estilo][]" value="B" checked>
                <input type="checkbox" name="answers[estilo][]" value="C">
            </fieldset>`);
        const [first, , third] = root.querySelectorAll('input');

        applyChoiceLimits(root);
        expect(third.disabled).toBe(true);
        expect(first.disabled).toBe(false);

        first.checked = false;
        applyChoiceLimits(root);
        expect(third.disabled).toBe(false);
    });
});
