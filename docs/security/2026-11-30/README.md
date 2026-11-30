# Gulzoda xavfsizlik tekshiruvi — 2026-11-30

Gulzoda veb-ilovasining kirish, admin, ommaviy buyurtma/fikr, surat yuklash, URL va brauzer himoyalari tekshirildi. Topilgan muammolar tuzatilib, regressiya testlari qo‘shildi. Bu hujjat tekshirilgan yuzalar va natijalarni qayd etadi; barcha mumkin bo‘lgan xato yoki zaifliklar yo‘qligini kafolatlamaydi.

## Bajarilgan ishlar

- **Kirish va ruxsatlar.** Login/parol hajmi cheklangan. Noto‘g‘ri parol va admin huquqi bo‘lmagan hisob bir xil xato beradi; ruxsatsiz hisobga login sessiyasi yoki eslab qolish tokeni yaratilmaydi. Login uchun IP bo‘yicha 30/min va hisob+IP bo‘yicha 5/min cheklovi bor. Sessiya ID/CSRF tokeni kirishda yangilanadi; chiqishda sessiya bekor qilinadi. Parol yoki admin roli o‘zgarsa, keyingi himoyalangan so‘rov va Livewire yangilanishi qayta tekshiriladi. [Laravel autentifikatsiya va sessiya tekshiruvi](https://laravel.com/docs/12.x/authentication#invalidating-sessions-on-other-devices), [Livewire ruxsatlarni saqlab tekshirishi](https://livewire.laravel.com/docs/4.x/security#middleware).
- **HTTP va brauzer.** Har javob uchun yangi CSP nonce beriladi; asosiy sahifada ruxsatsiz inline skript va inline hodisa atributlari bloklanadi. `nosniff`, `DENY`, Referrer/Permissions Policy qo‘shildi; admin/login javoblari `no-store`. Til almashtirish va kirishdan keyingi yo‘naltirishlar tashqi manzilga chiqmaydi. Production Host tekshiruvi JSON POST uchun ham majburiy; ishonchsiz proxy sarlavhalari host/IPni almashtirmaydi. [OWASP CSP](https://cheatsheetseries.owasp.org/cheatsheets/Content_Security_Policy_Cheat_Sheet.html), [OWASP sessiya himoyasi](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html).
- **Suratlar va fayl yo‘llari.** Admin va maxsus so‘rovlar faqat JPG/PNG/WebPni qabul qiladi; kengaytma, aniqlangan format, hajm va piksel o‘lchami tekshiriladi. Bir surat 10000 px chegarasi va 40 million piksel chegarasidan oshmaydi; ko‘p rasm maydonida 20 fayl chegarasi bor. Mahalliy yo‘llarda traversal, takroriy kodlash, backslash va tashqi origin rad etiladi. Xususiy namuna surati faqat admin orqali yuklab olinadi: xavfsiz fayl nomi, `attachment`, `application/octet-stream`, `nosniff`, `no-store`. Saqlash xatosi muvaffaqiyat deb qabul qilinmaydi. [OWASP fayl yuklash himoyalari](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html).
- **Buyurtma va mijoz ma’lumotlari.** Begona telefon raqamini yozish mavjud mijoz profilini almashtirmaydi; har murojaat o‘z kontakt nusxasini saqlaydi. Narx, mahsulot, variant va jami summa bazadan tekshirilishi, atomik saqlash, UUID orqali takroriy yuborish himoyasi va fikrlar moderatsiyasi regressiya bilan tasdiqlandi. Buyurtma/maxsus so‘rov: 10/min va 60/soat; fikr: 3/min va 15/soat, IP bo‘yicha.
- **Frontend va kutubxonalar.** Ommaviy matnlar HTML sifatida ishlamaydi; forma endpointi/rasm/ijtimoiy havolalar tekshiriladi. CSRF tokeni tashqi endpointga yuborilmaydi, forma so‘rovi redirectni qabul qilmaydi. O‘chirish tasdig‘i CSPga mos tashqi JS listenerga ko‘chirildi. Laravel **12.74.0**, Livewire **4.4.10**, Vite **6.4.6** va tegishli bog‘liqliklar yangilandi.
- **Server va fayl ruxsatlari.** Boshqa loyihaning `www-data` foydalanuvchisi o‘qiy olgan sozlamalar keshi yopildi: barcha saqlangan Gulzoda relizlarining `bootstrap/cache`, framework keshi, log va xususiy fayl kataloglari `0700`, mavjud fayllari `0600`. `.env` faqat root va alohida Gulzoda foydalanuvchisiga o‘qiladi. Ommaviy rasmlar ochiq qoladi. Nginx `/storage` ichida faqat JPG/PNG/WebPni beradi; PHP faqat asosiy kirish faylidan ishlaydi. PHP/Nginx versiyalari yashirildi, `HTTP_PROXY` uzatilmaydi, forma POSTlariga qo‘shimcha server cheklovi qo‘yildi. Nginx va FPM konfiguratsiyalari tekshirilib, xizmatlar uzilishsiz qayta yuklandi.

## Lokal tekshiruv natijalari

| Tekshiruv | Natija |
| --- | --- |
| To‘liq PHP suite, alohida SQLite | 211 test, 1998 assertion — o‘tdi |
| JavaScript regressiya testlari | 9 test — o‘tdi |
| Production asset build | O‘tdi |
| Composer va npm audit | Tekshiruv paytida ma’lum zaif bog‘liqlik: 0 |
| Haqiqiy lokal sahifa/admin brauzer sinovi | 67/67 — o‘tdi |
| Qo‘shimcha zararli matn/URL brauzer namunalari | 10/10 — o‘tdi |

Brauzerda qidiruv, kategoriya, tanlanganlar, variantli savat, UZ/RU/EN va 320/390/768/1440 px, login/logout, admin menyulari, banner qoralamasi va Livewire refresh tekshirildi. Ruxsatsiz inline skript CSP bilan, noto‘g‘ri CSRF tokeni 419 bilan bloklandi. Biznes yozuvi yaratilmagan yoki tahrirlanmagan; o‘chirish tasdig‘i bekor qilingan.

Dalillar: [brauzer tekshiruvi](browser-local.json), [ommaviy API tahlili](public-api-audit.json), [zararli matn/URL tekshiruvi](public-storefront-browser.json), [bog‘liqliklar auditi](dependencies.json), [Composer](composer-audit-after.json), [npm](npm-audit-after.json), [deploy paketi skani](package-scan.json).

## Production holati

**Serverga joylandi:** [new.art-mokhitobon.uz](https://new.art-mokhitobon.uz), reliz `20261130T180042Z`. Baza va konfiguratsiya zaxirasi tekshirildi; oldingi reliz qaytish uchun saqlangan. Biznes yozuvlari soni o‘zgarmadi, admin paroli saqlandi.

Production brauzerida **68/68**, serverda **38/38** tekshiruv o‘tdi. HTTPS sertifikati odatdagi tartibda tekshirildi; nonce CSP, CSRF 419, admin/Livewire, xavfsiz cookie, xususiy yo‘llar va boshqa FPM foydalanuvchisidan fayllarni ajratish tasdiqlandi. Kutilmagan JS/CSP xatosi yoki biznes ma’lumoti o‘zgarishi yo‘q. Serverdagi boshqa loyihalarning **9 konfiguratsiya fayli** xeshi va **5 hostname** javob holati avvalgidek qoldi. Sessiya shifrlanishi yoqilgani sabab eski kirish sessiyasi bir marta qayta login talab qilishi mumkin.

Dalillar: [production brauzer](browser-production.json), [server tekshiruvi](server-verification.json), [deploy qaydi](deployment.json).

## Qolgan amaliy chegaralar

- Admin/login/Livewire sahifalarida joriy Alpine interfeysi uchun `unsafe-eval` ruxsati saqlangan; ommaviy sahifada yo‘q. `style-src` inline uslublarga ruxsat beradi. Bu CSPni yanada toraytirish uchun alohida frontend moslashtirishi kerak.
- Telefon raqami shaklan tekshiriladi, egaligi SMS/OTP orqali tasdiqlanmaydi. Buyurtma va kontaktni admin tekshiradi. Buyurtma tasdiqlanmaguncha zaxira band qilinmaydi; yakuniy mavjudlik va narx kelishiladi.
- Audit natijasi shu sanaga va tekshirilgan kodga tegishli. Yangi zaifliklar e’lon qilinishi mumkin; kutubxonalarni yangilash va regressiya tekshiruvlarini davom ettirish kerak. Tashqi DDoS sinovi, to‘lov provayderi yoki alohida Telegram botning ichki auditi ushbu ish doirasiga kirmaydi.
- Amaldagi admin paroli, biznes ma’lumotlari va tasdiqlangan dizayn almashtirilmadi. Hisobotga hisob rekvizitlari, tokenlar, maxfiy konfiguratsiya yoki xususiy backup qiymatlari kiritilmagan.
