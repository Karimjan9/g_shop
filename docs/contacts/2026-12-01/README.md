# Tasdiqlangan aloqa ma’lumotlari — 2026-12-01

Foydalanuvchi yuborgan Instagram ekran rasmi va telefon/Telegram uchun aniq tasdig‘i asosida:

- Telefon: **+998 93 137 38 24**, havola `tel:+998931373824`.
- Telegram: **+998 93 137 38 24**, havola `https://t.me/+998931373824`.
- Instagram: **@gulzodahasanva**, havola `https://www.instagram.com/gulzodahasanva/`.

Lokal va production bazasidagi mavjud `gulzoda-contact` yozuvining shu aloqa maydonlari yangilandi. `is_demo=false` orqali haqiqiy havolalar faollashdi. Boshqa metadata va tarjimalar saqlandi; shu uch identifikatorning eskirgan tarjima override’lari tozalandi. Aloqa qatori tranzaksiyada yangilandi va avvalgi holat ommaviy papkadan tashqaridagi, cheklangan ruxsatli nusxaga saqlandi.

Manzil, ish vaqti va xarita hali tasdiqlanmagan. Ularning namuna qiymatlari admin bazasida saqlanadi, amaldagi backend ularni haqiqiy manzil sifatida ommaviy sahifada ko‘rsatmaydi. Buyurtmalar, boshqa biznes yozuvlari, parollar va bot xizmati o‘zgarmadi. Berilgan shaxsiy Telegram havolasi mavjud bot fallback’idan ustun turadi.

Footerning UZ/RU/EN ogohlantirishi endi faqat namuna belgili ma’lumotlarga tegishli umumiy matn beradi; haqiqiy kontaktlar test sifatida tavsiflanmaydi. `public/storefront/i18n.js` o‘zgartirilib, Vite build bajarildi. Serverdagi avvalgi manba va manifest tekshirilib, xususiy backup olindi; yangi JS/gzip tayyor bo‘lgach manifest oxirida almashtirildi.

Tekshiruvlar: UZ/RU/EN va 320/390/1440 pxda aloqa/footerning telefon, Telegram, Instagram havolalari, test tugmalarining yo‘qligi, tasdiqlanmagan manzil/xaritaning yashirilishi hamda gorizontal chiqish tekshirildi. Lokal 77/77 va production 77/77 tekshiruv o‘tdi; JavaScript xatosi yoki biznes POST yo‘q. [Lokal hisobot](local-verification.json), [production hisobot](production-verification.json), [deploy qaydi](deployment.json). Sinovda tashqi profil ochilmadi yoki xabar yuborilmadi.

Telefon orqali Telegram havolasining shakli [Telegram rasmiy hujjati](https://core.telegram.org/api/links#phone-number-links) bilan solishtirildi. Profilning Telegram ichida ochilishi yoki raqam bo‘yicha topish maxfiylik sozlamalari bu tekshiruvda tasdiqlanmadi.

Ko‘rinishlar: [production aloqa — 390 px](production-contact-390.png), [production footer — 390 px](production-footer-390.png).
