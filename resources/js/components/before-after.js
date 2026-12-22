/** Posição inicial da divisão entre antes e depois, em %. */
export const START_POSITION = 50;

/**
 * Posição válida da divisão (0 a 100), a partir do valor do campo de intervalo.
 *
 * @param {unknown} value
 */
export function clampPosition(value) {
    const number = Number(value);

    return Number.isFinite(number) ? Math.min(100, Math.max(0, number)) : START_POSITION;
}

/**
 * Antes e depois: a foto de depois aparece até a posição da alça. O campo de
 * intervalo por cima de tudo recebe mouse, toque e teclado. Sem JS (sem "is-ready"),
 * o CSS mostra as duas fotos lado a lado.
 */
export default function beforeAfter() {
    return {
        position: START_POSITION,
        ready: false,

        init() {
            this.ready = true;
            this.$watch('position', (value) => {
                this.position = clampPosition(value);
            });
        },
    };
}
