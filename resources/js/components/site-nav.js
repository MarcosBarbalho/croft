/** Largura a partir da qual o menu fica sempre visível (igual ao CSS: 48rem). */
export const DESKTOP_MIN_WIDTH = 768;

/**
 * Menu de navegação do cabeçalho: abre/fecha o painel mobile (Esc fecha;
 * o foco fica preso nele via x-trap). No desktop o CSS mantém o menu visível.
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

        /** Ao alargar a janela até o desktop, solta o painel (e o x-trap). */
        closeOnDesktop() {
            if (window.innerWidth >= DESKTOP_MIN_WIDTH) {
                this.close();
            }
        },
    };
}
