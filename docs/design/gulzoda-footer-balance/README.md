# Meros footer: ustunlar va kashta belgisi

Aloqa tugmalari logo va atelye tavsifi ostiga ko‘chirildi. Katalog, atelye va xaridorga yordam alohida ustunlarda: o‘ng tomondagi uzun ustun yaratgan katta bo‘shliq yo‘qoldi. Planshetda uchta navigatsiya ustuni, telefonda katalog/atelye va yordam uchun ikki ustunli havolalar ishlatiladi.

Kashta jarayoni belgisi ko‘zi va ipi ko‘rinadigan ignaga, maxsus kashta belgisi gul va yaproqli chambarakka almashtirildi. Tasdiqlangan Meros ranglari, logo, havolalar, savat va test aloqa himoyalari saqlangan.

- [Oldingi desktop](before-desktop.png)
- [Yangi desktop](local-uz-meros-1440.png)
- [Planshet](local-uz-meros-768.png)
- [Telefon](local-uz-meros-390.png)
- [Lokal tekshiruv](local-verification.json): 50/50; UZ/RU/EN, 320/390/600/700/768/900/1000/1100/1304/1440 px. Kamida 44 px bosish maydoni, chiqib ketish/to‘qnashuv, kategoriya filtrlari, sahifa havolalari, savat, manbalar va maslahat tugmalari, klaviatura fokusi, hover, reduced motion hamda tarixiy variantlar tekshirildi. Buyurtma yoki fikr yuborilmadi.
- [Production tekshiruvi](production-verification.json): shu 50 tekshiruv HTTPS saytda ham o‘tdi. [Statik aktivlar](static-delivery.json): 33/33; yangi JS/CSS baytlari, gzip, kesh va xavfsizlik sarlavhalari tekshirildi; oldingi hashli aktivlar ham ochiladi.
- [Saytda ko‘rish](https://new.art-mokhitobon.uz/#sayt-footer), [production desktop](production-uz-meros-1440.png), [production telefon](production-uz-meros-390.png), [deploy qaydi](deployment.json).

Asosiy sahifa Vite orqali yig‘ildi; to‘rtta runtime manbasi, yangi hashli JS/CSS, gzip nusxalari va manifest — jami 9 fayl joylashtirildi. Manifest eng oxirida almashtirildi; oldingi hashli aktivlar va xususiy rollback nusxasi saqlandi. Baza, admin hisoblari va server konfiguratsiyasi bu tahrirda o‘zgartirilmadi.
