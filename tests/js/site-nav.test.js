import { describe, expect, it } from 'vitest';
import siteNav, { DESKTOP_MIN_WIDTH } from '../../resources/js/components/site-nav';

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

describe('siteNav.closeOnDesktop', () => {
    it('closes when the window reaches desktop width', () => {
        const nav = siteNav();
        nav.open = true;
        window.innerWidth = DESKTOP_MIN_WIDTH;

        nav.closeOnDesktop();
        expect(nav.open).toBe(false);
    });

    it('stays open on mobile widths', () => {
        const nav = siteNav();
        nav.open = true;
        window.innerWidth = DESKTOP_MIN_WIDTH - 1;

        nav.closeOnDesktop();
        expect(nav.open).toBe(true);
    });
});
