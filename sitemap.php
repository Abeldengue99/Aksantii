<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/src/Support/helpers.php';
require_once __DIR__ . '/backend/src/Database/Connection.php';

const AKSANTI_SITEMAP_ORIGIN = 'https://aksanti.xyz';

function aksanti_sitemap_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function aksanti_sitemap_urls(): array
{
    $urls = [
        ['path' => '/', 'priority' => '1.0'],
        ['path' => '/about/', 'priority' => '0.8'],
        ['path' => '/about/people/', 'priority' => '0.6'],
        ['path' => '/services/strategy/', 'priority' => '0.8'],
        ['path' => '/audit-and-evaluation/', 'priority' => '0.7'],
        ['path' => '/services/corporate-finance-restructuring/', 'priority' => '0.7'],
        ['path' => '/taxes-and-efficiency/', 'priority' => '0.7'],
        ['path' => '/clientes/', 'priority' => '0.6'],
        ['path' => '/actualizacoes/', 'priority' => '0.8'],
        ['path' => '/careers/', 'priority' => '0.6'],
        ['path' => '/contact/', 'priority' => '0.6'],
    ];

    try {
        $pdo = \Aksanti\Database\Connection::make();
        $posts = $pdo->query("SELECT slug, COALESCE(updated_at, published_at) AS lastmod FROM posts WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($posts as $post) {
            $urls[] = ['path' => '/actualizacoes/' . rawurlencode((string) $post['slug']) . '/', 'priority' => '0.7', 'lastmod' => $post['lastmod'] ?? null];
        }

        $vacancies = $pdo->query("SELECT slug, COALESCE(updated_at, published_at) AS lastmod FROM vacancies WHERE status = 'published' AND published_at <= NOW() AND (closing_at IS NULL OR closing_at >= NOW()) ORDER BY published_at DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($vacancies as $vacancy) {
            $urls[] = ['path' => '/careers/' . rawurlencode((string) $vacancy['slug']) . '/', 'priority' => '0.6', 'lastmod' => $vacancy['lastmod'] ?? null];
        }
    } catch (Throwable $exception) {
        error_log('[Aksanti sitemap] ' . $exception->getMessage());
    }

    return $urls;
}

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=900');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
<?php foreach (aksanti_sitemap_urls() as $entry): ?>
<?php
$baseUrl = AKSANTI_SITEMAP_ORIGIN . $entry['path'];
$localizedUrls = [
    'pt-AO' => $baseUrl,
    'en' => $baseUrl . '?lang=en',
    'fr' => $baseUrl . '?lang=fr',
];
foreach ($localizedUrls as $locale => $localizedUrl):
?>
  <url>
    <loc><?= aksanti_sitemap_escape($localizedUrl) ?></loc>
    <?php foreach ($localizedUrls as $alternateLocale => $alternateUrl): ?>
    <xhtml:link rel="alternate" hreflang="<?= aksanti_sitemap_escape($alternateLocale) ?>" href="<?= aksanti_sitemap_escape($alternateUrl) ?>" />
    <?php endforeach; ?>
    <xhtml:link rel="alternate" hreflang="x-default" href="<?= aksanti_sitemap_escape($baseUrl) ?>" />
    <?php if (!empty($entry['lastmod'])): ?><lastmod><?= aksanti_sitemap_escape(gmdate('Y-m-d', strtotime((string) $entry['lastmod']))) ?></lastmod><?php endif; ?>
    <changefreq>weekly</changefreq>
    <priority><?= aksanti_sitemap_escape((string) $entry['priority']) ?></priority>
  </url>
<?php endforeach; ?>
<?php endforeach; ?>
</urlset>
