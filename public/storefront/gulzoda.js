import { translator } from './i18n.js';
import { checkoutSection, feedbackSection } from './forms.js';
import { deliverySection } from './delivery.js';
import { footerConcept, footerPreviewTools } from './footer-variants.js?v=meros-details-20261130';
import { photoCredits } from './photo-credits.js';
import { localURL as url, externalURL as external, telephoneURL } from './safe-urls.js';
import { imageAttributes } from './responsive-images.js';

const data = window.GULZODA_STOREFRONT;
const t = translator(data.locale);
const { products, categories, content, contact } = data;
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const imageMarkup = (src, options = {}) => Object.entries(imageAttributes(src, options)).map(([key,value]) => `${key}="${esc(value)}"`).join(' ');
const picture = (src, alt, cls = '', eager = false, options = {}) => `<img ${imageMarkup(src, {width:640,sizes:'(max-width: 600px) 50vw, (max-width: 900px) 33vw, 310px',...options})} alt="${esc(alt)}" class="${esc(cls)}" loading="${eager ? 'eager' : 'lazy'}" decoding="async"${options.priority === 'high' ? ' fetchpriority="high"' : ''}>`;
const asset = file => '/design/gulzoda/assets/' + file;
const currency = data.locale === 'en' ? 'UZS' : data.locale === 'ru' ? 'сум' : 'so‘m';
const moneyFormatter = new Intl.NumberFormat(data.locale === 'uz' ? 'uz-UZ' : data.locale === 'ru' ? 'ru-RU' : 'en-GB');
const money = n => moneyFormatter.format(Number(n) || 0) + ' ' + currency;
const productIndex = new Map(products.map(p => [String(p.id), p]));
const find = id => productIndex.get(String(id));
const paths = {
 search:'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>',
 heart:'<path d="M20.8 4.8a5.5 5.5 0 0 0-7.8 0L12 5.9l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.4a5.5 5.5 0 0 0 0-7.8Z"/>',
 bag:'<path d="M5 7h14l1 14H4L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>',menu:'<path d="M4 6h16M4 12h16M4 18h16"/>',
 close:'<path d="m6 6 12 12M18 6 6 18"/>',plus:'<path d="M12 5v14M5 12h14"/>',minus:'<path d="M5 12h14"/>',
 filter:'<path d="M3 4h18l-7 8v7l-4 2V12L3 4Z"/>',needle:'<path d="m5 20 12-15c2-2 5 0 3 3L5 20Z"/><path d="m16 7 2-2M5 20c-5-8 8-6 3-13"/>',
 flower:'<path d="M12 8C6-2 0 8 8 11c-10 5-1 14 4 5 5 9 14 0 4-5 8-3 2-13-4-3Z"/><circle cx="12" cy="12" r="2"/>',
 ruler:'<path d="m3 15 12-12 6 6L9 21 3 15Z"/><path d="m12 6 3 3M9 9l2 2M6 12l3 3"/>',
 package:'<path d="m3 7 9-5 9 5v11l-9 5-9-5V7Z"/><path d="m3 7 9 5 9-5M12 12v11M7 4l10 6"/>',
 chat:'<path d="M21 11a9 9 0 0 1-13 8l-5 2 1-5A9 9 0 1 1 21 11Z"/><path d="M8 10h8M8 14h5"/>',
 check:'<path d="m5 12 4 4 10-10"/>',chevron:'<path d="m9 5 7 7-7 7"/>',
 phone:'<path d="m5 3 4 5-2 3c2 3 3 4 6 6l3-2 5 4c-1 7-8 4-14-2S-2 4 5 3Z"/>',
 camera:'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
 pin:'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',download:'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>'
};
const icon = name => `<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">${paths[name] || paths.flower}</svg>`;
const read = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } };
const write = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* Session state remains usable. */ } };
const maxQuantity = p => p?.is_made_to_order ? 99 : Math.max(0, Math.min(99, p?.stock_quantity || 0));
const optionLabel = key => t(key === 'color' ? 'colour' : key);
const choiceGroups = p => Object.entries(p?.variant_options || {}).filter(([key,values]) => ['material','size','color','method'].includes(key) && Array.isArray(values) && values.length);
const normalizeChoices = choices => Object.fromEntries(Object.entries(choices && typeof choices === 'object' && !Array.isArray(choices) ? choices : {}).filter(([,value]) => typeof value === 'string').sort(([a],[b]) => a.localeCompare(b)));
const cartKey = row => JSON.stringify([String(row.id),normalizeChoices(row.options)]);
const validChoices = (p, choices = {}) => choiceGroups(p).length === Object.keys(choices).length && choiceGroups(p).every(([key,values]) => values.some(v => v.id === choices[key]));
const selectedLabels = (p, choices = {}) => choiceGroups(p).flatMap(([key,values]) => {const value = values.find(v => v.id === choices[key]);return value ? [{key,label:value.label}] : [];});
const productMaterials = p => [p.material,...(p.variant_options?.material || []).map(value => value.label)].filter(Boolean);
const searchableProduct = p => [p.name,p.description,p.material,p.color,p.category_name,p.sku,...choiceGroups(p).flatMap(([,values]) => values.map(value => value.label))].join(' ').toLocaleLowerCase(data.locale);
// Product data is immutable for this page; filtering should not rebuild its text index on every keypress.
const productSearchIndex = new Map(products.map(p => [p.id, searchableProduct(p)]));
const productMaterialIndex = new Map(products.map(p => [p.id, productMaterials(p)]));
function hydrateCart(rows) {
 const result = [];
 for (const raw of Array.isArray(rows) ? rows : []) {
  const p = find(raw?.id); if (!p?.can_order) continue;
  const row = {id:p.id,qty:Math.max(1,Math.floor(Number(raw.qty) || 1)),options:normalizeChoices(raw.options)};
  const remaining = maxQuantity(p)-result.filter(r => r.id === p.id).reduce((sum,r) => sum+r.qty,0);
  row.qty = Math.min(row.qty,remaining); if (row.qty < 1) continue;
  const existing = result.find(r => cartKey(r) === cartKey(row));
  if (existing) existing.qty += row.qty; else if (result.length < 50) result.push(row);
 }
 return result;
}
const storedCart = read('gulzoda-cart-v2', []);
const storedSaved = read('gulzoda-favorites-v2', []);
const params = new URLSearchParams(location.search);
const footerVariant = ['meros','nafis','imzo'].includes(params.get('footer')) ? params.get('footer') : null;
const state = {
 cart: hydrateCart(storedCart),
 favorites:new Set(Array.isArray(storedSaved) ? storedSaved.map(String).filter(find) : []),
 query:params.get('q') || '', category:categories.some(c => c.id === params.get('category')) ? params.get('category') : 'all',
 min:0, max:Infinity, material:'', availability:'', sort:'featured', onlySaved:false, filters:false,
 product:null, photo:0, editingCartKey:null, receipt:null, lastRequest:null, submitting:false
};
const button = (label, attrs = '', outline = false) => `<button class="button${outline ? ' outline' : ''}" ${attrs}>${label}</button>`;
const heading = (title, eyebrow = '', action = '') => `<div class="section-head"><div>${eyebrow ? `<p class="eyebrow">${esc(eyebrow)}</p>` : ''}<h2 class="section-heading">${esc(title)}</h2></div>${action}</div>`;
const brand = () => `<a class="brand brand-selected" href="#bosh-sahifa" aria-label="Gulzoda — ${esc(t('subtitle'))}"><img class="brand-logo" ${imageMarkup("/brand/gulzoda-logo.png",{width:128,sizes:"112px"})} alt="Gulzoda — ${esc(t('subtitle'))}" decoding="async"></a>`;
const nav = () => [['katalog','catalogue'],['maxsus-kashta','custom'],['ishlarimiz','works'],['atelye','atelier'],['aloqa','contact']].map(([id,key]) => `<a href="#${id}">${t(key)}</a>`).join('');
const options = (empty = true) => `${empty ? `<option value="">${t('all')}</option>` : ''}${categories.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}`;
const catLabel = id => categories.find(c => c.id === id)?.name || id;
const status = p => !p.can_order ? t('unavailable') : p.is_made_to_order ? t('madeToOrder') : t('ready');
const field = (label, input, full = false) => `<label class="field${full ? ' full' : ''}">${esc(label)}${input}</label>`;
const languageNames = {uz:'O‘zbekcha',ru:'Русский',en:'English'};
const languageFlag = locale => {
 const artwork = {
  uz:'<path fill="#1eb5d4" d="M0 0h28v7H0z"/><path fill="#fff" d="M0 7h28v6H0z"/><path fill="#38a765" d="M0 13h28v7H0z"/><path stroke="#cf3546" stroke-width=".7" d="M0 7h28M0 13h28"/><circle cx="5" cy="3.4" r="2.1" fill="#fff"/><circle cx="5.8" cy="3" r="1.8" fill="#1eb5d4"/><path fill="#fff" d="M9 1h1v1H9zm3 0h1v1h-1zm3 0h1v1h-1zM8 3h1v1H8zm3 0h1v1h-1zm3 0h1v1h-1zm3 0h1v1h-1zM7 5h1v1H7zm3 0h1v1h-1zm3 0h1v1h-1zm3 0h1v1h-1zm3 0h1v1h-1z"/>',
  ru:'<path fill="#fff" d="M0 0h28v7H0z"/><path fill="#3464ae" d="M0 7h28v6H0z"/><path fill="#d64b55" d="M0 13h28v7H0z"/>',
  en:'<path fill="#294677" d="M0 0h28v20H0z"/><path stroke="#fff" stroke-width="5" d="m0 0 28 20M28 0 0 20"/><path stroke="#cf4054" stroke-width="2" d="m0 0 28 20M28 0 0 20"/><path stroke="#fff" stroke-width="7" d="M14 0v20M0 10h28"/><path stroke="#cf4054" stroke-width="4" d="M14 0v20M0 10h28"/>'
 };
 return `<svg class="language-flag" viewBox="0 0 28 20" width="28" height="20" aria-hidden="true">${artwork[locale] || ''}</svg>`;
};
const languagePicker = () => `<details class="language-switcher" id="language-picker">
 <summary class="language-trigger" aria-label="${esc(t('language'))}: ${esc(languageNames[data.locale] || data.locales[data.locale])}">${languageFlag(data.locale)}<span>${esc(data.locale.toUpperCase())}</span><svg class="language-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg></summary>
 <nav class="language-options" aria-label="${esc(t('language'))}"><p class="language-options-label">${t('language')}</p>${Object.keys(data.locales).map(locale => `<a class="language-option" href="${esc(url(data.endpoints.language.replace('__locale__',locale)))}" lang="${esc(locale)}" hreflang="${esc(locale)}"${locale === data.locale ? ' aria-current="true"' : ''}>${languageFlag(locale)}<span>${esc(languageNames[locale] || data.locales[locale])}</span><span class="language-option-code" aria-hidden="true">${esc(locale.toUpperCase())}</span>${locale === data.locale ? icon('check') : ''}</a>`).join('')}</nav>
</details>`;
const header = () => `<a class="skip-link" href="#katalog">${t('catalogue')}</a><header class="site-header"><div class="wrap header-inner">${brand()}<nav class="main-nav" aria-label="${t('menu')}">${nav()}</nav><div class="header-actions"><button class="icon-btn desktop-search" data-search-focus aria-label="${t('search')}">${icon('search')}</button><button class="icon-btn" data-saved-only aria-label="${t('saved')}" aria-pressed="false">${icon('heart')}<span class="count" data-favorite-count hidden></span></button><button class="icon-btn" data-open-cart aria-label="${t('cart')}">${icon('bag')}<span class="count" data-cart-count hidden></span></button>${languagePicker()}<button class="icon-btn mobile-menu-btn" data-menu aria-label="${t('menu')}" aria-controls="mobile-nav" aria-expanded="false">${icon('menu')}</button></div></div><nav id="mobile-nav" class="mobile-menu" aria-label="${t('menu')}">${nav()}</nav></header>`;
const hero = () => `<section class="hero selected-hero" id="bosh-sahifa"><div class="wrap hero-grid"><div class="hero-copy"><p class="eyebrow">${esc(content.hero.eyebrow)}</p><h1>${esc(content.hero.title).replace('Liboslar va kashtali', 'Liboslar va<br>kashtali')}</h1><p class="description">${esc(content.hero.text)}</p><div class="hero-actions"><a class="button" href="${esc(/^#[\w-]+$/.test(content.hero.primary_link) ? content.hero.primary_link : '#katalog')}">${esc(content.hero.primary_label)} ${icon('chevron')}</a><a class="button outline" href="${esc(/^#[\w-]+$/.test(content.hero.secondary_link) ? content.hero.secondary_link : '#maxsus-kashta')}">${esc(content.hero.secondary_label)}</a></div></div><div class="hero-media">${url(content.hero.image) ? picture(content.hero.image, content.hero.title, 'hero-main-image', true, {width:1280,sizes:'(max-width: 800px) 100vw, 65vw',priority:'high'}) : `<span class="approved-hero-art" role="img" aria-label="Gulzoda"><span class="approved-hero-art__crop">${picture(asset('approved-atelier-reference.png'), '', '', true, {width:921,priority:'high'})}</span></span>`}</div></div></section>`;
const categoryTiles = () => `<section class="categories-section" aria-label="${t('category')}"><div class="wrap category-grid">${categories.map(c => `<button class="category-tile" data-filter-category="${c.id}">${picture(c.image, c.name, '', false, {width:320,sizes:'(max-width: 800px) 50vw, 240px'})}<span>${esc(c.name)} ${icon('chevron')}</span></button>`).join('')}</div></section>`;
const intro = () => `<section class="section atelier-section" id="atelye"><div class="wrap">${heading(t('about'), t('subtitle'))}<div class="intro-grid"><div class="intro-photos">${picture(content.about.image, content.about.image_note || content.about.title, 'large-photo', false, {width:640,sizes:'(max-width: 800px) 90vw, 560px'})}${picture(content.about.detail_image, t('craft'), 'detail-photo')}<span class="photo-label">${esc(content.about.image_note)}</span></div><div class="intro-copy"><p class="eyebrow">${esc(content.about.eyebrow)}</p><h3 class="section-heading">${esc(content.about.title)}</h3><p>${esc(content.about.text).replace(/\n/g, '<br>')}</p><div class="intro-points">${categories.slice(0,4).map(c => `<div><strong>${esc(c.name)}</strong><small>${esc(c.note)}</small></div>`).join('')}</div>${visible('craft_process') ? `<a class="text-link" href="#kashta-jarayoni">${t('craft')} →</a>` : ''}</div></div><div class="atelier-ribbon" aria-label="${t('gallery')}">${(visible('gallery') ? content.gallery : []).map(g => `<button data-zoom="${esc(url(g.image))}" data-caption="${esc(g.title)}">${picture(g.image,g.title)}<span>${esc(g.title)}</span></button>`).join('')}</div></div></section>`;
const craft = () => `<section class="section craft-section" id="kashta-jarayoni" aria-labelledby="craft-process-title"><div class="wrap"><div class="craft-layout"><div class="craft-title"><p class="eyebrow">GULZODA</p><h2 class="section-heading" id="craft-process-title" tabindex="-1">${t('craft')}</h2></div><div class="craft-steps">${content.craft_process.map((s,i) => `<article><span class="craft-number">0${i+1}</span><div><h3>${esc(s.title)}</h3><p>${esc(s.text)}</p></div></article>`).join('')}</div></div>${visible('craft_gallery') && content.craft_gallery?.length ? `<div class="craft-photos" aria-label="${t('craft')}">${content.craft_gallery.map(g => `<button class="craft-photo" data-zoom="${esc(url(g.image))}" data-caption="${esc(g.title)}">${picture(g.image,g.title)}<span>${esc(g.title)}</span></button>`).join('')}</div>` : ''}</div></section>`;
function card(p) {
 return `<article class="product-card" data-category="${esc(p.category)}"><div class="product-visual"><button class="product-open" data-product="${p.id}" aria-label="${esc(p.name)} — ${t('details')}">${picture(p.images[0],p.name)}</button><button class="icon-btn" data-favorite="${p.id}" aria-label="${t('save')}: ${esc(p.name)}" aria-pressed="${state.favorites.has(p.id)}">${icon('heart')}</button><span class="product-label">${status(p)}</span>${p.demo && data.flags.sample_prices ? `<span class="demo-badge">${t('sample')}</span>` : ''}</div><div class="product-info"><span class="product-category">${esc(p.category_name)}</span><h3 class="product-name"><button data-product="${p.id}">${esc(p.name)}</button></h3><span class="price">${money(p.price)}${p.old_price > p.price ? `<del>${money(p.old_price)}</del>` : ''}</span><div class="product-bottom"><button data-product="${p.id}">${t('details')} →</button><button class="add-button" data-add="${p.id}" aria-label="${t('add')}: ${esc(p.name)}" ${p.can_order ? '' : 'disabled'}>${icon('plus')}</button></div></div></article>`;
}
const portfolio = () => `<section class="section" id="ishlarimiz"><div class="wrap">${heading(t('works'),t('gallery'),`<a class="text-link" href="#katalog">${t('viewAll')} →</a>`)}${data.portfolio.some(p => p.external) ? `<p class="filter-note">${t('externalPortfolioNote')}</p>` : ''}<div class="gallery-grid">${data.portfolio.map(p => `<button class="gallery-item" data-zoom="${esc(p.image)}" data-caption="${esc(p.title)}">${picture(p.image,p.title)}<span>${esc(p.title)}</span></button>`).join('')}</div></div></section>`;
const featured = () => `<section class="section soft" id="tanlanganlar"><div class="wrap">${heading(t('selectedProducts'),t('collection'),`<a class="text-link" href="#katalog">${t('viewAll')} →</a>`)}<div class="product-grid">${products.filter(p => p.featured).slice(0,4).map(card).join('') || products.slice(0,4).map(card).join('')}</div></div></section>`;
const catalog = () => `<section class="section" id="katalog"><div class="wrap">${heading(t('catalogue'),t('collection'))}<div class="catalog-top"><label class="searchbox"><span class="sr-only">${t('search')}</span>${icon('search')}<input id="catalog-search" type="search" value="${esc(state.query)}" placeholder="${t('searchHint')}"></label><button class="button outline" data-filter-toggle aria-expanded="false" aria-controls="catalog-filters">${icon('filter')}${t('filters')}</button><button class="chip" data-saved-only aria-pressed="false">${icon('heart')}${t('saved')}</button><label class="select-wrap"><span class="sr-only">${t('sort')}</span><select id="catalog-sort">${['featured','cheapest','expensive','byName'].map(s => `<option value="${s}">${t(s)}</option>`).join('')}</select></label></div><div class="chips" id="category-filters"><button class="chip active" data-filter-category="all" aria-pressed="true">${t('all')}</button>${categories.map(c => `<button class="chip" data-filter-category="${c.id}" aria-pressed="false">${esc(c.name)}</button>`).join('')}</div><div class="catalog-meta"><strong id="result-count" aria-live="polite"></strong>${data.flags.sample_prices ? `<span>${t('samplePrices')}</span>` : ''}</div><div class="catalog-layout no-filter" id="catalog-layout"><aside class="filter-panel" id="catalog-filters" hidden><h3>${t('filters')}</h3><label>${t('minPrice')}<input id="price-min" type="number" min="0" step="10000" inputmode="numeric" placeholder="0"></label><label>${t('maxPrice')}<input id="price-max" type="number" min="0" step="10000" inputmode="numeric" placeholder="∞"></label><label>${t('material')}<select id="material-filter"><option value="">${t('allMaterials')}</option>${[...new Set(products.flatMap(productMaterials))].map(m => `<option>${esc(m)}</option>`).join('')}</select></label><label>${t('availability')}<select id="availability-filter"><option value="">${t('all')}</option><option value="ready">${t('ready')}</option><option value="custom">${t('madeToOrder')}</option></select></label>${button(t('reset'),'data-reset-filters',true)}</aside><div class="product-grid" id="catalog-grid"></div></div></div></section>`;
const process = () => `<section class="section soft" id="jarayon"><div class="wrap">${heading(t('steps'))}<div class="process-grid">${content.order_steps.map((s,i) => `<article class="process-step"><span class="step-icon">${icon(['flower','ruler','chat','needle'][i%4])}</span><h3>${esc(s.title)}</h3><p>${esc(s.text)}</p></article>`).join('')}</div></div></section>`;
const order = () => checkoutSection({t,heading,field,options,icon});
const reviews = () => feedbackSection({t,heading,field,options,icon,esc,data});
const custom = () => `<section class="section custom-section" id="maxsus-kashta"><div class="wrap">${heading(content.custom.title,content.custom.eyebrow)}<div class="service-pair"><article class="service-card"><div><h3>${t('custom')}</h3><p>${esc(content.custom.text)}</p><button class="text-link" data-custom-order>${esc(content.custom.button)} →</button></div>${picture(content.custom.image,content.custom.image_alt || content.custom.title)}</article><article class="service-card"><div><h3>${t('consultation')}</h3><p>${t('contactText')}</p><button class="text-link" data-consult>${t('sendRequest')} →</button></div>${picture(content.custom.consultation_image,content.custom.consultation_image_alt || t('consultation'))}</article></div></div></section>`;
const faq = () => `<section class="section faq-section" id="savollar" aria-labelledby="faq-title"><div class="wrap faq-grid">
 <div class="faq-introduction"><p class="eyebrow">GULZODA</p><h2 class="section-heading" id="faq-title">${t('faq')}</h2><p class="faq-lead">${t('faqIntroduction')}</p><div class="faq-help"><h3>${t('faqHelpTitle')}</h3><p>${t('faqHelpText')}</p><button class="button outline" type="button" data-consult>${t('consultation')}</button></div></div>
 <div class="faq-list">${content.faq.map((f,i) => `<details${i === 0 ? ' open' : ''}><summary><span class="faq-question">${esc(f.question)}</span><span class="faq-toggle" aria-hidden="true"></span></summary><div class="faq-answer">${String(f.answer).trim().split(/\r?\n\s*\r?\n/).map(paragraph => `<p>${esc(paragraph)}</p>`).join('')}</div></details>`).join('')}</div>
 </div></section>`;
function contactLink(kind, label, symbol, renderContent) {
 const target = kind === 'phone' ? (telephoneURL(contact.phone_url) || (/^\+?\d[\d\s()-]{7,25}$/.test(contact.phone || '') ? telephoneURL('tel:' + contact.phone.replace(/[^+\d]/g,'')) : '')) : external(contact[kind + '_url']);
 const liveBot = kind === 'telegram' && contact.telegram_is_bot === true;
 if (liveBot) label = 'Telegram bot';
 const inner = renderContent ? renderContent(label) : `${icon(symbol)}${esc(label)}`;
 return target && (!contact.demo || liveBot) ? `<a class="button outline" href="${esc(target)}" ${kind !== 'phone' ? 'target="_blank" rel="noopener noreferrer"' : ''}>${inner}</a>` : `<button class="button outline" type="button" data-demo-contact>${inner}</button>`;
}
const contacts = () => `<section class="section contact-section" id="aloqa"><div class="wrap">${heading(t('contactTitle'))}<div class="contact-strip">${brand()}<strong>Gulzoda ${t('atelier').toLowerCase()}</strong><div>${contact.telegram ? contactLink('telegram','Telegram','chat') : ''}${contact.instagram ? contactLink('instagram','Instagram','camera') : ''}${contact.phone ? contactLink('phone',t('call'),'phone') : ''}${contact.map ? `<a class="button outline" href="#xarita">${icon('pin')}${t('map')}</a>` : ''}</div></div>${contact.demo ? `<p class="test-caption">${t('sampleContact')}</p>` : ''}<div class="contact-map-grid${contact.map ? '' : ' without-map'}"><div class="visit-card"><p class="eyebrow">GULZODA</p><h3>${t('contactHeading')}</h3><p>${t('contactText')}</p>${contact.address ? `<div class="visit-detail">${icon('pin')}<div><strong>${t('address')}</strong><span>${esc(contact.address)}</span></div></div>` : ''}${contact.phone || contact.hours ? `<div class="visit-detail">${icon('phone')}<div><strong>${esc(contact.phone)}</strong><span>${esc(contact.hours)}</span></div></div>` : ''}<button class="button" data-consult>${t('consultation')}</button></div>${contact.map ? `<div class="map-panel" id="xarita"><iframe title="${esc(t('map') + ': ' + contact.address)}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" src="${esc(external(contact.map.embed_url))}"></iframe><div class="map-caption"><span>${contact.demo ? t('sampleMap') : contact.map.mode === 'search' ? t('mapAddressSearch') : esc(contact.address)}</span><a href="${esc(external(contact.map.url))}" target="_blank" rel="noopener noreferrer">${t('openMap')} &#8599;</a></div></div>` : ''}</div></div></section>`;
const delivery = () => deliverySection({t,icon,esc,content,visible});
const footer = () => (footerVariant ? footerPreviewTools({variant:footerVariant,locale:data.locale}) : '') + footerConcept({variant:footerVariant || 'meros',locale:data.locale,t,esc,icon,brand,categories,content,contact,contactLink,visible,flags:data.flags});
const closeButton = id => `<div class="dialog-controls"><button class="icon-btn dialog-close" data-close="${id}" aria-label="${t('close')}">${icon('close')}</button></div>`;
const photoCreditItem = credit => {
 const sourceURL = external(credit.sourceURL), licenseURL = external(credit.licenseURL);
 const title = sourceURL ? `<a href="${esc(sourceURL)}" target="_blank" rel="noopener noreferrer">${esc(credit.title)}</a>` : esc(credit.title);
 const attribution = esc([credit.author, credit.provider].filter(Boolean).join(' / '));
 const license = licenseURL ? `<a href="${esc(licenseURL)}" target="_blank" rel="noopener noreferrer">${esc(credit.license)}</a>` : esc(credit.license);
 return `<li>${title}<br><span>${attribution}</span>${license ? ` · ${license}` : ''}</li>`;
};
const dialogs = () => `<dialog class="dialog" id="product-dialog" aria-label="${t('details')}">${closeButton('product-dialog')}<div id="product-detail"></div></dialog><dialog class="dialog drawer" id="cart-dialog" aria-labelledby="cart-title">${closeButton('cart-dialog')}<h2 id="cart-title">${t('cart')}</h2><div data-cart-list></div><div class="cart-total"><span>${t('total')}</span><strong data-cart-total></strong></div>${button(t('checkout'),'data-order-jump')}<p class="filter-note">${t('orderNotice')}</p></dialog><dialog class="dialog lightbox" id="lightbox" aria-label="${t('photo')}">${closeButton('lightbox')}<figure><img id="lightbox-image" alt=""><figcaption id="lightbox-caption"></figcaption></figure></dialog><dialog class="dialog source-dialog" id="sources-dialog" aria-labelledby="sources-title">${closeButton('sources-dialog')}<h2 id="sources-title">${t('sources')}</h2><p>${t('imageCredits')}</p><ul>${photoCredits.map(photoCreditItem).join('')}</ul><p><a href="/design/gulzoda/assets/sources.json" target="_blank" rel="noopener noreferrer">${t('sourceManifest')}</a></p></dialog><dialog class="dialog source-dialog" id="contact-demo-dialog" aria-labelledby="contact-demo-title">${closeButton('contact-demo-dialog')}<h2 id="contact-demo-title">${t('demoContactTitle')}</h2><div class="demo-contact-list"><p><strong>${t('phone')}</strong><span>${esc(contact.phone)}</span></p><p><strong>Telegram</strong><span>${esc(contact.telegram)}</span></p><p><strong>Instagram</strong><span>${esc(contact.instagram)}</span></p></div><p>${t('demoContactText')}</p>${button(t('consultation'),'data-consult')}</dialog><div class="toast" id="toast" hidden role="status" aria-live="polite"></div>`;
const visible = key => data.visibility?.[key] !== false;
const section = (key, render) => visible(key) ? render() : '';
const group = (id, html) => `<div class="page-group" data-page-group="${id}">${html}</div>`;
$('#app').innerHTML = header() + '<main>' + group(1,section('hero',hero)+categoryTiles()) + group(2,section('about',intro)+section('craft_process',craft)) + group(3,section('portfolio',portfolio)) + group(4,section('featured',featured)+section('catalog',catalog)) + group(5,section('order_steps',process)) + group(6,section('custom',custom)+section('faq',faq)) + group(7,section('contact',contacts)+section('order',order)+section('delivery',delivery)+section('reviews',reviews)) + '</main>' + section('footer',footer) + dialogs();

let toastTimer;
function toast(message) { const el = $('#toast'); el.textContent = message; el.hidden = false; clearTimeout(toastTimer); toastTimer = setTimeout(() => el.hidden = true, 3200); }
function showDialog(id) { const el = $('#' + id); if (!el.open) el.showModal(); }
function closeDialog(id) { $('#' + id)?.close(); }
function setMobileMenu(open, restoreFocus = false) {
 const menu = $('#mobile-nav'), trigger = $('[data-menu]');
 trigger.setAttribute('aria-expanded',String(open));
 menu.classList.toggle('open',open);
 menu.inert = !open;
 if (open) $('#language-picker').open = false;
 if (!open && restoreFocus) trigger.focus({preventScroll:true});
}
function measureHeader() {
 // Exclude the expanded menu so it cannot change its own available height.
 const header = $('.site-header');
 const height = $('.header-inner').getBoundingClientRect().height + parseFloat(getComputedStyle(header).borderBottomWidth);
 document.documentElement.style.setProperty('--storefront-header-height',`${Math.ceil(height)}px`);
}
measureHeader();
new ResizeObserver(measureHeader).observe($('.header-inner'));
const desktopNavigation = matchMedia('(min-width: 1024px)');
desktopNavigation.addEventListener('change',() => setMobileMenu(false));
setMobileMenu(false);
function scrollTo(id) { $('#' + id)?.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block:'start'}); }
function openCraftProcess(animate = true) {
 const target = document.getElementById('kashta-jarayoni');
 if (!target) return false;
 const headerHeight = $('.site-header').getBoundingClientRect().height;
 const top = Math.max(0,target.getBoundingClientRect().top + window.scrollY - headerHeight - 16);
 if (location.hash !== '#kashta-jarayoni') history.pushState(null,'','#kashta-jarayoni');
 window.scrollTo({top,behavior:animate && !matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'instant'});
 $('#craft-process-title')?.focus({preventScroll:true});
 return true;
}
function updateCatalog() {
if (!$('#catalog-grid')) return;
 const query = state.query.toLocaleLowerCase(data.locale).trim();
 const list = products.filter(p => (state.category === 'all' || p.category === state.category) && (!state.onlySaved || state.favorites.has(p.id)) && p.price >= state.min && p.price <= state.max && (!state.material || productMaterialIndex.get(p.id).includes(state.material)) && (!state.availability || (state.availability === 'custom' ? p.is_made_to_order : p.can_order && !p.is_made_to_order)) && (!query || productSearchIndex.get(p.id).includes(query)));
 if (state.sort === 'cheapest') list.sort((a,b) => a.price-b.price);
 else if (state.sort === 'expensive') list.sort((a,b) => b.price-a.price);
 else if (state.sort === 'byName') list.sort((a,b) => a.name.localeCompare(b.name,data.locale));
 else list.sort((a,b) => Number(b.featured)-Number(a.featured));
 $('#catalog-grid').innerHTML = list.map(card).join('') || `<div class="empty-state"><h3>${t('noProducts')}</h3><p>${t('tryFilters')}</p>${button(t('reset'),'data-reset-filters',true)}</div>`;
 $('#result-count').textContent = `${list.length} ${t('results')}`;
 $$('#category-filters [data-filter-category]').forEach(el => { const active = el.dataset.filterCategory === state.category; el.classList.toggle('active',active); el.setAttribute('aria-pressed',String(active)); });
 $$('[data-saved-only]').forEach(el => {el.classList.toggle('active',state.onlySaved);el.setAttribute('aria-pressed',String(state.onlySaved));});
 const u = new URL(location.href); ['q','category'].forEach(k => u.searchParams.delete(k));
 if (state.query) u.searchParams.set('q',state.query); if (state.category !== 'all') u.searchParams.set('category',state.category);
 history.replaceState(null,'',u);
}
function resetFilters() {
 Object.assign(state,{query:'',category:'all',min:0,max:Infinity,material:'',availability:'',sort:'featured',onlySaved:false});
 $('#catalog-search').value = ''; $('#catalog-sort').value = 'featured'; ['price-min','price-max','material-filter','availability-filter'].forEach(id => $('#'+id).value = ''); updateCatalog();
}
function updateCart() {
 write('gulzoda-cart-v2',state.cart); write('gulzoda-favorites-v2',[...state.favorites]);
 const quantity = state.cart.reduce((sum,r) => sum+r.qty,0);
 $$('[data-cart-count]').forEach(el => {el.textContent = quantity;el.hidden = !quantity;});
 $$('[data-favorite-count]').forEach(el => {el.textContent = state.favorites.size;el.hidden = !state.favorites.size;});
 $$('[data-favorite]').forEach(el => el.setAttribute('aria-pressed',String(state.favorites.has(el.dataset.favorite))));
 $$('[data-cart-total]').forEach(el => el.textContent = money(state.cart.reduce((sum,r) => sum+find(r.id).price*r.qty,0)));
 $$('[data-cart-list]').forEach(el => el.innerHTML = state.cart.map(r => {
  const p = find(r.id), key = esc(cartKey(r)), valid = validChoices(p,r.options);
  const totalQuantity = state.cart.filter(item => item.id === p.id).reduce((sum,item) => sum+item.qty,0);
  return `<div class="cart-row" data-cart-row="${key}">${picture(p.images[0],p.name,'',false,{width:128,sizes:'62px'})}<div><button class="cart-product-name" data-product="${p.id}">${esc(p.name)}</button><small>${money(p.price)}</small>${selectedLabels(p,r.options).length ? `<p class="cart-options">${selectedLabels(p,r.options).map(v => `<span>${esc(optionLabel(v.key))}: ${esc(v.label)}</span>`).join('')}</p>` : ''}${!valid ? `<p class="cart-options-warning">${t('reviewOptions')}</p>` : ''}${choiceGroups(p).length || !valid ? `<button type="button" class="cart-edit-options" data-edit-cart="${key}">${t('editOptions')}</button>` : ''}<div class="quantity"><button data-qty="${key}" data-change="-1" aria-label="${t('decrease')}">${icon('minus')}</button><span>${r.qty}</span><button data-qty="${key}" data-change="1" aria-label="${t('increase')}" ${totalQuantity >= maxQuantity(p) ? 'disabled' : ''}>${icon('plus')}</button></div></div><div class="cart-row-end"><strong>${money(p.price*r.qty)}</strong><button class="remove-item" data-remove="${key}" aria-label="${t('remove')}: ${esc(p.name)}">${icon('close')}</button></div></div>`;
 }).join('') || `<div class="cart-empty">${icon('bag')}<p>${t('emptyCart')}</p><a class="text-link" href="#katalog" data-catalog-jump>${t('catalogue')} →</a></div>`);
 updateDetailCartAction();
}
function detailChoices() {
 return normalizeChoices(Object.fromEntries($$('#product-detail input[data-option-group]:checked').map(input => [input.dataset.optionGroup,input.value])));
}
function detailCartRow() {
 if (!state.product) return null;
 const key = cartKey({id:state.product.id,options:detailChoices()});
 return state.cart.find(row => cartKey(row) === key) || null;
}
function updateDetailCartAction() {
 const removeButton = $('#product-detail [data-detail-remove]');if (!removeButton) return;
 const row = detailCartRow();removeButton.hidden = !row;
 const status = $('#product-detail [data-detail-cart-status]');
 status.hidden = !row;status.textContent = row ? t('selectionInCart').replace('{count}',String(row.qty)) : '';
}
function removeDetailCartItem() {
 if (state.submitting) return toast(t('sending'));
 const row = detailCartRow();if (!row) return updateDetailCartAction();
 const key = cartKey(row);
 state.cart = state.cart.filter(item => cartKey(item) !== key);
 if (state.editingCartKey === key) {
  state.editingCartKey = null;$('#product-detail [data-detail-add-label]').textContent = t('add');
 }
 updateCart();toast(t('removedFromCart'));
 const status = $('#product-detail [data-detail-cart-status]');status.hidden = false;status.textContent = t('removedFromCart');
 $('#product-detail [data-configured]').focus({preventScroll:true});
}
function updateSelection() {
 const p = state.product; if (!p) return;
 const choices = detailChoices();
 $$('#product-detail [data-option-fieldset]').forEach(group => {
  const key = group.dataset.optionFieldset, selected = selectedLabels(p,choices).find(v => v.key === key);
  $('[data-choice-label]',group).textContent = selected?.label || t('chooseOption');
  if (selected) {group.classList.remove('option-missing');group.removeAttribute('aria-invalid');}
 });
 const summary = $('#product-detail [data-selection-summary]');
 if (summary) summary.textContent = selectedLabels(p,choices).map(v => v.label).join(' / ') || t('selectOptions');
 if (validChoices(p,choices)) $('#option-errors').hidden = true;
 updateDetailCartAction();
}
function requireChoices(p, choices) {
 if (validChoices(p,choices)) return true;
 const error = $('#option-errors'); error.hidden = false;
 $$('#product-detail [data-option-fieldset]').forEach(group => {
  const invalid = !choices[group.dataset.optionFieldset];
  group.classList.toggle('option-missing',invalid);
  if (invalid) group.setAttribute('aria-invalid','true');
 });
 $('#product-detail .option-missing input')?.focus({preventScroll:true});
 error.scrollIntoView({block:'nearest'});
 return false;
}
function add(id, configured = false) {
 if (state.submitting) return toast(t('sending'));
 const p = find(id); if (!p?.can_order) return;
 if (choiceGroups(p).length && !configured) {productDetail(id);return;}
 const choices = configured ? detailChoices() : {};
 if (!requireChoices(p,choices)) return;
 const editing = configured ? state.cart.find(r => cartKey(r) === state.editingCartKey && r.id === p.id) : null;
 const qty = editing?.qty || 1;
 const others = state.cart.filter(r => r !== editing);
 if (others.filter(r => r.id === p.id).reduce((sum,r) => sum+r.qty,0)+qty > maxQuantity(p)) return toast(t('quantityLimit'));
 const candidate = {id:p.id,qty,options:choices};
 const row = others.find(r => cartKey(r) === cartKey(candidate));
 if (!row && others.length >= 50) return toast(t('cartFull'));
 if (row) row.qty += qty; else others.push(candidate);
 state.cart = others;state.editingCartKey = null;updateCart();toast(t('added'));
 const addLabel = $('#product-detail [data-detail-add-label]');if (addLabel) addLabel.textContent = t('add');
}
function productOptions(p, choices) {
 const groups = choiceGroups(p); if (!groups.length) return '';
 return `<div class="product-options"><div class="options-heading"><h3>${t('personalize')}</h3><p>${t('optionsHint')}</p></div>${groups.map(([key,values]) => `<fieldset class="option-group" data-option-fieldset="${key}" aria-describedby="option-errors"><legend>${esc(optionLabel(key))}<span data-choice-label>${esc(values.find(v => v.id === choices[key])?.label || t('chooseOption'))}</span></legend><div class="option-values${key === 'color' ? ' color-values' : ''}">${values.map((value,i) => `<label class="product-option"><input type="radio" name="product-option-${key}" data-option-group="${key}" value="${esc(value.id)}"${choices[key] === value.id ? ' checked' : ''}><span>${key === 'color' && /^#[0-9a-f]{6}$/i.test(value.swatch || '') ? `<i class="option-swatch" style="--swatch:${value.swatch}" aria-hidden="true"></i>` : ''}${esc(value.label)}<svg class="option-check" viewBox="0 0 16 16" aria-hidden="true"><path d="m3 8 3 3 7-7"/></svg></span></label>`).join('')}</div></fieldset>`).join('')}<p id="option-errors" class="option-errors" role="alert" hidden>${t('missingOptions')}</p><div class="variant-summary"><span>${t('yourSelection')}</span><p data-selection-summary>${esc(selectedLabels(p,choices).map(v => v.label).join(' / ') || t('selectOptions'))}</p></div></div>`;
}
function productDetail(id, cartRow = null) {
 if (state.submitting) return toast(t('sending'));
 const p = find(id); if (!p) return;
 state.product = p; state.photo = 0;state.editingCartKey = cartRow ? cartKey(cartRow) : null;
 const cartRows = state.cart.filter(row => row.id === p.id);
 const choices = (cartRow || (cartRows.length === 1 ? cartRows[0] : null))?.options || {};
 const groupKeys = choiceGroups(p).map(([key]) => key);
 const specs = [['material',p.material],['size',p.size],['color',p.color],['method',p.method]].filter(([key,value]) => value && !groupKeys.includes(key));
 $('#product-detail').innerHTML = `<div class="product-detail"><div class="detail-photography"><div class="detail-image-area"><button class="detail-image-zoom" data-product-zoom aria-label="${t('enlarge')}">${picture(p.images[0],p.name,'detail-main-photo',true,{width:1280,sizes:'(max-width: 800px) 90vw, 500px'})}</button>${p.images.length > 1 ? `<button class="detail-nav prev" data-photo="-1" aria-label="${t('previous')}">${icon('chevron')}</button><button class="detail-nav next" data-photo="1" aria-label="${t('next')}">${icon('chevron')}</button>` : ''}<span class="photo-count">1 / ${p.images.length}</span></div><div class="detail-thumbnails">${p.images.map((src,i) => `<button data-photo-index="${i}" class="${i === 0 ? 'active' : ''}" aria-label="${t('photo')} ${i+1}">${picture(src,p.name,'',false,{width:128,sizes:'66px'})}</button>`).join('')}</div><p class="detail-sku">${t('sku')}: ${esc(p.sku)}</p>${p.external ? `<p class="detail-sku">${t('externalPhotoSample')} · <button type="button" class="text-link" data-open-sources>${t('viewPhotoSource')}</button></p>` : ''}</div><div class="detail-copy"><p class="eyebrow">${esc(p.category_name)}</p><h2>${esc(p.name)}</h2><p class="price">${money(p.price)}</p>${p.demo && data.flags.sample_prices ? `<p class="test-caption">${t('samplePrices')}</p>` : ''}<p class="detail-description">${esc(p.description)}</p>${productOptions(p,choices)}${specs.length ? `<dl class="detail-spec">${specs.map(([key,value]) => `<div><dt>${esc(optionLabel(key))}</dt><dd>${esc(value)}</dd></div>`).join('')}</dl>` : ''}<div class="detail-order-info"><div>${icon('needle')}<span>${t('availability')}<strong>${status(p)}</strong></span></div><div>${icon('package')}<span>${t('leadTime')}<strong>${esc(p.lead_time || t('timingConfirmed'))}</strong></span></div></div>${p.story ? `<h3>${t('story')}</h3><p>${esc(p.story)}</p>` : ''}<div class="detail-actions">${button(`${icon('bag')}<span data-detail-add-label>${t(cartRow ? 'saveOptions' : 'add')}</span>`,`type="button" data-add="${p.id}" data-configured ${p.can_order ? '' : 'disabled'}`)}</div>${p.custom_order_available ? `<p class="custom-options-help">${t('customSizeHelp')} <button type="button" data-custom-product="${p.id}">${t('discussCustom')}</button></p>` : ''}</div></div>`;
 const actions = $('#product-detail .detail-actions');
 actions.insertAdjacentHTML('beforeend',button(`${icon('close')}<span>${t('removeFromCart')}</span>`,'type="button" data-detail-remove hidden',true));
 actions.insertAdjacentHTML('beforebegin','<p class="detail-cart-status" data-detail-cart-status role="status" hidden></p>');
 updateDetailCartAction();
 closeDialog('cart-dialog'); showDialog('product-dialog');
 $('#product-dialog').scrollTop = 0;
}
function changePhoto(index) {
 const p = state.product; if (!p) return; state.photo = (index+p.images.length)%p.images.length;
 const image = $('.detail-main-photo');
 const attributes = imageAttributes(p.images[state.photo],{width:1280,sizes:'(max-width: 800px) 90vw, 500px'});
 for (const name of ['srcset','sizes','width','height']) image.removeAttribute(name);
 for (const name of ['width','height','sizes','srcset','src']) if (attributes[name] !== undefined) image.setAttribute(name,String(attributes[name]));
 $('.photo-count').textContent = `${state.photo+1} / ${p.images.length}`;
 $$('[data-photo-index]').forEach(el => el.classList.toggle('active',Number(el.dataset.photoIndex) === state.photo));
}
function zoom(src, caption) { if (!url(src)) return; $('#lightbox-image').src = src; $('#lightbox-image').alt = caption; $('#lightbox-caption').textContent = caption; showDialog('lightbox'); }
function chooseOrder(type, product = null) {
 if (state.submitting || !$('#order-form')) return toast(t(state.submitting ? 'sending' : 'contactText'));
 const choices = product && state.product?.id === product.id ? selectedLabels(product,detailChoices()) : [];
 const selected = product ? ['material','size','color','method'].map(key => choices.find(value => value.key === key) || {key,label:product[key]}).filter(value => value.label) : [];
 ['cart-dialog','product-dialog','contact-demo-dialog'].forEach(closeDialog);
 $('#order-type').value = type; updateOrderType();
 if (product) {
  $('#order-form [name=category]').value = product.category;
  ['material','size','color'].forEach(key => {$('#order-form [name='+key+']').value = selected.find(value => value.key === key)?.label || '';});
  $('#order-form [name=notes]').value = [`${product.name} (${product.sku})`,...selected.map(value => `${optionLabel(value.key)}: ${value.label}`),''].join('\n');
 }
 scrollTo('buyurtma'); $('#order-form [name=customer_name]').focus({preventScroll:true});
}
function updateOrderType() {
 if (!$('#order-type')) return;
 const type = $('#order-type').value, catalogMode = type === 'catalog', customMode = type === 'custom';
 $('#buyurtma').dataset.orderMode = type;
 $('#custom-fields').hidden = !customMode;
 $$('input,select,textarea,button', $('#custom-fields')).forEach(el => el.disabled = !customMode);
 const address = $('#order-form [name=address]'); address.disabled = type !== 'catalog'; address.closest('label').hidden = type !== 'catalog';
 $('#delivery-fields').hidden = !catalogMode;
 $('[data-catalog-summary]').hidden = !catalogMode;$('[data-inquiry-summary]').hidden = catalogMode;
 $('#checkout-title').textContent = t(catalogMode ? 'orderTitle' : customMode ? 'customOrder' : 'consultation');
 $('[data-order-section-description]').textContent = t(catalogMode ? 'checkoutIntro' : customMode ? 'inquiryDescription' : 'consultationDescription');
 $('[data-order-form-title]').textContent = t(catalogMode ? 'checkoutFormTitle' : customMode ? 'inquiryDetails' : 'consultation');
 $('[data-order-form-description]').textContent = t(catalogMode ? 'checkoutFormDescription' : customMode ? 'inquiryDescription' : 'consultationDescription');
 $('[data-inquiry-title]').textContent = t(customMode ? 'customOrder' : 'consultation');
 $('[data-inquiry-description]').textContent = t(customMode ? 'inquiryDescription' : 'consultationDescription');
 $('[data-order-notes-label]').textContent = t(catalogMode ? 'orderNoteLabel' : customMode ? 'notes' : 'consultationNotes');
 $('#order-form [name=notes]').placeholder = t(catalogMode ? 'orderNoteHint' : 'notesHint');
 $('#order-form [name=notes]').maxLength = type === 'catalog' ? 2000 : 5000;
 $('#order-form [name=notes]').required = type === 'custom';
 $('#order-form [type=submit]').textContent = t(type === 'catalog' ? 'sendOrder' : 'sendRequest');
}
function updateReviewRating() {
 const form = $('#review-form');if (!form) return;
 const rating = Number($('[name=rating]:checked',form)?.value || 5);
 $$('.rating-star',form).forEach(label => label.classList.toggle('is-active',Number($('input',label).value) <= rating));
 $('[data-rating-value]',form).textContent = `${rating} / 5 — ${t('rating'+rating)}`;
}
function showErrors(form, id, messages) {
 const box = $('#'+id); box.hidden = !messages.length;
 box.innerHTML = messages.length ? `<strong>${t('fixFields')}</strong><ul>${messages.map(m => `<li>${esc(m)}</li>`).join('')}</ul>` : '';
 if (messages.length) box.scrollIntoView({block:'nearest'});
}
function phoneValue(form) {
 const el = $('[name=phone]',form); let digits = el.value.replace(/\D/g,''); if (digits.length === 9) digits = '998'+digits;
 if (!/^998\d{9}$/.test(digits)) { el.setCustomValidity(t('phoneInvalid')); el.reportValidity(); return null; }
 el.setCustomValidity(''); return '+'+digits;
}
async function post(endpoint, payload, multipart = false) {
 const abort = new AbortController(); const timeout = setTimeout(() => abort.abort(),30000);
 try {
  const target = url(endpoint); if (!target) throw new Error(t('error'));
  const response = await fetch(target,{method:'POST',credentials:'same-origin',redirect:'error',signal:abort.signal,headers:{'Accept':'application/json','X-CSRF-TOKEN':$('meta[name=csrf-token]').content,...(!multipart ? {'Content-Type':'application/json'} : {})},body:multipart ? payload : JSON.stringify(payload)});
  const result = await response.json().catch(() => ({}));
  if (!response.ok) { const error = new Error(response.status === 419 ? t('sessionExpired') : response.status === 429 ? t('rateLimit') : t('error')); error.messages = response.status === 422 ? Object.values(result.errors || {}).flat() : [error.message]; throw error; }
  return result;
 } catch (error) { if (!error.messages) error.messages = [t('networkError')]; throw error; }
 finally { clearTimeout(timeout); }
}
function requestSignature(signature) {
 try {
  const payload = JSON.parse(signature);
  if (Array.isArray(payload.items)) payload.items = payload.items.map(item => {
   const result = {...item};
   if (Object.keys(result.options || {}).length) result.options = normalizeChoices(result.options); else delete result.options;
   return result;
  }).sort((a,b) => cartKey(a).localeCompare(cartKey(b)));
  return JSON.stringify(payload);
 } catch {return signature;}
}
function requestId(signature) {
 signature = requestSignature(signature);
 if (!state.lastRequest) {try {state.lastRequest = JSON.parse(sessionStorage.getItem('gulzoda-request-v1'));} catch {}}
 if (!state.lastRequest || requestSignature(state.lastRequest.signature) !== signature) state.lastRequest = {signature,id:crypto.randomUUID()};
 try {sessionStorage.setItem('gulzoda-request-v1',JSON.stringify(state.lastRequest));} catch {}
 return state.lastRequest.id;
}
$('#order-form')?.addEventListener('submit',async event => {
 event.preventDefault(); const form = event.currentTarget; const submit = $('[type=submit]',form); if (submit.disabled) return;
 showErrors(form,'order-errors',[]); $('#order-success').hidden = true;
 const phone = phoneValue(form); if (!phone) return;
 const fd = new FormData(form); const type = fd.get('type');
 if (type === 'catalog' && !state.cart.length) return showErrors(form,'order-errors',[t('needCart')]);
 if (type === 'catalog') {
  const invalid = state.cart.find(row => !validChoices(find(row.id),row.options));
  if (invalid) {showErrors(form,'order-errors',[t('missingOptions')]);productDetail(invalid.id,invalid);requireChoices(find(invalid.id),detailChoices());return;}
 }
 const sample = fd.get('sample_image');
 if (type !== 'catalog' && sample?.size > 5*1024*1024) return showErrors(form,'order-errors',[t('imageTooLarge')]);
 const submittedCart = state.cart.map(r => ({...r,options:{...r.options}}));
 const payload = {customer_name:String(fd.get('customer_name')).trim(),phone,telegram:String(fd.get('telegram') || '').trim(),address:String(fd.get('address') || '').trim(),notes:String(fd.get('notes') || '').trim()};
 let body, endpoint, multipart = false;
 if (type === 'catalog') { payload.items = submittedCart.map(r => ({id:r.id,quantity:r.qty,...(Object.keys(r.options).length ? {options:normalizeChoices(r.options)} : {})})).sort((a,b) => cartKey(a).localeCompare(cartKey(b))); payload.client_request_id = requestId(JSON.stringify(payload)); body = payload; endpoint = data.endpoints.orders; }
 else {
  const values = {...payload,type,...Object.fromEntries(['category','size','color','material','budget'].map(k => [k,String(fd.get(k) || '').trim()]))};
  delete values.address; values.client_request_id = requestId(JSON.stringify({...values,sample:sample?.size ? [sample.name,sample.size,sample.lastModified] : null}));
  body = new FormData(); Object.entries(values).forEach(([key,value]) => {if (value !== '') body.append(key,value);});
  if (sample?.size) body.append('sample_image',sample); endpoint = data.endpoints.custom_orders; multipart = true;
 }
 state.submitting = true;
 const controls = $$('input,select,textarea,button',form); controls.forEach(el => el.disabled = true);
 submit.textContent = t('sending'); form.setAttribute('aria-busy','true');
 try {
  const result = await post(endpoint,body,multipart); if (!result.order_number) throw new Error(t('error'));
  state.receipt = {...payload,...(multipart ? Object.fromEntries([...body.entries()].filter(([k]) => k !== 'sample_image')) : {}),type,number:result.order_number,total:result.total_amount,items:type === 'catalog' ? (result.items || submittedCart.map(r => ({name:find(r.id).name,quantity:r.qty,price:find(r.id).price}))) : []};
  if (type === 'catalog') {state.cart = [];updateCart();} state.lastRequest = null;try {sessionStorage.removeItem('gulzoda-request-v1');} catch {}
  const box = $('#order-success'); box.innerHTML = `<strong>${t(type === 'catalog' ? 'received' : 'requestReceived')}</strong><p>${t('number')}: <b>${esc(result.order_number)}</b>${type === 'catalog' ? ` · ${money(result.total_amount)}` : ''}</p><p>${t('confirmLater')}</p><div class="receipt-actions">${button(icon('download')+t('downloadReceipt'),'type="button" data-download-receipt',true)}${button(t('copyReceipt'),'type="button" data-copy-receipt',true)}</div>`; box.hidden = false; form.reset(); updateOrderType(); box.scrollIntoView({block:'center',behavior:'smooth'});
 } catch (error) {showErrors(form,'order-errors',error.messages || [t('error')]);}
 finally {state.submitting = false;controls.forEach(el => el.disabled = false);form.removeAttribute('aria-busy');updateOrderType();}
});
$('#review-form')?.addEventListener('submit',async event => {
 event.preventDefault(); const form = event.currentTarget; const submit = $('[type=submit]',form); if (submit.disabled) return;
 showErrors(form,'review-errors',[]); $('#review-status').hidden = true;
 const payload = Object.fromEntries(new FormData(form)); const controls = $$('input,select,textarea,button',form); controls.forEach(el => el.disabled = true); submit.textContent = t('sending');form.setAttribute('aria-busy','true');
 try { await post(data.endpoints.feedback,payload); form.reset(); $('#review-status').textContent = t('reviewReceived'); $('#review-status').hidden = false; }
 catch (error) {showErrors(form,'review-errors',error.messages || [t('error')]);}
 finally {controls.forEach(el => el.disabled = false);submit.innerHTML = icon('chat')+esc(t('sendReview'));form.removeAttribute('aria-busy');}
});
$('#review-form')?.addEventListener('change',event => {if (event.target.matches('[name=rating]')) updateReviewRating();});
$('#review-form')?.addEventListener('reset',() => requestAnimationFrame(updateReviewRating));
function receiptText() {
 const r = state.receipt; if (!r) return '';
 return [`GULZODA — ${t('subtitle')}`,`${t('number')}: ${r.number}`,`${t('name')}: ${r.customer_name}`,`${t('phone')}: ${r.phone}`,...r.items.flatMap(p => [`${p.name} × ${p.quantity} — ${money(p.price*p.quantity)}`,...Object.entries(p.selected_options || {}).map(([key,value]) => `  ${optionLabel(key)}: ${value.label}`)]),r.total != null ? `${t('total')}: ${money(r.total)}` : '',...[['category',r.category ? catLabel(r.category) : ''],['size',r.size],['colour',r.color],['material',r.material],['budget',r.budget]].filter(([,v]) => v).map(([k,v]) => `${t(k)}: ${v}`),r.notes,t('confirmLater')].filter(Boolean).join('\n');
}
document.addEventListener('click',async event => {
 const el = event.target.closest('button,a'); if (!el) return;
 // Close before anchor navigation measures the sticky header or scrolls the page.
 if (el.closest('#mobile-nav') && el.matches('a')) setMobileMenu(false);
 if (el.dataset.filterCategory) {event.preventDefault();state.category = el.dataset.filterCategory;state.onlySaved = false;updateCatalog();scrollTo('katalog');}
 else if (el.matches('a[href="#kashta-jarayoni"]')) {if (openCraftProcess()) event.preventDefault();}
 else if (el.hasAttribute('data-product')) {const key = el.closest('[data-cart-row]')?.dataset.cartRow;productDetail(el.dataset.product,key ? state.cart.find(row => cartKey(row) === key) : null);}
 else if (el.hasAttribute('data-add')) add(el.dataset.add,el.hasAttribute('data-configured'));
 else if (el.hasAttribute('data-detail-remove')) removeDetailCartItem();
 else if (el.dataset.editCart) {const row = state.cart.find(r => cartKey(r) === el.dataset.editCart);if (row) productDetail(row.id,row);}
 else if (el.hasAttribute('data-favorite')) { const id = el.dataset.favorite; state.favorites.has(id) ? state.favorites.delete(id) : state.favorites.add(id); updateCart(); if (state.onlySaved) updateCatalog(); }
 else if (el.hasAttribute('data-saved-only')) {state.onlySaved = !state.onlySaved;updateCatalog();scrollTo('katalog');}
 else if (el.hasAttribute('data-search-focus')) {scrollTo('katalog');$('#catalog-search')?.focus({preventScroll:true});}
 else if (el.hasAttribute('data-open-cart')) showDialog('cart-dialog');
 else if (el.dataset.close) closeDialog(el.dataset.close);
 else if (el.hasAttribute('data-order-jump')) chooseOrder('catalog');
 else if (el.hasAttribute('data-catalog-jump')) closeDialog('cart-dialog');
 else if (el.dataset.qty) {if (state.submitting) return toast(t('sending'));const row = state.cart.find(r => cartKey(r) === el.dataset.qty);if (row) {const others = state.cart.filter(r => r.id === row.id && r !== row).reduce((sum,r) => sum+r.qty,0);row.qty = Math.max(1,Math.min(maxQuantity(find(row.id))-others,row.qty+Number(el.dataset.change)));}updateCart();}
 else if (el.dataset.remove) {if (state.submitting) return toast(t('sending'));state.cart = state.cart.filter(r => cartKey(r) !== el.dataset.remove);updateCart();}
 else if (el.hasAttribute('data-filter-toggle')) {state.filters = !state.filters;$('#catalog-filters').hidden = !state.filters;$('#catalog-layout').classList.toggle('no-filter',!state.filters);el.setAttribute('aria-expanded',String(state.filters));}
 else if (el.hasAttribute('data-reset-filters')) resetFilters();
 else if (el.hasAttribute('data-photo')) changePhoto(state.photo+Number(el.dataset.photo));
 else if (el.hasAttribute('data-photo-index')) changePhoto(Number(el.dataset.photoIndex));
 else if (el.hasAttribute('data-product-zoom')) zoom(state.product.images[state.photo],state.product.name);
 else if (el.dataset.zoom) zoom(el.dataset.zoom,el.dataset.caption || '');
 else if (el.hasAttribute('data-custom-order')) chooseOrder('custom');
 else if (el.dataset.customProduct) chooseOrder('custom',find(el.dataset.customProduct));
 else if (el.hasAttribute('data-consult')) chooseOrder('consultation');
 else if (el.hasAttribute('data-demo-contact')) showDialog('contact-demo-dialog');
 else if (el.hasAttribute('data-open-sources')) showDialog('sources-dialog');
 else if (el.hasAttribute('data-menu')) setMobileMenu(el.getAttribute('aria-expanded') !== 'true');
 else if (el.hasAttribute('data-download-receipt') && state.receipt) {const href = URL.createObjectURL(new Blob(['\uFEFF'+receiptText()],{type:'text/plain;charset=utf-8'})); const a = document.createElement('a');a.href = href;a.download = state.receipt.number+'.txt';a.click();setTimeout(() => URL.revokeObjectURL(href),1000);}
 else if (el.hasAttribute('data-copy-receipt')) {try {await navigator.clipboard.writeText(receiptText());toast(t('copied'));} catch {toast(t('copyFailed'));}}
});
document.addEventListener('pointerdown',event => {
 if (!event.target.closest('#mobile-nav,[data-menu]')) setMobileMenu(false);
});
document.addEventListener('focusin',event => {
 if (!event.target.closest('#mobile-nav,[data-menu]')) setMobileMenu(false);
});
document.addEventListener('keydown',event => {
 if (event.key === 'Escape' && $('[data-menu]').getAttribute('aria-expanded') === 'true' && !$('dialog[open]')) {
  event.preventDefault();setMobileMenu(false,true);
 }
});
$$('dialog').forEach(dialog => dialog.addEventListener('click',event => {if (event.target === dialog) {const r = dialog.getBoundingClientRect();if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();}}));
document.addEventListener('keydown',event => {if ($('#product-dialog').open && !$('#lightbox').open && !event.target.matches('input,textarea,select')) {if (event.key === 'ArrowRight') changePhoto(state.photo+1);if (event.key === 'ArrowLeft') changePhoto(state.photo-1);}});
$('#product-detail').addEventListener('change',event => {if (event.target.matches('[data-option-group]')) updateSelection();});
$('#catalog-search')?.addEventListener('input',event => {state.query = event.target.value;updateCatalog();});
$('#catalog-sort')?.addEventListener('change',event => {state.sort = event.target.value;updateCatalog();});
$('#price-min')?.addEventListener('input',event => {state.min = Math.max(0,Number(event.target.value) || 0);updateCatalog();});
$('#price-max')?.addEventListener('input',event => {state.max = event.target.value === '' ? Infinity : Math.max(0,Number(event.target.value));updateCatalog();});
$('#material-filter')?.addEventListener('change',event => {state.material = event.target.value;updateCatalog();});
$('#availability-filter')?.addEventListener('change',event => {state.availability = event.target.value;updateCatalog();});
$('#order-type')?.addEventListener('change',updateOrderType);
$('#order-form [name=sample_image]')?.addEventListener('change',() => {state.lastRequest = null;try {sessionStorage.removeItem('gulzoda-request-v1');} catch {}});
$('#order-form [name=phone]')?.addEventListener('input',event => event.target.setCustomValidity(''));
const languageMenu = $('#language-picker');
const languageTrigger = $('.language-trigger',languageMenu);
const languageLinks = $$('.language-option',languageMenu);
languageMenu.addEventListener('toggle',() => {
 if (!languageMenu.open) return;
 setMobileMenu(false);
});
document.addEventListener('click',event => {if (!languageMenu.contains(event.target)) languageMenu.open = false;});
document.addEventListener('focusin',event => {if (!languageMenu.contains(event.target)) languageMenu.open = false;});
languageMenu.addEventListener('keydown',event => {
 if (event.key === 'Escape' && languageMenu.open) {event.preventDefault();languageMenu.open = false;languageTrigger.focus();return;}
 if (!['ArrowDown','ArrowUp','Home','End'].includes(event.key)) return;
 event.preventDefault();languageMenu.open = true;
 const index = languageLinks.indexOf(document.activeElement);
 const next = event.key === 'Home' ? 0 : event.key === 'End' ? languageLinks.length-1 : event.key === 'ArrowDown' ? (index+1)%languageLinks.length : (index <= 0 ? languageLinks.length-1 : index-1);
 languageLinks[next]?.focus();
});
updateCatalog();updateCart();updateOrderType();updateReviewRating();
if (location.hash === '#kashta-jarayoni') requestAnimationFrame(() => openCraftProcess(false));
if (params.get('product')) productDetail(params.get('product'));

if (footerVariant && location.hash === '#footer-preview-controls') requestAnimationFrame(() => scrollTo('footer-preview-controls'));
