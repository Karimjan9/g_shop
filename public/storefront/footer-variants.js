import { footerCopy } from './footer-variants-copy.js';
import { footerIcon } from './footer-icons.js';

const variants = ['meros','nafis','imzo'];
const previewUrl = variant => {
 const target = new URL(location.href);
 target.searchParams.set('footer',variant);
 target.hash = 'footer-preview-controls';
 return target.pathname + target.search + target.hash;
};
const embroideryBorder = () => `<svg viewBox="0 0 1200 66" fill="none" aria-hidden="true" focusable="false"><path d="M0 8h1200M0 58h1200" stroke="currentColor" stroke-opacity=".45"/>${Array.from({length:15},(_,i)=>`<g transform="translate(${i*80+40} 33)" stroke="currentColor" stroke-width="1.2"><path d="M0-5C-14-26-26-2-7 0c-19 7-2 25 7 6 9 19 26 1 7-6C26-2 14-26 0-5Z"/><circle r="3"/><path d="M-39 0h15m48 0h15M-34-5l5 5-5 5m68-10-5 5 5 5"/></g>`).join('')}</svg>`;

export function footerPreviewTools({variant,locale}) {
 const c = footerCopy(locale);
 return `<aside class="footer-preview-tools wrap" id="footer-preview-controls" aria-label="${c.previewLabel}"><strong>${c.previewLabel}</strong><nav aria-label="${c.previewLabel}">${variants.map((name,i)=>`<a href="${previewUrl(name)}"${variant === name ? ' aria-current="page"' : ''}>${i+1}. ${c[name+'Name']}</a>`).join('')}<a class="fc-compare-link" href="/design/gulzoda/footers/">${c.previewBack}</a></nav></aside>`;
}

export function footerConcept({variant,locale,t,esc,icon,brand,categories,content,contact,contactLink,visible,flags}) {
 const c = footerCopy(locale);
 const detailed = variant === 'meros';
 const categoryIcons = {kiyimlar:'garment',suzanalar:'suzani',yostiqlar:'cushion',sumkalar:'bag',aksessuarlar:'accessory'};
 const linkContent = (label,symbol) => detailed ? `<span class="fc-link-symbol">${footerIcon(symbol)}</span><span class="fc-link-label">${esc(label)}</span>` : esc(label);
 const categoryLinks = visible('catalog') ? categories.map(category=>`<a href="#katalog" data-filter-category="${esc(category.id)}">${linkContent(category.name,categoryIcons[category.id] || 'accessory')}</a>`).join('') : '';
 const links = rows => rows.filter(([key])=>visible(key)).map(([,hash,label,symbol])=>`<a href="#${hash}">${linkContent(t(label),symbol)}</a>`).join('');
 const atelierLinks = links([['about','atelye','about','atelier'],['portfolio','ishlarimiz','works','gallery'],['craft_process','kashta-jarayoni','craft','needle'],['custom','maxsus-kashta','custom','custom'],['reviews','mijoz-fikrlari','reviews','heart']]);
 const helpLinks = `<button type="button" data-open-cart>${linkContent(t('cart'),'bag')}</button>` + links([['order','buyurtma','checkout','order'],['order_steps','jarayon','steps','steps'],['delivery','yetkazish','delivery','delivery'],['faq','savollar','faq','help'],['contact','aloqa','contact','chat']]);
 const socialLink = (kind,label,symbol) => contactLink(kind,label,symbol,detailed ? actualLabel => `<span class="fc-social-symbol">${footerIcon(kind)}</span><span class="fc-social-label">${esc(actualLabel)}</span>` : undefined);
 const socials = `<div class="fc-social">${contact.telegram ? socialLink('telegram','Telegram','chat') : ''}${contact.instagram ? socialLink('instagram','Instagram','camera') : ''}${contact.phone ? socialLink('phone',t('call'),'phone') : ''}</div>`;
 const actionContent = label => detailed ? `<span class="fc-action-symbol">${footerIcon('needle')}</span><span class="fc-action-label">${esc(label)}</span><span class="fc-action-flower">${footerIcon('accessory')}</span>` : esc(label);
 const action = (label,extra='') => visible('order') ? `<button class="button fc-cta ${extra}" type="button" data-consult>${actionContent(label)}</button>` : visible('contact') ? `<a class="button fc-cta ${extra}" href="#aloqa">${actionContent(label)}</a>` : '';
 const emblem = `<div class="fc-brand">${brand()}</div>`;
 const managedCopy = `<div class="fc-brand-copy"><h3>${esc(content.footer.title)}</h3><p>${esc(content.footer.text)}</p></div>`;
 const column = (title,items,extra='') => items ? `<nav class="fc-link-column ${extra}" aria-label="${esc(title)}"><h3>${esc(title)}</h3><div class="fc-links">${items}</div></nav>` : '';
 const bottom = `<div class="fc-bottom"><div><p class="fc-copyright">© ${new Date().getFullYear()} Gulzoda · ${t('subtitle')}</p>${Object.values(flags).some(Boolean) ? `<p class="fc-sample-note">${t('sampleFooter')}</p>` : ''}</div><div class="fc-utility"><button type="button" data-open-sources>${detailed ? footerIcon('sources') : ''}<span>${t('sources')}</span></button><a href="#bosh-sahifa">${detailed ? footerIcon('top') : ''}<span>${detailed ? t('toTop').replace(/\s*↑\s*$/,'') : t('toTop')}</span></a></div></div>`;
 let body;
 if(variant === 'meros') {
  body = `<div class="fc-ornament" aria-hidden="true">${embroideryBorder()}</div><div class="wrap fc-inner">
   <div class="fc-opening"><div class="fc-opening-copy"><p class="fc-tag">${c.merosTag}</p><h2 class="fc-heading">${c.merosTitle}</h2><p class="fc-intro">${c.merosText}</p></div><div class="fc-opening-action">${action(c.discuss)}</div></div>
   <div class="fc-main"><div class="fc-brand-block"><div class="fc-identity">${emblem}${managedCopy}</div>${contact.telegram || contact.instagram || contact.phone ? `<section class="fc-contact-block" aria-labelledby="footer-contact-heading"><h3 class="fc-contact-title" id="footer-contact-heading">${c.findUs}</h3>${socials}</section>` : ''}</div>${column(t('catalogue'),categoryLinks)}${column(t('atelier'),atelierLinks)}${column(c.buyerHelp,helpLinks,'fc-help-column')}</div>${bottom}</div>`;
 } else if(variant === 'nafis') {
  body = `<div class="wrap fc-inner"><div class="fc-centered-brand">${emblem}</div><div class="fc-center-copy"><p class="fc-tag">${c.nafisTag}</p><h2 class="fc-heading">${c.nafisTitle}</h2><p class="fc-intro">${c.nafisText}</p></div>
   ${categoryLinks ? `<nav class="fc-category-ribbon" aria-label="${t('catalogue')}">${categoryLinks}</nav>` : ''}
   <div class="fc-nafis-grid"><div class="fc-nafis-story">${managedCopy}<div class="fc-links">${atelierLinks}</div></div>${column(c.quickHelp,helpLinks)}<div class="fc-contact-block"><h3 class="fc-contact-title">${c.follow}</h3>${socials}${action(c.discuss)}</div></div>${bottom}</div>`;
 } else {
  body = `<div class="wrap fc-inner"><div class="fc-imzo-top"><div class="fc-imzo-copy">${emblem}<p class="fc-tag">${c.imzoTag}</p><h2 class="fc-heading">${c.imzoTitle}</h2><p class="fc-intro">${esc(content.footer.text)}</p>${socials}</div><div class="fc-project-card">${icon('needle')}<h3>${c.discuss}</h3><p>${c.imzoText}</p>${action(t('consultation'),'fc-project-action')}</div></div>
   <div class="fc-imzo-navigation">${column(t('catalogue'),categoryLinks)}${column(c.readMore,atelierLinks+helpLinks)}</div><div class="fc-wordmark" aria-hidden="true">GULZODA</div>${bottom}</div>`;
 }
 return `<footer class="footer footer-concept footer-concept--${variant}" id="sayt-footer" data-footer-variant="${variant}" aria-label="${c.footerNav}">${body}</footer>`;
}
