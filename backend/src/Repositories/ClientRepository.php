<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class ClientRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function publicList(): array
    {
        return $this->pdo->query('SELECT id, name, sector, translations, website_url, logo_path, sort_order FROM clients WHERE is_visible = TRUE ORDER BY sort_order, id')->fetchAll();
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM clients ORDER BY sort_order, id')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM clients WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM clients WHERE LOWER(name) = LOWER(:name)';
        $parameters = ['name' => $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $parameters['id'] = $exceptId;
        }
        $statement = $this->pdo->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);
        return (bool) $statement->fetchColumn();
    }

    public function create(array $client): int
    {
        $statement = $this->pdo->prepare('INSERT INTO clients (name, sector, translations, website_url, sort_order, is_visible) VALUES (:name, :sector, CAST(:translations AS JSONB), :website_url, :sort_order, :is_visible) RETURNING id');
        $statement->execute($this->withTranslations($client));
        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $client): void
    {
        $statement = $this->pdo->prepare('UPDATE clients SET name = :name, sector = :sector, translations = CAST(:translations AS JSONB), website_url = :website_url, sort_order = :sort_order, is_visible = :is_visible, updated_at = NOW() WHERE id = :id');
        $statement->execute($this->withTranslations($client) + ['id' => $id]);
    }

    public function updateLogo(int $id, ?string $logoPath): void
    {
        $statement = $this->pdo->prepare('UPDATE clients SET logo_path = :logo_path, updated_at = NOW() WHERE id = :id');
        $statement->execute(['logo_path' => $logoPath, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM clients WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function withTranslations(array $client): array
    {
        $client['translations'] = json_encode($client['translations'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return $client;
    }
}
