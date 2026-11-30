<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\PortfolioItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/** Adds the approved presentation collection without replacing managed records. */
class GulzodaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('gulzoda');
        $categories = [];
        foreach ($config['categories'] as $slug => $category) {
            $categories[$slug] = Category::query()->firstOrCreate(['slug' => $slug], [
                'name' => $category['name'], 'description' => $category['note'],
                'is_active' => true, 'sort_order' => count($categories) * 10,
                'translations' => [
                    'ru' => ['name' => $category['ru'], 'description' => $category['notes']['ru']],
                    'en' => ['name' => $category['en'], 'description' => $category['notes']['en']],
                ],
            ]);
            $this->fillMissingTranslations($categories[$slug], ['name' => $category['name'], 'description' => $category['note']], [
                'ru' => ['name' => $category['ru'], 'description' => $category['notes']['ru']],
                'en' => ['name' => $category['en'], 'description' => $category['notes']['en']],
            ]);
        }

        foreach ($this->samples() as [$sku, $name, $category, $price, $images, $description, $featured, $ru, $en]) {
            $slug = 'gulzoda-'.Str::lower($sku);
            $reference = config('gulzoda-collection.products.'.$sku);
            $story = $reference ? config('gulzoda-collection.story.uz') : null;
            $translations = [
                'ru' => ['name' => $ru, 'short_description' => $config['product_descriptions'][$sku]['ru'], 'full_description' => $config['product_descriptions'][$sku]['ru']],
                'en' => ['name' => $en, 'short_description' => $config['product_descriptions'][$sku]['en'], 'full_description' => $config['product_descriptions'][$sku]['en']],
            ];
            if ($reference) {
                foreach (['ru', 'en'] as $locale) {
                    $translations[$locale]['product_story'] = config('gulzoda-collection.story.'.$locale);
                }
            }
            $existing = Product::query()->where('sku', $sku)->orWhere('slug', $slug)->first();
            if ($existing) {
                if ($existing->sku === $sku && $existing->slug === $slug) {
                    $this->fillMissingTranslations($existing, ['name' => $name, 'short_description' => $description, 'full_description' => $description, 'product_story' => $story], $translations);
                    // Upgrade only unchanged presentation samples. An empty array
                    // is an explicit admin choice to offer no selectable options.
                    if ($existing->variant_options === null && $existing->is_made_to_order
                        && $existing->name === $name && $existing->short_description === $description
                        && $existing->main_image === $config['asset_path'].$images[0]
                        && $existing->category_id === $categories[$category]->id) {
                        $existing->update(['variant_options' => array_replace(config('gulzoda-options.'.$category, []), config('gulzoda-collection.product_variant_options.'.$sku, []))]);
                    }
                }

                continue;
            }
            Product::query()->create([
                'category_id' => $categories[$category]->id,
                'sku' => $sku, 'slug' => $slug, 'name' => $name, 'price' => $price,
                'short_description' => $description, 'full_description' => $description,
                'main_image' => $config['asset_path'].$images[0],
                'gallery' => array_map(fn ($image) => $config['asset_path'].$image, array_slice($images, 1)),
                'is_active' => true, 'is_featured' => $reference ? $featured : false,
                // Samples do not assert that photographed pieces are in ready stock.
                'stock_quantity' => 0, 'stock_status' => Product::STOCK_OUT,
                'availability_mode' => Product::AVAILABILITY_MADE_TO_ORDER,
                'is_made_to_order' => true, 'custom_order_available' => true,
                'delivery_available' => true,
                'variant_options' => array_replace(config('gulzoda-options.'.$category, []), config('gulzoda-collection.product_variant_options.'.$sku, [])),
                'product_story' => $story,
                'translations' => $translations,
            ]);
        }

        $this->content($config);
        $this->portfolio($config);
    }

    private function content(array $config): void
    {
        $types = ['hero' => ContentBlock::TYPE_BANNER, 'about' => ContentBlock::TYPE_ABOUT, 'custom' => ContentBlock::TYPE_CTA, 'footer' => ContentBlock::TYPE_FOOTER];
        foreach ($config['content'] as $section => $content) {
            $list = array_is_list($content);
            $translations = [];
            foreach (['ru', 'en'] as $locale) {
                $translated = Arr::get($config, 'translations.'.$locale.'.content.'.$section, $content);
                $translations[$locale] = $list ? ['meta' => ['items' => $translated]] : [
                    'title' => $translated['title'] ?? $content['title'] ?? '',
                    'subtitle' => $translated['eyebrow'] ?? $content['eyebrow'] ?? '',
                    'content' => $translated['text'] ?? $content['text'] ?? '',
                    'meta' => $translated,
                ];
            }
            ContentBlock::query()->firstOrCreate(['key' => 'gulzoda-'.str_replace('_', '-', $section)], [
                'type' => $types[$section] ?? ContentBlock::TYPE_HOME_TEXT,
                'title' => $list ? Str::headline($section) : ($content['title'] ?? ''),
                'subtitle' => $list ? null : ($content['eyebrow'] ?? null),
                'content' => $list ? null : ($content['text'] ?? null),
                'image' => $list ? null : ($content['image'] ?? null),
                'link' => $content['primary_link'] ?? null,
                'meta' => ['gulzoda' => true, ...($list ? ['items' => $content] : $content)],
                'translations' => $translations, 'is_active' => true, 'sort_order' => 10,
            ]);
        }

        $contact = $config['contact'];
        ContentBlock::query()->firstOrCreate(['key' => 'gulzoda-contact'], [
            'type' => ContentBlock::TYPE_CONTACT, 'title' => 'Gulzoda atelyesi bilan bog‘laning',
            'subtitle' => 'ALOQA', 'content' => 'Mahsulot tanlash yoki maxsus kashta haqida murojaat qiling.',
            'is_active' => true, 'sort_order' => 100,
            'meta' => [
                'gulzoda' => true, 'is_demo' => true,
                'phone_value' => $contact['phone'], 'telegram_value' => $contact['telegram'], 'telegram_url' => '',
                'instagram_value' => $contact['instagram'], 'instagram_url' => '',
                'address_value' => $contact['address'], 'hours_value' => $contact['hours'],
                'map_latitude' => $contact['map']['lat'], 'map_longitude' => $contact['map']['lng'], 'map_zoom' => $contact['map']['zoom'],
            ],
            'translations' => collect(['ru', 'en'])->mapWithKeys(fn ($locale) => [$locale => [
                'meta' => ['address_value' => $config['translations'][$locale]['contact']['address'], 'hours_value' => $config['translations'][$locale]['contact']['hours']],
            ]])->all(),
        ]);
    }

    private function portfolio(array $config): void
    {
        $index = 0;
        foreach (config('gulzoda-collection.portfolio', []) as $sku => $sample) {
            $category = $sample['category'];
            $name = $sample['name']['uz'];
            $description = $sample['description']['uz'];
            $translations = [
                'ru' => ['title' => $sample['name']['ru'], 'project_type' => $config['categories'][$category]['ru'], 'excerpt' => $sample['description']['ru'], 'description' => $sample['description']['ru']],
                'en' => ['title' => $sample['name']['en'], 'project_type' => $config['categories'][$category]['en'], 'excerpt' => $sample['description']['en'], 'description' => $sample['description']['en']],
            ];
            $record = PortfolioItem::query()->firstOrCreate(['slug' => 'gulzoda-portfolio-'.Str::lower($sku)], [
                'title' => $name, 'project_type' => $config['categories'][$category]['name'],
                'excerpt' => $description, 'description' => $description,
                'cover_image' => $config['asset_path'].$sample['image'], 'gallery' => [],
                'is_featured' => $index < 4, 'is_active' => true, 'sort_order' => $index * 10,
                'translations' => $translations,
            ]);
            $this->fillMissingTranslations($record, ['title' => $name, 'project_type' => $config['categories'][$category]['name'], 'excerpt' => $description, 'description' => $description], $translations);
            $index++;
        }
    }

    private function fillMissingTranslations(Model $record, array $source, array $translations): void
    {
        $current = $record->translations ?? [];
        $merged = is_array($current) ? $current : [];
        foreach ($translations as $locale => $fields) {
            if (isset($merged[$locale]) && ! is_array($merged[$locale])) {
                continue;
            }
            foreach ($fields as $field => $value) {
                if (! array_key_exists($field, $merged[$locale] ?? []) && $record->getAttribute($field) === ($source[$field] ?? null)) {
                    $merged[$locale][$field] = $value;
                }
            }
        }
        if ($merged !== $current) {
            $record->update(['translations' => $merged]);
        }
    }

    private function samples(): array
    {
        $references = [];
        foreach (config('gulzoda-collection.products', []) as $sku => $sample) {
            $references[] = [$sku, $sample['name']['uz'], $sample['category'], $sample['price'], [$sample['image']], $sample['description']['uz'], $sample['featured'], $sample['name']['ru'], $sample['name']['en']];
        }

        return [
            ['GZ-101', 'Gul kashtali jaket', 'kiyimlar', 680000, ['jaket-och-rang-gul-kashtali-modelda.jpg'], 'Och rangli jaketda ko‘k, qizg‘ish va oltin tusli gul hamda novda naqshlari.', true, 'Жакет с цветочной вышивкой', 'Floral embroidered jacket'],
            ['GZ-201', 'Anor naqshli suzana', 'suzanalar', 1850000, ['suzana-och-rang-anor-va-gul-naqshli.jpg'], 'Och rangli asosda anorlar, yirik gullar va nozik novdalardan tuzilgan kompozitsiya.', true, 'Сюзане с гранатовым узором', 'Pomegranate suzani'],
            ['GZ-301', 'Gulli kashtali yostiq', 'yostiqlar', 180000, ['yostiq-oq-qizil-kok-gul-kashtali-skameykada.jpg'], 'Oqish matoda qizil va ko‘k gul naqshlari. O‘tirish burchagi uchun bezak namunasi.', true, 'Подушка с цветочной вышивкой', 'Floral embroidered cushion'],
            ['GZ-401', 'Anor gulli mato sumka', 'sumkalar', 320000, ['sumka-krem-anor-gul-kashtali-eshikda.jpg'], 'Krem rangli mato, qizil anorlar, yashil novdalar va ko‘k gulli markaz.', true, 'Тканевая сумка с гранатами', 'Pomegranate floral tote'],
            ['GZ-102', 'Qora guldor chopon', 'kiyimlar', 950000, ['chopon-qora-rangli-gul-kashtali-ilgichda.jpg'], 'Qora asosda rang-barang yirik gullar va barglar bilan bezatilgan chopon.', false, 'Чёрный чапан с цветами', 'Black floral chapan'],
            ['GZ-202', 'Gul va qush naqshli suzana', 'suzanalar', 1650000, ['suzana-och-rang-gul-va-qush-naqshli.jpg'], 'Qizg‘ish gullar, qushlar va mayin tusli novdalar uyg‘unlashgan suzana.', false, 'Сюзане с цветами и птицами', 'Flower and bird suzani'],
            ['GZ-402', 'Qizil-ko‘k gulli sumka', 'sumkalar', 365000, ['sumka-krem-qizil-kok-gul-kashtali.jpg'], 'Krem asos, yirik qizil-ko‘k gullar va yashil yaproqlar kompozitsiyasi.', false, 'Сумка с красно-синими цветами', 'Red and blue floral bag'],
            ['GZ-501', 'Gul kashtali xaltacha', 'aksessuarlar', 145000, ['aksessuar-gul-kashtali-xaltacha.jpg'], 'Och rangli matoda mayda gullar va bog‘ichli shakl. Aksessuar kolleksiyasi uchun tashqi surat namunasi.', false, 'Мешочек с цветочной вышивкой', 'Floral embroidered pouch'],
            ['GZ-203', 'Daraxt naqshli katta suzana', 'suzanalar', 2350000, ['suzana-daraxt-qush-va-hayvon-naqshli.jpg'], 'Daraxt, anorlar, qushlar va hayvonlar tasviri jamlangan sernaqsh katta kompozitsiya.', false, 'Большое сюзане с деревом', 'Large tree-pattern suzani'],
            ['GZ-302', 'Ko‘k-anor naqshli yostiq', 'yostiqlar', 220000, ['yostiq-krem-kok-anor-naqshli-divanda.jpg'], 'Krem asosdagi ko‘k doira, anor naqshlari va yashil barglar.', false, 'Подушка с синим гранатовым узором', 'Blue pomegranate cushion'],
            ['GZ-103', 'Ko‘k naqshli chopon', 'kiyimlar', 820000, ['chopon-och-rang-kok-gul-naqshli.jpg'], 'Och rang matoda yirik ko‘k gullar va barglardan tuzilgan uzun chopon.', false, 'Чапан с синим узором', 'Blue-pattern chapan'],
            ['GZ-204', 'Romb naqshli devor suzanasi', 'suzanalar', 1980000, ['suzana-romb-va-gul-naqshli-devorda.jpg'], 'Rombsimon bo‘limlar, yirik gul medalyonlari va naqshli hoshiyadan iborat devor bezagi.', false, 'Настенное сюзане с ромбами', 'Diamond-pattern wall suzani'],
            ['GZ-403', 'Qizil gulli kashtali sumka', 'sumkalar', 295000, ['sumka-krem-qizil-gul-kashtali.jpg'], 'Qizil gullar va yashil novdalar bilan bezatilgan och rangli mato sumka.', false, 'Вышитая сумка с красными цветами', 'Red floral embroidered bag'],
            ['GZ-205', 'Romb va anor naqshli kashtali mato', 'suzanalar', 990000, ['suzana-romb-naqshli-yolak-umumiy.jpg', 'suzana-romb-naqshli-yolak-yaqin.jpg'], 'Och rangli to‘rtburchak matoda rombsimon bo‘limlar, gul va anor naqshlari hamda kashtali hoshiya. Suratlarda matoning umumiy va yaqin ko‘rinishlari berilgan.', false, 'Вышитое полотно с ромбами и гранатами', 'Embroidered textile with diamond and pomegranate motifs'],
            ...$references,
        ];
    }
}
