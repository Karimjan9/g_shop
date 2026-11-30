<?php

// Proposed choices for the made-to-order presentation collection, not verified
// materials, measurements or stock of the photographed pieces.
$choice = static fn (string $id, string $uz, string $ru, string $en, ?string $swatch = null): array => array_filter([
    'id' => $id, 'label' => $uz, 'translations' => ['ru' => $ru, 'en' => $en], 'swatch' => $swatch,
], static fn ($value): bool => $value !== null);
$cotton = $choice('cotton', 'Paxta', 'Хлопок', 'Cotton');
$linen = $choice('linen', 'Zig‘ir', 'Лён', 'Linen');
$blend = $choice('cotton-blend', 'Aralash mato', 'Смесовая ткань', 'Blended fabric');
$colors = [
    $choice('ivory', 'Krem', 'Кремовый', 'Ivory', '#F1E7D5'),
    $choice('burgundy', 'Bordo', 'Бордовый', 'Burgundy', '#800D30'),
    $choice('blue', 'Ko‘k', 'Синий', 'Blue', '#365979'),
];
$methods = [
    $choice('hand', 'Qo‘l kashtasi', 'Ручная вышивка', 'Hand embroidery'),
    $choice('machine', 'Mashina kashtasi', 'Машинная вышивка', 'Machine embroidery'),
];
$sizes = static fn (array $values): array => array_map(static fn (array $value): array => $choice(...$value), $values);

return [
    'kiyimlar' => [
        'material' => [$cotton, $choice('adras', 'Adras', 'Адрас', 'Adras'), $choice('atlas', 'Atlas', 'Атлас', 'Atlas')],
        'size' => $sizes([['s', 'S', 'S', 'S'], ['m', 'M', 'M', 'M'], ['l', 'L', 'L', 'L'], ['xl', 'XL', 'XL', 'XL']]),
        'color' => $colors, 'method' => $methods,
    ],
    'suzanalar' => [
        'material' => [$cotton, $linen, $blend],
        'size' => $sizes([['100x150', '100 × 150 sm', '100 × 150 см', '100 × 150 cm'], ['150x200', '150 × 200 sm', '150 × 200 см', '150 × 200 cm'], ['200x300', '200 × 300 sm', '200 × 300 см', '200 × 300 cm']]),
        'color' => $colors, 'method' => $methods,
    ],
    'yostiqlar' => [
        'material' => [$cotton, $linen, $choice('velvet', 'Baxmal', 'Бархат', 'Velvet')],
        'size' => $sizes([['40x40', '40 × 40 sm', '40 × 40 см', '40 × 40 cm'], ['45x45', '45 × 45 sm', '45 × 45 см', '45 × 45 cm'], ['50x50', '50 × 50 sm', '50 × 50 см', '50 × 50 cm']]),
        'color' => $colors, 'method' => $methods,
    ],
    'sumkalar' => [
        'material' => [$cotton, $linen, $choice('canvas', 'Qalin mato', 'Плотная ткань', 'Canvas')],
        'size' => $sizes([['30x35', '30 × 35 sm', '30 × 35 см', '30 × 35 cm'], ['35x40', '35 × 40 sm', '35 × 40 см', '35 × 40 cm'], ['40x45', '40 × 45 sm', '40 × 45 см', '40 × 45 cm']]),
        'color' => $colors, 'method' => $methods,
    ],
    'aksessuarlar' => [
        'material' => [$cotton, $linen, $blend],
        'size' => $sizes([['15x20', '15 × 20 sm', '15 × 20 см', '15 × 20 cm'], ['20x25', '20 × 25 sm', '20 × 25 см', '20 × 25 cm']]),
        'color' => $colors, 'method' => $methods,
    ],
];
