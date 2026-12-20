import { describe, expect, it } from 'vitest';
import { anchorPoint, MIN_GAP, smoothPath, spacedPoints } from '../../resources/js/components/decor-line';

describe('decor line', () => {
    it('drops points closer than the minimum vertical gap, keeping both ends', () => {
        const points = [{ x: 0, y: 0 }, { x: 10, y: MIN_GAP / 2 }, { x: 20, y: MIN_GAP }, { x: 30, y: MIN_GAP * 2 }];

        expect(spacedPoints(points)).toEqual([points[0], points[2], points[3]]);
    });

    it('draws one cubic curve per segment through every point', () => {
        const path = smoothPath([{ x: 0, y: 0 }, { x: 100, y: 200 }, { x: 0, y: 400 }]);

        expect(path.startsWith('M 0 0')).toBe(true);
        expect(path.match(/ C /g)).toHaveLength(2);
        expect(path.endsWith('0 400')).toBe(true);
    });

    it('anchors on the requested side of an element', () => {
        const rect = { left: 0, right: 100, width: 100, top: 0, height: 50 };

        expect(anchorPoint(rect, 'left')).toEqual({ x: 8, y: 25 });
        expect(anchorPoint(rect, 'right')).toEqual({ x: 92, y: 25 });
        expect(anchorPoint(rect, 'center')).toEqual({ x: 50, y: 25 });
    });
});
