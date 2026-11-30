export const categories = [
  {id:'kiyimlar',name:'Kiyimlar',note:'Liboslarda milliy naqshlar',image:'jaket-och-rang-gul-kashtali-modelda.jpg'},
  {id:'suzanalar',name:'Suzanalar',note:'Interyer uchun kashtali bezak',image:'suzana-romb-va-gul-naqshli-devorda.jpg'},
  {id:'yostiqlar',name:'Yostiqlar',note:'Uyga rang va iliqlik',image:'yostiq-oq-qizil-kok-gul-kashtali-skameykada.jpg'},
  {id:'sumkalar',name:'Sumkalar',note:'Har kuni yoningizda',image:'sumka-krem-anor-gul-kashtali-eshikda.jpg'},
  {id:'aksessuarlar',name:'Aksessuarlar',note:'Kichik buyumlarda nafis kashta',image:'aksessuar-gul-kashtali-xaltacha.jpg'}
];
const demoProducts = [
  {id:'GZ-101',name:'Gul kashtali jaket',category:'kiyimlar',price:680000,images:['jaket-och-rang-gul-kashtali-modelda.jpg'],description:'Och rangli jaketda ko‘k, qizg‘ish va oltin tusli gul hamda novda naqshlari.',featured:true},
  {id:'GZ-201',name:'Anor naqshli suzana',category:'suzanalar',price:1850000,images:['suzana-och-rang-anor-va-gul-naqshli.jpg'],description:'Och rangli asosda anorlar, yirik gullar va nozik novdalardan tuzilgan kompozitsiya.',featured:true},
  {id:'GZ-301',name:'Gulli kashtali yostiq',category:'yostiqlar',price:180000,images:['yostiq-oq-qizil-kok-gul-kashtali-skameykada.jpg'],description:'Oqish matoda qizil va ko‘k gul naqshlari. O‘tirish burchagi uchun bezak namunasi.',featured:true},
  {id:'GZ-401',name:'Anor gulli mato sumka',category:'sumkalar',price:320000,images:['sumka-krem-anor-gul-kashtali-eshikda.jpg'],description:'Krem rangli mato, qizil anorlar, yashil novdalar va ko‘k gulli markaz.',featured:true},
  {id:'GZ-102',name:'Qora guldor chopon',category:'kiyimlar',price:950000,images:['chopon-qora-rangli-gul-kashtali-ilgichda.jpg'],description:'Qora asosda rang-barang yirik gullar va barglar bilan bezatilgan chopon.'},
  {id:'GZ-202',name:'Gul va qush naqshli suzana',category:'suzanalar',price:1650000,images:['suzana-och-rang-gul-va-qush-naqshli.jpg'],description:'Qizg‘ish gullar, qushlar va mayin tusli novdalar uyg‘unlashgan suzana.'},
  {id:'GZ-402',name:'Qizil-ko‘k gulli sumka',category:'sumkalar',price:365000,images:['sumka-krem-qizil-kok-gul-kashtali.jpg'],description:'Krem asos, yirik qizil-ko‘k gullar va yashil yaproqlar kompozitsiyasi.'},
  {id:'GZ-501',name:'Gul kashtali xaltacha',category:'aksessuarlar',price:145000,images:['aksessuar-gul-kashtali-xaltacha.jpg'],description:'Och rangli matoda mayda gullar va bog‘ichli shakl. Aksessuar kolleksiyasi uchun tashqi surat namunasi.',external:true},
  {id:'GZ-203',name:'Daraxt naqshli katta suzana',category:'suzanalar',price:2350000,images:['suzana-daraxt-qush-va-hayvon-naqshli.jpg'],description:'Daraxt, anorlar, qushlar va hayvonlar tasviri jamlangan sernaqsh katta kompozitsiya.'},
  {id:'GZ-302',name:'Ko‘k-anor naqshli yostiq',category:'yostiqlar',price:220000,images:['yostiq-krem-kok-anor-naqshli-divanda.jpg'],description:'Krem asosdagi ko‘k doira, anor naqshlari va yashil barglar.'},
  {id:'GZ-103',name:'Ko‘k naqshli chopon',category:'kiyimlar',price:820000,images:['chopon-och-rang-kok-gul-naqshli.jpg'],description:'Och rang matoda yirik ko‘k gullar va barglardan tuzilgan uzun chopon.'},
  {id:'GZ-204',name:'Romb naqshli devor suzanasi',category:'suzanalar',price:1980000,images:['suzana-romb-va-gul-naqshli-devorda.jpg'],description:'Rombsimon bo‘limlar, yirik gul medalyonlari va naqshli hoshiyadan iborat devor bezagi.'},
  {id:'GZ-403',name:'Qizil gulli kashtali sumka',category:'sumkalar',price:295000,images:['sumka-krem-qizil-gul-kashtali.jpg'],description:'Qizil gullar va yashil novdalar bilan bezatilgan och rangli mato sumka.'},
  {id:'GZ-205',name:'Romb va anor naqshli kashtali mato',category:'suzanalar',price:990000,images:['suzana-romb-naqshli-yolak-umumiy.jpg','suzana-romb-naqshli-yolak-yaqin.jpg'],description:'Och rangli to‘rtburchak matoda rombsimon bo‘limlar, gul va anor naqshlari hamda kashtali hoshiya. Suratlarda matoning umumiy va yaqin ko‘rinishlari berilgan.'}
];
// Only a server-provided Gulzoda collection can replace the presentation products.
const suppliedProducts = Array.isArray(globalThis.GULZODA_CATALOG_PRODUCTS) ? globalThis.GULZODA_CATALOG_PRODUCTS : [];
const catalogProducts = suppliedProducts.filter(p => p && typeof p.id==='string' && typeof p.name==='string' && categories.some(c=>c.id===p.category) && Number.isFinite(p.price) && p.price>=0 && Array.isArray(p.images) && p.images.length && p.images.every(src=>typeof src==='string' && src.startsWith('/') && !src.startsWith('//')));
export const products = catalogProducts.length ? catalogProducts : demoProducts;

export const imageSources = [
  {author:'Muhammad Khawar Nazir',subject:'Chambarakdagi kashta detali',url:'https://www.pexels.com/photo/intricate-hand-embroidery-on-fabric-hoop-35623927/'},
  {author:'Ayşe Aydın Atasoy',subject:'Qo‘lda ishlash jarayoni',url:'https://www.pexels.com/photo/woman-hands-holding-and-tying-fabrics-18212291/'},
  {author:'Valeria Boltneva',subject:'Kashtali xaltacha',url:'https://www.pexels.com/photo/close-up-of-a-fabric-bag-with-embroidered-flowers-18555113/'}
];
