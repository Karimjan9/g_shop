# Gulzoda atelyesi

Kashtachilik atelyesining katalogi, internet do‘koni va vizitka sayti. Tasdiqlangan **Nafis atelye** ko‘rinishi krem, bordo va oltin ranglarda ishlangan. Sayt faqat Gulzodaning buyumlari uchun; boshqa sotuvchilar yo‘q.

Mahsulotlar beshta kategoriyaga ajratiladi: **Kiyimlar, Suzanalar, Yostiqlar, Sumkalar, Aksessuarlar**. Katalogda qidiruv, narx va kategoriya filtrlari, saralash, saqlanganlar, mahsulot rasmlari va savat mavjud. Interfeys o‘zbek, rus va ingliz tillarida ishlaydi.

## Lokal ishga tushirish

Talablar: PHP 8.2+, Composer, Node.js 18+, npm va SQLite yoki MySQL. Quyidagi PowerShell buyruqlari yangi lokal nusxa uchun:

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
php artisan migrate
php artisan db:seed
php artisan storage:link
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8016
```

`.env.example` SQLite va `http://127.0.0.1:8016` uchun tayyorlangan. MySQL ishlatilsa, `.env` ichidagi `DB_*` qiymatlarini alohida Gulzoda bazasiga moslang. Mavjud loyiha uchun yangi kalit yaratish yoki bazani qayta yaratish kerak emas; migratsiya va build yetarli.

Bosh sahifa: `http://127.0.0.1:8016/`. Admin kirish: `/login`, boshqaruv: `/admin`. Lokal seeder hali administrator bo‘lmasa `.env` dagi `ADMIN_NAME`, `ADMIN_LOGIN`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` qiymatlari bilan hisob yaratadi. Namuna lokal sozlamalari `admin` / `admin12345`; mavjud administratorning ma’lumotlari o‘zgarmaydi. Production muhitida administrator oldindan yaratilgan bo‘lishi kerak.

Faqat tasdiqlangan Gulzoda kolleksiyasini qo‘shish uchun:

```powershell
php artisan db:seed --class=GulzodaCatalogSeeder
```

Seeder 5 kategoriya, 14 namunaviy mahsulot, 6 portfolio ishi va sahifa bloklarini qo‘shadi. Takroriy ishga tushirish oldindan kiritilgan SKU/slug yoki admin tahrirlarini almashtirmaydi; mavjud yozuvlarni o‘chirmaydi.

## Boshqaruv va so‘rovlar

Admin orqali mahsulot nomi, narxi, suratlari, tarjimalari, mavjudligi, tayyorlash muddati va saralangan holati boshqariladi. Bosh sahifa faqat faol beshta kategoriya ichidagi faol, lokal surati mavjud mahsulotlarni chiqaradi. Tayyor mahsulotning ombor soni tekshiriladi; buyurtma asosidagi buyum alohida belgilanadi.

Savatdan yuborilgan so‘rov serverda buyurtma va mahsulot nusxalari bilan saqlanadi. Narx va jami summa serverdagi katalogdan olinadi. Maxsus kashta formasi esa buyum turi, mato, rang, o‘lcham, byudjet, izoh va ixtiyoriy namuna suratini maxsus so‘rov sifatida saqlaydi. Admin buyurtma va maxsus so‘rov holatini boshqaradi. So‘rov saqlanishi yakuniy narx, mavjudlik yoki yetkazishning tasdiqlanishini anglatmaydi.

Mijoz yuborgan fikr avval tasdiqlash navbatiga tushadi. Faqat admin tasdiqlagan va nashr vaqti kelgan fikrlar ommaviy sahifada ko‘rsatiladi. Shaxsiy telefon va admin izohlari ommaga chiqarilmaydi.

Banner, atelye matni, galereya, kashta jarayoni, buyurtma bosqichlari, maxsus buyurtma bloki, FAQ, yetkazish va footer admin paneldagi alohida, oddiy formalar orqali tahrirlanadi. Galereyaga surat yuklash, kartalarni qo‘shish va olib tashlash mumkin. Tarjimalar va kengaytirilgan sozlamalar ham mavjud. Kalitlar `gulzoda-hero`, `gulzoda-about`, `gulzoda-gallery`, `gulzoda-craft-process`, `gulzoda-order-steps`, `gulzoda-custom`, `gulzoda-faq`, `gulzoda-delivery`, `gulzoda-footer`. Aloqa va xarita uchun `gulzoda-contact` hamda maxsus aloqa sozlamalari mavjud.

Admin panel krem-bordo uslubida, kompyuter va telefon uchun moslangan. 22 bo‘lim Savdo, Katalog, Sayt sahifalari, Sozlamalar va Qo‘shimcha guruhlariga ajratilgan; menyudan nom bo‘yicha qidirish mumkin. Ish stolida yangi buyurtmalar, kashta so‘rovlari va tasdiqlanmagan mijoz fikrlari alohida havolalar bilan ko‘rinadi. Ko‘rsatkichlar haqiqiy bazadan olinadi; buyurtmalar qiymati to‘langan tushum sifatida ko‘rsatilmaydi.

Mahsulot formasida asosiy ma’lumotlar, suratlar, narx va tafsilotlar ketma-ket joylashgan. Tarjimalar yig‘ilgan bo‘limda saqlanadi; xato bo‘lsa avtomatik ochiladi. Pastdagi saqlash paneli ekranda qoladi, saqlanmagan o‘zgarish bilan chiqishda ogohlantiradi. Telefonda ro‘yxatlar amallari ko‘rinadigan kartalarga aylanadi. Och/to‘q rang tanlovi saqlanadi. Livewire va Alpine yagona Vite paketidan ishlaydi; alohida dinamik Livewire JS manzili talab etilmaydi.

## Taqdimot ma’lumotlari

14 mahsulotning dastlabki narxlari namunaviy. Ular omborda tayyor deb ko‘rsatilmaydi: boshlang‘ich holat — buyurtma asosida, tayyor zaxira 0. Tasdiqlangan mijoz fikrlari bo‘lmasa, ruxsat berilgan uchta fikr aniq namuna belgisi bilan ko‘rinadi. Aloqa, ish vaqti va Toshkent markazidagi xarita nuqtasi ham test ma’lumotlari; test telefon va ijtimoiy tarmoq tugmalari haqiqiy aloqa sifatida ishga tushmaydi.

Haqiqiy ma’lumotlar kiritilgach aloqa sozlamalaridagi test belgisini o‘chiring. `gulzoda.sample_prices` ommaviy sayt sozlamasi narxlar haqidagi namuna bildirishini boshqaradi. Fotosurat manbalari `public/design/gulzoda/assets/sources.json` va `resources/images/references/sources.json` da saqlangan. Tasdiqlangan dekorativ banner oldingi maketdan olingan; katalog suratlari haqiqiy buyumlarni ko‘rsatadi.

Tasdiqlangan logo — libos va kashta timsolli **Meros** emblemasi. Asl PNG tahrirsiz `public/brand/gulzoda-logo.png` manzilida; bosh sahifa, aloqa, footer, admin, kirish sahifasi va brauzer belgisida ishlatiladi. Oldingi uchta taklif `/design/gulzoda/logos/` sahifasida saqlangan; birinchi variant tasdiqlangan deb belgilangan.

Telegram, email yoki to‘lov provayderiga tashqi yuborish va ommaviy serverga deploy sozlanmagan. Buyurtmalar lokal loyiha bazasida ko‘rinadi. Server ulanish ma’lumotlari yoki `.codex/` papkasini ommaviy paketga qo‘shmang.

## Tekshirish

```powershell
php artisan test
npm run build
```

PHP testlari alohida xotiradagi SQLite bazasida ishlaydi. Yakuniy tekshiruv: 86 test, 867 assertion. Admin uchun 47 brauzer tekshiruvi va 9 qo‘shimcha o‘zaro ishlash tekshiruvi o‘tdi; haqiqiy dashboard yangilanishi, mobil menyu, ranglar va saqlanmagan o‘zgarishlar tekshirildi. To‘liq sahifa rasmlari, mobil/admin ko‘rinishlari va tekshiruv hisobotlari `docs/implementation/gulzoda/` ichida. Tanlangan dizayn va avvalgi uchta maket dalillari `docs/design/` ichida saqlangan.

Kashta jarayoniga qo‘shilgan to‘rtta haqiqiy suratning manbalari `resources/images/references/additional/sources.json`, ularning mazmuni va sahifadagi joylashuvi `docs/assets/photography-placements.json` da. Jarayon suratlari katalog tovari sifatida qo‘shilmagan. Jarayon galereyasi `/admin/craft-gallery` orqali, rang tanlash surati esa maxsus kashta bloki orqali boshqariladi. Besh kategoriya bo‘yicha 12 ta boshqa do‘kon taklifi `docs/catalog/market-price-references.json` da qayd etilgan; sotuv birligi va o‘lchami alohida solishtirilgan. Gulzodaning narxlari hozircha namunaviy.
