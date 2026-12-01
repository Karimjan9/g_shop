<?php

namespace App\Admin\Support;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\Feedback;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\PortfolioItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\ProductOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AdminResourceRegistry
{
    public static function all(): array
    {
        return [
            'orders' => self::resource('orders', [
                'group' => 'Savdo',
                'label' => 'Buyurtmalar',
                'singular' => 'Buyurtma',
                'description' => 'Buyurtmani oching, mijoz bilan bog‘laning va buyurtma holatini yangilang.',
                'model' => Order::class,
                'with' => ['customer', 'items'],
                'search' => ['order_number', 'customer_name', 'phone', 'telegram', 'instagram'],
                'default_sort' => ['column' => 'created_at', 'direction' => 'desc'],
                'create' => false,
                'columns' => [
                    ['key' => 'order_number', 'label' => 'Raqam'],
                    ['key' => 'customer_name', 'label' => 'Mijoz'],
                    ['key' => 'status', 'label' => 'Holat', 'type' => 'badge', 'options' => [Order::class, 'statusOptions']],
                    ['key' => 'shipping_status', 'label' => 'Yetkazish', 'type' => 'badge', 'options' => [Order::class, 'shippingStatusOptions']],
                    ['key' => 'total_amount', 'label' => 'Summa', 'type' => 'money'],
                    ['key' => 'created_at', 'label' => 'Sana', 'type' => 'datetime'],
                ],
                'filters' => [
                    ['name' => 'status', 'label' => 'Holat', 'type' => 'select', 'options' => [Order::class, 'statusOptions']],
                    ['name' => 'shipping_status', 'label' => 'Yetkazish', 'type' => 'select', 'options' => [Order::class, 'shippingStatusOptions']],
                ],
                'sections' => [
                    [
                        'title' => 'Mijoz maʼlumotlari',
                        'description' => 'Mijozning ismi, telefon raqami va yetkazish manzili.',
                        'fields' => [
                            ['name' => 'customer_name', 'label' => 'Mijoz', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'phone', 'label' => 'Telefon', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'telegram', 'label' => 'Telegram', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'instagram', 'label' => 'Instagram', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'address', 'label' => 'Manzil', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 4, 'column_span' => 2],
                            ['name' => 'notes', 'label' => 'Mijoz izohi', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 4, 'column_span' => 2],
                        ],
                    ],
                    [
                        'title' => 'Ichki boshqaruv',
                        'description' => 'Buyurtma holati va faqat siz ko‘radigan izohlar.',
                        'fields' => [
                            ['name' => 'status', 'label' => 'Buyurtma holati', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(Order::statusOptions()))], 'options' => [Order::class, 'statusOptions']],
                            ['name' => 'shipping_status', 'label' => 'Yetkazish holati', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(Order::shippingStatusOptions()))], 'options' => [Order::class, 'shippingStatusOptions']],
                            ['name' => 'admin_contacted_at', 'label' => 'Aloqa vaqti', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                            ['name' => 'admin_notes', 'label' => 'Admin izohi', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2],
                        ],
                    ],
                ],
            ]),
            'custom-orders' => self::resource('custom-orders', [
                'group' => 'Savdo',
                'label' => 'Kashta so‘rovlari',
                'singular' => 'Maxsus kashta so‘rovi',
                'description' => 'Buyum, naqsh, o‘lcham va byudjet bo‘yicha kelgan kashta so‘rovlarini boshqaring.',
                'model' => CustomOrder::class,
                'search' => ['order_number', 'customer_name', 'product_name', 'phone'],
                'default_sort' => ['column' => 'created_at', 'direction' => 'desc'],
                'create' => false,
                'columns' => [
                    ['key' => 'order_number', 'label' => 'Raqam'],
                    ['key' => 'customer_name', 'label' => 'Mijoz'],
                    ['key' => 'product_name', 'label' => 'Mahsulot'],
                    ['key' => 'budget', 'label' => 'Byudjet', 'type' => 'money'],
                    ['key' => 'status', 'label' => 'Holat', 'type' => 'badge', 'options' => [CustomOrder::class, 'statusOptions']],
                    ['key' => 'created_at', 'label' => 'Sana', 'type' => 'datetime'],
                ],
                'filters' => [
                    ['name' => 'status', 'label' => 'Holat', 'type' => 'select', 'options' => [CustomOrder::class, 'statusOptions']],
                    ['name' => 'inquiry_type', 'label' => 'So‘rov turi', 'type' => 'select', 'options' => ['custom' => 'Maxsus kashta', 'consultation' => 'Maslahat olish']],
                    ['name' => 'category_slug', 'label' => 'Kategoriya', 'type' => 'select', 'options' => fn (): array => collect(config('gulzoda.categories', []))->mapWithKeys(fn (array $category, string $slug): array => [$slug => $category['name']])->all()],
                ],
                'sections' => [
                    [
                        'title' => 'Buyurtma tafsilotlari',
                        'fields' => [
                            ['name' => 'customer_name', 'label' => 'Mijoz', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'phone', 'label' => 'Telefon', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'telegram', 'label' => 'Telegram', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'product_name', 'label' => 'Mahsulot', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'material', 'label' => 'Material', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'size', 'label' => 'Oʻlcham', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'color', 'label' => 'Rang', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'budget', 'label' => 'Byudjet', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'min:0']],
                            ['name' => 'description', 'label' => 'Tavsif', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2],
                            ['name' => 'status', 'label' => 'Holat', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(CustomOrder::statusOptions()))], 'options' => [CustomOrder::class, 'statusOptions']],
                            ['name' => 'admin_notes', 'label' => 'Admin izohi', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 4, 'column_span' => 2],
                        ],
                    ],
                ],
            ]),
            'customers' => self::resource('customers', [
                'group' => 'Savdo',
                'label' => 'Mijozlar',
                'singular' => 'Mijoz',
                'description' => 'Mijozning aloqa ma’lumotlari va avvalgi buyurtmalarini ko‘ring.',
                'model' => Customer::class,
                'search' => ['name', 'phone', 'telegram', 'instagram'],
                'default_sort' => ['column' => 'updated_at', 'direction' => 'desc'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Mijoz'],
                    ['key' => 'phone', 'label' => 'Telefon'],
                    ['key' => 'telegram', 'label' => 'Telegram'],
                    ['key' => 'instagram', 'label' => 'Instagram'],
                    ['key' => 'created_at', 'label' => 'Qoʻshilgan', 'type' => 'date'],
                ],
                'sections' => [
                    [
                        'title' => 'Kontaktlar',
                        'fields' => [
                            ['name' => 'name', 'label' => 'F.I.Sh', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'phone', 'label' => 'Telefon', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'telegram', 'label' => 'Telegram', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'instagram', 'label' => 'Instagram', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'notes', 'label' => 'Izoh', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2],
                        ],
                    ],
                ],
            ]),
            'products' => self::resource('products', [
                'group' => 'Katalog',
                'label' => 'Mahsulotlar',
                'singular' => 'Mahsulot',
                'description' => 'Mahsulot qo‘shing, rasmlari, narxi va buyurtma shartlarini belgilang.',
                'nav_note' => 'Saytdagi mahsulotlar, rasmlar va narxlar.',
                'nav_meta' => 'Katalog',
                'editor_tip' => 'Mahsulot nomi, rasmlari va narxini kiriting. Saytda ko‘rsatish belgisini yoqsangiz, mahsulot katalogda chiqadi.',
                'page_map' => [
                    [
                        'title' => 'Saralangan mahsulotlar',
                        'description' => 'Saralangan mahsulotlarda ko‘rsatish belgisi yoqilgan mahsulotlar shu qismda chiqadi.',
                        'path' => '/#tanlanganlar',
                        'state' => 'live',
                    ],
                    [
                        'title' => 'Katalog bo‘limi',
                        'description' => 'Saytda ko‘rsatiladigan mahsulotlarni mijoz katalogdan qidirib topadi.',
                        'path' => '/#katalog',
                        'state' => 'live',
                    ],
                ],
                'model' => Product::class,
                'mutate_before_save' => function (array $data, ?Model $record, Request $request): array {
                    if ($request->exists('variant_options') || $request->boolean('variant_options_present')) {
                        $data['variant_options'] = ProductOptions::normalize($data['variant_options'] ?? []);
                    } else {
                        unset($data['variant_options']);
                    }

                    return $data;
                },
                'defaults' => ['is_active' => true, 'stock_status' => Product::STOCK_IN, 'availability_mode' => Product::AVAILABILITY_AVAILABLE, 'stock_quantity' => 1, 'gallery' => []],
                'with' => ['category'],
                'search' => ['name', 'slug', 'sku', 'material', 'color'],
                'default_sort' => ['column' => 'updated_at', 'direction' => 'desc'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Mahsulot'],
                    ['key' => 'category.name', 'label' => 'Kategoriya'],
                    ['key' => 'price', 'label' => 'Narx', 'type' => 'money'],
                    ['key' => 'stock_status', 'label' => 'Zaxira', 'type' => 'badge', 'options' => [Product::class, 'stockOptions']],
                    ['key' => 'availability_mode', 'label' => 'Mavjudlik', 'type' => 'badge', 'options' => [Product::class, 'availabilityOptions']],
                    ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'category_id', 'label' => 'Kategoriya', 'type' => 'select', 'options' => fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all()],
                    ['name' => 'stock_status', 'label' => 'Zaxira', 'type' => 'select', 'options' => [Product::class, 'stockOptions']],
                    ['name' => 'is_active', 'label' => 'Faollik', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'sections' => [
                    [
                        'title' => 'Asosiy blok',
                        'description' => 'Mahsulotning asosiy katalog maʼlumotlari.',
                        'fields' => [
                            ['name' => 'category_id', 'label' => 'Kategoriya', 'type' => 'select', 'rules' => ['required', Rule::exists('categories', 'id')->whereIn('slug', array_keys(config('gulzoda.categories', [])))], 'options' => fn (): array => Category::query()->whereIn('slug', array_keys(config('gulzoda.categories', [])))->orderBy('sort_order')->pluck('name', 'id')->all()],
                            ['name' => 'name', 'label' => 'Nomi', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'slug', 'label' => 'Sahifa havolasi', 'type' => 'text', 'rules' => fn (?Model $record): array => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($record?->getKey())], 'help' => 'Masalan: gul-kashtali-jaket. Har bir mahsulotning havolasi alohida bo‘lsin.'],
                            ['name' => 'sku', 'label' => 'Mahsulot kodi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'help' => 'Mahsulotni tez topish uchun qisqa kod. Masalan: GZ-101.'],
                            ['name' => 'short_description', 'label' => 'Qisqa tavsif', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 3, 'column_span' => 2],
                            ['name' => 'full_description', 'label' => 'Toʻliq tavsif', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2],
                            ['name' => 'product_story', 'label' => 'Mahsulot hikoyasi', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2],
                            self::translationField([
                                ['name' => 'name', 'label' => 'Nomi'],
                                ['name' => 'short_description', 'label' => 'Qisqa tavsif', 'type' => 'textarea', 'rows' => 3],
                                ['name' => 'full_description', 'label' => 'To‘liq tavsif', 'type' => 'textarea', 'rows' => 4],
                                ['name' => 'product_story', 'label' => 'Mahsulot hikoyasi', 'type' => 'textarea', 'rows' => 4],
                                ['name' => 'material', 'label' => 'Material'],
                                ['name' => 'size', 'label' => 'O‘lcham'],
                                ['name' => 'color', 'label' => 'Rang'],
                                ['name' => 'craftsmanship_method', 'label' => 'Kashta ishlash usuli'],
                                ['name' => 'production_time', 'label' => 'Tayyorlash vaqti'],
                            ]),
                        ],
                    ],
                    [
                        'title' => 'Sotuv parametrlari',
                        'fields' => [
                            ['name' => 'material', 'label' => 'Material', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'size', 'label' => 'Oʻlcham', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'color', 'label' => 'Rang', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'craftsmanship_method', 'label' => 'Kashta ishlash usuli', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'production_time', 'label' => 'Tayyorlash vaqti', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'variant_options', 'label' => 'Xaridor tanlaydigan rang va o‘lchamlar', 'type' => 'variant_options', 'rules' => ['nullable', 'array'], 'column_span' => 2],
                            ['name' => 'price', 'label' => 'Narx (so‘m)', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'step' => '0.01'],
                            ['name' => 'old_price', 'label' => 'Avvalgi narx (so‘m)', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'min:0'], 'step' => '0.01', 'help' => 'Chegirma ko‘rsatish kerak bo‘lsa kiriting.'],
                            ['name' => 'stock_quantity', 'label' => 'Tayyor mahsulot soni', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0'], 'help' => 'Buyurtma asosida tayyorlansa va tayyor nusxa bo‘lmasa, 0 yozing.'],
                            ['name' => 'stock_status', 'label' => 'Zaxira holati', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(Product::stockOptions()))], 'options' => [Product::class, 'stockOptions']],
                            ['name' => 'availability_mode', 'label' => 'Xaridorga qanday taklif qilinadi?', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(Product::availabilityOptions()))], 'options' => [Product::class, 'availabilityOptions']],
                            ['name' => 'main_image', 'label' => 'Asosiy rasm', 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120'], 'column_span' => 2, 'help' => 'Kompyuterdan rasm tanlang. JPG, PNG yoki WEBP bo‘lishi mumkin.'],
                            ['name' => 'gallery', 'label' => 'Qo‘shimcha rasmlar', 'type' => 'images', 'rules' => ['nullable', 'array'], 'file_rules' => ['image', 'max:5120'], 'column_span' => 2, 'help' => 'Bir nechta rasm tanlang. Yangi rasmlar avvalgi qo‘shimcha rasmlarning o‘rniga qo‘yiladi.'],
                            ['name' => 'is_made_to_order', 'label' => 'Buyurtma asosida tayyorlanadi', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'custom_order_available', 'label' => 'Maxsus kashta buyurtmasi ochiq', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'delivery_available', 'label' => 'Yetkazib berish mavjud', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'is_active', 'label' => 'Saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'is_featured', 'label' => 'Saralangan mahsulotlarda ko‘rsatish', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                        ],
                    ],
                ],
            ]),
            'categories' => self::resource('categories', [
                'group' => 'Katalog',
                'label' => 'Kategoriyalar',
                'singular' => 'Kategoriya',
                'description' => 'Kashtachilik katalogi: Kiyimlar, Suzanalar, Yostiqlar, Sumkalar va Aksessuarlar.',
                'model' => Category::class,
                'delete' => false,
                'defaults' => ['is_active' => true, 'sort_order' => 0],
                'mutate_before_save' => function (array $data): array {
                    $data['name'] = config('gulzoda.categories.'.$data['slug'].'.name', $data['name']);
                    $data['sort_order'] ??= 0;

                    return $data;
                },
                'search' => ['name', 'slug', 'description'],
                'default_sort' => ['column' => 'sort_order', 'direction' => 'asc'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Nomi'],
                    ['key' => 'slug', 'label' => 'Sahifa havolasi'],
                    ['key' => 'sort_order', 'label' => 'Tartib', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'is_active', 'label' => 'Faollik', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'sections' => [
                    [
                        'title' => 'Kategoriya maʼlumoti',
                        'fields' => [
                            ['name' => 'name', 'label' => 'Nomi', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'slug', 'label' => 'Kategoriya turi', 'type' => 'select', 'rules' => fn (?Model $record): array => ['required', Rule::in(array_keys(config('gulzoda.categories', []))), Rule::unique('categories', 'slug')->ignore($record?->getKey())], 'options' => fn (): array => collect(config('gulzoda.categories', []))->mapWithKeys(fn (array $category, string $slug): array => [$slug => $category['name']])->all()],
                            ['name' => 'sort_order', 'label' => 'Tartib', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                            ['name' => 'is_active', 'label' => 'Saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'description', 'label' => 'Tavsif', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2],
                            self::translationField([
                                ['name' => 'name', 'label' => 'Nomi'],
                                ['name' => 'description', 'label' => 'Tavsif', 'type' => 'textarea', 'rows' => 4],
                            ]),
                        ],
                    ],
                ],
            ]),
            'content-blocks' => self::resource('content-blocks', [
                'group' => 'Kontent',
                'label' => 'Kengaytirilgan kontent',
                'singular' => 'Matn bloki',
                'description' => 'Saytdagi qo‘shimcha matnlar va texnik sozlamalar.',
                'nav_note' => 'Mayda matn qismlari va yordamchi bloklar.',
                'nav_meta' => 'Matn',
                'editor_tip' => 'Asosiy matnlarni tegishli sahifa bo‘limida tahrirlang. Bu bo‘lim qo‘shimcha va texnik sozlamalar uchun.',
                'mutate_before_save' => function (array $data): array {
                    $data['meta'] = array_merge(Arr::wrap($data['meta'] ?? []), ['gulzoda' => true]);
                    $data['sort_order'] ??= 0;

                    return $data;
                },
                'form_columns' => 1,
                'persist_fields' => ['meta'],
                'page_map' => [
                    [
                        'title' => 'Matnli yordamchi bloklar',
                        'description' => 'Atelye haqidagi matn, maxsus kashta va sayt pastki qismidagi yozuvlar.',
                        'path' => '/#atelye',
                        'state' => 'live',
                    ],
                ],
                'model' => ContentBlock::class,
                'search' => ['title', 'subtitle', 'key', 'type'],
                'default_sort' => ['column' => 'sort_order', 'direction' => 'asc'],
                'columns' => [
                    ['key' => 'title', 'label' => 'Sarlavha'],
                    ['key' => 'type', 'label' => 'Turi', 'type' => 'badge', 'options' => [ContentBlock::class, 'typeOptions']],
                    ['key' => 'key', 'label' => 'Kalit'],
                    ['key' => 'sort_order', 'label' => 'Tartib', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'type', 'label' => 'Turi', 'type' => 'select', 'options' => [ContentBlock::class, 'typeOptions']],
                    ['name' => 'is_active', 'label' => 'Faollik', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'sections' => [
                    [
                        'title' => '1. Qayerda ishlatiladi',
                        'description' => 'Avval blokning turini va tartibini belgilang.',
                        'fields' => [
                            ['name' => 'type', 'label' => 'Blok turi', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(ContentBlock::typeOptions()))], 'options' => [ContentBlock::class, 'typeOptions'], 'help' => 'Masalan: atelye haqida, buyurtmaga taklif yoki aloqa.'],
                            ['name' => 'key', 'label' => 'Ichki kalit', 'type' => 'text', 'rules' => fn (?Model $record): array => ['required', 'string', 'max:255', Rule::unique('content_blocks', 'key')->ignore($record?->getKey())], 'help' => 'Texnik nom. Bir xil bo‘lmasin.'],
                            ['name' => 'sort_order', 'label' => 'Tartib raqami', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0'], 'help' => 'Kichik raqam oldin chiqadi.'],
                            ['name' => 'is_active', 'label' => 'Faol blok', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                        ],
                    ],
                    [
                        'title' => '2. Ko‘rinadigan matn',
                        'description' => 'Foydalanuvchi ko‘radigan sarlavha va matn shu yerda yoziladi.',
                        'fields' => [
                            ['name' => 'title', 'label' => 'Sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'help' => 'Katta ko‘rinadigan asosiy matn.'],
                            ['name' => 'subtitle', 'label' => 'Kichik izoh', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'help' => 'Sarlavha ustida yoki tagida chiqadigan qisqa yozuv.'],
                            ['name' => 'content', 'label' => 'Asosiy matn', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 5, 'column_span' => 2, 'help' => 'Bo‘limning asosiy matni yoki tavsifi.'],
                            ['name' => 'link', 'label' => 'Tugma havolasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:2048'], 'column_span' => 2, 'help' => 'Saytdagi bo‘limga yoki boshqa sahifaga olib boradigan havola. Masalan: /#aloqa.'],
                            self::translationField([
                                ['name' => 'title', 'label' => 'Sarlavha'],
                                ['name' => 'subtitle', 'label' => 'Kichik izoh'],
                                ['name' => 'content', 'label' => 'Asosiy matn', 'type' => 'textarea', 'rows' => 4],
                            ], [
                                ['name' => 'hero_main_badge', 'label' => 'Bannerning kichik belgisi'],
                                ['name' => 'hero_main_title', 'label' => 'Bannerning asosiy sarlavhasi'],
                                ['name' => 'hero_main_caption', 'label' => 'Banner izohi', 'type' => 'textarea', 'rows' => 2],
                                ['name' => 'hero_detail_badge', 'label' => 'Kashta detali belgisi'],
                                ['name' => 'hero_detail_title', 'label' => 'Kashta detali sarlavhasi'],
                                ['name' => 'hero_material_badge', 'label' => 'Material belgisi'],
                                ['name' => 'hero_material_title', 'label' => 'Material sarlavhasi'],
                                ['name' => 'phone_label', 'label' => 'Telefon sarlavhasi'],
                                ['name' => 'address_label', 'label' => 'Manzil sarlavhasi'],
                                ['name' => 'address_value', 'label' => 'Manzil'],
                                ['name' => 'hours_label', 'label' => 'Ish vaqti sarlavhasi'],
                                ['name' => 'hours_value', 'label' => 'Ish vaqti'],
                                ['name' => 'map_label', 'label' => 'Xarita ustidagi kichik yozuv'],
                                ['name' => 'map_title', 'label' => 'Xarita sarlavhasi'],
                                ['name' => 'form_label', 'label' => 'So‘rov ustidagi kichik yozuv'],
                                ['name' => 'form_title', 'label' => 'So‘rov sarlavhasi'],
                                ['name' => 'form_name_label', 'label' => 'Ism maydoni nomi'],
                                ['name' => 'form_name_placeholder', 'label' => 'Ism uchun namuna matn'],
                                ['name' => 'form_phone_label', 'label' => 'Telefon maydoni nomi'],
                                ['name' => 'form_social_label', 'label' => 'Ijtimoiy tarmoq maydoni nomi'],
                                ['name' => 'form_social_placeholder', 'label' => 'Ijtimoiy tarmoq uchun namuna matn'],
                                ['name' => 'form_message_label', 'label' => 'Xabar maydoni nomi'],
                                ['name' => 'form_message_placeholder', 'label' => 'Xabar uchun namuna matn'],
                                ['name' => 'form_success_note', 'label' => 'Xabar yuborilgandan keyingi matn', 'type' => 'textarea', 'rows' => 2],
                            ]),
                        ],
                    ],
                    [
                        'title' => '3. Media va qo‘shimcha',
                        'description' => 'Qo‘shimcha rasm va dasturchi uchun sozlamalar.',
                        'fields' => [
                            ['name' => 'image', 'label' => 'Rasm', 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120'], 'column_span' => 2, 'help' => 'Blok uchun bitta rasm yuklang.'],
                            ['name' => 'meta', 'label' => 'Texnik sozlamalar (JSON)', 'type' => 'json', 'rules' => ['nullable', 'json'], 'rows' => 6, 'column_span' => 2, 'help' => 'Faqat kerak bo‘lsa to‘ldiring. Oddiy foydalanuvchi uchun shart emas.'],
                        ],
                    ],
                ],
            ]),
            'contact-settings' => self::resource('contact-settings', [
                'group' => 'Kontent',
                'label' => 'Aloqa va xarita',
                'singular' => 'Aloqa va xarita',
                'description' => 'Telefon, ijtimoiy tarmoqlar, manzil va ish vaqtini kiriting.',
                'persist_fields' => ['meta'],
                'singleton' => true,
                'nav_note' => 'Telefon, manzil, ish vaqti va xarita.',
                'nav_meta' => 'Aloqa',
                'editor_tip' => 'Bu ma’lumotlar aloqa bo‘limida, sayt pastida va xaritada ko‘rinadi.',
                'form_columns' => 1,
                'page_map' => [
                    [
                        'title' => 'Aloqa bo‘limi',
                        'description' => 'Asosiy sahifadagi aloqa ma’lumotlari, xarita va xabar yuborish oynasi.',
                        'path' => '/#aloqa',
                        'state' => 'live',
                    ],
                ],
                'model' => ContentBlock::class,
                'scope' => fn (Builder $query): Builder => $query
                    ->where('type', ContentBlock::TYPE_CONTACT)
                    ->where('key', 'gulzoda-contact'),
                'search' => ['title', 'subtitle', 'key'],
                'default_sort' => ['column' => 'sort_order', 'direction' => 'asc'],
                'defaults' => [
                    'type' => ContentBlock::TYPE_CONTACT,
                    'key' => 'gulzoda-contact',
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                'columns' => [
                    ['key' => 'title', 'label' => 'Sarlavha'],
                    ['key' => 'subtitle', 'label' => 'Bo‘lim nomi'],
                    ['key' => 'key', 'label' => 'Kalit'],
                    ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'is_active', 'label' => 'Faollik', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'prepare_form_data' => fn (?Model $record, array $data): array => self::prepareContactFormData($record, $data),
                'mutate_before_save' => fn (array $data, ?Model $record): array => self::mutateContactPayload($data, $record),
                'sections' => [
                    [
                        'title' => '1. Asosiy bo‘lim',
                        'description' => 'Aloqa bo‘limi tepasida ko‘rinadigan sarlavha va matn.',
                        'fields' => [
                            ['name' => 'type', 'label' => 'Turi', 'type' => 'hidden', 'rules' => ['nullable', 'string']],
                            ['name' => 'key', 'label' => 'Kalit', 'type' => 'hidden', 'rules' => ['nullable', 'string']],
                            ['name' => 'sort_order', 'label' => 'Tartib', 'type' => 'hidden', 'rules' => ['nullable', 'integer']],
                            ['name' => 'subtitle', 'label' => 'Kichik sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'help' => 'Masalan: Aloqa'],
                            ['name' => 'title', 'label' => 'Katta sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255'], 'column_span' => 2],
                            ['name' => 'content', 'label' => 'Kirish matni', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 4, 'column_span' => 2],
                            ['name' => 'is_active', 'label' => 'Aloqa bo‘limi faol', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'is_demo', 'label' => 'Test aloqa ma’lumotlari', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean'], 'help' => 'Haqiqiy manzil va aloqalar tasdiqlanguncha yoqilgan holda qoldiring.'],
                        ],
                    ],
                    [
                        'title' => '2. Telefon va ijtimoiy tarmoqlar',
                        'description' => 'Mijoz bog‘lanishi uchun telefon raqami va profil havolalari.',
                        'fields' => [
                            ['name' => 'phone_label', 'label' => 'Telefon sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'phone_value', 'label' => 'Telefon raqami', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'telegram_label', 'label' => 'Telegram sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'telegram_value', 'label' => 'Telegram foydalanuvchi nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'help' => 'Masalan: @gulzoda_atelier_test (test).'],
                            ['name' => 'telegram_url', 'label' => 'Telegram havolasi', 'type' => 'text', 'rules' => ['nullable', 'url:http,https', 'max:2048'], 'column_span' => 2, 'help' => 'Masalan: https://t.me/foydalanuvchi_nomi'],
                            ['name' => 'instagram_label', 'label' => 'Instagram sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'instagram_value', 'label' => 'Instagram foydalanuvchi nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'help' => 'Atelyening Instagram profil nomi.'],
                            ['name' => 'instagram_url', 'label' => 'Instagram havolasi', 'type' => 'text', 'rules' => ['nullable', 'url:http,https', 'max:2048'], 'column_span' => 2],
                        ],
                    ],
                    [
                        'title' => '3. Manzil va ish vaqti',
                        'description' => 'Atelye manzili va mijozlarni qabul qilish vaqti.',
                        'fields' => [
                            ['name' => 'address_label', 'label' => 'Manzil sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'address_value', 'label' => 'Manzil', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 3, 'column_span' => 2],
                            ['name' => 'hours_label', 'label' => 'Ish vaqti sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'hours_value', 'label' => 'Ish vaqti', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'column_span' => 2],
                        ],
                    ],
                    [
                        'title' => '4. Xaritadagi manzil',
                        'description' => 'Atelyening xaritadagi joylashuvi va xarita sarlavhasi.',
                        'fields' => [
                            ['name' => 'map_label', 'label' => 'Xarita ustidagi kichik yozuv', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'map_title', 'label' => 'Xarita sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'map_query', 'label' => 'Xaritada qidiriladigan manzil', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:500'], 'column_span' => 2, 'help' => 'Aniq koordinata bo‘lmasa, Google Maps shu manzilni qidiradi. Bu aniq uy nuqtasi tasdiqlanganini anglatmaydi.'],
                            ['name' => 'map_latitude', 'label' => 'Xaritadagi kenglik', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-90,90'], 'step' => '0.000001', 'help' => 'Xarita manzilidagi birinchi raqam. Masalan: 41.311081.'],
                            ['name' => 'map_longitude', 'label' => 'Xaritadagi uzunlik', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'between:-180,180'], 'step' => '0.000001', 'help' => 'Xarita manzilidagi ikkinchi raqam. Masalan: 69.240562.'],
                            ['name' => 'map_zoom', 'label' => 'Xaritani yaqinlashtirish', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:8', 'max:18'], 'help' => '8 dan 18 gacha. Raqam oshsa, xarita yaqinroq ko‘rinadi.'],
                        ],
                    ],
                    [
                        'title' => '5. Tezkor forma',
                        'description' => 'Mijoz xabar yozadigan oynadagi sarlavha va maydon nomlari.',
                        'fields' => [
                            ['name' => 'form_label', 'label' => 'So‘rov ustidagi kichik yozuv', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_title', 'label' => 'So‘rov sarlavhasi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'column_span' => 2],
                            ['name' => 'form_name_label', 'label' => 'Ism maydoni nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_name_placeholder', 'label' => 'Ism uchun namuna matn', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_phone_label', 'label' => 'Telefon maydoni nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_phone_placeholder', 'label' => 'Telefon uchun namuna matn', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_social_label', 'label' => 'Ijtimoiy tarmoq maydoni nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_social_placeholder', 'label' => 'Ijtimoiy tarmoq uchun namuna matn', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'column_span' => 2],
                            ['name' => 'form_message_label', 'label' => 'Xabar maydoni nomi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'form_message_placeholder', 'label' => 'Xabar uchun namuna matn', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 3, 'column_span' => 2],
                            ['name' => 'form_success_note', 'label' => 'Xabar yuborilgandan keyingi matn', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 3, 'column_span' => 2],
                        ],
                    ],
                    [
                        'title' => '6. Tarjimalar',
                        'description' => 'Rus va ingliz tillari uchun aloqa bo‘limi matnlari.',
                        'fields' => [
                            self::translationField([
                                ['name' => 'title', 'label' => 'Katta sarlavha'],
                                ['name' => 'subtitle', 'label' => 'Kichik sarlavha'],
                                ['name' => 'content', 'label' => 'Kirish matni', 'type' => 'textarea', 'rows' => 4],
                            ], [
                                ['name' => 'phone_label', 'label' => 'Telefon sarlavhasi'],
                                ['name' => 'address_label', 'label' => 'Manzil sarlavhasi'],
                                ['name' => 'address_value', 'label' => 'Manzil'],
                                ['name' => 'hours_label', 'label' => 'Ish vaqti sarlavhasi'],
                                ['name' => 'hours_value', 'label' => 'Ish vaqti'],
                                ['name' => 'map_label', 'label' => 'Xarita ustidagi kichik yozuv'],
                                ['name' => 'map_title', 'label' => 'Xarita sarlavhasi'],
                                ['name' => 'form_label', 'label' => 'So‘rov ustidagi kichik yozuv'],
                                ['name' => 'form_title', 'label' => 'So‘rov sarlavhasi'],
                                ['name' => 'form_name_label', 'label' => 'Ism maydoni nomi'],
                                ['name' => 'form_name_placeholder', 'label' => 'Ism uchun namuna matn'],
                                ['name' => 'form_phone_label', 'label' => 'Telefon maydoni nomi'],
                                ['name' => 'form_social_label', 'label' => 'Ijtimoiy tarmoq maydoni nomi'],
                                ['name' => 'form_social_placeholder', 'label' => 'Ijtimoiy tarmoq uchun namuna matn'],
                                ['name' => 'form_message_label', 'label' => 'Xabar maydoni nomi'],
                                ['name' => 'form_message_placeholder', 'label' => 'Xabar uchun namuna matn'],
                                ['name' => 'form_success_note', 'label' => 'Xabar yuborilgandan keyingi matn', 'type' => 'textarea', 'rows' => 2],
                            ]),
                        ],
                    ],
                ],
            ]),
            'delivery-settings' => self::deliveryResource(),
            ...array_map(function (array $resource): array {
                $label = match ($resource['key']) {
                    'craft-process' => 'Kashta bosqichlari',
                    'craft-gallery' => 'Jarayon suratlari',
                    'footer-settings' => 'Sayt pastki qismi',
                    default => $resource['label'],
                };

                return self::resource($resource['key'], [...$resource, 'label' => $label, 'singular' => $label]);
            }, GulzodaPageSections::all()),
            'banners' => self::resource('banners', [
                'group' => 'Kontent',
                'label' => 'Bosh banner',
                'singular' => 'Bosh banner',
                'description' => 'Sarlavha, qisqa matn yoki rasmni yangilang va saqlang.',
                'singleton' => true,
                'nav_note' => 'Bosh sahifaning birinchi ko‘rinadigan qismi.',
                'nav_meta' => 'Banner',
                'editor_tip' => 'Bu yerda yozilgan sarlavha va matn bosh sahifaning yuqori qismida ko‘rinadi.',
                'form_columns' => 1,
                'persist_fields' => ['type', 'key', 'sort_order', 'meta'],
                'page_map' => [
                    [
                        'title' => 'Bosh banner',
                        'description' => 'Katta sarlavha va kirish matni shu bo‘limdan boshqariladi.',
                        'path' => '/',
                        'state' => 'live',
                    ],
                ],
                'model' => ContentBlock::class,
                'scope' => fn (Builder $query): Builder => $query->where('type', ContentBlock::TYPE_BANNER)->where('key', 'gulzoda-hero'),
                'search' => ['title', 'subtitle', 'key'],
                'default_sort' => ['column' => 'sort_order', 'direction' => 'asc'],
                'defaults' => [
                    'type' => ContentBlock::TYPE_BANNER,
                    'is_active' => true,
                ],
                'prepare_form_data' => fn (?Model $record, array $data): array => self::prepareBannerFormData($record, $data),
                'columns' => [
                    ['key' => 'title', 'label' => 'Banner'],
                    ['key' => 'key', 'label' => 'Kalit'],
                    ['key' => 'link', 'label' => 'Havola'],
                    ['key' => 'sort_order', 'label' => 'Tartib', 'type' => 'number'],
                    ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'is_active', 'label' => 'Faollik', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'mutate_before_save' => fn (array $data, ?Model $record, Request $request): array => self::mutateBannerPayload($data, $record, $request),
                'sections' => [
                    [
                        'title' => 'Bosh banner',
                        'fields' => [
                            ['name' => 'title', 'label' => 'Sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'content', 'label' => 'Qisqa matn', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 3],
                            ['name' => 'image', 'label' => 'Banner rasmi', 'type' => 'image', 'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'], 'help' => 'Yangi rasm tanlamasangiz, hozirgi rasm qoladi. JPG, PNG yoki WebP, 10 MB gacha.'],
                            ['name' => 'is_active', 'label' => 'Banner saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                        ],
                    ],
                    [
                        'title' => 'Tugmalar va kichik yozuv',
                        'collapsed' => true,
                        'fields' => [
                            ['name' => 'subtitle', 'label' => 'Sarlavha ustidagi yozuv', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'primary_label', 'label' => 'Birinchi tugma yozuvi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'link', 'label' => 'Birinchi tugma qayerga olib boradi?', 'type' => 'select', 'options' => self::bannerDestinationOptions(), 'rules' => ['nullable', 'string', 'max:255', 'regex:/^#[a-zA-Z][a-zA-Z0-9_-]*$/']],
                            ['name' => 'secondary_label', 'label' => 'Ikkinchi tugma yozuvi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'secondary_link', 'label' => 'Ikkinchi tugma qayerga olib boradi?', 'type' => 'select', 'options' => self::bannerDestinationOptions(), 'rules' => ['nullable', 'string', 'max:255', 'regex:/^#[a-zA-Z][a-zA-Z0-9_-]*$/']],
                            self::translationField([
                                ['name' => 'title', 'label' => 'Sarlavha'],
                                ['name' => 'subtitle', 'label' => 'Sarlavha ustidagi yozuv'],
                                ['name' => 'content', 'label' => 'Qisqa matn', 'type' => 'textarea', 'rows' => 3],
                            ], [
                                ['name' => 'primary_label', 'label' => 'Birinchi tugma yozuvi'],
                                ['name' => 'secondary_label', 'label' => 'Ikkinchi tugma yozuvi'],
                            ]),
                        ],
                    ],
                ],
            ]),
            'portfolio-items' => self::resource('portfolio-items', [
                'group' => 'Kontent',
                'label' => 'Ishlarimiz',
                'singular' => 'Ish namunasi',
                'description' => 'Ishlarimiz bo‘limiga surat va izoh qo‘shing.',
                'nav_note' => 'Ishlarimiz bo‘limidagi suratlar va matnlar.',
                'nav_meta' => 'Ishlarimiz',
                'editor_tip' => 'Bu yerda qo‘shilgan suratlar bosh sahifadagi Ishlarimiz bo‘limida ko‘rinadi.',
                'form_columns' => 1,
                'page_map' => [
                    [
                        'title' => 'Ishlarimiz bo‘limi',
                        'description' => 'Asosiy sahifadagi Ishlarimiz suratlari shu yerda boshqariladi.',
                        'path' => '/#ishlarimiz',
                        'state' => 'live',
                    ],
                ],
                'model' => PortfolioItem::class,
                'search' => ['title', 'slug', 'project_type', 'highlight_value', 'excerpt'],
                'default_sort' => ['column' => 'sort_order', 'direction' => 'asc'],
                'columns' => [
                    ['key' => 'title', 'label' => 'Loyiha'],
                    ['key' => 'project_type', 'label' => 'Turi'],
                    ['key' => 'highlight_value', 'label' => 'Asosiy yozuv'],
                    ['key' => 'sort_order', 'label' => 'Tartib', 'type' => 'number'],
                    ['key' => 'is_featured', 'label' => 'Saralangan', 'type' => 'boolean'],
                    ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'is_active', 'label' => 'Faollik', 'type' => 'select', 'options' => self::booleanOptions()],
                    ['name' => 'is_featured', 'label' => 'Saralangan', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'sections' => [
                    [
                        'title' => '1. Karta asoslari',
                        'description' => 'Kartani aniqlab beradigan asosiy maydonlar.',
                        'fields' => [
                            ['name' => 'title', 'label' => 'Karta sarlavhasi', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'slug', 'label' => 'Sahifa havolasi', 'type' => 'text', 'rules' => fn (?Model $record): array => ['required', 'string', 'max:255', Rule::unique('portfolio_items', 'slug')->ignore($record?->getKey())]],
                            ['name' => 'project_type', 'label' => 'Ish turi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'help' => 'Masalan: uy bezagi yoki shaxsiy buyurtma.'],
                            ['name' => 'highlight_value', 'label' => 'Surat ustidagi yozuv', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255'], 'help' => 'Masalan: 260 × 190 sm yoki maxsus to‘plam.'],
                            ['name' => 'cover_image', 'label' => 'Asosiy rasm', 'type' => 'image', 'rules' => ['nullable', 'image', 'max:5120'], 'column_span' => 2, 'help' => 'Ish namunasining asosiy rasmini yuklang.'],
                            ['name' => 'sort_order', 'label' => 'Tartib raqami', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                            ['name' => 'is_featured', 'label' => 'Muhim karta', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'is_active', 'label' => 'Saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'excerpt', 'label' => 'Qisqa tavsif', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 3, 'column_span' => 2],
                            self::translationField([
                                ['name' => 'title', 'label' => 'Karta sarlavhasi'],
                                ['name' => 'project_type', 'label' => 'Ish turi'],
                                ['name' => 'highlight_value', 'label' => 'Surat ustidagi yozuv'],
                                ['name' => 'excerpt', 'label' => 'Qisqa tavsif', 'type' => 'textarea', 'rows' => 3],
                                ['name' => 'description', 'label' => 'To‘liq tavsif', 'type' => 'textarea', 'rows' => 4],
                            ]),
                            ['name' => 'description', 'label' => 'Toʻliq tavsif', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 6, 'column_span' => 2],
                            ['name' => 'gallery', 'label' => 'Galereya', 'type' => 'images', 'rules' => ['nullable', 'array'], 'file_rules' => ['image', 'max:5120'], 'column_span' => 2, 'help' => 'Bir nechta rasm tanlashingiz mumkin. Yangi fayllar tanlansa, eski galereya yangilanadi.'],
                        ],
                    ],
                ],
            ]),
            'feedback' => self::resource('feedback', [
                'group' => 'Kontent',
                'label' => 'Mijoz fikrlari',
                'singular' => 'Mijoz fikri',
                'description' => 'Bosh sahifadagi sharhlar bo‘limi uchun oddiy va tushunarli fikrlar boshqaruvi.',
                'nav_note' => 'Asosiy sahifadagi mijoz fikrlari.',
                'nav_meta' => 'Fikr',
                'editor_tip' => 'Tasdiqlangan fikrlar bosh sahifadagi “Mijoz fikrlari” bo‘limida ko‘rinadi.',
                'form_columns' => 1,
                'page_map' => [
                    [
                        'title' => 'Mijoz fikrlari bo‘limi',
                        'description' => 'Sayt pastidagi mijoz fikrlarini shu yerda tasdiqlang.',
                        'path' => '/#fikrlar',
                        'state' => 'live',
                    ],
                ],
                'model' => Feedback::class,
                'search' => ['customer_name', 'city', 'phone', 'content'],
                'default_sort' => ['column' => 'created_at', 'direction' => 'desc'],
                'create' => false,
                'columns' => [
                    ['key' => 'customer_name', 'label' => 'Mijoz'],
                    ['key' => 'city', 'label' => 'Shahar'],
                    ['key' => 'rating', 'label' => 'Baho', 'type' => 'number'],
                    ['key' => 'is_approved', 'label' => 'Tasdiq', 'type' => 'boolean'],
                    ['key' => 'is_featured', 'label' => 'Saralangan', 'type' => 'boolean'],
                    ['key' => 'published_at', 'label' => 'Nashr', 'type' => 'datetime'],
                ],
                'filters' => [
                    ['name' => 'is_approved', 'label' => 'Tasdiq', 'type' => 'select', 'options' => self::booleanOptions()],
                    ['name' => 'is_featured', 'label' => 'Saralangan', 'type' => 'select', 'options' => self::booleanOptions()],
                ],
                'sections' => [
                    [
                        'title' => 'Mijoz fikri',
                        'description' => 'Mijoz ma’lumoti, fikr matni va ko‘rinish holatini shu yerda boshqaring.',
                        'fields' => [
                            ['name' => 'customer_name', 'label' => 'Mijoz', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'phone', 'label' => 'Telefon', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'city', 'label' => 'Shahar', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'rating', 'label' => 'Baho', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:5']],
                            ['name' => 'published_at', 'label' => 'Nashr vaqti', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                            ['name' => 'is_approved', 'label' => 'Saytda ko‘rinsin', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'is_featured', 'label' => 'Muhim fikr sifatida belgilash', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'content', 'label' => 'Fikr matni', 'type' => 'textarea', 'rules' => ['required', 'string'], 'rows' => 5, 'column_span' => 2],
                            self::translationField([
                                ['name' => 'customer_name', 'label' => 'Mijoz'],
                                ['name' => 'city', 'label' => 'Shahar'],
                                ['name' => 'content', 'label' => 'Fikr matni', 'type' => 'textarea', 'rows' => 4],
                            ]),
                            ['name' => 'admin_notes', 'label' => 'Admin qaydi', 'type' => 'textarea', 'rules' => ['nullable', 'string'], 'rows' => 4, 'column_span' => 2],
                        ],
                    ],
                ],
            ]),
            'notification-logs' => self::resource('notification-logs', [
                'group' => 'Tizim',
                'label' => 'Bildirishnomalar',
                'singular' => 'Bildirishnoma',
                'description' => 'Joʻnatmalar jurnali va ichki xabarlar markazi.',
                'model' => NotificationLog::class,
                'search' => ['title', 'message', 'recipient', 'channel'],
                'default_sort' => ['column' => 'created_at', 'direction' => 'desc'],
                'columns' => [
                    ['key' => 'title', 'label' => 'Sarlavha'],
                    ['key' => 'channel', 'label' => 'Kanal', 'type' => 'badge', 'options' => [NotificationLog::class, 'channelOptions']],
                    ['key' => 'status', 'label' => 'Holat', 'type' => 'badge', 'options' => [NotificationLog::class, 'statusOptions']],
                    ['key' => 'recipient', 'label' => 'Qabul qiluvchi'],
                    ['key' => 'sent_at', 'label' => 'Joʻnatilgan', 'type' => 'datetime'],
                ],
                'filters' => [
                    ['name' => 'channel', 'label' => 'Kanal', 'type' => 'select', 'options' => [NotificationLog::class, 'channelOptions']],
                    ['name' => 'status', 'label' => 'Holat', 'type' => 'select', 'options' => [NotificationLog::class, 'statusOptions']],
                ],
                'sections' => [
                    [
                        'title' => 'Xabar',
                        'fields' => [
                            ['name' => 'title', 'label' => 'Sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'channel', 'label' => 'Kanal', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(NotificationLog::channelOptions()))], 'options' => [NotificationLog::class, 'channelOptions']],
                            ['name' => 'status', 'label' => 'Holat', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(NotificationLog::statusOptions()))], 'options' => [NotificationLog::class, 'statusOptions']],
                            ['name' => 'recipient', 'label' => 'Qabul qiluvchi', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                            ['name' => 'sent_at', 'label' => 'Joʻnatilgan vaqti', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                            ['name' => 'message', 'label' => 'Xabar matni', 'type' => 'textarea', 'rules' => ['required', 'string'], 'rows' => 6, 'column_span' => 2],
                        ],
                    ],
                ],
            ]),
            'site-settings' => self::resource('site-settings', [
                'group' => 'Tizim',
                'label' => 'Umumiy sozlamalar',
                'singular' => 'Sozlama',
                'description' => 'Sayt bo‘ylab ishlatiladigan konfiguratsiya yozuvlari.',
                'model' => SiteSetting::class,
                'search' => ['group', 'key', 'label', 'value'],
                'default_sort' => ['column' => 'group', 'direction' => 'asc'],
                'columns' => [
                    ['key' => 'label', 'label' => 'Nomi'],
                    ['key' => 'group', 'label' => 'Guruh'],
                    ['key' => 'key', 'label' => 'Kalit'],
                    ['key' => 'type', 'label' => 'Turi', 'type' => 'badge', 'options' => [SiteSetting::class, 'typeOptions']],
                    ['key' => 'is_public', 'label' => 'Saytda foydalaniladi', 'type' => 'boolean'],
                ],
                'filters' => [
                    ['name' => 'group', 'label' => 'Guruh', 'type' => 'text'],
                    ['name' => 'type', 'label' => 'Turi', 'type' => 'select', 'options' => [SiteSetting::class, 'typeOptions']],
                ],
                'sections' => [
                    [
                        'title' => 'Sozlama yozuvi',
                        'fields' => [
                            ['name' => 'group', 'label' => 'Guruh', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'key', 'label' => 'Kalit', 'type' => 'text', 'rules' => fn (?Model $record): array => ['required', 'string', 'max:255', Rule::unique('site_settings', 'key')->ignore($record?->getKey())]],
                            ['name' => 'label', 'label' => 'Nomi', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'type', 'label' => 'Turi', 'type' => 'select', 'rules' => ['required', Rule::in(array_keys(SiteSetting::typeOptions()))], 'options' => [SiteSetting::class, 'typeOptions']],
                            ['name' => 'is_public', 'label' => 'Saytda foydalaniladi', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
                            ['name' => 'value', 'label' => 'Qiymat', 'type' => 'textarea', 'rules' => fn (?Model $record, array $resource, Request $request): array => array_filter(['nullable', 'string', $request->input('type') === 'json' ? 'json' : null, $request->input('type') === 'url' ? 'url:http,https' : null]), 'rows' => 6, 'column_span' => 2],
                        ],
                    ],
                ],
            ]),
            'users' => self::resource('users', [
                'group' => 'Tizim',
                'label' => 'Foydalanuvchilar',
                'singular' => 'Foydalanuvchi',
                'description' => 'Admin akkauntlari va rollarni boshqaring.',
                'model' => User::class,
                'search' => ['name', 'login', 'email'],
                'default_sort' => ['column' => 'created_at', 'direction' => 'desc'],
                'columns' => [
                    ['key' => 'name', 'label' => 'Ism'],
                    ['key' => 'login', 'label' => 'Login'],
                    ['key' => 'email', 'label' => 'Elektron pochta'],
                    ['key' => 'created_at', 'label' => 'Qoʻshilgan', 'type' => 'date'],
                ],
                'prepare_form_data' => function (?Model $record, array $data): array {
                    if ($record instanceof User) {
                        $data['role'] = $record->roles()->pluck('name')->first();
                    }

                    return $data;
                },
                'after_save' => function (User $record, array $data): void {
                    if (! empty($data['role'])) {
                        $record->syncRoles([$data['role']]);
                    }
                },
                'sections' => [
                    [
                        'title' => 'Admin akkaunti',
                        'fields' => [
                            ['name' => 'name', 'label' => 'Ism', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                            ['name' => 'login', 'label' => 'Login', 'type' => 'text', 'rules' => fn (?Model $record): array => ['required', 'string', 'max:255', Rule::unique('users', 'login')->ignore($record?->getKey())]],
                            ['name' => 'email', 'label' => 'Elektron pochta', 'type' => 'email', 'rules' => fn (?Model $record): array => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record?->getKey())]],
                            ['name' => 'role', 'label' => 'Ruxsat darajasi', 'type' => 'select', 'rules' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')], 'options' => fn (): array => Role::query()->where('guard_name', 'web')->orderBy('name')->pluck('name', 'name')->all()],
                            ['name' => 'password', 'label' => 'Parol', 'type' => 'password', 'rules' => fn (?Model $record): array => [$record ? 'nullable' : 'required', 'string', 'min:8', 'max:1024']],
                        ],
                    ],
                ],
            ]),
        ];
    }

    public static function grouped(): array
    {
        return collect(self::all())
            ->groupBy('group')
            ->map(fn (Collection $resources): array => $resources->values()->all())
            ->all();
    }

    public static function find(string $key): array
    {
        $resource = self::all()[$key] ?? null;

        abort_if($resource === null, 404);

        return $resource;
    }

    private static function resource(string $key, array $definition): array
    {
        return array_merge([
            'key' => $key,
            'create' => true,
            'delete' => ! ($definition['singleton'] ?? false),
            'singleton' => false,
            'defaults' => [],
            'nav_note' => null,
            'nav_meta' => null,
            'editor_tip' => null,
            'page_map' => [],
            'form_columns' => 2,
            'columns' => [],
            'filters' => [],
            'sections' => [],
            'with' => [],
            'search' => [],
        ], $definition);
    }

    private static function booleanOptions(): array
    {
        return [
            '1' => 'Ha',
            '0' => 'Yoʻq',
        ];
    }

    private static function deliveryResource(): array
    {
        $fields = [
            ['name' => 'title', 'label' => 'Bo‘lim sarlavhasi', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            ['name' => 'subtitle', 'label' => 'Kichik sarlavha', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
            ['name' => 'is_active', 'label' => 'Bo‘lim faol', 'type' => 'checkbox', 'rules' => ['nullable', 'boolean']],
        ];

        $deliveryLabels = ['Atelyedan olish', 'Yetkazib berish', 'To‘lov va qaytarish'];
        for ($index = 0; $index < 3; $index++) {
            $fields[] = ['name' => 'delivery_title_'.$index, 'label' => $deliveryLabels[$index].' — sarlavha', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']];
            $fields[] = ['name' => 'delivery_text_'.$index, 'label' => $deliveryLabels[$index].' — matn', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:4000'], 'rows' => 4];
        }

        return self::resource('delivery-settings', [
            'group' => 'Kontent', 'label' => 'Yetkazib berish', 'singular' => 'Yetkazib berish',
            'description' => 'Olib ketish, yetkazib berish, to‘lov va qaytarish shartlarini tahrirlang.',
            'nav_meta' => 'Yetkazish', 'form_columns' => 1, 'model' => ContentBlock::class,
            'singleton' => true,
            'scope' => fn (Builder $query): Builder => $query->where('key', 'gulzoda-delivery'),
            'persist_fields' => ['type', 'key', 'meta', 'sort_order'],
            'defaults' => ['title' => 'Yetkazish va to‘lov', 'subtitle' => 'BUYURTMA TAFSILOTLARI', 'is_active' => true],
            'columns' => [['key' => 'title', 'label' => 'Bo‘lim'], ['key' => 'is_active', 'label' => 'Faol', 'type' => 'boolean']],
            'page_map' => [['title' => 'Yetkazib berish', 'description' => 'Yetkazish va atelyedan olish panellari, to‘lov shartlari. Quyidagi uch matn shu joylarda chiqadi.', 'path' => '/#yetkazish', 'state' => 'live']],
            'prepare_form_data' => function (?Model $record, array $data): array {
                $items = data_get($record?->meta, 'items', config('gulzoda.content.delivery', []));

                for ($index = 0; $index < 3; $index++) {
                    $data['delivery_title_'.$index] = $items[$index]['title'] ?? '';
                    $data['delivery_text_'.$index] = $items[$index]['text'] ?? '';
                }

                return $data;
            },
            'mutate_before_save' => function (array $data, ?Model $record): array {
                if (! $record && ContentBlock::query()->where('key', 'gulzoda-delivery')->exists()) {
                    throw ValidationException::withMessages(['title' => 'Yetkazish bo‘limi mavjud. Joriy yozuvni tahrirlang.']);
                }

                $items = [];
                for ($index = 0; $index < 3; $index++) {
                    $items[] = ['title' => $data['delivery_title_'.$index], 'text' => $data['delivery_text_'.$index]];
                    unset($data['delivery_title_'.$index], $data['delivery_text_'.$index]);
                }

                $data['type'] = ContentBlock::TYPE_HOME_TEXT;
                $data['key'] = 'gulzoda-delivery';
                $data['sort_order'] = $record?->sort_order ?? 1;
                $data['meta'] = array_merge(Arr::wrap($record?->meta), ['gulzoda' => true, 'items' => $items]);

                return $data;
            },
            'sections' => [['title' => 'Yetkazish ma’lumotlari', 'fields' => $fields]],
        ]);
    }

    private static function translationField(array $fields, array $metaFields = []): array
    {
        return [
            'name' => 'translations',
            'label' => 'Tarjimalar',
            'type' => 'translations',
            'rules' => ['nullable', 'array'],
            'fields' => $fields,
            'meta_fields' => $metaFields,
            'column_span' => 2,
            'help' => 'Ruscha va inglizcha matnlarni kiriting. Bo‘sh qoldirsangiz, saytda o‘zbekcha matn ko‘rsatiladi.',
        ];
    }

    private static function bannerMetaDefaults(array $meta = []): array
    {
        return array_merge([
            'gulzoda' => true,
            'primary_label' => 'Katalogni ko‘rish',
            'secondary_label' => 'Kashta buyurtmasi',
            'secondary_link' => '#maxsus-kashta',
            'hero_main_badge' => 'Asosiy kolleksiya',
            'hero_main_title' => 'Gulzoda kashtachilik atelyesi',
            'hero_main_caption' => 'Kashtali kiyimlar, suzanalar, yostiqlar, sumkalar va aksessuarlar.',
            'hero_detail_image' => '/design/gulzoda/assets/kashta-detali-chambarakda.jpg',
            'hero_detail_badge' => 'Kashta detali',
            'hero_detail_title' => 'Kashta teksturasi',
            'hero_material_image' => '/design/gulzoda/assets/qolda-kashta-jarayoni.jpg',
            'hero_material_badge' => 'Material',
            'hero_material_title' => 'Kashta jarayoni — tashqi surat namunasi',
        ], $meta);
    }

    private static function prepareBannerFormData(?Model $record, array $data): array
    {
        $meta = self::bannerMetaDefaults(Arr::wrap($record?->meta));

        foreach ($meta as $key => $value) {
            $data[$key] = $value;
        }

        $data['type'] = ContentBlock::TYPE_BANNER;
        $data['key'] = $record?->key ?? ($data['key'] ?? 'gulzoda-hero');
        $data['sort_order'] = $record?->sort_order ?? ($data['sort_order'] ?? 1);
        $data['subtitle'] = $record?->subtitle ?? ($data['subtitle'] ?? 'Gulzoda atelyesi');
        $data['title'] = $record?->title ?? ($data['title'] ?? 'Liboslar va kashtali buyumlar');
        $data['content'] = $record?->content ?? ($data['content'] ?? 'Kashtachilik — kiyimdan uy bezagigacha. Tayyor buyumlarni tanlang yoki o‘z naqshingiz bo‘yicha maxsus kashta so‘rovini qoldiring.');
        $data['image'] = $record?->image ?? ($data['image'] ?? '/design/gulzoda/assets/approved-atelier-reference.png');

        return $data;
    }

    private static function bannerDestinationOptions(): array
    {
        return [
            '#katalog' => 'Mahsulotlar katalogi',
            '#maxsus-kashta' => 'Maxsus kashta buyurtmasi',
            '#buyurtma' => 'Savat va buyurtma',
            '#atelye' => 'Atelye haqida',
            '#ishlarimiz' => 'Ishlarimiz',
            '#aloqa' => 'Aloqa',
            '#kashta-jarayoni' => 'Kashta jarayoni',
        ];
    }

    private static function mutateBannerPayload(array $data, ?Model $record, Request $request): array
    {
        // A short content edit must leave the folded, optional settings intact.
        foreach (['subtitle', 'link', 'primary_label', 'secondary_label', 'secondary_link'] as $name) {
            if (! $request->exists($name)) {
                unset($data[$name]);
            }
        }
        if (! $record) {
            $data += ['subtitle' => 'GULZODA ATELYESI', 'link' => '#katalog'];
        }
        if (! $request->exists('translations')) {
            unset($data['translations']);
        } else {
            $translations = Arr::wrap($record?->translations);
            $clean = $data['translations'];
            foreach (['ru', 'en'] as $locale) {
                foreach (['title', 'subtitle', 'content', 'meta.primary_label', 'meta.secondary_label'] as $path) {
                    if (Arr::has($request->input('translations', []), $locale.'.'.$path)) {
                        Arr::forget($translations, $locale.'.'.$path);
                        if (Arr::has($clean, $locale.'.'.$path)) {
                            Arr::set($translations, $locale.'.'.$path, Arr::get($clean, $locale.'.'.$path));
                        }
                    }
                }
            }
            $data['translations'] = $translations;
        }
        $existingMeta = self::bannerMetaDefaults(Arr::wrap($record?->meta));
        $metaKeys = array_keys(self::bannerMetaDefaults());
        $nextMeta = [];

        foreach ($metaKeys as $metaKey) {
            if (array_key_exists($metaKey, $data)) {
                $nextMeta[$metaKey] = $data[$metaKey];
            }
            unset($data[$metaKey]);
        }

        $data['type'] = ContentBlock::TYPE_BANNER;
        $data['key'] = 'gulzoda-hero';
        $data['sort_order'] = $record?->sort_order ?? 1;
        $data['meta'] = array_merge($existingMeta, Arr::wrap($data['meta'] ?? []), $nextMeta, ['gulzoda' => true]);

        return $data;
    }

    private static function contactMetaDefaults(array $meta = []): array
    {
        return array_merge([
            'gulzoda' => true,
            'phone_label' => 'Telefon',
            'phone_value' => '+998 90 000 00 00',
            'telegram_label' => 'Telegram',
            'telegram_value' => '@gulzoda_atelier_test',
            'telegram_url' => '',
            'instagram_label' => 'Instagram',
            'instagram_value' => '@gulzoda_atelier_test',
            'instagram_url' => '',
            'address_label' => 'Manzil',
            'address_value' => 'Toshkent markazi — namuna manzil',
            'hours_label' => 'Ish vaqti',
            'hours_value' => 'Dushanba–Shanba, 09:00–18:00 (test)',
            'map_label' => 'Xarita',
            'map_title' => 'Toshkent markazi — test nuqta',
            'map_query' => '',
            'map_latitude' => 41.311081,
            'map_longitude' => 69.240562,
            'map_zoom' => 15,
            'form_label' => 'Forma',
            'form_title' => 'Tezkor so\'rov yuboring',
            'form_name_label' => 'Ismingiz',
            'form_name_placeholder' => 'Ismingizni kiriting',
            'form_phone_label' => 'Telefon',
            'form_phone_placeholder' => '+998 90 000 00 00',
            'form_social_label' => 'Instagram yoki Telegram',
            'form_social_placeholder' => '@username yoki profil havolasi',
            'form_message_label' => 'Xabar',
            'form_message_placeholder' => 'Qanday mahsulot yoki xizmat kerakligini yozing',
            'form_success_note' => 'So‘rovingiz saqlandi. Atelye uni ko‘rib chiqadi.',
            'is_demo' => true,
        ], $meta);
    }

    private static function prepareContactFormData(?Model $record, array $data): array
    {
        $rawMeta = Arr::wrap($record?->meta);
        $meta = self::contactMetaDefaults($rawMeta);
        $meta['phone_value'] = $rawMeta['phone_value'] ?? $rawMeta['phone'] ?? $meta['phone_value'];
        $meta['telegram_value'] = $rawMeta['telegram_value'] ?? $rawMeta['telegram'] ?? $meta['telegram_value'];
        $meta['instagram_value'] = $rawMeta['instagram_value'] ?? $rawMeta['instagram'] ?? $meta['instagram_value'];

        foreach ($meta as $key => $value) {
            $data[$key] = $value;
        }

        $data['type'] = ContentBlock::TYPE_CONTACT;
        $data['key'] = $record?->key ?? 'gulzoda-contact';
        $data['sort_order'] = $record?->sort_order ?? ($data['sort_order'] ?? 1);
        $data['subtitle'] = $record?->subtitle ?? ($data['subtitle'] ?? 'Aloqa');
        $data['title'] = $record?->title ?? ($data['title'] ?? 'Buyurtma yoki hamkorlik uchun biz bilan bog\'laning');
        $data['content'] = $record?->content ?? ($data['content'] ?? 'Instagram, Telegram yoki telefon orqali murojaat qiling. Sizga mahsulot tanlash, rang moslashtirish va buyurtmani rasmiylashtirishda yordam beramiz.');

        return $data;
    }

    private static function mutateContactPayload(array $data, ?Model $record): array
    {
        $existingMeta = self::contactMetaDefaults(Arr::wrap($record?->meta));
        $metaKeys = array_keys(self::contactMetaDefaults());
        $nextMeta = [];

        foreach ($metaKeys as $metaKey) {
            $nextMeta[$metaKey] = array_key_exists($metaKey, $data) ? $data[$metaKey] : ($existingMeta[$metaKey] ?? null);
            unset($data[$metaKey]);
        }

        $data['type'] = ContentBlock::TYPE_CONTACT;
        $data['key'] = $record?->key ?? 'gulzoda-contact';
        $data['sort_order'] = $data['sort_order'] ?? $record?->sort_order ?? 1;
        $data['meta'] = array_merge(Arr::wrap($record?->meta), $nextMeta, ['gulzoda' => true]);

        return $data;
    }

    public static function fields(array $resource): array
    {
        return collect($resource['sections'])
            ->flatMap(fn (array $section): array => $section['fields'] ?? [])
            ->values()
            ->all();
    }

    public static function fieldNames(array $resource): array
    {
        return collect(self::fields($resource))
            ->pluck('name')
            ->filter()
            ->values()
            ->all();
    }

    public static function options(array $definition): array
    {
        $options = $definition['options'] ?? [];

        if (is_callable($options)) {
            $options = $options();
        }

        return Arr::wrap($options);
    }
}
