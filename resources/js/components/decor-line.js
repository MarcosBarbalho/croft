/** Distância vertical mínima entre pontos da curva: evita voltas fechadas. */
export const MIN_GAP = 180;

/**
 * Pontos espaçados pelo menos MIN_GAP na vertical (o primeiro e o último sempre ficam).
 *
 * @param {{x: number, y: number}[]} points em ordem vertical
 */
export function spacedPoints(points) {
    if (points.length < 3) {
        return points;
    }

    const last = points[points.length - 1];
    const kept = [points[0]];

    for (const point of points.slice(1, -1)) {
        if (point.y - kept[kept.length - 1].y >= MIN_GAP && last.y - point.y >= MIN_GAP) {
            kept.push(point);
        }
    }

    kept.push(last);

    return kept;
}

/**
 * Caminho SVG suave (Catmull-Rom convertido em Bézier, fator 1/6) passando por todos os pontos.
 *
 * @param {{x: number, y: number}[]} points
 */
export function smoothPath(points) {
    if (points.length < 2) {
        return '';
    }

    const at = (index) => points[Math.max(0, Math.min(points.length - 1, index))];
    const round = (value) => Math.round(value);
    let path = `M ${round(points[0].x)} ${round(points[0].y)}`;

    for (let i = 0; i < points.length - 1; i++) {
        const [p0, p1, p2, p3] = [at(i - 1), at(i), at(i + 1), at(i + 2)];
        const c1 = { x: p1.x + (p2.x - p0.x) / 6, y: p1.y + (p2.y - p0.y) / 6 };
        const c2 = { x: p2.x - (p3.x - p1.x) / 6, y: p2.y - (p3.y - p1.y) / 6 };

        path += ` C ${round(c1.x)} ${round(c1.y)}, ${round(c2.x)} ${round(c2.y)}, ${round(p2.x)} ${round(p2.y)}`;
    }

    return path;
}

/**
 * Ponto de ancoragem de um elemento marcado com data-line="left|center|right|after".
 *
 * @param {DOMRect} rect posição do elemento relativa ao container
 * @param {string} side
 */
export function anchorPoint(rect, side) {
    const x =
        {
            left: rect.left + rect.width * 0.08,
            right: rect.right - rect.width * 0.08,
            // Logo depois do elemento (fim da linha ao lado do título final).
            after: rect.right + 48,
        }[side] ?? rect.left + rect.width / 2;

    return { x, y: rect.top + rect.height / 2 };
}

/**
 * Linha decorativa do fundo: liga, de cima para baixo, os elementos com data-line.
 * Calculada ao carregar e quando o tamanho da página muda; não tem animação.
 */
export default function decorLine() {
    return {
        observer: null,

        init() {
            this.observer = new ResizeObserver(() => window.requestAnimationFrame(() => this.draw()));
            this.observer.observe(this.$el);
        },

        destroy() {
            this.observer?.disconnect();
        },

        draw() {
            const container = this.$el.getBoundingClientRect();
            const points = [...this.$el.querySelectorAll('[data-line]')]
                .map((element) => {
                    const rect = element.getBoundingClientRect();
                    const relative = new DOMRect(rect.left - container.left, rect.top - container.top, rect.width, rect.height);

                    return anchorPoint(relative, element.dataset.line);
                })
                .sort((a, b) => a.y - b.y);

            const line = spacedPoints(points);
            const end = line[line.length - 1];

            this.$refs.svg.setAttribute('viewBox', `0 0 ${container.width} ${container.height}`);
            this.$refs.path.setAttribute('d', smoothPath(line));
            this.$refs.dot.setAttribute('cx', end?.x ?? -10);
            this.$refs.dot.setAttribute('cy', end?.y ?? -10);
        },
    };
}
