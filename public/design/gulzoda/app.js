import { categories, products, imageSources } from './data.js';
import { approvedSections } from './approved-sections.js';

const variant = Number(document.body.dataset.variant || 1);
const selected = document.body.dataset.selected === 'true';
const $ = (s, parent = document) => parent.querySelector(s);
const $$ = (s, parent = document) => [...parent.querySelectorAll(s)];
const esc = value => String(value ?? '').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const assetUrl = file => String(file).startsWith('/') ? String(file) : new URL('./assets/' + file, import.meta.url).href;
const image = (file, alt, cls = '', eager = false) => '<img src="' + esc(assetUrl(file)) + '" alt="' + esc(alt) + '" class="' + cls + '" loading="' + (eager ? 'eager' : 'lazy') + '" decoding="async">';
const money = value => new Intl.NumberFormat('ru-RU').format(value) + ' so‘m';
const find = id => products.find(p => p.id === id);
const categoryName = id => categories.find(c => c.id === id)?.name || 'Kashtachilik';
const paths = {
 search:'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>',
 heart:'<path class="heart-shape" d="M20.8 4.8a5.5 5.5 0 0 0-7.8 0L12 5.9l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.4a5.5 5.5 0 0 0 0-7.8Z"/>',
 bag:'<path d="M5 7h14l1 14H4L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>',
 menu:'<path d="M4 6h16M4 12h16M4 18h16"/>',
 close:'<path d="m6 6 12 12M18 6 6 18"/>',
 plus:'<path d="M12 5v14M5 12h14"/>',
 minus:'<path d="M5 12h14"/>',
 filter:'<path d="M3 4h18l-7 8v7l-4 2V12L3 4Z"/>',
 needle:'<path d="m5 20 12-15c2-2 5 0 3 3L5 20Z"/><path d="m16 7 2-2M5 20c-5-8 8-6 3-13"/>',
 flower:'<path d="M12 8C6-2 0 8 8 11c-10 5-1 14 4 5 5 9 14 0 4-5 8-3 2-13-4-3Z"/><circle cx="12" cy="12" r="2"/>',
 ruler:'<path d="m3 15 12-12 6 6L9 21 3 15Z"/><path d="m12 6 3 3M9 9l2 2M6 12l3 3"/>',
 package:'<path d="m3 7 9-5 9 5v11l-9 5-9-5V7Z"/><path d="m3 7 9 5 9-5M12 12v11M7 4l10 6"/>',
 chat:'<path d="M21 11a9 9 0 0 1-13 8l-5 2 1-5A9 9 0 1 1 21 11Z"/><path d="M8 10h8M8 14h5"/>',
 check:'<path d="m5 12 4 4 10-10"/>',
 chevron:'<path d="m9 5 7 7-7 7"/>',
 phone:'<path d="m5 3 4 5-2 3c2 3 3 4 6 6l3-2 5 4c-1 7-8 4-14-2S-2 4 5 3Z"/>',
 camera:'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
 pin:'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
 download:'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>'
};
const icon = name => '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' + (paths[name] || paths.flower) + '</svg>';
const read = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } };
const write = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* The current session still works without browser storage. */ } };
const storedCart = read('gulzoda-presentation-cart-v1', []);
const storedFavorites = read('gulzoda-presentation-favorites-v1', []);
const state = {
 category:'all', query:'', sort:'featured', min:0, max:Infinity, onlyFavorites:false, filters:false,
 cart:Array.isArray(storedCart) ? storedCart.filter(r => r && find(r.id)).map(r => ({id:r.id,qty:Math.max(1,Math.min(99,Number(r.qty)||1))})) : [],
 favorites:new Set(Array.isArray(storedFavorites) ? storedFavorites.filter(id => find(id)) : []),
 activeProduct:null, photoIndex:0, draft:null
};
const originalBrand = () => '<a class="brand" href="#bosh-sahifa" aria-label="Gulzoda bosh sahifa"><span class="brand-seal" aria-hidden="true"><svg viewBox="0 0 80 80"><circle cx="40" cy="40" r="36"/><circle cx="40" cy="40" r="32" stroke-dasharray="1 4"/><path class="seal-dress" d="M35 17h10l-2 10 6 10 12 23H19l12-23 6-10Z"/><path d="M40 11v7m-8 2 8 3 8-3M27 47c13-8 16 8 28 2M26 57c14-9 17 9 29 0"/></svg></span><span><span class="brand-name">Gulzoda</span><small>Kashtachilik atelyesi</small></span></a>';
const brand = () => {
 const markup=originalBrand();
 return selected ? markup.replace('<span class="brand-seal"', '<span class="approved-brand-art">'+image('approved-atelier-reference.png','Gulzoda atelyesi','',true)+'</span><span class="brand-seal"') : markup;
};
const heading = (label, title, action = '') => '<div class="section-head"><div><p class="eyebrow">' + label + '</p><h2 class="section-heading">' + title + '</h2></div>' + action + '</div>';
const button = (label, attrs = '', outline = false) => '<button class="button' + (outline ? ' outline' : '') + '" ' + attrs + '>' + label + '</button>';
const header = () => '<div class="top-note">KASHTALI KIYIMLAR · UY BEZAKLARI · MAXSUS BUYURTMALAR</div><header class="site-header"><div class="wrap header-inner">' + brand() + '<nav class="main-nav" aria-label="Asosiy"><a href="#katalog">Katalog</a><a href="#maxsus-kashta">Kashta buyurtmasi</a><a href="#ishlarimiz">Ishlarimiz</a><a href="#atelye">Atelye</a><a href="#aloqa">Aloqa</a></nav><div class="header-actions"><button class="icon-btn desktop-search" data-search-focus aria-label="Mahsulot qidirish">' + icon('search') + '</button><button class="icon-btn" data-saved-only aria-label="Saqlangan mahsulotlar" aria-pressed="false">' + icon('heart') + '<span class="count" data-favorite-count hidden>0</span></button><button class="icon-btn" data-open-cart aria-label="Savatni ochish">' + icon('bag') + '<span class="count" data-cart-count hidden>0</span></button><span class="language">UZ</span><button class="icon-btn mobile-menu-btn" data-menu aria-label="Menyuni ochish" aria-expanded="false" aria-controls="mobile-nav">' + icon('menu') + '</button></div></div><div class="wrap header-search"><label class="searchbox"><span class="sr-only">Mahsulot qidirish</span>' + icon('search') + '<input data-search type="search" placeholder="Kiyim, suzana yoki kashtali buyum qidiring"></label></div><nav id="mobile-nav" class="mobile-menu" aria-label="Mobil"><a href="#katalog">Katalog</a><a href="#maxsus-kashta">Kashta buyurtmasi</a><a href="#ishlarimiz">Ishlarimiz</a><a href="#atelye">Atelye</a><a href="#aloqa">Aloqa</a></nav></header>';
const categorySection = () => '<section class="categories-section" aria-label="Mahsulot kategoriyalari"><div class="wrap category-grid">' + categories.map(c => '<button class="category-tile" data-filter-category="' + c.id + '" aria-label="' + c.name + ' kategoriyasini ochish">' + image(selected && c.id==='kiyimlar' ? 'chopon-qora-rangli-gul-kashtali-ilgichda.jpg' : c.image,c.name + ' kategoriyasidagi haqiqiy buyum surati') + '<span>' + c.name + '</span></button>').join('') + '</div></section>';
function card(p) {
 return '<article class="product-card" data-category="' + p.category + '"><div class="product-visual"><button class="product-open" data-product="' + p.id + '" aria-label="' + esc(p.name) + ' tafsilotlari">' + image(p.images[0],p.name) + '</button><button class="icon-btn" data-favorite="' + p.id + '" aria-label="' + esc(p.name) + 'ni saqlash" aria-pressed="' + state.favorites.has(p.id) + '">' + icon('heart') + '</button><span class="product-label">' + (p.external ? 'Surat namunasi' : 'Kolleksiyadan') + '</span></div><div class="product-info"><span class="product-category">' + categoryName(p.category) + '</span><h3 class="product-name"><button data-product="' + p.id + '">' + esc(p.name) + '</button></h3><span class="price">' + money(p.price) + '</span><div class="product-bottom"><button data-product="' + p.id + '">Batafsil ko‘rish</button><button class="add-button" data-add="' + p.id + '" aria-label="' + esc(p.name) + 'ni savatga qo‘shish">' + icon('plus') + '</button></div></div></article>';
}
const featured = () => '<section class="section soft" id="tanlanganlar"><div class="wrap">' + heading('Kolleksiyadan tanlov','Saralangan mahsulotlar','<a href="#katalog" class="text-link">Barcha mahsulotlar</a>') + '<div class="product-grid">' + (products.some(p=>p.featured)?products.filter(p=>p.featured):products.slice(0,4)).map(card).join('') + '</div></div></section>';
const catalog = () => '<section class="section" id="katalog"><div class="wrap">' + heading('Gulzoda kolleksiyasi','Katalog') + '<div class="catalog-top"><label class="searchbox"><span class="sr-only">Mahsulot qidirish</span>' + icon('search') + '<input data-search id="catalog-search" type="search" placeholder="Mahsulot nomi yoki naqsh bo‘yicha qidirish"></label><button class="button outline" data-filter-toggle aria-expanded="false" aria-controls="price-filter">' + icon('filter') + 'Filtr</button><button class="chip saved-toggle" data-saved-only aria-pressed="false">' + icon('heart') + '<span>Saqlanganlar</span></button><label class="select-wrap"><span class="sr-only">Mahsulotlarni saralash</span><select id="catalog-sort"><option value="featured">Saralash: Tanlanganlar</option><option value="cheap">Narx: Arzondan</option><option value="expensive">Narx: Qimmatdan</option><option value="name">Nomi bo‘yicha</option></select></label></div><div class="chips" id="category-filters"><button class="chip active" data-filter-category="all" aria-pressed="true">Barchasi</button>' + categories.map(c=>'<button class="chip" data-filter-category="' + c.id + '" aria-pressed="false">' + c.name + '</button>').join('') + '</div><div class="catalog-meta"><strong id="result-count" aria-live="polite"></strong><span>Ko‘rsatilgan narxlar — taqdimot namunalari.</span></div><div class="catalog-layout no-filter" id="catalog-layout"><aside class="filter-panel" id="price-filter" hidden><h3>Narx oralig‘i</h3><label>Eng kam narx<input id="price-min" type="number" min="0" step="10000" inputmode="numeric" placeholder="0 so‘m"></label><label>Eng ko‘p narx<input id="price-max" type="number" min="0" step="10000" inputmode="numeric" placeholder="Cheklanmagan"></label><button class="button outline" data-reset-filters>Filtrlarni tozalash</button><p class="filter-note">Mahsulot turi, narxi va nomi bo‘yicha tanlang.</p></aside><div class="product-grid" id="catalog-grid"></div></div></div></section>';
const galleryImages = [
 ['jaket-och-rang-gul-kashtali-modelda.jpg','Kiyimlarda kashta'],
 ['suzana-romb-va-gul-naqshli-devorda.jpg','Suzana kompozitsiyasi'],
 ['yostiq-oq-qizil-kok-gul-kashtali-skameykada.jpg','Yostiqdagi gul naqshlari'],
 ['sumka-krem-qizil-kok-gul-kashtali.jpg','Mato sumka bezagi'],
 ['suzana-anor-va-barg-naqshli-yolak.jpg','Anor naqshli yo‘lak'],
 ['sumka-krem-anor-gul-kashtali-eshikda.jpg','Naqshning ranglari']
];
const portfolio = () => '<section class="section" id="ishlarimiz"><div class="wrap">' + heading('Kashta galereyasi','Ishlarimiz','<a class="text-link" href="#katalog">Kolleksiyani ko‘rish</a>') + '<div class="gallery-grid">' + galleryImages.map(([file,title])=>'<button class="gallery-item" data-zoom="' + file + '" data-caption="' + esc(title) + '" aria-label="' + title + ' — kattalashtirish">' + image(file,title) + '<span>' + title + '</span></button>').join('') + '</div></div></section>';
const process = () => '<section class="section soft" id="jarayon"><div class="wrap">' + heading('G‘oyadan buyumgacha','Buyurtma bosqichlari') + '<div class="process-grid">' + [
 ['flower','G‘oyani tanlang','Kiyim, uy bezagi yoki aksessuar. Qaysi buyumga kashta kerakligini belgilang.'],
 ['ruler','Tafsilotlarni yozing','Naqsh, rang, o‘lcham va kashta joylashuvini tavsiflang.'],
 ['chat','Birga kelishamiz','Material, bajarish imkoniyati, narx va muddat alohida aniqlashtiriladi.'],
 ['needle','Buyurtmani tasdiqlang','Kelishilgan tafsilotlar asosida kashta buyurtmasi rejalashtiriladi.']
 ].map(([symbol,title,text])=>'<article class="process-step"><span class="step-icon">' + icon(symbol) + '</span><h3>' + title + '</h3><p>' + text + '</p></article>').join('') + '</div></div></section>';
const order = () => '<section class="section order-section" id="buyurtma"><div class="wrap">' + heading('Tanlovingiz bir joyda','Savat va buyurtma tafsilotlari') + '<div class="order-layout"><div class="order-summary"><h3>Tanlagan mahsulotlaringiz</h3><div data-cart-list></div><div class="cart-total"><span>Jami</span><strong data-cart-total></strong></div></div><form class="order-form" id="order-form"><label class="field">Ismingiz<input name="name" required minlength="2" maxlength="100" autocomplete="name" placeholder="Ismingizni kiriting"></label><label class="field">Telefon raqamingiz<input name="phone" type="tel" required minlength="7" maxlength="25" autocomplete="tel" placeholder="+998 __ ___ __ __"></label><label class="field full">Buyurtma turi<select name="type" id="order-type"><option value="Kolleksiyadan tanlov">Kolleksiyadan tanlov</option><option value="Maxsus kashta">Maxsus kashta</option><option value="Maslahat olish">Maslahat olish</option></select></label><label class="field full">Naqsh, rang yoki o‘lcham haqida<textarea name="notes" maxlength="2500" placeholder="Qanday buyum va kashta xohlayotganingizni yozing"></textarea></label><div class="form-footer"><button class="button wide" type="submit">Buyurtma tavsifini tayyorlash</button><p>Tavsif shu qurilmada saqlanadi. Uni yuklab olib, buyurtmani kelishish uchun yuborishingiz mumkin.</p><div class="form-success" id="order-success" hidden role="status"></div></div></form></div></div></section>';
const faq = () => '<section class="section" id="savollar"><div class="wrap faq-grid"><div><p class="eyebrow">Sizni qiziqtirgan savollar</p><h2 class="section-heading">Tanlashdan oldin</h2><p class="section-lead">Mahsulot va maxsus kashta haqida qisqa ma’lumot.</p></div><div class="faq-list">' + [
 ['O‘z naqshim bo‘yicha buyurtma bera olamanmi?','Yoqtirgan naqshingiz yoki namuna tavsifini buyurtma izohiga yozishingiz mumkin. Uni bajarish imkoniyati kelishuvda aniqlanadi.'],
 ['Buyumning o‘lchami va rangini o‘zgartirish mumkinmi?','Istagan o‘lcham va ranglarni tavsifda belgilang. Mato, naqsh va buyum turiga mos variantlar alohida kelishiladi.'],
 ['Maxsus kashta narxi qanday belgilanadi?','Narx buyum turi, o‘lchami, materiali va kashtaning tafsilotlari aniqlashtirilgach kelishiladi. Katalogdagi narxlar taqdimot uchun namuna.'],
 ['Suratdagi buyum tayyor holda bormi?','Mahsulotning mavjudligi buyurtmani tasdiqlashdan oldin aniqlashtiriladi. Katalog suratlari tanlash va namunani tushuntirishga xizmat qiladi.']
 ].map(([q,a])=>'<details><summary>' + q + '</summary><p>' + a + '</p></details>').join('') + '</div></div></section>';
const delivery = () => '<section class="section soft" id="yetkazish"><div class="wrap">' + heading('Buyurtmaning keyingi bosqichi','Yetkazib berish') + '<div class="delivery-grid">' + [
 ['chat','Tafsilotlarni tasdiqlash','Mahsulot, naqsh, rang va o‘lcham buyurtma tasdiqlanishidan oldin birga kelishiladi.'],
 ['package','Yetkazish usulini tanlash','Manzilga qarab qabul qilish yoki jo‘natish varianti, narxi va muddati aniqlashtiriladi.'],
 ['check','Buyurtmani qabul qilish','Kelishilgan buyum va tafsilotlarni qabul qilish vaqtida tekshirib olish mumkin.']
 ].map(([symbol,title,text])=>'<article class="delivery-card">' + icon(symbol) + '<h3>' + title + '</h3><p>' + text + '</p></article>').join('') + '</div></div></section>';
const dialogs = () => '<dialog class="dialog" id="product-dialog" aria-label="Mahsulot tafsilotlari"><button class="icon-btn dialog-close" data-close="product-dialog" aria-label="Mahsulot oynasini yopish">' + icon('close') + '</button><div id="product-detail"></div></dialog><dialog class="dialog drawer" id="cart-dialog" aria-labelledby="cart-title"><button class="icon-btn dialog-close" data-close="cart-dialog" aria-label="Savatni yopish">' + icon('close') + '</button><h2 id="cart-title">Savatingiz</h2><div data-cart-list></div><div class="cart-total"><span>Jami</span><strong data-cart-total></strong></div><button class="button wide" data-order-jump>Buyurtma tafsilotlarini to‘ldirish</button><p class="filter-note">Narxlar taqdimot uchun namunaviy. Tafsilotlar kelishuvda tasdiqlanadi.</p></dialog><dialog class="dialog lightbox" id="lightbox" aria-label="Suratni kattalashtirib ko‘rish"><button class="icon-btn dialog-close" data-close="lightbox" aria-label="Suratni yopish">' + icon('close') + '</button><figure><img id="lightbox-image" alt=""><figcaption id="lightbox-caption"></figcaption></figure></dialog><dialog class="dialog source-dialog" id="sources-dialog" aria-labelledby="sources-title"><button class="icon-btn dialog-close" data-close="sources-dialog" aria-label="Manbalar oynasini yopish">' + icon('close') + '</button><h2 id="sources-title">Suratlar haqida</h2><p>Asosiy mahsulot suratlari loyiha uchun taqdim etilgan to‘plamdan olindi. Quyidagi qo‘shimcha suratlar Pexels’dan olingan; ular Gulzoda mahsuloti yoki jamoasining tasdiqlangan fotosurati emas.</p><ul>' + imageSources.map(s=>'<li>' + esc(s.subject) + ' — <a href="' + s.url + '" target="_blank" rel="noopener noreferrer">' + esc(s.author) + '</a></li>').join('') + '</ul><p>Tanlangan sahifadagi bordo libosli banner va logotip tasdiqlangan dizayn maketidan olingan dekorativ grafika; ular katalog mahsuloti emas.</p><p><a href="https://www.pexels.com/license/" target="_blank" rel="noopener noreferrer">Pexels litsenziyasi</a></p></dialog><div class="toast" id="toast" hidden role="status" aria-live="polite"></div>';
const approved = approvedSections({variant,selected,image,icon,heading,brand,categories,assetUrl});
const group = (id,content) => '<div class="page-group" data-page-group="'+id+'">'+content+'</div>';
const groups = {
  hero: () => group('1-banner',approved.hero()+categorySection()),
  atelier: () => group('2-atelier-gallery-process',approved.intro()+approved.craft()),
  portfolio: () => group('3-portfolio-featured',variant===2 ? featured()+portfolio() : portfolio()+featured()),
  catalog: () => group('4-search-filter-catalog',catalog()),
  order: () => group('5-cart-order-steps',process()+order()),
  custom: () => group('6-reviews-custom',approved.reviews()+approved.custom()+faq()),
  contact: () => group('7-contact-map-delivery',approved.contact()+delivery()+approved.footer())
};
const groupOrders = {
  1:['hero','atelier','portfolio','catalog','order','custom','contact'],
  2:['hero','catalog','portfolio','atelier','order','custom','contact'],
  3:['hero','atelier','portfolio','catalog','custom','order','contact']
};
$('#app').innerHTML = '<a class="sr-only skip-link" href="#katalog">Katalogga o‘tish</a>'+header()+'<main>'+groupOrders[variant].map(key=>groups[key]()).join('')+'</main>'+dialogs()+approved.contactDialog();

let toastTimer;
function toast(text) { const el=$('#toast'); el.textContent=text; el.hidden=false; clearTimeout(toastTimer); toastTimer=setTimeout(()=>el.hidden=true,2600); }
function scrollTo(id) { $(id)?.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'}); }
function updateCatalog() {
 const query = state.query.toLocaleLowerCase('uz').trim();
 let rows=products.filter(p=>(state.category==='all'||p.category===state.category)&&(!state.onlyFavorites||state.favorites.has(p.id))&&p.price>=state.min&&p.price<=state.max&&(p.name+' '+esc(p.description)+' '+categoryName(p.category)).toLocaleLowerCase('uz').includes(query));
 if(state.sort==='cheap') rows.sort((a,b)=>a.price-b.price);
 else if(state.sort==='expensive') rows.sort((a,b)=>b.price-a.price);
 else if(state.sort==='name') rows.sort((a,b)=>a.name.localeCompare(b.name,'uz'));
 $('#catalog-grid').innerHTML=rows.length?rows.map(card).join(''):'<div class="empty-state"><h3>Mos mahsulot topilmadi</h3><p>Qidiruv so‘zi yoki filtrlarni o‘zgartirib ko‘ring.</p><button class="button outline" data-reset-filters>Barchasini ko‘rish</button></div>';
 $('#result-count').textContent=rows.length+' ta mahsulot'+(state.onlyFavorites?' · Saqlanganlar':'');
 $$('#category-filters [data-filter-category]').forEach(b=>{const active=b.dataset.filterCategory===state.category;b.classList.toggle('active',active);b.setAttribute('aria-pressed',String(active));});
 updateFavoriteButtons();
}
function updateFavoriteButtons() {
 $$('[data-favorite]').forEach(b=>b.setAttribute('aria-pressed',String(state.favorites.has(b.dataset.favorite))));
 $$('[data-favorite-count]').forEach(el=>{el.textContent=state.favorites.size;el.hidden=!state.favorites.size;});
 $$('[data-saved-only]').forEach(el=>{el.setAttribute('aria-pressed',String(state.onlyFavorites));el.classList.toggle('active',state.onlyFavorites);});
}
function cartRows() {
 return state.cart.length?state.cart.map(r=>{const p=find(r.id);return '<div class="cart-row">'+image(p.images[0],p.name)+'<div><strong>'+esc(p.name)+'</strong><span class="price">'+money(p.price)+'</span><div class="quantity"><button data-qty="'+p.id+'" data-delta="-1" aria-label="'+esc(p.name)+' sonini kamaytirish">'+icon('minus')+'</button><span>'+r.qty+'</span><button data-qty="'+p.id+'" data-delta="1" aria-label="'+esc(p.name)+' sonini oshirish">'+icon('plus')+'</button></div></div><button class="remove-item" data-remove="'+p.id+'" aria-label="'+esc(p.name)+'ni savatdan o‘chirish">'+icon('close')+'</button></div>';}).join(''):'<p class="cart-empty">Savatingiz hozircha bo‘sh. Katalogdan yoqqan buyumlarni tanlang.</p>';
}
function updateCart() {
 const total=state.cart.reduce((sum,r)=>sum+find(r.id).price*r.qty,0), qty=state.cart.reduce((sum,r)=>sum+r.qty,0);
 $$('[data-cart-list]').forEach(el=>el.innerHTML=cartRows());
 $$('[data-cart-total]').forEach(el=>el.textContent=money(total));
 $$('[data-cart-count]').forEach(el=>{el.textContent=qty;el.hidden=!qty;});
 write('gulzoda-presentation-cart-v1',state.cart);
}
function add(id) { const row=state.cart.find(r=>r.id===id);if(row)row.qty=Math.min(99,row.qty+1);else state.cart.push({id,qty:1});updateCart();toast(find(id).name+' savatga qo‘shildi'); }
function renderDetail() {
 const p=find(state.activeProduct); if(!p)return;
 const file=p.images[state.photoIndex];
 $('#product-detail').innerHTML='<div class="product-detail"><div class="detail-image-area">'+image(file,p.name,'',true)+'<div class="detail-nav"><button class="icon-btn" data-photo-delta="-1" aria-label="Oldingi surat"'+(p.images.length<2?' disabled':'')+'><span style="transform:rotate(180deg);display:flex">'+icon('chevron')+'</span></button><span class="photo-count">'+(state.photoIndex+1)+' / '+p.images.length+'</span><button class="icon-btn" data-photo-delta="1" aria-label="Keyingi surat"'+(p.images.length<2?' disabled':'')+'>'+icon('chevron')+'</button></div></div><div class="detail-copy"><span class="product-category">'+categoryName(p.category)+' · '+p.id+'</span><h2>'+esc(p.name)+'</h2><span class="price">'+money(p.price)+'</span><p>'+esc(p.description)+'</p><div class="detail-spec"><div><span>O‘lcham</span><strong>Kelishuv asosida</strong></div><div><span>Rang va naqsh</span><strong>Buyurtmada aniqlanadi</strong></div><div><span>Mavjudlik</span><strong>Buyurtmada tasdiqlanadi</strong></div></div><button class="button" data-add="'+p.id+'">'+icon('bag')+'Savatga qo‘shish</button><button class="button outline" data-detail-zoom>'+icon('search')+'Suratni ko‘rish</button><p class="filter-note">Narx — taqdimot namunasi.</p></div></div>';
}
function openProduct(id) { state.activeProduct=id;state.photoIndex=0;renderDetail();$('#product-dialog').showModal(); }
function zoom(file,caption) { $('#lightbox-image').src=assetUrl(file);$('#lightbox-image').alt=caption;$('#lightbox-caption').textContent=caption;$('#lightbox').showModal(); }
function orderJump(type) { $$('dialog[open]').forEach(d=>d.close());if(type)$('#order-type').value=type;scrollTo('#buyurtma'); }
function resetFilters(){Object.assign(state,{category:'all',query:'',sort:'featured',min:0,max:Infinity,onlyFavorites:false});$$('[data-search]').forEach(el=>el.value='');$('#price-min').value='';$('#price-max').value='';$('#catalog-sort').value='featured';updateCatalog();}

document.addEventListener('click',event=>{
 const target=event.target.closest('button,a');if(!target)return;
 if(target.hasAttribute('data-add')){add(target.dataset.add);return;}
 if(target.hasAttribute('data-favorite')){const id=target.dataset.favorite;state.favorites.has(id)?state.favorites.delete(id):state.favorites.add(id);write('gulzoda-presentation-favorites-v1',[...state.favorites]);updateCatalog();return;}
 if(target.hasAttribute('data-product')){openProduct(target.dataset.product);return;}
 if(target.hasAttribute('data-zoom')){zoom(target.dataset.zoom,target.dataset.caption);return;}
 if(target.hasAttribute('data-detail-zoom')){const p=find(state.activeProduct);zoom(p.images[state.photoIndex],p.name);return;}
 if(target.hasAttribute('data-photo-delta')){const p=find(state.activeProduct);state.photoIndex=(state.photoIndex+Number(target.dataset.photoDelta)+p.images.length)%p.images.length;renderDetail();return;}
 if(target.hasAttribute('data-close')){$('#'+target.dataset.close).close();return;}
 if(target.hasAttribute('data-filter-category')){event.preventDefault();state.category=target.dataset.filterCategory;state.onlyFavorites=false;updateCatalog();scrollTo('#katalog');return;}
 if(target.hasAttribute('data-saved-only')){state.onlyFavorites=!state.onlyFavorites;updateCatalog();scrollTo('#katalog');return;}
 if(target.hasAttribute('data-reset-filters')){resetFilters();return;}
 if(target.hasAttribute('data-filter-toggle')){state.filters=!state.filters;$('#price-filter').hidden=!state.filters;$('#catalog-layout').classList.toggle('no-filter',!state.filters);target.setAttribute('aria-expanded',String(state.filters));return;}
 if(target.hasAttribute('data-open-cart')){$('#cart-dialog').showModal();return;}
 if(target.hasAttribute('data-qty')){const row=state.cart.find(r=>r.id===target.dataset.qty);if(row){row.qty=Math.max(1,Math.min(99,row.qty+Number(target.dataset.delta)));updateCart();}return;}
 if(target.hasAttribute('data-remove')){state.cart=state.cart.filter(r=>r.id!==target.dataset.remove);updateCart();return;}
 if(target.hasAttribute('data-order-jump')){orderJump();return;}
 if(target.hasAttribute('data-custom-order')){orderJump('Maxsus kashta');return;}
 if(target.hasAttribute('data-consult')){orderJump('Maslahat olish');return;}
 if(target.hasAttribute('data-demo-contact')){$('#contact-demo-dialog').showModal();return;}
 if(target.hasAttribute('data-open-sources')){$('#sources-dialog').showModal();return;}
 if(target.hasAttribute('data-search-focus')){scrollTo('#katalog');$('#catalog-search').focus({preventScroll:true});return;}
 if(target.hasAttribute('data-menu')){const open=$('#mobile-nav').classList.toggle('open');target.setAttribute('aria-expanded',String(open));target.setAttribute('aria-label',open?'Menyuni yopish':'Menyuni ochish');return;}
 if(target.closest('#mobile-nav')){$('#mobile-nav').classList.remove('open');$('[data-menu]').setAttribute('aria-expanded','false');return;}
 if(target.hasAttribute('data-download-draft')){downloadDraft();return;}
 if(target.hasAttribute('data-copy-draft')){copyDraft();return;}
});
document.addEventListener('input',event=>{
 const el=event.target;
 if(el.matches('[data-search]')){state.query=el.value;$$('[data-search]').forEach(other=>{if(other!==el)other.value=el.value;});updateCatalog();}
 if(el.id==='price-min'||el.id==='price-max'){state.min=Number($('#price-min').value)||0;state.max=$('#price-max').value===''?Infinity:Number($('#price-max').value);updateCatalog();}
 if(el.name==='phone')el.setCustomValidity('');
});
$('#catalog-sort').addEventListener('change',event=>{state.sort=event.target.value;updateCatalog();});
$$('dialog').forEach(dialog=>dialog.addEventListener('click',event=>{if(event.target!==dialog)return;const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}));
document.addEventListener('keydown',event=>{if($('#product-dialog').open&&!$('#lightbox').open&&['ArrowLeft','ArrowRight'].includes(event.key)){const p=find(state.activeProduct);if(p.images.length>1){event.preventDefault();state.photoIndex=(state.photoIndex+(event.key==='ArrowRight'?1:-1)+p.images.length)%p.images.length;renderDetail();}}});

$('#order-form').addEventListener('submit',event=>{
 event.preventDefault();const form=event.currentTarget,phone=form.elements.phone;
 if((phone.value.match(/[0-9]/g)||[]).length<7){phone.setCustomValidity('Telefon raqamingizni to‘liq kiriting.');phone.reportValidity();return;}
 if(!form.reportValidity())return;
 const fields=Object.fromEntries(new FormData(form)), id='GZ-'+String(Date.now()).slice(-7);
 const rows=state.cart.map(r=>({id:r.id,name:find(r.id).name,quantity:r.qty,sample_price:find(r.id).price}));
 state.draft={reference:id,created_at:new Date().toISOString(),...fields,products:rows,sample_total:rows.reduce((sum,r)=>sum+r.sample_price*r.quantity,0),status:'Prepared on this device; not submitted to the atelier.'};
 write('gulzoda-presentation-last-brief-v1',state.draft);
 const result=$('#order-success');result.hidden=false;result.innerHTML='<strong>Tavsif tayyor: '+id+'</strong><p>Tanlov va izohlar shu qurilmada saqlandi. Yuklab olib, atelye bilan kelishish uchun yuborishingiz mumkin.</p><div class="hero-actions"><button class="button" type="button" data-download-draft>'+icon('download')+'Tavsifni yuklab olish</button><button class="button outline" type="button" data-copy-draft>Nusxa olish</button></div>';
 result.scrollIntoView({behavior:'smooth',block:'nearest'});
});
function draftText(){const d=state.draft;if(!d)return '';return ['GULZODA — BUYURTMA TAVSIFI','Tavsif: '+d.reference,'Ism: '+d.name,'Telefon: '+d.phone,'Buyurtma turi: '+d.type,'','TANLANGAN MAHSULOTLAR',...(d.products.length?d.products.map(r=>r.id+' · '+r.name+' · '+r.quantity+' dona · '+money(r.sample_price)):['Maxsus buyurtma / maslahat so‘rovi']),'','Namunaviy jami: '+money(d.sample_total),'','IZOH',d.notes||'Izoh kiritilmagan','','Bu tavsif qurilmada tayyorlangan. Narx, mavjudlik, muddat va boshqa tafsilotlar atelye bilan kelishiladi.'].join(String.fromCharCode(10));}
function downloadDraft(){if(!state.draft)return;const blob=new Blob([draftText()],{type:'text/plain;charset=utf-8'}),url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='gulzoda-'+state.draft.reference+'.txt';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);toast('Buyurtma tavsifi yuklab olindi');}
async function copyDraft(){try{await navigator.clipboard.writeText(draftText());toast('Tavsif nusxalandi');}catch{toast('Nusxa olish imkoni bo‘lmadi. Tavsifni yuklab oling.');}}
updateCatalog();
updateCart();

const reviewKey='gulzoda-presentation-personal-review-v1';
function showPersonalReview(review){
 if(!review || typeof review.name!=='string' || typeof review.text!=='string')return;
 const box=$('#saved-review');box.hidden=false;
 box.innerHTML='<small>Shu qurilmada saqlangan fikringiz</small><h4>'+esc(review.name)+'</h4><p>'+esc(review.text)+'</p><span>'+esc(review.category)+'</span>';
}
showPersonalReview(read(reviewKey,null));
$('#review-form').addEventListener('submit',event=>{
 event.preventDefault();const form=event.currentTarget;if(!form.reportValidity())return;
 const fields=new FormData(form),review={name:fields.get('review_name').trim(),text:fields.get('review_text').trim(),category:fields.get('review_category')};
 if(review.name.length<2 || review.text.length<10){toast('Ism va fikrni to‘liq kiriting.');return;}
 write(reviewKey,review);showPersonalReview(review);
 const result=$('#review-status');result.hidden=false;result.textContent='Fikringiz shu qurilmada saqlandi. Saytga yuborilmadi.';
});
