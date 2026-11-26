<?php
declare(strict_types=1);

function app_base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $directory = str_replace('\\', '/', dirname($script));

    return $directory === '/' || $directory === '.' ? '' : rtrim($directory, '/');
}

function app_url(string $path = ''): string
{
    $base = app_base_path();
    $path = '/' . ltrim($path, '/');

    return $base . ($path === '/' ? '/' : $path);
}

function app_request_path(): string
{
    $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $base = app_base_path();

    if ($base !== '' && ($requestPath === $base || strpos($requestPath, $base . '/') === 0)) {
        $requestPath = substr($requestPath, strlen($base));
    }

    $normalized = '/' . trim($requestPath, '/');
    return $normalized === '//' ? '/' : $normalized;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_locale(): string
{
    static $locale = null;
    if ($locale !== null) {
        return $locale;
    }

    $requested = strtolower(trim((string) ($_GET['lang'] ?? '')));
    $allowed = ['pt', 'en', 'fr'];
    if (in_array($requested, $allowed, true)) {
        $locale = $requested;
        setcookie('aksanti_locale', $locale, [
            'expires' => time() + 31536000,
            'path' => app_base_path() ?: '/',
            'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        return $locale;
    }

    $saved = strtolower(trim((string) ($_COOKIE['aksanti_locale'] ?? 'pt')));
    $locale = in_array($saved, $allowed, true) ? $saved : 'pt';
    return $locale;
}

function app_translation_catalog(): array
{
    static $catalog = null;
    if ($catalog === null) {
        $catalog = require dirname(__DIR__, 3) . '/frontend/i18n/catalog.php';
    }
    return $catalog;
}

function app_translate_string(string $value, ?string $locale = null): string
{
    $locale = $locale ?? app_locale();
    if ($locale === 'pt') {
        return $value;
    }

    $catalog = app_translation_catalog();
    return (string) ($catalog[$locale][$value] ?? $value);
}

function app_client_translations(): array
{
    $locale = app_locale();
    return app_translation_catalog()[$locale] ?? [];
}

function app_translate_markup(string $markup): string
{
    $locale = app_locale();
    if ($locale === 'pt' || $markup === '') {
        return $markup;
    }

    $translations = app_translation_catalog()[$locale] ?? [];

    // Keep executable code and styles untouched; translate only rendered copy.
    $protected = [];
    $markup = preg_replace_callback('~<(script|style)\b[^>]*>.*?</\1\s*>~is', static function (array $match) use (&$protected): string {
        $key = 'AKSANTI_I18N_PROTECTED_' . count($protected) . '_BLOCK';
        $protected[$key] = $match[0];
        return $key;
    }, $markup) ?? $markup;

    $markup = preg_replace_callback('~\b(aria-label|placeholder|title|alt|content|value)=("([^"]*)"|\'([^\']*)\')~i', static function (array $match) use ($translations): string {
        $quote = $match[2][0];
        $value = substr($match[2], 1, -1);
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $translated = $translations[$decoded] ?? $decoded;
        return $match[1] . '=' . $quote . htmlspecialchars((string) $translated, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $quote;
    }, $markup) ?? $markup;

    $phraseTranslations = [];
    foreach ($translations as $source => $translation) {
        if (str_contains($source, ' ') && mb_strlen($source, 'UTF-8') >= 10) {
            $phraseTranslations[$source] = $translation;
        }
    }
    $markup = preg_replace_callback('~>([^<>]+)<~s', static function (array $match) use ($translations, $phraseTranslations): string {
        $decoded = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $trimmed = trim($decoded);
        if ($trimmed === '') {
            return $match[0];
        }
        $normalized = preg_replace('/\s+/u', ' ', $trimmed) ?? $trimmed;
        $translated = $translations[$normalized] ?? null;
        if ($translated === null && preg_match('/^Pesquisa:\\s*(.+?)\\s+\\|\\s+Aksanti Investimentos$/u', $normalized, $searchTitle) === 1) {
            $searchLabel = $locale === 'fr' ? 'Recherche' : 'Search';
            $translated = $searchLabel . ': ' . trim($searchTitle[1]) . ' | Aksanti Investimentos';
        }
        $translated ??= strtr($normalized, $phraseTranslations);
        $leading = substr($decoded, 0, strlen($decoded) - strlen(ltrim($decoded)));
        $trailing = substr($decoded, strlen(rtrim($decoded)));
        return '>' . htmlspecialchars($leading . (string) $translated . $trailing, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<';
    }, $markup) ?? $markup;

    if ($protected !== []) {
        $markup = strtr($markup, $protected);
    }
    $htmlLanguage = $locale === 'pt' ? 'pt-AO' : $locale;
    return preg_replace_callback('/(<html\s+lang=)(["\'])[^"]*?\2/i', static function (array $match) use ($htmlLanguage): string {
        return $match[1] . $match[2] . $htmlLanguage . $match[2];
    }, $markup, 1) ?? $markup;
}
