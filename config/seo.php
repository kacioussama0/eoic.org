<?php

return [
    // The public address used in canonical links, the sitemap and structured data.
    'url' => rtrim(env('SITE_URL', 'https://eoic.org'), '/'),

    // Codes that prove to search engines and Facebook that the site is yours. Paste only the code, not the whole tag.
    'verification' => [
        'google-site-verification' => env('GOOGLE_VERIFICATION'),
        'msvalidate.01' => env('BING_VERIFICATION'),
        'yandex-verification' => env('YANDEX_VERIFICATION'),
        'facebook-domain-verification' => env('FACEBOOK_VERIFICATION'),
    ],

    // Where uploaded files are public. Copies of the site without those files show them from here.
    'storage' => rtrim(env('MEDIA_URL', 'https://eoic.org/storage'), '/'),

    // Scrambles record numbers in public links. Never change it once the site is live: every shared link would break.
    'link_key' => env('LINK_KEY', '234fd8eaa6a826e9d0fadd4808bbf084'),
];
