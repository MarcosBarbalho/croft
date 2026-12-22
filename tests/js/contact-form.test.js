import { describe, expect, it } from 'vitest';
import contactForm from '../../resources/js/components/contact-form';

describe('contactForm', () => {
    const forms = { residencial: 1, reforma: 2, outro: 1 };

    it('shows no form until a category is chosen', () => {
        expect(contactForm(null, forms).formId).toBeNull();
    });

    it('starts with the category from the link', () => {
        expect(contactForm('reforma', forms).formId).toBe(2);
    });

    it('switches the form and the url when choosing a category', () => {
        const component = contactForm(null, forms);

        component.choose('residencial');

        expect(component.formId).toBe(1);
        expect(new URL(window.location.href).searchParams.get('tipo')).toBe('residencial');
    });

    it('ignores unknown categories', () => {
        const component = contactForm('reforma', forms);

        component.choose('inexistente');

        expect(component.category).toBe('reforma');
    });
});
