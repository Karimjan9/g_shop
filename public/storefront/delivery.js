const shippingArtwork = () => `<svg class="delivery-artwork" viewBox="0 0 680 235" fill="none" aria-hidden="true" focusable="false">
 <path d="M30 205H650" stroke="#D8C6AA"/>
 <path d="M46 178V101a42 42 0 0 1 84 0v77M59 178v-72a29 29 0 0 1 58 0v72M50 97h76M88 67v110" stroke="#D5C4AA" stroke-width="2"/>
 <path d="M158 178h23V91h68v87h24V75h34v103" stroke="#E0D1BB" stroke-width="2"/>
 <path d="M127 195c51-58 87 33 139-12s85-50 117-18 90 24 130-27 57-47 88-50" stroke="#B18A4B" stroke-width="2" stroke-dasharray="5 8"/>
 <circle cx="137" cy="192" r="5" fill="#B18A4B"/>
 <path d="M603 43a23 23 0 0 1 23 23c0 17-23 36-23 36s-23-19-23-36a23 23 0 0 1 23-23Z" fill="#FAF5ED" stroke="#9A1734" stroke-width="2"/><circle cx="603" cy="66" r="7" stroke="#9A1734" stroke-width="2"/>
 <ellipse cx="411" cy="211" rx="143" ry="8" fill="#D4C1A2" fill-opacity=".22"/>
 <path d="M292 84a9 9 0 0 1 9-9h156v111H292V84Z" fill="#FAF5EA" stroke="#9D7950" stroke-width="2"/>
 <path d="M301 75h156v18H292v-9a9 9 0 0 1 9-9Z" fill="#D7BD8D"/>
 <path d="M311 106h126v57H311z" stroke="#DFCEB3"/>
 <path d="M457 116h49l38 43v27h-87v-70Z" fill="#8A1030" stroke="#74102B" stroke-width="2"/>
 <path d="M471 125h29l24 28h-53v-28Z" fill="#E8D8BC"/><path d="M482 159h14" stroke="#E8D8BC" stroke-width="3" stroke-linecap="round"/>
 <path d="M286 185h262v13H286z" fill="#B89A6A"/>
 <circle cx="329" cy="195" r="20" fill="#544335"/><circle cx="329" cy="195" r="10" fill="#F5ECDC"/><circle cx="506" cy="195" r="20" fill="#544335"/><circle cx="506" cy="195" r="10" fill="#F5ECDC"/>
 <path d="M367 117c-7-14-21-3-10 5-16 3-8 20 3 10-2 17 16 17 15 0 12 10 20-7 4-10 11-8-3-19-10-5Z" fill="#B28C4B"/><path d="M369 135v17m0-5-9-5m9 0 8-7" stroke="#B28C4B" stroke-width="2" stroke-linecap="round"/>
 <path d="m209 165 31-16 32 16-31 17-32-17Z" fill="#E3CEAA" stroke="#B08A51"/><path d="m209 165 32 17v34l-32-17v-34Z" fill="#F2E7D4" stroke="#B08A51"/><path d="m241 182 31-17v34l-31 17v-34Z" fill="#D9BF94" stroke="#B08A51"/><path d="m225 157 31 17v18l-8 4v-18l-31-17" fill="#8A1030"/>
</svg>`;

const pickupArtwork = () => `<svg class="delivery-artwork" viewBox="0 0 420 235" fill="none" aria-hidden="true" focusable="false">
 <path d="M30 205h360" stroke="#D8C6AA"/>
 <path d="M95 205V61h235v144" fill="#F5EADD" stroke="#B39060" stroke-width="1.7"/>
 <path d="M86 61h253l-15-22H101L86 61Z" fill="#E4CFAC" stroke="#B39060" stroke-width="1.7"/>
 <path d="M110 81h205v124H110z" fill="#FFFCF5" stroke="#D0B68D"/>
 <path d="M98 79h229v22H98z" fill="#8A1030"/><path d="M113 79v22m30-22v22m30-22v22m30-22v22m30-22v22m30-22v22m30-22v22m30-22v22" stroke="#F0DDBA" stroke-opacity=".7" stroke-width="8"/>
 <path d="M184 205v-67a29 29 0 0 1 58 0v67h-58Z" fill="#EFE1C9" stroke="#B39060" stroke-width="1.7"/><path d="M211 111v94" stroke="#D0B68D"/><circle cx="227" cy="165" r="3" fill="#8A1030"/>
 <path d="M122 116h46v57h-46zM257 116h46v57h-46z" fill="#F3EADB" stroke="#C3A574"/><path d="M145 116v57m-23-29h46m112-28v57m-23-29h46" stroke="#C3A574"/>
 <path d="M69 181h21l-4 24H73l-4-24Zm267 0h21l-4 24h-13l-4-24Z" fill="#D1B080"/><path d="M79 180v-29m0 17c-19 0-17-17 0-7m0 0c15-16 22 2 0 12m268 7v-29m0 17c-19 0-17-17 0-7m0 0c15-16 22 2 0 12" stroke="#8C9773" stroke-width="2" stroke-linecap="round"/>
 <path d="M203 47c-4-8-12-2-6 3-9 2-5 11 2 6-1 10 9 10 8 0 7 5 11-4 2-6 6-5-2-11-6-3Z" fill="#8A1030"/>
 <path d="M118 199h45l-4-36h-37l-4 36Z" fill="#F8EEDC" stroke="#9D7950" stroke-width="1.5"/><path d="M131 165v-7a10 10 0 0 1 20 0v7" stroke="#9D7950" stroke-width="1.5"/><path d="M141 176v15m0-6-6-5m6 1 6-6" stroke="#8A1030" stroke-width="2" stroke-linecap="round"/>
</svg>`;

export function deliverySection({t, icon, esc, content, visible}) {
 const [pickup, shipping, terms] = content.delivery;
 const mode = (item, kind, artwork, details) => item ? `<article class="delivery-mode delivery-mode-${kind}" data-delivery-mode="${kind}">
   <div class="delivery-scene">${artwork}</div><div class="delivery-mode-copy"><p class="delivery-label">${t(kind === 'shipping' ? 'deliveryShippingLabel' : 'deliveryPickupLabel')}</p><h3>${esc(item.title)}</h3><p class="delivery-managed-copy">${esc(item.text)}</p>${details}</div></article>` : '';
 const shippingDetails = `<dl class="delivery-facts"><div><dt>${icon('package')}${t('deliveryPriceLabel')}</dt><dd>${t('deliveryPriceValue')}</dd></div><div><dt>${icon('chat')}${t('deliveryTimeLabel')}</dt><dd>${t('deliveryTimeValue')}</dd></div></dl>`;
 const pickupDetails = `<ul class="delivery-pickup-notes"><li>${icon('check')}<span>${t('deliveryPickupDay')}</span></li><li>${icon('pin')}<span>${t('deliveryPickupAddress')}</span></li></ul>${visible('contact') ? `<a class="delivery-contact-link" data-delivery-contact href="#aloqa">${t('deliveryContactAction')}</a>` : ''}`;
 return `<section class="section delivery-section" id="yetkazish" aria-labelledby="delivery-title"><div class="wrap"><div class="delivery-board">
  <header class="delivery-heading"><span class="delivery-heading-mark" aria-hidden="true">${icon('flower')}</span><p class="eyebrow">${t('deliveryEyebrow')}</p><h2 class="section-heading" id="delivery-title">${t('delivery')}</h2><p class="delivery-intro">${t('deliveryIntro')}</p></header>
  <div class="delivery-modes">${mode(shipping,'shipping',shippingArtwork(),shippingDetails)}${mode(pickup,'pickup',pickupArtwork(),pickupDetails)}</div>
  ${terms ? `<aside class="delivery-terms"><span class="delivery-terms-icon" aria-hidden="true">${icon('check')}</span><div><p class="delivery-label">${t('deliveryPaymentLabel')}</p><h3>${esc(terms.title)}</h3><p>${esc(terms.text)}</p></div></aside>` : ''}
  <div class="delivery-agreements"><h3>${t('deliveryAgreementsTitle')}</h3><ul class="delivery-agreement-list">${[['pin','Address'],['chat','Price'],['bag','Receipt']].map(([symbol,key]) => `<li><span class="delivery-agreement-icon" aria-hidden="true">${icon(symbol)}</span><div><h4>${t('deliveryAgreement' + key + 'Title')}</h4><p>${t('deliveryAgreement' + key + 'Text')}</p></div></li>`).join('')}</ul></div>
  ${visible('order') ? `<div class="delivery-help"><div><h3>${t('deliveryHelpTitle')}</h3><p>${t('deliveryHelpText')}</p></div><button type="button" class="button" data-delivery-consult data-consult>${t('deliveryConsultAction')}</button></div>` : ''}
 </div></div></section>`;
}
