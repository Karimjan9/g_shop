# Savrak manzili va bot aloqalari — 2026-12-01

Foydalanuvchi tasdiqlagan manzil: **Buxoro viloyati, Shofirkon tumani, Savrak MFY, Savrak qishlog‘i, 21-uy**. Telefon/Telegram: **+998 93 137 38 24**. Instagram: **@gulzodahasanva**.

Lokal va production saytning mavjud aloqa qatori xususiy nusxa bilan yangilandi. To‘liq manzil aloqa kartasida chiqadi. Adminning aloqa formasida endi koordinatalardan tashqari xarita qidiruvi maydoni ham bor. Haqiqiy koordinata kiritilsa u qidiruvdan ustun turadi; eski Toshkent test nuqtasi qaytib chiqmaydi. Ish vaqti tasdiqlanmagan va ommaviy sahifada yashirilgan.

21-uyning aniq koordinatasi tasdiqlanmadi. Foydalanuvchi hozircha manzil bo‘yicha qidiruvni tanladi. To‘liq manzil bilan Google qidiruvi tegishli bo‘lmagan joylarni ham qaytargani uchun xarita **Savrak MFY, Shofirkon, Buxoro, Uzbekistan** hududini qidiradi. Sayt va bot bu aniq uy nuqtasi ekanini da’vo qilmaydi va kelishdan oldin telefon orqali aniqlashtirishni aytadi. Havola [Google Maps qidiruvi](https://www.google.com/maps/search/?api=1&query=Savrak%20MFY%2C%20Shofirkon%2C%20Buxoro%2C%20Uzbekistan) uchun; Google’da yangi biznes yoki uy yozuvi yaratilmagan. URL shakli [Google rasmiy hujjati](https://developers.google.com/maps/documentation/urls/get-started) asosida.

Botning alohida konfiguratsiyasida shu telefon, Telegram, Instagram, manzil va xarita havolasi sozlandi. UZ/RU/EN aloqa menyusida uchta tashqi havola, manzil menyusida Google Maps tugmasi, manzil va atelye haqidagi matnlarda telefon bor. Ikkala koordinata bo‘sh: soxta Telegram venue yuborilmaydi. Token, baza sozlamalari va admin tayinlovi saqlandi. Botning kod/`.env` va bazasi serverda xususiy zaxiralandi; `gulzoda-bot.service` qayta ishga tushdi va faol.

Tekshiruvlar:

- Laravel: **215 test / 2035 assertion**; Pint va Vite build o‘tdi.
- Bot: **37 test**, 36 o‘tdi, ixtiyoriy MySQL integratsiya testi o‘tkazib yuborildi. Lokal va production preflight hamda mavjud bazaga faqat o‘qish ulanishi o‘tdi.
- Chrome va WebKit: lokal hamda productionda har biri **75/75** tekshiruv; UZ/RU/EN, 320/390/1440 px. Kontaktlar, to‘liq manzil, xarita URLi, uy koordinatasi yo‘qligi, konteyner sig‘ishi va gorizontal chiqish tekshirildi. Ilova JS/HTTP xatolari va biznes POST bo‘lmadi.
- Google iframe alohida tarmoq bilan yuklanib ko‘rildi; haqiqiy xarita ekran rasmi saqlandi. Tashqi kontaktlarga xabar yoki haqiqiy Telegram xabari yuborilmadi.

`shop-deployment.json` manba/build xeshlarini, `bot-deployment.json` esa ommaviy kontaktlar va xavfsiz preflight natijasini saqlaydi. `.env`, token, parollar yoki xususiy zaxiralar bu katalogga kiritilmagan.
