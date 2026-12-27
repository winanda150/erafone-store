<?php

// Serverless Vercel entrypoint for Laravel (redirects writable caches & compiled views to /tmp)
if (getenv('VERCEL') || getenv('VERCEL_ENV')) {
    $tmpViews = '/tmp/views';
    if (! is_dir($tmpViews)) {
        @mkdir($tmpViews, 0755, true);
    }

    $_ENV['VIEW_COMPILED_PATH'] = $_SERVER['VIEW_COMPILED_PATH'] = $tmpViews;
    $_ENV['APP_SERVICES_CACHE'] = $_SERVER['APP_SERVICES_CACHE'] = '/tmp/services.php';
    $_ENV['APP_PACKAGES_CACHE'] = $_SERVER['APP_PACKAGES_CACHE'] = '/tmp/packages.php';
    $_ENV['APP_CONFIG_CACHE'] = $_SERVER['APP_CONFIG_CACHE'] = '/tmp/config.php';
    $_ENV['APP_ROUTES_CACHE'] = $_SERVER['APP_ROUTES_CACHE'] = '/tmp/routes.php';
    $_ENV['APP_EVENTS_CACHE'] = $_SERVER['APP_EVENTS_CACHE'] = '/tmp/events.php';
    $_ENV['LOG_CHANNEL'] = $_SERVER['LOG_CHANNEL'] = getenv('LOG_CHANNEL') ?: 'stderr';
    $_ENV['SESSION_DRIVER'] = $_SERVER['SESSION_DRIVER'] = getenv('SESSION_DRIVER') ?: 'cookie';
    $_ENV['CACHE_STORE'] = $_SERVER['CACHE_STORE'] = getenv('CACHE_STORE') ?: 'array';
}

require __DIR__ . '/../public/index.php';
