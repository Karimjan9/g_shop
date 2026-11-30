import { footerCopy } from './footer-variants-copy.js';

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
 const categoryLinks = visible('catalog') ? categories.map(category=>`<a href="#katalog" data-filter-category="${esc(category.id)}">${esc(category.name)}</a>`).join('') : '';
 const links = rows => rows.filter(([key])=>visible(key)).map(([,hash,label])=>`<a href="#${hash}">${t(label)}</a>`).join('');
 const atelierLinks = links([['about','atelye','about'],['portfolio','ishlarimiz','works'],['craft_process','kashta-jarayoni','craft'],['custom','maxsus-kashta','custom'],['reviews','mijoz-fikrlari','reviews']]);
 const helpLinks = `<button type="button" data-open-cart>${t('cart')}</button>` + links([['order','buyurtma','checkout'],['order_steps','jarayon','steps'],['delivery','yetkazish','delivery'],['faq','savollar','faq'],['contact','aloqa','contact']]);
 const socials = `<div class="fc-social">${contact.telegram ? contactLink('telegram','Telegram','chat') : ''}${contact.instagram ? contactLink('instagram','Instagram','camera') : ''}${contact.phone ? contactLink('phone',t('call'),'phone') : ''}</div>`;
 const action = (label,extra='') => visible('order') ? `<button class="button fc-cta ${extra}" type="button" data-consult>${esc(label)}</button>` : visible('contact') ? `<a class="button fc-cta ${extra}" href="#aloqa">${esc(label)}</a>` : '';
 const emblem = `<div class="fc-brand">${brand()}</div>`;
 const managedCopy = `<div class="fc-brand-copy"><h3>${esc(content.footer.title)}</h3><p>${esc(content.footer.text)}</p></div>`;
 const column = (title,items) => items ? `<nav class="fc-link-column" aria-label="${esc(title)}"><h3>${esc(title)}</h3><div class="fc-links">${items}</div></nav>` : '';
 const bottom = `<div class="fc-bottom"><div><p class="fc-copyright">© ${new Date().getFullYear()} Gulzoda · ${t('subtitle')}</p>${Object.values(flags).some(Boolean) ? `<p class="fc-sample-note">${t('sampleFooter')}</p>` : ''}</div><div class="fc-utility"><button type="button" data-open-sources>${t('sources')}</button><a href="#bosh-sahifa">${t('toTop')}</a></div></div>`;
 let body;
 if(variant === 'meros') {
  body = `<div class="fc-ornament" aria-hidden="true">${embroideryBorder()}</div><div class="wrap fc-inner">
   <div class="fc-opening"><div class="fc-opening-copy"><p class="fc-tag">${c.merosTag}</p><h2 class="fc-heading">${c.merosTitle}</h2><p class="fc-intro">${c.merosText}</p></div><div class="fc-opening-action">${action(c.discuss)}</div></div>
   <div class="fc-main"><div class="fc-brand-block">${emblem}${managedCopy}</div>${column(t('catalogue'),categoryLinks)}${column(t('atelier'),atelierLinks)}<div class="fc-contact-block"><h3 class="fc-contact-title">${c.findUs}</h3>${socials}<div class="fc-links">${helpLinks}</div></div></div>${bottom}</div>`;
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
