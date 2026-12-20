import { describe, expect, it } from 'vitest';
import siteNav from '../../resources/js/components/site-nav';

describe('siteNav', () => {
    it('starts closed', () => {
        expect(siteNav().open).toBe(false);
    });

    it('toggles open and closed', () => {
        const nav = siteNav();

        nav.toggle();
        expect(nav.open).toBe(true);

        nav.toggle();
        expect(nav.open).toBe(false);
    });

    it('closes', () => {
        const nav = siteNav();
        nav.open = true;

        nav.close();
        expect(nav.open).toBe(false);
    });
});
