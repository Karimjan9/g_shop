# Suratlarni yetkazish optimizatsiyasi

`resources/images/optimization/sources.json` ishlayotgan bosh sahifadagi 48 ta ommaviy manba suratini belgilaydi. Asl fotosuratlar, tasdiqlangan Meros logosi va banner PNG fayli o‘z joyida saqlandi; ularning SHA256 qiymatlari `image-optimization.json` hisobotida yozilgan. Tarixiy dizayn sahifalari va asl suratni katta ochish imkoniyati saqlanadi.

Fotografiyalar uchun kengligi 320, 640 va ko‘pi bilan 1280 px bo‘lgan WebP nusxalar yaratildi. Asl rasm bundan kichik bo‘lsa kattalashtirilmaydi. Tomonlar nisbati, EXIF ko‘rinish yo‘nalishi va mavjud rang profili hisobga olinadi. Nusxalarda faqat o‘lcham va kodlash o‘zgaradi; buyum, naqsh yoki fon tahrirlanmaydi. Fotosuratlar WebP sifat darajasi 86 bilan kodlandi. To‘rtta native o‘lchamli WebP asl JPEGdan kattaroq chiqqani uchun ularning eng katta tanlovi asl JPEGdan foydalanadi; ortiqcha nusxalar saqlanmaydi.

Tasdiqlangan banner to‘liq 921 × 1708 px geometriyasida, WebP sifat darajasi 92 bilan saqlandi. Mavjud CSS kesish koordinatalari o‘zgarmaydi. Banner fayli 2 189 642 baytdan 338 562 baytga kamaydi (84,5%). Meros logosining alpha kanalli 128/256/384 px WebP nusxalari lossless kodlashdan foydalanadi. 256 px nusxa 47 444 bayt bo‘lib, asl 997 894 baytdan 95,2% kichik. Alohida 64 px va 180 px PNG belgilar favicon hamda Apple touch icon uchun yaratilgan.

`public/storefront/responsive-images.js` faqat manifestdagi manbalar uchun `src`, `srcset`, `sizes` va tomonlar nisbatini beradi. Noma’lum yoki admin yangi yuklagan surat xavfsiz asl manzilidan ochiladi. Bu yerda surat aylantiradigan ommaviy HTTP endpoint yo‘q; shaxsiy buyurtma fayllari optimizatsiya ro‘yxatiga kirmaydi. Admin tomonidan yangi surat berilganda eski namuna yoki boshqa mahsulot rasmi qaytib chiqmaydi.

Hosila fayl nomida asl fayl va kodlash retseptining xeshi bor. Yangi surat yoki boshqa kodlash retsepti yangi URL yaratadi. To‘liq ro‘yxat `public/storefront/optimized/manifest.json` va frontend moduli `image-variants.js` da, serverning bosh banner/logo/ikonka manzillari esa `config/optimized-images.php` da saqlanadi.

Qayta yaratish uchun Python va Pillow 12.2 o‘rnatilgan muhitda `python scripts/optimize-storefront-images.py` bajariladi. Mavjud nusxalar tekshirilib qayta ishlatiladi; `--force` hammasini qayta kodlaydi. Manbalar o‘chirilmaydi. Yangi manbani faqat ommaviy va mazmuni tekshirilgan surat bo‘lsa ro‘yxatga kiriting, so‘ng build va tekshiruvni qaytaring.

`node --test tests/JavaScript/responsive-images.test.mjs` xavfsiz fallback, qurilmaga mos o‘lcham, banner geometriyasi, hosila fayllar va barcha asl fayl xeshlarini tekshiradi. Logo, banner va mayda naqshli suzana namunasi vizual ko‘rib chiqildi. `image-optimization.json` dagi baytlar fayllar hajmini solishtiradi; sahifaning haqiqiy tarmoq ko‘rsatkichlari alohida brauzer o‘lchovida baholanadi.
