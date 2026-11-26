<?php
declare(strict_types=1);

return [
    'app' => [
        'name' => 'Aksanti Investimentos',
        'debug' => true,
        'timezone' => 'Africa/Luanda',
    ],
    'database' => [
        'host' => getenv('UPDATE_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('UPDATE_DB_PORT') ?: '5432',
        'name' => getenv('UPDATE_DB_NAME') ?: 'Aksantii_db',
        'user' => getenv('UPDATE_DB_USER') ?: 'postgres',
        'password' => getenv('UPDATE_DB_PASSWORD') !== false ? getenv('UPDATE_DB_PASSWORD') : '',
        'sslmode' => getenv('UPDATE_DB_SSLMODE') ?: 'prefer',
    ],
    'mail' => [
        'host' => getenv('MAIL_HOST') ?: '',
        'port' => (int) (getenv('MAIL_PORT') ?: 587),
        'encryption' => strtolower(getenv('MAIL_ENCRYPTION') ?: 'tls'),
        'username' => getenv('MAIL_USERNAME') ?: '',
        'password' => getenv('MAIL_PASSWORD') ?: '',
        'from' => getenv('MAIL_FROM') ?: 'geral@aksanti.xyz',
        'from_name' => getenv('MAIL_FROM_NAME') ?: 'Aksanti Investimentos',
    ],
    'translation' => [
        'provider' => 'deepl',
        'api_key' => getenv('DEEPL_API_KEY') ?: '',
        'endpoint' => getenv('DEEPL_API_ENDPOINT') ?: 'https://api-free.deepl.com/v2/translate',
    ],
];
