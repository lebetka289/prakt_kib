import './bootstrap';
import './schedule-calendar';
import './form-wizard';
import './list-filter';
import './kiber-toast-ajax';
import './smart-search';
import './input-masks';
import './pagination';
import './module-roulette';
import './realtime-parent-tools';

const body = document.body;
const drawer = document.querySelector('[data-mobile-nav-drawer]');
const openButton = document.querySelector('[data-mobile-nav-toggle]');
const closeButtons = document.querySelectorAll('[data-mobile-nav-close]');

if (drawer && openButton) {
    const closeMenu = () => {
        body.classList.remove('mobile-nav-open');
        body.style.overflow = '';
        openButton.setAttribute('aria-expanded', 'false');
    };
    const openMenu = () => {
        body.classList.add('mobile-nav-open');
        body.style.overflow = 'hidden';
        openButton.setAttribute('aria-expanded', 'true');
    };
    const toggleMenu = () => {
        if (body.classList.contains('mobile-nav-open')) {
            closeMenu();
            return;
        }
        openMenu();
    };

    openButton.addEventListener('click', toggleMenu);
    closeButtons.forEach((button) => button.addEventListener('click', closeMenu));

    drawer.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            closeMenu();
        }
    });
}
