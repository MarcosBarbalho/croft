import Alpine from 'alpinejs';
import siteNav from './components/site-nav';

Alpine.data('siteNav', siteNav);

window.Alpine = Alpine;
Alpine.start();
