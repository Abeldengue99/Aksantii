<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class MetricRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function publicList(): array
    {
        return $this->pdo->query('SELECT id, metric_key, value, label, translations, sort_order FROM metrics WHERE is_visible = TRUE ORDER BY sort_order, id')->fetchAll();
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM metrics ORDER BY sort_order, id')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM metrics WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function keyExists(string $key, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM metrics WHERE metric_key = :key';
        $parameters = ['key' => $key];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $parameters['id'] = $exceptId;
        }
        $statement = $this->pdo->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);
        return (bool) $statement->fetchColumn();
    }

    public function create(array $metric): int
    {
        $statement = $this->pdo->prepare('INSERT INTO metrics (metric_key, value, label, translations, sort_order, is_visible) VALUES (:metric_key, :value, :label, CAST(:translations AS JSONB), :sort_order, :is_visible) RETURNING id');
        $statement->execute($this->withTranslations($metric));
        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $metric): void
    {
        $statement = $this->pdo->prepare('UPDATE metrics SET metric_key = :metric_key, value = :value, label = :label, translations = CAST(:translations AS JSONB), sort_order = :sort_order, is_visible = :is_visible, updated_at = NOW() WHERE id = :id');
        $statement->execute($this->withTranslations($metric) + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM metrics WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function withTranslations(array $metric): array
    {
        $metric['translations'] = json_encode($metric['translations'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return $metric;
    }
}
