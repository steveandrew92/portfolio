import { initSite } from './site';
import { initCheckoutChat } from './checkout-chat';
import { initAskChat } from './ask-chat';

document.documentElement.classList.remove('no-js');

document.addEventListener('DOMContentLoaded', () => {
    initSite();
    initCheckoutChat();
    initAskChat();
});
