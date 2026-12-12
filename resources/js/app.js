import { initSite } from './site';
import { initVoucherSummary } from './voucher-summary';
import { initAskChat } from './ask-chat';
import { initHeroShots } from './hero-shots';
import { initCopyLinks } from './copy-link';

document.documentElement.classList.remove('no-js');

document.addEventListener('DOMContentLoaded', () => {
    initSite();
    initVoucherSummary();
    initAskChat();
    initHeroShots();
    initCopyLinks();
});
