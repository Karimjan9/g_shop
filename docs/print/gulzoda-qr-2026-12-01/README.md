# Gulzoda QR-karta

QR manzili: **https://suzani-gulzoda.uz/**. To‘g‘ridan-to‘g‘ri domen kodlangan; tashqi QR yoki kuzatuv xizmati ishlatilmaydi.

Oxirgi so‘rov uchun **telefon raqamisiz bitta karta**: `gulzoda-qr-karta-telefonsiz.png` va `gulzoda-qr-karta-telefonsiz-a6.pdf`. SVG/HTML manbalari shu prefiks bilan saqlangan. PNG va PDFdagi QR alohida qayta o‘qib tekshirildi, PDF matnida telefon raqami yo‘q; natija `telefonsiz-verification.json`da. Quyidagi avvalgi nusxalar ham saqlangan.

- `gulzoda-qr-karta.png` — yuborish va taqdimot uchun 2100 × 2960 px karta.
- `gulzoda-qr-karta-a6.pdf` — bitta A6 karta, nominal 105 × 148 mm.
- `gulzoda-qr-karta-a4-4ta.pdf` — bitta A4 varaqda kesib olish uchun 4 ta karta.
- `gulzoda-qr-karta.svg` — vektor QR/yozuv/bezak va asl PNG logoli tahrirlanadigan manba.
- `gulzoda-qr.png` / `gulzoda-qr.svg` — alohida QR-kod.

Chop etishda PDFni tanlang, **Actual size / 100%** rejimida chiqaring. QR atrofidagi oq chegara saqlansin. Tasdiqlangan Meros logosi tahrirlanmagan va QR ustiga qo‘yilmagan. Krem/bordo/oltin uslubi, kod ostidagi magazin nomi, sayt va tasdiqlangan telefon ishlatilgan.

Kod: QR version 4, H xatoni tuzatish, 4 modul oq chegara. A6 kartada oq chegara bilan QR 57.4 mm. PNG va ikkala PDFning 150 DPI rastri, 420/315 px kichik ko‘rinishlar va siqilgan JPEG sinovi ZXing-C++ bilan tekshirildi: **7/7** o‘tdi; A4dagi to‘rtta kod ham manzilni qaytardi. Fizik telefon kamerasi yoki printer bilan sinov bajarilmagan. Tafsilotlar `details.json` va `verification.json`da.
