/**
 * Contato com categorias: escolher uma categoria mostra o formulário dela sem
 * recarregar e atualiza o "?tipo=" da URL (links continuam funcionando sem JS).
 *
 * @param {string|null} initial categoria já escolhida (link "?tipo=" ou envio com erro)
 * @param {Record<string, number>} formByChoice categoria → id do formulário
 */
export default function contactForm(initial = null, formByChoice = {}) {
    return {
        category: initial,
        formByChoice,

        get formId() {
            return this.category === null ? null : (this.formByChoice[this.category] ?? null);
        },

        choose(slug) {
            if (!(slug in this.formByChoice)) {
                return;
            }

            this.category = slug;

            const url = new URL(window.location.href);
            url.searchParams.set('tipo', slug);
            window.history.replaceState(window.history.state, '', url);
        },
    };
}
