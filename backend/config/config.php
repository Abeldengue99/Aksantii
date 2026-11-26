<?php
declare(strict_types=1);

$environment = strtolower((string) (getenv('APP_ENV') ?: 'update'));
if (!in_array($environment, ['production', 'update'], true)) {
    throw new RuntimeException('APP_ENV deve ser production ou update.');
}

$environmentConfig = require __DIR__ . '/environments/' . $environment . '.php';
$localConfigFile = __DIR__ . '/local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $environmentOverrides = $localConfig[$environment] ?? [];
        if (is_array($environmentOverrides)) {
            $environmentConfig = array_replace_recursive($environmentConfig, $environmentOverrides);
        }
        if (isset($localConfig['mail']) && is_array($localConfig['mail'])) {
            $mailOverrides = array_filter($localConfig['mail'], static function ($value): bool {
                return $value !== null && $value !== '';
            });
            $environmentConfig['mail'] = array_replace_recursive($environmentConfig['mail'] ?? [], $mailOverrides);
        }
        if (isset($localConfig['translation']) && is_array($localConfig['translation'])) {
            $translationOverrides = array_filter($localConfig['translation'], static function ($value): bool {
                return $value !== null && $value !== '';
            });
            $environmentConfig['translation'] = array_replace_recursive($environmentConfig['translation'] ?? [], $translationOverrides);
        }
    }
}

$environmentConfig['environment'] = $environment;
return $environmentConfig;
