<?php

return [
    'headers' => true,
    'trusted_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', ''))))),
    'frame_sources' => [
        'https://www.openstreetmap.org',
        'https://www.google.com',
        'https://maps.google.com',
    ],
];
