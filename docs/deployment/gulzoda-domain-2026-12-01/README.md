# Suzani Gulzoda domenini ulash — 2026-12-01

Yangi asosiy domen: **https://suzani-gulzoda.uz**. `www.suzani-gulzoda.uz` asosiy domenga yo‘naltiriladi. Foydalanuvchi DNS yozuvlarini hozirgina sozlaganini tasdiqladi. Rasmdagi `169.58.252.161` IP mavjud Gulzoda serveriga mos.

**O‘tkazish yakunlandi:** avtomatik xizmat 2026-12-01 soat **16:09:30 (Toshkent)** da `active` holatiga o‘tdi. Yangi asosiy domen HTTPS bilan 200 qaytaradi; `www` va eski ikki hostname yangi domenga path/queryni saqlab 301 beradi. Google/Cloudflare orqali ikkala A yozuvi `169.58.252.161` ekanligi tekshirildi. Let’s Encrypt sertifikati asosiy va `www` nomlarini qamrab oladi, 2027-03-01 gacha amal qiladi.

Shop konfiguratsiyasi va botning server/lokal WEBSITE_URL qiymati yangi domenga mos. Botning yangi uch tilli havolalari qayta o‘qib tekshirildi, preflight va bazaga faqat o‘qish ulanishi o‘tdi; Nginx va bot faol. Kuzatuv timeri muvaffaqiyatdan keyin avtomatik o‘chgan. Ba’zi mahalliy resolverlar oldingi NXDOMAINni keshlayotgani kuzatildi: tekshiruvda DNS IPsi bevosita berildi, **TLS tekshiruvi o‘chirilmagan**.

Yakuniy brauzer tekshiruvi: **33/33**; UZ/RU/EN, 320/390/1440 px, canonical va aktiv URLlari, secure host-only sessiya, 23 katalog mahsuloti, haqiqiy kontaktlar, mahsulot oynasi va savat. Ilova JS/HTTP xatosi yoki biznes POST yo‘q. `active-browser-verification.json`, mobil ekran rasmlari va `active-runtime-verification.txt` yakuniy dalillarni saqlaydi. `status.json` avtomatik xizmat holatining nusxasi; undagi `dns_checks` oxirgi kutish davrining tarixiy natijasi, `runtime_environment_changed` esa boshlang‘ich tayyorlash belgisi sifatida qolgan.

Tayyorlash va avtomatik o‘tkazish tartibi:

- Faqat yangi ikkita hostname uchun HTTP ACME vhost ochildi. Sertifikat tekshiruv fayli ikkala hostname bilan majburiy IP ulanishida o‘qib tekshirildi. Qolgan yangi domen so‘rovlari HTTPS tayyor bo‘lguncha 503 qaytaradi.
- `gulzoda-domain-migration.timer` dastlab yoqildi. Har ikki daqiqada DNS tekshirildi; A yozuvlari aynan server IPga qarashi va noto‘g‘ri AAAA bo‘lmasligi talab qilindi. Muvaffaqiyatli o‘tkazishdan so‘ng timer o‘chdi.
- DNS tayyor bo‘lgach Let’s Encrypt sertifikati olinadi. Sertifikatda asosiy va `www` nomlari tekshiriladi. Muvaffaqiyatsiz sertifikat urinishlari bir soatda bittadan ko‘p bajarilmaydi.
- Shundan keyin faqat Gulzoda Nginx konfiguratsiyasi yangilanadi. Eski ikki hostname va yangi `www` path/queryni saqlab yangi asosiy domenga 301 beradi. Shop `APP_URL`, `TRUSTED_HOSTS` yangilanadi, sessiya cookie domeni host-only qoladi, konfiguratsiya keshi qayta yig‘iladi. Avvalgi xavfsizlik, rate limit, storage va gzip qoidalari saqlanadi.
- Yangi HTTPS, canonical URL, kirish/health sahifalari, redirectlar va yopiq yo‘llar tekshirilgach botning `WEBSITE_URL` qiymati yangilanadi. Bot preflight, mavjud bazaga faqat o‘qish tekshiruvi va UZ/RU/EN menyu konfiguratsiyasi tekshiriladi; keyin yagona xizmat qayta boshlanadi. Telegramga xabar yuborilmaydi.
- Kod/konfiguratsiya/env va bot bazasi xususiy zaxiralanadi. Aktivlashtirish xatosida qaytarish amallari mustaqil bajariladi; bot qayta boshlanishidagi xato web saytni tiklashni to‘sib qo‘ymaydi. Muvaffaqiyatdan keyin timer o‘zini o‘chiradi. E’tibor talab qiluvchi xatoda ham avtomatik qayta o‘zgartirish to‘xtaydi.

Amaldagi sayt 200, Nginx va bot xizmati faol ekani tekshirildi. Boshqa saytlar/FPM konfiguratsiya xeshlari o‘zgarmagan. Tegishli Laravel tekshiruvlari: **70 test / 614 assertion** o‘tdi. Domen ulash uchun frontend yoki backend manba kodini almashtirish talab qilinmaydi; runtime URLlar konfiguratsiyadan olinadi.

Operatsion fayllar:

```text
/usr/local/sbin/gulzoda-domain-migration.py
/etc/systemd/system/gulzoda-domain-migration.service
/etc/systemd/system/gulzoda-domain-migration.timer
/var/lib/gulzoda-domain-migration/state.json
```

`preparation.json` tayyorlash natijasini va bajariladigan skript xeshini saqlaydi. Serverda skript root-only; zaxiralar `/root/gulzoda-domain-migration-*` ichida 0600/0700. Parol, token yoki `.env` bu hisobotga kiritilmagan. Lokal xususiy `.codex/domain-migration/status.py` orqali holatni qayta o‘qish va muvaffaqiyatdan so‘ng lokal deploy holatini yangilash mumkin.
