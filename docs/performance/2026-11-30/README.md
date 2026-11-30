# Gulzoda optimizatsiyasi — 2026-11-30

Asosiy o‘zgarishlar: ekran o‘lchamiga mos rasmlar, birlashtirilgan CSS/JS, yengil admin va login fayllari, ortiqcha baza/fayl tekshiruvlarini kamaytirish. Nafis kompozitsiyasi, Meros logo/footer, Dastxat menyu, Chok ikonkalar va Islimiy animatsiya saqlandi. Narx, zaxira, admin tahriri, aloqa va uch til keyingi so‘rovda yangi holatdan olinadi; shaxsiy HTML yoki CSRF tokeni keshlanmaydi.

## Bajarilgan ishlar

- 48 asl rasm o‘zgartirilmagan; alohida 320/640/1280 px WebP nusxalar va `srcset/sizes` orqali mos tanlov qo‘shildi. Banner 2 189 642 → 338 562 bayt, 256 px alpha logo 997 894 → 47 444 bayt. Favicon/touch icon alohida kichik PNG. Rasmlarni katta ochish asl faylni ishlatadi. Noma’lum yangi admin suratlari xavfsiz asl URL orqali ishlaydi. [Suratlar tafsiloti](image-delivery.md), [tekshiruv](image-validation.json).
- Bosh sahifa bir Vite JS kirish nuqtasi va bir yig‘ilgan CSS orqali yuklanadi; CSS `@import` zanjiri va alohida modul so‘rovlari yo‘qoldi. Lokal shriftlar ham versiyalangan. Banner oldindan, pastdagi surat/xarita esa zarur bo‘lganda yuklanadi. Katalog qidiruvi va narx formatlash takroriy hisoblarni qayta ishlatadi. [Frontend tafsiloti](storefront-optimization.md).
- Admin ishlatmayotgan Axios, Flowbite JS va Swiper yuklanishi olib tashlandi. Admin JS 509 KB → 316 KB; CSS 226 KB → 179 KB. Login katta admin/Livewire fayli o‘rniga taxminan 1 KB JS va 9 KB CSS ishlatadi; parolni ko‘rish, tema va xavfsiz kirish saqlandi. Bu raqamlar minifikatsiyadan keyingi, transport siqishidan oldingi fayl hajmlaridir.
- Bosh sahifa ma’lumoti uchun SQL 7 → 6, fayl mavjudligi tekshiruvlari 56 → 46. Bir so‘rov ichida bir xil rasm va variantlar takror tekshirilmaydi. UZ/RU/EN ma’lumotlari avvalgi holat bilan teng. Admin ro‘yxatlarida N+1 aniqlanmadi; sahifalash va cheklangan dashboard so‘rovlari saqlandi. [Backend](storefront-backend.json), [admin audit](admin-backend-audit.json).
- Build JS/CSS/SVG uchun oldindan gzip nusxalar yaratadi. Nginx faqat Gulzodaning statik fayllarini siqadi; versiyalangan build va surat URL’lari bir yil keshlanadi. Shaxsiy dinamik HTML siqilmaydi; admin `no-store`, nonce CSP va xususiy fayl ruxsatlari saqlanadi. [Nginx gzip](https://nginx.org/en/docs/http/ngx_http_gzip_module.html), [Vite build](https://vite.dev/guide/build.html).

## Tekshiruv

- 214 PHP test / 2013 assertion, 14 JavaScript testi, Vite build va Pint o‘tdi.
- Lokal haqiqiy sahifada 76 tekshiruv, xavfsizlik/admin oqimida 67 tekshiruv o‘tdi. Katalog, qidiruv, kategoriya, variant, savat, asl suratni ochish, uch til, mobil/desktop, parol tugmasi, tema, sidebar, Livewire va o‘chirishni bekor qilish tekshirildi. Biznes buyurtmasi yoki o‘chirish so‘rovi yuborilmadi.
- Rasmlarning 138 nusxasi dekodlandi; o‘lchamlar, logo alpha kanali va barcha asl fayl SHA256 qiymatlari tekshirildi.

## Production o‘lchovi va deploy

Reliz **`20261130T183507Z`** [production saytida](https://new.art-mokhitobon.uz) faol. Baza va konfiguratsiya zaxirasi tekshirildi, oldingi reliz qaytish uchun saqlandi. Biznes yozuvlari soni va admin paroli o‘zgarmadi. Boshqa loyihalarning 9 konfiguratsiya fayli xeshi va 5 hostname javob holati avvalgidek qoldi. [Deploy qaydi](deployment.json).

[Oldingi](production-before.json) va [keyingi](production-after.json) o‘lchovlar 390×844 px, DPR 2, 1.6 Mbps, 100 ms kechikish va 4× CPU cheklovi bilan har biri uchta yangi brauzer kontekstida olindi. Barcha funksional tekshiruvlar tugagach, yakuniy o‘lchov alohida bajarildi.

| Ko‘rsatkich | Oldin | Keyin |
| --- | ---: | ---: |
| Dastlabki trafik, 3 sinov o‘rtachasi | 8.69 MB | 0.95 MB (−89%) |
| Dastlabki so‘rovlar | 45 | 13–18 |
| LCP, mediana | 46.304 s | 4.460 s |
| FCP, mediana | 5.024 s | 4.460 s |
| Layout shift, mediana | 0.00053 | 0 |
| Login dastlabki trafiki, bitta diagnostik sinov | 1.74 MB | 68 KB |

Bu laboratoriya sinovi; real foydalanuvchilar tezligi yoki Lighthouse balli sifatida talqin qilinmaydi. Dastlabki trafik oynasi ko‘rinayotgan va unga yaqin lazy suratlarni ham o‘z ichiga oladi; bu butun sayt hajmi emas. Keyingi sinovlarda lazy yuklanish rejalashtirilishiga qarab 0.54–1.77 MB kuzatildi; shu sabab trafik xulosasida uchta sinov o‘rtachasi ishlatildi. Vaqtlar mediana sifatida berilgan. [Hisoblangan solishtirish](comparison.json).

Productionda **76/76 sahifa**, **68/68 admin/xavfsizlik**, **38/38 server** va **31/31 statik fayl** tekshiruvi o‘tdi. Gzipdan ochilgan fayllar mahalliy build baytlariga teng; kesh muddati, ETag/304, shaxsiy HTMLning keshlanmasligi va xavfsizlik sarlavhalari tekshirildi. JS/CSP yoki rasm xatosi aniqlanmadi. Tashqi xaritaning avtomatik POST o‘qish so‘rovi testning yozishni taqiqlovchi filtri bilan bloklanishi mumkin; biznes yozuvi yuborish sifatida hisoblanmaydi. [Sahifa](storefront-production-verification.json), [admin/xavfsizlik](browser-production.json), [server](server-verification.json), [siqish/kesh](static-delivery.json).

Yangi rasmlarni keyingi optimizatsiya buildiga qo‘shish tartibi [image-delivery.md](image-delivery.md) da. Asl rasmlar va eski dizayn variantlari saqlangan. Avtomatik doimiy katalog/HTML keshi kiritilmadi, shuning uchun admin tahriri yoki zaxira o‘zgarishi eskirib qolmaydi.
