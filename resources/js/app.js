import { initSite } from './site';
import { initVoucherSummary } from './voucher-summary';
import { initAskChat } from './ask-chat';
import { initHeroShots } from './hero-shots';
import { initCopyLinks } from './copy-link';
import { initRedesign } from './redesign';

document.documentElement.classList.remove('no-js');
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', () => {
    initSite();
    initVoucherSummary();
    initAskChat();
    initHeroShots();
    initCopyLinks();
    initRedesign();
});
