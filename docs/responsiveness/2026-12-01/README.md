# Telefon va planshetga moslashuv — 2026-12-01

Gulzoda bosh sahifasi, katalog, savat, ommaviy formalar hamda admin/kirish sahifalari tor va past ekranlarda tekshirildi. Nafis kompozitsiyasi, Meros logosi, tasdiqlangan banner, Dastxat menyusi, Chok ikonkalar, Islimiy naqsh va yetti asosiy guruh saqlandi.

## Tuzatilgan holatlar

- **Yotiq telefonda menyu:** 844×390 pxda ochiq header 430 px bo‘lib, oxirgi havola ekran pastida qolardi. Menyu endi qolgan ekran balandligida ichidan aylanadi. Escape, tashqariga bosish, fokusning tashqariga chiqishi, til tanlash va desktop kengligiga o‘tish uni yopadi. Havola bosilganda menyu scroll hisobidan oldin yopiladi.
- **Mahsulot rasmi:** 390 pxda surat elementi taxminan 380 px, uni o‘ragan maydon esa 320 px bo‘lib kesilardi. Rasm maydonga to‘liq sig‘adi; maydonning balandligi past ekranga ham moslashadi.
- **Oynalarni yopish:** mahsulot, savat, surat manbalari va test aloqa oynalarida yopish tugmasi ichki scroll davomida ko‘rinib turadi.
- **320 px katalog:** uzun UZ/EN narxlar 138 px kartadan 4–8 px chiqardi. Narx o‘lchami va o‘ralishi, karta tugmalarining joylashuvi tuzatildi. Uzun ruscha maxsus buyurtma sarlavhasi ham konteynerga sig‘adi.
- **Ko‘rinib turadigan bo‘limlar:** telefonda beshta kategoriya ikki ustunda, mijoz fikrlari ketma-ket ko‘rinadi. Savat qatorlari ikki ustunga moslashadi; uzun variantlar va sakkiz mahsulotli savat tekshirildi.
- **Kiritish va bosish:** telefon/planshetda ommaviy va admin maydonlari 16 px; qidiruv, saralash, yuklash maydoni ham qamrab olindi. Asosiy menyu, kategoriya, saqlash va savat tugmalari kamida 44×44 px.
- **Admin jadvali:** 844 pxda mahsulotlar ro‘yxati butun sahifani 900 pxgacha cho‘zardi. Gridning minimal kengligi tuzatildi; katta jadval o‘z konteynerida aylanadi. Sidebar yopish tugmasi 44×44 px, uzun header matni esa o‘z joyida o‘raladi.

Asosiy o‘zgarishlar `public/storefront/responsive-layout.css`, `public/storefront/gulzoda.js`, `resources/js/storefront.js`, `resources/scss/workspace.scss` va `resources/scss/login.scss` da. Bosh sahifa/admin/login Vite bilan qayta yig‘ildi.

## Tekshiruv

- **PHP:** 214 test, 2013 assertion. **JavaScript:** 14 test. Vite build va `git diff --check` o‘tdi.
- **Bosh sahifa:** UZ/RU/EN, 320/360/375/390/414/600/768/800/810/844/900/1023/1024/1280/1440 px. Har bir til uchun 15 ekran holati. Chrome va WebKit’da lokal hamda production nusxalar sinovdan o‘tdi — har bir hisobotda 273 tekshiruv.
- **Oqimlar:** qidiruv, saqlanganlar, kategoriya/narx filtrlari, mahsulot variantlari, lokal savat, sakkiz mahsulotli savat, rasmlar oynasi, manbalar oynasi, maxsus buyurtma va maslahat formasi, Escape/fokus, ekran aylanishi va 390×300 px qisqartirilgan ko‘rinishdagi submit.
- **Admin:** login bilan birga 26 manzil, 129 ekran holati, 246 tekshiruv. 22 menyu resursi, mahsulot qo‘shish, sayt muharrirlari va past ekranli mobil menyu qamrab olindi. Biznes yozuvi yuborilmadi.
- **Rasmlar/bosish:** ikkala dvigatelda butun sahifa suratlari yuklatilib tekshirildi; asosiy touch nishonlari 320/390/844 pxda o‘lchandi. Bo‘sh lightbox `<img>` elementi buzilgan surat sifatida hisoblanmaydi.

Asosiy hisobotlar: [Chrome lokal](chromium-verification.json), [WebKit lokal](webkit-verification.json), [admin](admin-verification.json), [Chrome production](chromium-production-verification.json), [WebKit production](webkit-production-verification.json), [lokal suratlar/tugmalar](local-photos-touch.json), [production suratlar/tugmalar](production-photos-touch.json), [production login](production-login-verification.json).

Bu Windowsdagi Chrome va Playwright WebKit orqali brauzer emulyatsiyasi. Jismoniy iPhone/Android qurilmasi tekshirilmadi; klaviatura holati viewport balandligini kamaytirish orqali sinovdan o‘tkazildi. Tekshirilgan holatlarda gorizontal sahifa chiqishi, yashirin asosiy bo‘lim, JavaScript xatosi yoki yuborilgan biznes POST kuzatilmadi.

## Serverga joylash

`https://new.art-mokhitobon.uz/` dagi faol relizga 17 ta manba/build/manifest fayli joylandi. Avvalgi server manbalari va manifest xeshi tekshirildi; xususiy rollback nusxasi olindi. Eski hashli aktivlar saqlandi, yangi aktivlar tekshirilib, manifest oxirida almashtirildi. Baza, admin paroli va server konfiguratsiyasi o‘zgartirilmadi. Dalil: [deployment.json](deployment.json).

Ko‘rinishlar: [telefon — 390 px](production-homepage-390.png), [tor telefon — 320 px](production-homepage-320.png), [yotiq telefon](production-homepage-844.png), [to‘liq mobil sahifa](production-fullpage-390.png), [desktop](production-homepage-1440.png).
