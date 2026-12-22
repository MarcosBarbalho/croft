import { describe, expect, it } from 'vitest';
import beforeAfter, { clampPosition, START_POSITION } from '../../resources/js/components/before-after';

describe('before and after', () => {
    it('starts in the middle and becomes ready on init', () => {
        const component = beforeAfter();
        component.$watch = () => {};

        expect(component.position).toBe(START_POSITION);
        component.init();
        expect(component.ready).toBe(true);
    });

    it('keeps the position between 0 and 100', () => {
        expect(clampPosition(-5)).toBe(0);
        expect(clampPosition('140')).toBe(100);
        expect(clampPosition('30')).toBe(30);
        expect(clampPosition('abc')).toBe(START_POSITION);
    });
});
