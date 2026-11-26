<?php
declare(strict_types=1);

namespace Aksanti\Http;

final class Response
{
    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public static function csv(string $filename, array $headers, array $rows): void
    {
        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) . '"');
        header('Cache-Control: no-store');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            return;
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers);
        foreach ($rows as $row) {
            $values = array_map(static function ($value): string {
                if ($value === null) return '';
                if (is_bool($value)) return $value ? 'true' : 'false';
                $value = (string) $value;
                return preg_match('/^[\s]*[=+@-]/u', $value) === 1 ? "'" . $value : $value;
            }, array_values($row));
            fputcsv($output, $values);
        }
        fclose($output);
    }
}
