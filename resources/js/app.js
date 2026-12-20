import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import siteNav from './components/site-nav';

Alpine.plugin(focus);
Alpine.data('siteNav', siteNav);

window.Alpine = Alpine;
Alpine.start();
