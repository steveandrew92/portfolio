import { initSite } from './site';
import { initCheckoutChat } from './checkout-chat';
import { initAskChat } from './ask-chat';
import { initHeroShots } from './hero-shots';
import { initCopyLinks } from './copy-link';

document.documentElement.classList.remove('no-js');

document.addEventListener('DOMContentLoaded', () => {
    initSite();
    initCheckoutChat();
    initAskChat();
    initHeroShots();
    initCopyLinks();
});
