<?php

return [
    'google_allowed_domain' => env('GOOGLE_ALLOWED_DOMAIN', 'mahasiswa.pcr.ac.id'),
    'admin_email' => env('ITSA_ADMIN_EMAIL'),
    'admin_whatsapp' => env('ITSA_ADMIN_WHATSAPP'),
    'legacy_files_path' => env('LEGACY_FILES_PATH'),
    'demo_accounts' => (bool) env('ITSA_DEMO_ACCOUNTS', false),
    'demo_admin' => [
        'name' => env('ITSA_DEMO_ADMIN_NAME', 'Administrator ITSA'),
        'email' => env('ITSA_DEMO_ADMIN_EMAIL', 'admin@itsa.local'),
        'username' => env('ITSA_DEMO_ADMIN_USERNAME', 'admin'),
        'password' => env('ITSA_DEMO_ADMIN_PASSWORD'),
    ],
    'demo_kaprodi' => [
        'name' => env('ITSA_DEMO_KAPRODI_NAME', 'Kaprodi ITSA'),
        'email' => env('ITSA_DEMO_KAPRODI_EMAIL', 'kaprodi@itsa.local'),
        'username' => env('ITSA_DEMO_KAPRODI_USERNAME', 'kaprodi'),
        'password' => env('ITSA_DEMO_KAPRODI_PASSWORD'),
    ],
];
