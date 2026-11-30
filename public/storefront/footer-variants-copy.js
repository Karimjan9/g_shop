const copy = {
  previewLabel:['Footer variantlari','Варианты футера','Footer designs'],
  previewBack:['Uchalasini taqqoslash','Сравнить три варианта','Compare all three'],
  merosName:['Meros','Meros','Meros'],
  nafisName:['Nafis','Nafis','Nafis'],
  imzoName:['Imzo','Imzo','Imzo'],
  merosTag:['NAQSH VA AN’ANA','УЗОР И ТРАДИЦИЯ','PATTERN AND TRADITION'],
  merosTitle:['Har naqshda bir hikoya.','В каждом узоре своя история.','A story in every pattern.'],
  merosText:['Milliy kashta bilan bezalgan kiyimlar va uyingiz uchun nafis buyumlar.','Одежда и изящные вещи для дома, украшенные национальной вышивкой.','Clothing and elegant pieces for your home, adorned with traditional embroidery.'],
  nafisTag:['GULZODA KASHTACHILIK ATELYESI','GULZODA — АТЕЛЬЕ ВЫШИВКИ','GULZODA EMBROIDERY ATELIER'],
  nafisTitle:['An’ana bilan yaratilgan. Siz uchun.','Создано с уважением к традициям. Для вас.','Inspired by tradition. Made for you.'],
  nafisText:['Sevimli naqshingizni toping yoki g‘oyangizni biz bilan birga buyumga aylantiring.','Найдите любимый узор или вместе с нами воплотите свою идею в изделии.','Find your favourite pattern or turn your idea into a piece with us.'],
  imzoTag:['G‘OYANGIZDAN BOSHLANADI','ВСЁ НАЧИНАЕТСЯ С ВАШЕЙ ИДЕИ','IT STARTS WITH YOUR IDEA'],
  imzoTitle:['Birga chiroyli buyum yarataylik.','Давайте создадим красивую вещь вместе.','Let’s create something beautiful together.'],
  imzoText:['Rang, naqsh va o‘lcham — sizga mos kashta haqida gaplashamiz.','Цвет, узор и размер — обсудим вышивку, которая подойдёт вам.','Let’s talk about colour, pattern and size for embroidery that suits you.'],
  explore:['Kolleksiyani ko‘rish','Смотреть коллекцию','Explore the collection'],
  discuss:['Kashta haqida suhbat','Поговорим о вышивке','Let’s talk embroidery'],
  findUs:['Biz bilan bog‘laning','Свяжитесь с нами','Get in touch'],
  buyerHelp:['Xaridorga yordam','Помощь покупателю','Customer help'],
  follow:['Gulzodaga yaqinroq','Ближе к Gulzoda','Closer to Gulzoda'],
  readMore:['Atelyeni kashf eting','Откройте для себя ателье','Discover the atelier'],
  quickHelp:['Tanlashdan buyurtmagacha','От выбора до заказа','From choosing to ordering'],
  craftNote:['Kiyimlar · Suzanalar · Yostiqlar · Sumkalar · Aksessuarlar','Одежда · Сюзане · Подушки · Сумки · Аксессуары','Clothing · Suzani · Cushions · Bags · Accessories'],
  handcrafted:['Kashtachilikka mehr bilan','С любовью к вышивке','With a love for embroidery'],
  footerNav:['Footer navigatsiyasi','Навигация в футере','Footer navigation'],
};

export function footerCopy(locale = 'uz') {
  const index = locale === 'ru' ? 1 : locale === 'en' ? 2 : 0;
  return Object.fromEntries(Object.entries(copy).map(([key, values]) => [key, values[index]]));
}
