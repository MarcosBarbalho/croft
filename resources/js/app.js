import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import beforeAfter from './components/before-after';
import carousel from './components/carousel';
import contactForm from './components/contact-form';
import dateField from './components/date-field';
import decorLine from './components/decor-line';
import formLogic from './components/form-logic';
import gallery from './components/gallery';
import siteNav from './components/site-nav';
import toc from './components/toc';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.data('beforeAfter', beforeAfter);
Alpine.data('carousel', carousel);
Alpine.data('contactForm', contactForm);
Alpine.data('formLogic', formLogic);
Alpine.data('dateField', dateField);
Alpine.data('decorLine', decorLine);
Alpine.data('gallery', gallery);
Alpine.data('siteNav', siteNav);
Alpine.data('toc', toc);

window.Alpine = Alpine;
Alpine.start();
