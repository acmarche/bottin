<?php

declare(strict_types=1);

return [
    'email' => env('WEBMASTER_EMAIL'),
    'category_logo_url' => env('BOTTIN_CATEGORY_LOGO_URL', 'https://www.marche.be/logo/adl/categories/'),
    'meili' => [
        'index_name' => env('MEILISEARCH_INDEX_NAME'),
        'key' => env('MEILISEARCH_KEY'),
    ],
];
