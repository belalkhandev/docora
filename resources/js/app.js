import Alpine from 'alpinejs';
import booking from './booking';
import reviewForm from './review-form';
import datePicker from './date-picker';
import { areaPicker, dropdown } from './dropdown';
import { otpInput } from './otp';
import { apiForm } from './api-form';
import { passwordSteps } from './password-steps';
import { assistantWidget } from './assistant';
import { initAutoLocate } from './auto-locate';
import symptoms from './symptoms';
import doctorDeck from './doctor-deck';
import { initMotion, initScrollEffects } from './motion';
import { initViewMore } from './view-more';
import { initLazyFrames } from './lazy-frames';
import { overlay } from './overlay';

window.Alpine = Alpine;
Alpine.data('booking', booking);
Alpine.data('reviewForm', reviewForm);
Alpine.data('datePicker', datePicker);
Alpine.data('symptoms', symptoms);
Alpine.data('doctorDeck', doctorDeck);
Alpine.data('dropdown', dropdown);
Alpine.data('areaPicker', areaPicker);
Alpine.data('overlay', overlay);
Alpine.data('otpInput', otpInput);
Alpine.data('apiForm', apiForm);
Alpine.data('passwordSteps', passwordSteps);
Alpine.data('assistantWidget', assistantWidget);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initScrollEffects();
    initAutoLocate();
    initViewMore();
    initLazyFrames();
});
