import { describe, expect, it } from 'vitest';

describe('test environment', () => {
    it('provides a DOM through jsdom', () => {
        document.body.innerHTML = '<p id="greeting">Olá</p>';

        expect(document.getElementById('greeting')?.textContent).toBe('Olá');
    });
});
