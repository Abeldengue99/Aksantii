<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class AnalyticsRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function recordView(string $path, string $pageType, int $contentId, string $locale, string $device, string $source): void
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO site_analytics_daily (day, page_path, page_type, content_id, locale, device_type, source, page_views)
             VALUES ((NOW() AT TIME ZONE 'Africa/Luanda')::date, :path, :page_type, :content_id, :locale, :device, :source, 1)
             ON CONFLICT (day, page_path, page_type, content_id, locale, device_type, source)
             DO UPDATE SET page_views = site_analytics_daily.page_views + 1"
        );
        $statement->execute([
            'path' => mb_substr($path, 0, 500, 'UTF-8'),
            'page_type' => mb_substr($pageType, 0, 40, 'UTF-8'),
            'content_id' => max(0, $contentId),
            'locale' => in_array($locale, ['pt', 'en', 'fr'], true) ? $locale : 'pt',
            'device' => in_array($device, ['mobile', 'tablet', 'desktop'], true) ? $device : 'desktop',
            'source' => mb_substr($source !== '' ? $source : 'direct', 0, 160, 'UTF-8'),
        ]);
    }

    public function recordConversion(string $kind, int $contentId, string $pagePath, string $locale): void
    {
        if (!in_array($kind, ['demo_requests', 'applications'], true)) {
            return;
        }
        $field = $kind;
        $statement = $this->pdo->prepare(
            "INSERT INTO site_analytics_daily (day, page_path, page_type, content_id, locale, device_type, source, {$field})
             VALUES ((NOW() AT TIME ZONE 'Africa/Luanda')::date, :path, :page_type, :content_id, :locale, 'unknown', 'direct', 1)
             ON CONFLICT (day, page_path, page_type, content_id, locale, device_type, source)
             DO UPDATE SET {$field} = site_analytics_daily.{$field} + 1"
        );
        $statement->execute([
            'path' => mb_substr($pagePath, 0, 500, 'UTF-8'),
            'page_type' => $kind === 'applications' ? 'vacancy' : 'project',
            'content_id' => max(0, $contentId),
            'locale' => in_array($locale, ['pt', 'en', 'fr'], true) ? $locale : 'pt',
        ]);
    }

    public function summary(int $days = 30): array
    {
        $days = min(365, max(7, $days));
        $startOffset = $days - 1;
        $totals = $this->pdo->query(
            "SELECT COALESCE(SUM(page_views), 0) AS page_views,
                    COALESCE(SUM(demo_requests), 0) AS demo_requests,
                    COALESCE(SUM(applications), 0) AS applications
             FROM site_analytics_daily WHERE day >= (NOW() AT TIME ZONE 'Africa/Luanda')::date - INTERVAL '{$startOffset} days'"
        )->fetch() ?: [];
        $daily = $this->pdo->query(
            "SELECT day, SUM(page_views) AS page_views, SUM(demo_requests) AS demo_requests, SUM(applications) AS applications
             FROM site_analytics_daily WHERE day >= (NOW() AT TIME ZONE 'Africa/Luanda')::date - INTERVAL '{$startOffset} days'
             GROUP BY day ORDER BY day"
        )->fetchAll();
        $topPages = $this->pdo->query(
            "SELECT page_path, page_type, SUM(page_views) AS page_views
             FROM site_analytics_daily WHERE day >= (NOW() AT TIME ZONE 'Africa/Luanda')::date - INTERVAL '{$startOffset} days'
             GROUP BY page_path, page_type ORDER BY page_views DESC, page_path LIMIT 10"
        )->fetchAll();
        $devices = $this->pdo->query(
            "SELECT device_type, SUM(page_views) AS page_views FROM site_analytics_daily
             WHERE day >= (NOW() AT TIME ZONE 'Africa/Luanda')::date - INTERVAL '{$startOffset} days' GROUP BY device_type ORDER BY page_views DESC"
        )->fetchAll();
        $sources = $this->pdo->query(
            "SELECT source, SUM(page_views) AS page_views FROM site_analytics_daily
             WHERE day >= (NOW() AT TIME ZONE 'Africa/Luanda')::date - INTERVAL '{$startOffset} days' GROUP BY source ORDER BY page_views DESC LIMIT 10"
        )->fetchAll();
        return ['days' => $days, 'totals' => $totals, 'daily' => $daily, 'top_pages' => $topPages, 'devices' => $devices, 'sources' => $sources];
    }

    public function exportRows(int $days = 30): array
    {
        $days = min(365, max(7, $days));
        $startOffset = $days - 1;
        return $this->pdo->query(
            "SELECT day, page_path, page_type, content_id, locale, device_type, source, page_views, demo_requests, applications
             FROM site_analytics_daily WHERE day >= (NOW() AT TIME ZONE 'Africa/Luanda')::date - INTERVAL '{$startOffset} days'
             ORDER BY day DESC, page_views DESC"
        )->fetchAll();
    }
}
