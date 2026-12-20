/** Largura a partir da qual o índice fica aberto ao lado do texto (igual ao CSS: 64rem). */
export const DESKTOP_MIN_WIDTH = 1024;

/**
 * Índice de texto longo: no celular abre e fecha; no desktop fica sempre aberto.
 * Destaca o título que está na tela.
 */
export default function toc() {
    return {
        open: false,
        desktop: false,
        active: null,
        observer: null,

        init() {
            this.syncLayout();

            const headings = [...document.querySelectorAll('.legal-text h2[id]')];
            this.active = headings[0]?.id ?? null;
            this.observer = new IntersectionObserver(
                (entries) => {
                    const visible = entries.filter((entry) => entry.isIntersecting);

                    if (visible.length > 0) {
                        this.active = visible[0].target.id;
                    }
                },
                { rootMargin: '0px 0px -70% 0px' },
            );
            headings.forEach((heading) => this.observer.observe(heading));
        },

        destroy() {
            this.observer?.disconnect();
        },

        syncLayout() {
            this.desktop = window.innerWidth >= DESKTOP_MIN_WIDTH;
        },
    };
}
