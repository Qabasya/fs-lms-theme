/**
 * FS LMS Theme — фронт-интерактив (мобильное меню, FAQ-аккордеон и т.п.).
 *
 * Мобильное меню и FAQ-аккордеон обошлись без JS (нативный `core/navigation`
 * overlay и `<details>` соответственно, Фаза 3/4). Карусели на Splide —
 * Фаза 12.0/12.3/12.4 (главная v4, выпускники/вузы). Лид-формы
 * (`#hero-form`/`#signup`) — Фаза 14. Фильтр по классу на «Курсы» — Фаза
 * 16.5. Quick view каталога WooCommerce (Фаза 10.5) убран в Фазе 16.2 —
 * нового макета магазина эта функция не предусматривает.
 */

import { initFooterMaps } from './footer-maps.js';
import { initForms } from './forms.js';
import { initCourseFilter } from './course-filter.js';
import { initHeaderScroll } from './header-scroll.js';
import { initCardLinks } from './card-links.js';
import { initCouponAccordion } from './coupon-accordion.js';
import { initDetailsAccordion } from './details-accordion.js';

// Keep Splide out of the common bundle; only load it when a carousel exists.
// Explicit path also works when a cache plugin relocates the entry script.
if ( window.fsLmsTheme?.assetBaseUrl ) {
	__webpack_public_path__ = window.fsLmsTheme.assetBaseUrl;
}
if ( document.querySelector( '[data-fs-carousel], .fs-carousel' ) ) {
	import( /* webpackChunkName: 'theme-carousels' */ './carousels.js' ).then( ( { initCarousels } ) => initCarousels() );
}
initFooterMaps();
initForms();
initCourseFilter();
initHeaderScroll();
initCardLinks();
initCouponAccordion();
initDetailsAccordion();
