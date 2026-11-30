<?php

return [
    'brand' => 'Gulzoda',
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'login' => env('ADMIN_LOGIN', 'admin'),
        'email' => env('ADMIN_EMAIL', 'admin@gulzoda-shop.local'),
        'password' => env('ADMIN_PASSWORD', 'admin12345'),
    ],
    'asset_path' => '/design/gulzoda/assets/',
    'categories' => [
        'kiyimlar' => ['name' => 'Kiyimlar', 'note' => 'Liboslarda milliy naqshlar', 'image' => 'jaket-och-rang-gul-kashtali-modelda.jpg', 'ru' => 'Одежда', 'en' => 'Clothing', 'notes' => ['ru' => 'Национальные узоры на одежде', 'en' => 'Traditional patterns on clothing']],
        'suzanalar' => ['name' => 'Suzanalar', 'note' => 'Interyer uchun kashtali bezak', 'image' => 'suzana-romb-va-gul-naqshli-devorda.jpg', 'ru' => 'Сюзане', 'en' => 'Suzani', 'notes' => ['ru' => 'Вышитый декор для интерьера', 'en' => 'Embroidered décor for interiors']],
        'yostiqlar' => ['name' => 'Yostiqlar', 'note' => 'Uyga rang va iliqlik', 'image' => 'yostiq-oq-qizil-kok-gul-kashtali-skameykada.jpg', 'ru' => 'Подушки', 'en' => 'Cushions', 'notes' => ['ru' => 'Цвет и уют для дома', 'en' => 'Colour and warmth for the home']],
        'sumkalar' => ['name' => 'Sumkalar', 'note' => 'Har kuni yoningizda', 'image' => 'sumka-krem-anor-gul-kashtali-eshikda.jpg', 'ru' => 'Сумки', 'en' => 'Bags', 'notes' => ['ru' => 'Рядом с вами каждый день', 'en' => 'By your side every day']],
        'aksessuarlar' => ['name' => 'Aksessuarlar', 'note' => 'Kichik buyumlarda nafis kashta', 'image' => 'aksessuar-gul-kashtali-xaltacha.jpg', 'ru' => 'Аксессуары', 'en' => 'Accessories', 'notes' => ['ru' => 'Тонкая вышивка на небольших изделиях', 'en' => 'Delicate embroidery on small pieces']],
    ],
    'product_descriptions' => [
        'GZ-101' => [
            'ru' => 'На светлом жакете — цветы и ветви в синих, красноватых и золотистых тонах.',
            'en' => 'A light-coloured jacket with flower and branch patterns in blue, reddish and golden tones.',
        ],
        'GZ-201' => [
            'ru' => 'Композиция из гранатов, крупных цветов и тонких ветвей на светлом фоне.',
            'en' => 'A composition of pomegranates, large flowers and slender branches on a light background.',
        ],
        'GZ-301' => [
            'ru' => 'Красные и синие цветочные узоры на светлой ткани. Пример декора для зоны отдыха.',
            'en' => 'Red and blue floral patterns on light fabric. A decorative example for a seating area.',
        ],
        'GZ-401' => [
            'ru' => 'Кремовая ткань, красные гранаты, зелёные ветви и центр с синим цветком.',
            'en' => 'Cream fabric, red pomegranates, green branches and a blue floral centre.',
        ],
        'GZ-102' => [
            'ru' => 'Чапан на чёрной основе, украшенный крупными разноцветными цветами и листьями.',
            'en' => 'A black chapan decorated with large, colourful flowers and leaves.',
        ],
        'GZ-202' => [
            'ru' => 'Сюзане, в котором сочетаются красноватые цветы, птицы и ветви мягких оттенков.',
            'en' => 'A suzani combining reddish flowers, birds and softly coloured branches.',
        ],
        'GZ-402' => [
            'ru' => 'Композиция из крупных красных и синих цветов и зелёных листьев на кремовом фоне.',
            'en' => 'Large red and blue flowers with green leaves on a cream background.',
        ],
        'GZ-501' => [
            'ru' => 'Мелкие цветы на светлой ткани и форма с завязками. Стороннее фото-пример для коллекции аксессуаров.',
            'en' => 'Small flowers on light fabric and a drawstring shape. An external reference photograph for the accessories collection.',
        ],
        'GZ-203' => [
            'ru' => 'Крупная насыщенная узорами композиция с деревом, гранатами, птицами и животными.',
            'en' => 'A large, richly patterned composition featuring a tree, pomegranates, birds and animals.',
        ],
        'GZ-302' => [
            'ru' => 'Синий круг, гранатовые узоры и зелёные листья на кремовом фоне.',
            'en' => 'A blue circle, pomegranate motifs and green leaves on a cream background.',
        ],
        'GZ-103' => [
            'ru' => 'Длинный чапан с крупными синими цветами и листьями на светлой ткани.',
            'en' => 'A long chapan with large blue flowers and leaves on light fabric.',
        ],
        'GZ-204' => [
            'ru' => 'Настенный декор с ромбовидными секциями, крупными цветочными медальонами и узорной каймой.',
            'en' => 'A wall decoration with diamond-shaped sections, large floral medallions and a patterned border.',
        ],
        'GZ-403' => [
            'ru' => 'Светлая тканевая сумка, украшенная красными цветами и зелёными ветвями.',
            'en' => 'A light fabric bag decorated with red flowers and green branches.',
        ],
        'GZ-205' => [
            'ru' => 'Ромбовидная композиция с цветами и гранатами на длинной вышитой ткани. Доступны два близких ракурса.',
            'en' => 'A diamond-shaped composition of flowers and pomegranates on a long embroidered textile. View it from two close angles.',
        ],
    ],
    'contact' => [
        'phone' => '+998 90 000 00 00',
        'telegram' => '@gulzoda_atelier_test',
        'instagram' => '@gulzoda_atelier_test',
        'address' => 'Toshkent markazi — namuna manzil',
        'hours' => 'Dushanba–Shanba, 09:00–18:00 — namuna',
        'map' => ['lat' => 41.311081, 'lng' => 69.240562, 'zoom' => 13],
        'demo' => true,
    ],
    'content' => [
        'hero' => [
            'eyebrow' => 'GULZODA ATELYESI',
            'title' => 'Liboslar va kashtali buyumlar',
            'text' => 'Tayyor mahsulotlar va maxsus kashta.',
            'primary_label' => 'Katalogni ko‘rish', 'primary_link' => '#katalog',
            'secondary_label' => 'Kashta buyurtmasi', 'secondary_link' => '#maxsus-kashta',
        ],
        'about' => [
            'eyebrow' => 'GULZODA ATELYESI',
            'title' => 'Bir naqsh. Turli buyumlarda o‘ziga xos ko‘rinish.',
            'text' => 'Gulzoda — kashtali liboslar va uy bezaklarini bir joyga jamlagan atelye. Kolleksiyadan buyum tanlang yoki rang, naqsh va o‘lchamni o‘zingizga moslashtirish uchun murojaat qiling.',
            'image' => '/design/gulzoda/assets/qolda-kashta-jarayoni.jpg',
            'detail_image' => '/design/gulzoda/assets/suzana-och-rang-anor-va-gul-naqshli.jpg',
            'image_note' => 'Kashta jarayonining tashqi surat namunasi',
        ],
        'gallery' => [
            ['image' => '/design/gulzoda/assets/suzana-och-rang-anor-va-gul-naqshli.jpg', 'title' => 'Anor va gul naqshlari'],
            ['image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg', 'title' => 'Libosda gul kashtasi'],
            ['image' => '/design/gulzoda/assets/sumka-krem-anor-gul-kashtali-eshikda.jpg', 'title' => 'Sumkada milliy naqsh'],
            ['image' => '/design/gulzoda/assets/suzana-gul-qush-va-anor-naqshli-yaqin.jpg', 'title' => 'Gul, qush va anor kashtasi'],
        ],
        'craft_process' => [
            ['title' => 'Naqsh va rang', 'text' => 'Buyumga mos naqsh, ranglar va joylashuvni tanlaymiz.'],
            ['title' => 'Mato va andaza', 'text' => 'Mato, o‘lcham va foydalanish maqsadini kelishamiz.'],
            ['title' => 'Kashta ishlovi', 'text' => 'Kelishilgan namunaga muvofiq kashta tayyorlanadi.'],
            ['title' => 'Yakuniy tekshiruv', 'text' => 'Tayyor buyum va topshirish tafsilotlarini tasdiqlaymiz.'],
        ],
        'craft_gallery' => [
            ['image' => '/design/gulzoda/assets/chambarakda-kashta-tikish-qollar.jpg', 'title' => 'Chambarakda qo‘l kashtasi'],
            ['image' => '/design/gulzoda/assets/kashta-detali-chambarakda.jpg', 'title' => 'Naqsh va chok detali'],
            ['image' => '/design/gulzoda/assets/gulli-xoch-kashta-tagliklar-va-qaychi.jpg', 'title' => 'Gulli xoch kashta tagliklar'],
        ],
        'order_steps' => [
            ['title' => 'Buyumni tanlang', 'text' => 'Katalogdan tanlang yoki maxsus kashta g‘oyangizni yozing.'],
            ['title' => 'So‘rov qoldiring', 'text' => 'Telefon, izoh va kerakli tafsilotlarni yuboring.'],
            ['title' => 'Birga kelishamiz', 'text' => 'Narx, o‘lcham, tayyorlash va yetkazish shartlari aniqlanadi.'],
            ['title' => 'Tasdiqlash', 'text' => 'Atelye bilan kelishilgach buyurtma tasdiqlanadi.'],
        ],
        'custom' => [
            'eyebrow' => 'MAXSUS KASHTA',
            'title' => 'Buyumga mos naqsh. Sizga mos kashta.',
            'text' => 'Libos, suzana, yostiq, sumka yoki aksessuar uchun rang va naqshni birga tanlaymiz. O‘lcham, muddat va narx so‘rovdan so‘ng kelishiladi.',
            'image' => '/design/gulzoda/assets/qolda-gul-kashtalash-jarayoni.jpg',
            'image_alt' => 'Matoga igna va ip bilan qo‘lda gul kashtasi tikish',
            'consultation_image' => '/design/gulzoda/assets/rangli-kashta-iplar-qutisi.jpg',
            'consultation_image_alt' => 'Ranglar bo‘yicha ajratilgan kashta iplari',
            'button' => 'Kashta buyurtmasi',
        ],
        'delivery' => [
            ['title' => 'Atelyedan olish', 'text' => 'Tayyor buyumni olish kuni va manzili alohida kelishiladi.'],
            ['title' => 'Yetkazib berish', 'text' => 'Hududingiz, buyum hajmi va tashuvchi bo‘yicha narx hamda muddat buyurtma tasdiqlanishidan oldin aytiladi.'],
            ['title' => 'To‘lov va qaytarish', 'text' => 'To‘lov usuli va qaytarish shartlari buyum turi hamda individual ishlovga qarab oldindan kelishiladi.'],
        ],
        'faq' => [
            ['question' => 'Suratdagi naqshni boshqa buyumga ishlash mumkinmi?', 'answer' => 'Buyum turi, mato va naqsh o‘lchamiga qarab imkoniyatini birga ko‘rib chiqamiz.'],
            ['question' => 'Maxsus buyurtma qancha vaqtda tayyorlanadi?', 'answer' => 'Muddat naqsh murakkabligi, buyum soni va atelyening bandligiga qarab so‘rovdan keyin kelishiladi.'],
            ['question' => 'Katalogdagi narxlar yakuniymi?', 'answer' => 'Taqdimot belgisi bor mahsulotlarda narx namunaviy. Yakuniy narx va mavjudlik buyurtma tasdiqlanishidan oldin aniqlanadi.'],
            ['question' => 'Rang va o‘lchamni o‘zgartirish mumkinmi?', 'answer' => 'Maxsus buyurtma formasida istagingizni yozing. Mos mato, rang va o‘lcham alohida kelishiladi.'],
        ],
        'footer' => ['title' => 'Gulzoda atelyesi', 'text' => 'Kashtali liboslar, uy bezaklari va maxsus kashta buyurtmalari.'],
    ],
    // Only used as explicitly labelled examples until approved feedback exists.
    'demo_reviews' => [
        ['id' => 'sample-1', 'name' => 'Dilnoza — namuna', 'city' => 'Toshkent', 'quote' => 'Naqsh va rang uyg‘unligi juda yoqdi. Buyumni tanlash jarayoni qulay.', 'rating' => 5, 'demo' => true],
        ['id' => 'sample-2', 'name' => 'Madina — namuna', 'city' => 'Samarqand', 'quote' => 'Uy bezagiga mos suzana va yostiqni bir joydan ko‘rish qulay bo‘ldi.', 'rating' => 5, 'demo' => true],
        ['id' => 'sample-3', 'name' => 'Shahnoza — namuna', 'city' => 'Buxoro', 'quote' => 'Maxsus kashta uchun rang va o‘lcham haqidagi istakni yozib qoldirish mumkin.', 'rating' => 5, 'demo' => true],
    ],
    'translations' => [
        'ru' => [
            'contact' => ['address' => 'Центр Ташкента — пример адреса', 'hours' => 'Понедельник–Суббота, 09:00–18:00 — пример'],
            'content' => [
                'hero' => ['title' => 'Вышитая одежда и изящные изделия', 'text' => 'Национальная вышивка на одежде, сюзане, подушках, сумках и аксессуарах. Коллекция и индивидуальные заказы.', 'primary_label' => 'Смотреть каталог', 'secondary_label' => 'Заказать вышивку'],
                'about' => ['title' => 'Один узор. Особенный характер каждого изделия.', 'text' => 'Gulzoda объединяет вышитую одежду и декор для дома. Выберите изделие или обсудите подходящие вам цвет, узор и размер.', 'image_note' => 'Стороннее фото процесса вышивки'],
                'gallery' => [
                    ['image' => '/design/gulzoda/assets/suzana-och-rang-anor-va-gul-naqshli.jpg', 'title' => 'Гранаты и цветочные узоры'],
                    ['image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg', 'title' => 'Цветочная вышивка на одежде'],
                    ['image' => '/design/gulzoda/assets/sumka-krem-anor-gul-kashtali-eshikda.jpg', 'title' => 'Национальный узор на сумке'],
                    ['image' => '/design/gulzoda/assets/suzana-gul-qush-va-anor-naqshli-yaqin.jpg', 'title' => 'Вышивка с цветами, птицами и гранатами'],
                ],
                'craft_gallery' => [
                    ['image' => '/design/gulzoda/assets/chambarakda-kashta-tikish-qollar.jpg', 'title' => 'Ручная вышивка в пяльцах'],
                    ['image' => '/design/gulzoda/assets/kashta-detali-chambarakda.jpg', 'title' => 'Детали узора и стежков'],
                    ['image' => '/design/gulzoda/assets/gulli-xoch-kashta-tagliklar-va-qaychi.jpg', 'title' => 'Цветочные подставки с вышивкой крестом'],
                ],
                'craft_process' => [
                    ['title' => 'Узор и цвет', 'text' => 'Выбираем узор, палитру и расположение.'],
                    ['title' => 'Ткань и размер', 'text' => 'Согласуем ткань, размер и назначение изделия.'],
                    ['title' => 'Вышивка', 'text' => 'Вышивка выполняется по согласованному образцу.'],
                    ['title' => 'Проверка', 'text' => 'Проверяем готовое изделие и согласуем передачу.'],
                ],
                'order_steps' => [
                    ['title' => 'Выберите изделие', 'text' => 'Выберите из каталога или опишите идею вышивки.'],
                    ['title' => 'Оставьте заявку', 'text' => 'Укажите телефон, пожелания и детали.'],
                    ['title' => 'Обсудим детали', 'text' => 'Согласуем цену, размер, сроки и доставку.'],
                    ['title' => 'Подтверждение', 'text' => 'Заказ подтверждается после согласования с ателье.'],
                ],
                'custom' => ['eyebrow' => 'ИНДИВИДУАЛЬНАЯ ВЫШИВКА', 'title' => 'Узор для изделия. Вышивка для вас.', 'text' => 'Подберём цвет и узор для одежды, сюзане, подушки, сумки или аксессуара. Размер, сроки и цена согласуются после заявки.', 'button' => 'Заказать вышивку', 'image_alt' => 'Ручная цветочная вышивка иглой и нитью на ткани', 'consultation_image_alt' => 'Нити для вышивки, разложенные по цветам'],
                'delivery' => [
                    ['title' => 'Самовывоз', 'text' => 'День и адрес получения согласуются отдельно.'],
                    ['title' => 'Доставка', 'text' => 'Стоимость и сроки зависят от региона, размера изделия и перевозчика и согласуются до подтверждения.'],
                    ['title' => 'Оплата и возврат', 'text' => 'Способ оплаты и условия возврата согласуются с учётом индивидуальной работы.'],
                ],
                'faq' => [
                    ['question' => 'Можно перенести узор на другое изделие?', 'answer' => 'Обсудим возможность с учётом ткани, размера и вида изделия.'],
                    ['question' => 'Сколько времени занимает индивидуальный заказ?', 'answer' => 'Срок согласуется после заявки и зависит от сложности, количества и загрузки ателье.'],
                    ['question' => 'Цена в каталоге окончательная?', 'answer' => 'Изделия с отметкой примера имеют демонстрационные цены. Итоговая цена и наличие уточняются до подтверждения.'],
                    ['question' => 'Можно изменить цвет и размер?', 'answer' => 'Опишите пожелания в форме индивидуального заказа. Материал, цвет и размер согласуются отдельно.'],
                ],
                'footer' => ['title' => 'Ателье Gulzoda', 'text' => 'Вышитая одежда, декор для дома и индивидуальная вышивка.'],
            ],
            'demo_reviews' => [
                ['id' => 'sample-1', 'name' => 'Дильноза — пример', 'city' => 'Ташкент', 'quote' => 'Мне понравилось сочетание цветов и узора. Удобно выбирать изделие.', 'rating' => 5, 'demo' => true],
                ['id' => 'sample-2', 'name' => 'Мадина — пример', 'city' => 'Самарканд', 'quote' => 'Удобно посмотреть подходящие для дома сюзане и подушки в одном месте.', 'rating' => 5, 'demo' => true],
                ['id' => 'sample-3', 'name' => 'Шахноза — пример', 'city' => 'Бухара', 'quote' => 'Можно оставить пожелания к цвету и размеру индивидуальной вышивки.', 'rating' => 5, 'demo' => true],
            ],
        ],
        'en' => [
            'contact' => ['address' => 'Central Tashkent — sample address', 'hours' => 'Monday–Saturday, 09:00–18:00 — sample'],
            'content' => [
                'hero' => ['title' => 'Embroidered clothing and elegant pieces', 'text' => 'Traditional embroidery on clothing, suzani, cushions, bags and accessories. Explore the collection or request a custom piece.', 'primary_label' => 'Browse the catalogue', 'secondary_label' => 'Custom embroidery'],
                'about' => ['title' => 'One pattern. A different character in every piece.', 'text' => 'Gulzoda brings embroidered clothing and home décor together. Choose a piece or discuss your preferred colour, pattern and size.', 'image_note' => 'External photograph illustrating the embroidery process'],
                'gallery' => [
                    ['image' => '/design/gulzoda/assets/suzana-och-rang-anor-va-gul-naqshli.jpg', 'title' => 'Pomegranates and floral patterns'],
                    ['image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg', 'title' => 'Floral embroidery on clothing'],
                    ['image' => '/design/gulzoda/assets/sumka-krem-anor-gul-kashtali-eshikda.jpg', 'title' => 'Traditional patterns on a bag'],
                    ['image' => '/design/gulzoda/assets/suzana-gul-qush-va-anor-naqshli-yaqin.jpg', 'title' => 'Flowers, birds and pomegranate embroidery'],
                ],
                'craft_gallery' => [
                    ['image' => '/design/gulzoda/assets/chambarakda-kashta-tikish-qollar.jpg', 'title' => 'Hand embroidery in a hoop'],
                    ['image' => '/design/gulzoda/assets/kashta-detali-chambarakda.jpg', 'title' => 'Pattern and stitch details'],
                    ['image' => '/design/gulzoda/assets/gulli-xoch-kashta-tagliklar-va-qaychi.jpg', 'title' => 'Floral cross-stitch coasters'],
                ],
                'craft_process' => [
                    ['title' => 'Pattern and colour', 'text' => 'We choose the pattern, palette and placement.'],
                    ['title' => 'Fabric and size', 'text' => 'We agree on the fabric, size and purpose.'],
                    ['title' => 'Embroidery', 'text' => 'The embroidery follows the agreed sample.'],
                    ['title' => 'Final review', 'text' => 'We review the piece and arrange handover.'],
                ],
                'order_steps' => [
                    ['title' => 'Choose a piece', 'text' => 'Browse the collection or describe your embroidery idea.'],
                    ['title' => 'Send a request', 'text' => 'Add your phone number, wishes and details.'],
                    ['title' => 'Agree on details', 'text' => 'Price, size, production time and delivery are discussed.'],
                    ['title' => 'Confirmation', 'text' => 'The order is confirmed after agreement with the atelier.'],
                ],
                'custom' => ['eyebrow' => 'CUSTOM EMBROIDERY', 'title' => 'A pattern for the piece. Embroidery for you.', 'text' => 'Choose a colour and pattern for clothing, suzani, cushions, bags or accessories. Size, lead time and price are agreed after your request.', 'button' => 'Request embroidery', 'image_alt' => 'Hands stitching a floral pattern on fabric with a needle and thread', 'consultation_image_alt' => 'Embroidery threads organised by colour'],
                'delivery' => [
                    ['title' => 'Atelier pickup', 'text' => 'The pickup date and address are agreed individually.'],
                    ['title' => 'Delivery', 'text' => 'Cost and timing depend on your region, the piece and the carrier and are agreed before confirmation.'],
                    ['title' => 'Payment and returns', 'text' => 'Payment method and return terms are agreed in advance with individual work taken into account.'],
                ],
                'faq' => [
                    ['question' => 'Can a pattern be used on another piece?', 'answer' => 'We will discuss the possibilities based on the fabric, size and type of piece.'],
                    ['question' => 'How long does a custom order take?', 'answer' => 'Lead time is agreed after your request based on complexity, quantity and the atelier schedule.'],
                    ['question' => 'Are catalogue prices final?', 'answer' => 'Items labelled as samples have demonstration prices. Final pricing and availability are confirmed before acceptance.'],
                    ['question' => 'Can the colour and size be changed?', 'answer' => 'Describe your wishes in the custom-order form. Fabric, colour and size are agreed individually.'],
                ],
                'footer' => ['title' => 'Gulzoda atelier', 'text' => 'Embroidered clothing, home décor and custom embroidery.'],
            ],
            'demo_reviews' => [
                ['id' => 'sample-1', 'name' => 'Dilnoza — sample', 'city' => 'Tashkent', 'quote' => 'I liked the combination of pattern and colour. Choosing a piece is convenient.', 'rating' => 5, 'demo' => true],
                ['id' => 'sample-2', 'name' => 'Madina — sample', 'city' => 'Samarkand', 'quote' => 'It is convenient to see suzani and cushions for the home together.', 'rating' => 5, 'demo' => true],
                ['id' => 'sample-3', 'name' => 'Shahnoza — sample', 'city' => 'Bukhara', 'quote' => 'You can leave your colour and size preferences for custom embroidery.', 'rating' => 5, 'demo' => true],
            ],
        ],
    ],
];
