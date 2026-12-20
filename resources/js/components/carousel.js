import EmblaCarousel from 'embla-carousel';
import Autoplay from 'embla-carousel-autoplay';
import Fade from 'embla-carousel-fade';

export const DEFAULT_INTERVAL = 6000;

/** Com "reduzir movimento" ligado no sistema não há troca automática (nem zoom, no CSS). */
export function prefersReducedMotion() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

/**
 * Carrossel em tela cheia da home (Embla): troca com fade, autoplay pausável,
 * setas, teclado e arraste. Slides fora de vista ficam inertes para leitores de tela.
 */
export default function carousel({ interval = DEFAULT_INTERVAL } = {}) {
    return {
        embla: null,
        index: 0,
        count: 0,
        playing: false,

        init() {
            const plugins = [Fade()];

            if (!prefersReducedMotion()) {
                plugins.push(Autoplay({ delay: interval, stopOnInteraction: false, stopOnFocusIn: true }));
            }

            this.embla = EmblaCarousel(this.$refs.viewport, { loop: true, duration: 30 }, plugins);
            this.count = this.embla.slideNodes().length;
            this.playing = Boolean(this.embla.plugins().autoplay?.isPlaying());

            this.embla.on('select', () => this.sync());
            this.embla.on('autoplay:play', () => (this.playing = true));
            this.embla.on('autoplay:stop', () => (this.playing = false));
            this.sync();
        },

        destroy() {
            this.embla?.destroy();
        },

        sync() {
            this.index = this.embla.selectedScrollSnap();
            this.embla.slideNodes().forEach((slide, i) => {
                slide.inert = i !== this.index;
                slide.classList.toggle('is-active', i === this.index);
            });
        },

        prev() {
            this.embla.scrollPrev();
        },

        next() {
            this.embla.scrollNext();
        },

        goTo(index) {
            this.embla.scrollTo(index);
        },

        toggle() {
            const autoplay = this.embla.plugins().autoplay;

            if (!autoplay) {
                return;
            }

            this.playing ? autoplay.stop() : autoplay.play();
        },

        /** "01" para o contador "01 / 05". */
        pad(number) {
            return String(number).padStart(2, '0');
        },
    };
}
