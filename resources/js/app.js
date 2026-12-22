import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import carousel from './components/carousel';
import contactForm from './components/contact-form';
import decorLine from './components/decor-line';
import gallery from './components/gallery';
import siteNav from './components/site-nav';
import toc from './components/toc';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.data('carousel', carousel);
Alpine.data('contactForm', contactForm);
Alpine.data('decorLine', decorLine);
Alpine.data('gallery', gallery);
Alpine.data('siteNav', siteNav);
Alpine.data('toc', toc);

window.Alpine = Alpine;
Alpine.start();
