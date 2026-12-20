import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import carousel from './components/carousel';
import decorLine from './components/decor-line';
import gallery from './components/gallery';
import siteNav from './components/site-nav';

Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.data('carousel', carousel);
Alpine.data('decorLine', decorLine);
Alpine.data('gallery', gallery);
Alpine.data('siteNav', siteNav);

window.Alpine = Alpine;
Alpine.start();
