export function checkoutSection({t,heading,field,options,icon}) {
 return `<section class="section order-section checkout-section" id="buyurtma" aria-labelledby="checkout-title">
  <div class="wrap">
   <div class="section-head"><div><p class="eyebrow">GULZODA</p><h2 class="section-heading" id="checkout-title">${t('orderTitle')}</h2><p class="section-lead" data-order-section-description>${t('checkoutIntro')}</p></div></div>
   <div class="order-layout checkout-layout">
    <aside class="order-summary checkout-summary" data-catalog-summary>
     <p class="checkout-summary-label">${icon('bag')}${t('checkoutLabel')}</p><h3>${t('chosen')}</h3>
     <div data-cart-list></div><div class="cart-total"><span>${t('total')}</span><strong data-cart-total></strong></div>
     <p class="checkout-summary-note">${icon('check')}<span>${t('checkoutSummaryNote')}</span></p>
    </aside>
    <aside class="order-summary checkout-summary checkout-inquiry-summary" data-inquiry-summary hidden>
     <p class="checkout-summary-label">${icon('needle')}GULZODA</p><h3 data-inquiry-title>${t('customOrder')}</h3>
     <p data-inquiry-description>${t('inquiryDescription')}</p>
     <p class="checkout-summary-note">${icon('chat')}<span>${t('confirmLater')}</span></p>
     <a class="text-link" href="#katalog">${t('catalogue')}</a>
    </aside>
    <form class="order-form checkout-form" id="order-form" enctype="multipart/form-data" aria-labelledby="checkout-form-title">
     <div class="checkout-form-heading full"><p class="eyebrow">${t('checkoutFormEyebrow')}</p><h3 id="checkout-form-title" data-order-form-title>${t('checkoutFormTitle')}</h3><p data-order-form-description>${t('checkoutFormDescription')}</p></div>
     <label class="field full checkout-mode"><span>${t('orderType')}</span><select name="type" id="order-type"><option value="catalog">${t('catalogOrder')}</option><option value="custom">${t('customOrder')}</option><option value="consultation">${t('consultation')}</option></select></label>
     <fieldset class="checkout-fieldset full"><legend>${icon('phone')}${t('contactDetails')}</legend><div class="checkout-fields">
      ${field(t('name'),'<input name="customer_name" required minlength="2" maxlength="100" autocomplete="name">')}
      ${field(t('phone'),'<input name="phone" type="tel" required maxlength="30" autocomplete="tel" placeholder="+998 90 123 45 67">')}
      ${field(t('telegram'),'<input name="telegram" maxlength="100" autocomplete="off" placeholder="@username">',true)}
     </div></fieldset>
     <fieldset class="checkout-fieldset full" id="delivery-fields"><legend>${icon('package')}${t('deliveryDetails')}</legend><div class="checkout-fields">
      ${field(t('address'),`<textarea name="address" rows="2" maxlength="255" autocomplete="street-address" placeholder="${t('addressHint')}"></textarea>`,true)}
     </div></fieldset>
     <fieldset class="checkout-fieldset custom-fields full" id="custom-fields" hidden><legend>${icon('flower')}${t('inquiryDetails')}</legend><div class="checkout-fields">
      ${field(t('category'),`<select name="category">${options()}</select>`)}
      ${field(t('size'),'<input name="size" maxlength="120">')}
      ${field(t('colour'),'<input name="color" maxlength="120">')}
      ${field(t('material'),'<input name="material" maxlength="150">')}
      ${field(t('budget'),'<input name="budget" type="number" min="0" max="1000000000" step="1" inputmode="numeric">',true)}
      ${field(t('reference'),`<input name="sample_image" type="file" accept="image/jpeg,image/png,image/webp"><small>${t('imageHint')}</small>`,true)}
     </div></fieldset>
     <div class="checkout-notes full"><label class="field"><span data-order-notes-label>${t('orderNoteLabel')}</span><textarea name="notes" rows="3" maxlength="2000" placeholder="${t('orderNoteHint')}"></textarea></label></div>
     <div class="form-footer"><div class="checkout-submit"><button class="button wide" type="submit">${t('sendOrder')}</button><p>${t('orderNotice')}</p></div><div class="form-errors" id="order-errors" role="alert" hidden></div><div class="form-success" id="order-success" role="status" hidden></div></div>
    </form>
   </div>
  </div>
 </section>`;
}

export function feedbackSection({t,heading,field,options,icon,esc,data}) {
 return `<section class="section reviews-section feedback-section" id="mijoz-fikrlari"><div class="wrap">
  ${heading(t('reviews'))}${data.flags.sample_reviews ? `<p class="test-caption">${t('sampleReviews')}</p>` : ''}
  <div class="testimonial-grid">${data.reviews.map(r => `<article class="testimonial-card"><span class="sample-stars" aria-label="${r.rating}/5">${'★'.repeat(Math.max(1,Math.min(5,r.rating)))}</span><p>${esc(r.quote)}</p><div class="testimonial-person"><span>${esc(r.name.slice(0,1))}</span><div><strong>${esc(r.name)}</strong><small>${esc(r.city)}</small></div>${r.demo ? `<span class="sample-review-label">${t('sample')}</span>` : ''}</div></article>`).join('') || `<p>${t('noReviews')}</p>`}</div>
  <form class="feedback-form" id="review-form" aria-labelledby="feedback-title">
   <div class="feedback-heading"><div><p class="eyebrow">${t('feedbackEyebrow')}</p><h3 id="feedback-title">${t('feedbackTitle')}</h3><p>${t('feedbackDescription')}</p></div>
    <fieldset class="feedback-rating"><legend>${t('rating')}</legend><div class="rating-stars">${[1,2,3,4,5].map(n => `<label class="rating-star is-active"><input type="radio" name="rating" value="${n}" aria-label="${t('ratingChoice').replace('{count}',String(n))}"${n === 5 ? ' checked' : ''}><span aria-hidden="true">★</span></label>`).join('')}</div><output data-rating-value aria-live="polite">5 / 5 — ${t('rating5')}</output></fieldset>
   </div>
   <div class="feedback-fields">
    ${field(t('name'),'<input name="customer_name" required minlength="2" maxlength="100" autocomplete="name">')}
    ${field(t('feedbackCategory'),`<select name="category"><option value="">${t('chooseOption')}</option>${options(false)}</select>`)}
    ${field(t('city'),'<input name="city" maxlength="100" autocomplete="address-level2">')}
   </div>
   <label class="field feedback-message">${t('feedbackMessageLabel')}<textarea name="content" rows="3" required minlength="10" maxlength="2000" placeholder="${t('feedbackMessageHint')}"></textarea></label>
   <div class="feedback-footer"><button class="button" type="submit">${icon('chat')}${t('sendReview')}</button><p class="field-note">${t('feedbackModerationNotice')}</p></div>
   <div class="form-errors" id="review-errors" role="alert" hidden></div><p id="review-status" hidden role="status"></p>
  </form>
 </div></section>`;
}
