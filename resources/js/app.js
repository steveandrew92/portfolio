import { initSite } from './site';
import { initCheckoutChat } from './checkout-chat';

document.documentElement.classList.remove('no-js');

document.addEventListener('DOMContentLoaded', () => {
    initSite();
    initCheckoutChat();
});
