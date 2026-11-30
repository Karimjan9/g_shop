<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Support\AdminNavigation;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard.index', [
            'pageTitle' => 'Boshqaruv paneli',
            'pageDescription' => 'Gulzoda mahsulotlari, buyurtmalar va maxsus kashta so‘rovlarini kuzating.',
            'currentPage' => 'dashboard',
        ]);
    }

    public function sitePages(): View
    {
        $navigation = AdminNavigation::groups();
        $sections = AdminNavigation::sections('Sayt sahifalari', $navigation['Sayt sahifalari']);
        $sections[] = [
            'key' => 'contacts', 'label' => 'Aloqa va yetkazib berish',
            'items' => collect($navigation['Sozlamalar'])->whereIn('key', ['contact-settings', 'delivery-settings'])->values()->all(),
        ];

        return view('admin.dashboard.site-pages', [
            'pageTitle' => 'Saytni tahrirlash',
            'pageDescription' => 'Qaysi qismni o‘zgartirmoqchisiz? Quyidan kerakli bo‘limni tanlang.',
            'currentPage' => 'site-pages',
            'sections' => $sections,
            'guidance' => [
                'banners' => 'Sayt tepasidagi katta surat, sarlavha va tugmalar.',
                'footer-settings' => 'Saytning eng pastidagi tanishtiruv matni.',
                'atelier-settings' => 'Atelye haqida sarlavha, matn va suratlar.',
                'gallery-settings' => 'Atelye bo‘limida chiqadigan suratlar.',
                'craft-process' => 'Kashta qanday tayyorlanishini tushuntiradigan bosqichlar.',
                'craft-gallery' => 'Kashta tikish jarayoni va detallarning suratlari.',
                'order-steps' => 'Xaridor buyurtma berish uchun bajaradigan qadamlar.',
                'custom-settings' => 'Maxsus kashta xizmati uchun matn va suratlar.',
                'faq-settings' => 'Xaridorlar ko‘p so‘raydigan savollar va javoblar.',
                'contact-settings' => 'Telefon, Telegram, Instagram, manzil va ish vaqti.',
                'delivery-settings' => 'Olib ketish, yetkazish, to‘lov va qaytarish shartlari.',
            ],
        ]);
    }
}
