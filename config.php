<?php

declare(strict_types=1);

return [
    'site_name' => 'ANIME',
    'tagline' => 'รวมอนิเมะซับไทย พากย์ไทย ไว้ในที่เดียว',
    'source_base' => 'https://anime-hd-zero.com',
    'cache_dir' => __DIR__ . '/cache',
    'live_interval_sec' => 45,
    'cache_ttl' => [
        'home' => 0,
        'anime' => 0,
        'episode' => 0,
        'search' => 0,
        'category' => 0,
    ],
    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
];
