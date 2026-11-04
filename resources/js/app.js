import Alpine from 'alpinejs';
import booking from './booking';
import { initAutoLocate } from './auto-locate';
import symptoms from './symptoms';
import { initMotion, initScrollEffects } from './motion';
import { initViewMore } from './view-more';

window.Alpine = Alpine;
Alpine.data('booking', booking);
Alpine.data('symptoms', symptoms);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initScrollEffects();
    initAutoLocate();
    initViewMore();
});
