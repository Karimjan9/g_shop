# Suzani Gulzoda domenini ulash — 2026-12-01

Yangi asosiy domen: **https://suzani-gulzoda.uz**. `www.suzani-gulzoda.uz` asosiy domenga yo‘naltiriladi. Foydalanuvchi DNS yozuvlarini hozirgina sozlaganini tasdiqladi. Rasmdagi `169.58.252.161` IP mavjud Gulzoda serveriga mos.

Ushbu hisobot yozilganda ikkala domen Google va Cloudflare ommaviy DNSlarida hali topilmadi. `.uz` vakolatli NS ham oldingi tekshiruvda NXDOMAIN qaytargan. **HTTPS va sayt/botning yakuniy o‘tkazilishi hali bajarilgan deb hisoblanmaydi.** Hozirgi aniq holat serverdagi `/var/lib/gulzoda-domain-migration/state.json` faylida; bu katalogdagi `status.json` tekshiruv paytidagi nusxa.

Serverda tayyorlangan ishlar:

- Faqat yangi ikkita hostname uchun HTTP ACME vhost ochildi. Sertifikat tekshiruv fayli ikkala hostname bilan majburiy IP ulanishida o‘qib tekshirildi. Qolgan yangi domen so‘rovlari HTTPS tayyor bo‘lguncha 503 qaytaradi.
- `gulzoda-domain-migration.timer` yoqilgan. Har ikki daqiqada DNS tekshiriladi; A yozuvlari aynan server IPga qarashi va noto‘g‘ri AAAA bo‘lmasligi talab qilinadi. Kuzatuv 72 soatgacha davom etadi. Tarmoq vaqtincha ishlamasa sayt sozlamalari o‘zgarmaydi.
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
