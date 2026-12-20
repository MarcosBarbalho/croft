/**
 * Menu de navegação do cabeçalho: abre/fecha no mobile e fecha com Esc.
 * No desktop o CSS mantém o menu sempre visível.
 */
export default function siteNav() {
    return {
        open: false,

        toggle() {
            this.open = !this.open;
        },

        close() {
            this.open = false;
        },
    };
}
