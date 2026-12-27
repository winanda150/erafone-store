<?php

return [
    'project_id' => env('FIREBASE_PROJECT_ID', 'erafone-admin-id'),
    'database' => env('FIREBASE_FIRESTORE_DATABASE', '(default)'),
    'credentials' => env('FIREBASE_CREDENTIALS'),
    'web_api_key' => env('FIREBASE_WEB_API_KEY'),
    'emulator_host' => env('FIRESTORE_EMULATOR_HOST'),
    'ca_bundle' => env('FIREBASE_CA_BUNDLE'),
    'seed_admin_password' => env('ERAFONE_ADMIN_PASSWORD'),
];
