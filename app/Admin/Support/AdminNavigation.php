<?php

namespace App\Admin\Support;

class AdminNavigation
{
    public static function sections(string $group, array $items): array
    {
        if ($group !== 'Sayt sahifalari') {
            return [['key' => null, 'label' => null, 'items' => $items]];
        }

        $definitions = [
            'appearance' => ['label' => 'Asosiy ko‘rinish', 'keys' => ['banners', 'footer-settings']],
            'atelier' => ['label' => 'Atelye va jarayon', 'keys' => ['atelier-settings', 'gallery-settings', 'craft-process', 'craft-gallery']],
            'order-help' => ['label' => 'Buyurtma va yordam', 'keys' => ['order-steps', 'custom-settings', 'faq-settings']],
        ];
        $remaining = collect($items)->keyBy('key');
        $sections = [];
        foreach ($definitions as $key => $definition) {
            $children = $remaining->only($definition['keys']);
            if ($children->isEmpty()) {
                continue;
            }
            $sections[] = ['key' => $key, 'label' => $definition['label'], 'items' => $children->values()->all()];
            $remaining = $remaining->except($definition['keys']);
        }
        if ($remaining->isNotEmpty()) {
            $sections[] = ['key' => 'other', 'label' => 'Boshqa bo‘limlar', 'items' => $remaining->values()->all()];
        }

        return $sections;
    }

    public static function groups(): array
    {
        $resources = AdminResourceRegistry::all();
        $definitions = [
            'Savdo' => ['orders', 'custom-orders', 'customers', 'feedback'],
            'Katalog' => ['products', 'categories', 'portfolio-items'],
            'Sayt sahifalari' => ['banners', 'atelier-settings', 'gallery-settings', 'craft-process', 'craft-gallery', 'order-steps', 'custom-settings', 'faq-settings', 'footer-settings'],
            'Sozlamalar' => ['contact-settings', 'delivery-settings', 'users'],
            'Qo‘shimcha' => ['site-settings', 'content-blocks', 'notification-logs'],
        ];
        $labels = [
            'custom-orders' => 'Kashta so‘rovlari', 'feedback' => 'Mijoz fikrlari',
            'portfolio-items' => 'Ishlarimiz', 'banners' => 'Bosh banner',
            'craft-process' => 'Kashta bosqichlari', 'craft-gallery' => 'Jarayon suratlari',
            'custom-settings' => 'Maxsus kashta bloki', 'footer-settings' => 'Sayt pastki qismi',
            'contact-settings' => 'Aloqa va xarita', 'delivery-settings' => 'Yetkazib berish',
            'site-settings' => 'Umumiy sozlamalar', 'content-blocks' => 'Kengaytirilgan kontent',
        ];
        $groups = [];
        foreach ($definitions as $group => $keys) {
            foreach ($keys as $key) {
                if (! isset($resources[$key])) {
                    continue;
                }
                $groups[$group][] = [...$resources[$key], 'label' => $labels[$key] ?? $resources[$key]['label']];
                unset($resources[$key]);
            }
        }
        foreach ($resources as $resource) {
            $groups['Qo‘shimcha'][] = $resource;
        }

        return $groups;
    }
}
