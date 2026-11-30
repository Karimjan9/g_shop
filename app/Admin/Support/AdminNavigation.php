<?php

namespace App\Admin\Support;

class AdminNavigation
{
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
