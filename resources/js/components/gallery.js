import PhotoSwipeLightbox from 'photoswipe/lightbox';
import 'photoswipe/style.css';

/** Largura máxima das fotos ampliadas (igual ao maior tamanho gerado no servidor). */
export const MAX_WIDTH = 2400;

/**
 * Tamanho da foto ampliada a partir da miniatura (mesma proporção), quando o link
 * não traz data-pswp-width/height.
 *
 * @param {{naturalWidth: number, naturalHeight: number}} thumbnail
 */
export function fullSize(thumbnail) {
    const scale = MAX_WIDTH / (thumbnail.naturalWidth || MAX_WIDTH);

    return { width: Math.round((thumbnail.naturalWidth || MAX_WIDTH) * scale), height: Math.round((thumbnail.naturalHeight || MAX_WIDTH) * scale) };
}

/**
 * Galeria com lightbox (PhotoSwipe): cada <a> filho aponta para a foto grande.
 * Sem JS, o link abre a foto normalmente.
 */
export default function gallery() {
    return {
        lightbox: null,

        init() {
            this.lightbox = new PhotoSwipeLightbox({
                gallery: this.$el,
                children: 'a[data-gallery-item]',
                pswpModule: () => import('photoswipe'),
                bgOpacity: 0.95,
            });

            this.lightbox.addFilter('itemData', (itemData) => {
                const thumbnail = itemData.element?.querySelector('img');

                if (!itemData.width && thumbnail) {
                    Object.assign(itemData, fullSize(thumbnail));
                }

                return itemData;
            });

            this.lightbox.init();
        },

        destroy() {
            this.lightbox?.destroy();
        },
    };
}
