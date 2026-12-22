/**
 * Lógica condicional de um formulário do Contato (mesma regra de
 * App\Support\Forms\FormConditions): grupos e perguntas com `data-conditions`
 * aparecem só quando as respostas anteriores batem. Escondido = fieldset
 * desabilitado, então a resposta não é validada pelo navegador nem enviada.
 * Também bloqueia as opções restantes quando a escolha múltipla atinge o limite.
 */

const YES = 'yes';
const NO = 'no';

/** Controles de uma pergunta que contam como resposta (fora de partes escondidas). */
function controlsOf(root, key) {
    return [...root.querySelectorAll(`[name="answers[${key}]"], [name="answers[${key}][]"]`)]
        .filter((control) => !control.closest('[data-conditions][disabled]'));
}

/**
 * Resposta atual de uma pergunta, como lista de valores.
 *
 * @param {HTMLElement} root
 * @param {{key: string, kind: string}} rule
 * @returns {string[]}
 */
export function answerOf(root, rule) {
    const controls = controlsOf(root, rule.key);

    if (controls.length === 0) {
        return [];
    }

    if (rule.kind === 'checkbox') {
        return [controls[0].checked ? YES : NO];
    }

    return controls
        .filter((control) => control.tagName === 'SELECT' || control.checked)
        .map((control) => control.value)
        .filter((value) => value !== '');
}

/**
 * Se as condições passam: cada regra libera com qualquer um dos valores;
 * "all" exige todas as regras, "any" basta uma.
 *
 * @param {{match: string, rules: {key: string, kind: string, values: string[]}[]}} conditions
 * @param {(rule: object) => string[]} answer
 */
export function passes(conditions, answer) {
    const results = conditions.rules.map((rule) => answer(rule).some((value) => rule.values.includes(value)));

    return conditions.match === 'any' ? results.some(Boolean) : results.every(Boolean);
}

/**
 * Bloqueia as opções não marcadas quando a pergunta atinge o limite.
 *
 * @param {HTMLElement} root
 */
export function applyChoiceLimits(root) {
    root.querySelectorAll('[data-max-choices]').forEach((field) => {
        const max = Number(field.dataset.maxChoices);
        const boxes = [...field.querySelectorAll('input[type="checkbox"]')];
        const full = boxes.filter((box) => box.checked).length >= max;

        boxes.forEach((box) => {
            box.disabled = full && !box.checked;
        });
    });
}

/**
 * Reavalia as condições até estabilizar: esconder uma pergunta pode esconder
 * as que dependem dela.
 *
 * @param {HTMLElement} root
 */
export function applyConditions(root) {
    const items = [...root.querySelectorAll('[data-conditions]')];

    for (let pass = 0; pass <= items.length; pass++) {
        let changed = false;

        items.forEach((item) => {
            const visible = passes(JSON.parse(item.dataset.conditions), (rule) => answerOf(root, rule));

            if (item.hidden === visible) {
                item.hidden = !visible;
                item.disabled = !visible;
                changed = true;
            }
        });

        if (!changed) {
            return;
        }
    }
}

export default function formLogic() {
    return {
        init() {
            this.update();
            this.$el.addEventListener('change', () => this.update());
        },

        update() {
            applyConditions(this.$el);
            applyChoiceLimits(this.$el);
        },
    };
}
