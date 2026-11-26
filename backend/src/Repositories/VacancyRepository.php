<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class VacancyRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function publicList(int $limit = 24): array
    {
        $statement = $this->pdo->prepare("SELECT id, title, slug, department, location, employment_type, summary, body, translations, cover_image, application_email, closing_at, published_at FROM vacancies WHERE status = 'published' AND published_at <= NOW() AND (closing_at IS NULL OR closing_at >= NOW()) ORDER BY published_at DESC, id DESC LIMIT :limit");
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function findPublicBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare("SELECT id, title, slug, department, location, employment_type, summary, body, translations, cover_image, application_email, closing_at, published_at FROM vacancies WHERE slug = :slug AND status = 'published' AND published_at <= NOW() AND (closing_at IS NULL OR closing_at >= NOW()) LIMIT 1");
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT vacancies.*,
                    (SELECT COUNT(*) FROM vacancy_applications WHERE vacancy_applications.vacancy_id = vacancies.id) AS application_count
             FROM vacancies ORDER BY vacancies.updated_at DESC, vacancies.id DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM vacancies WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM vacancies WHERE slug = :slug';
        $parameters = ['slug' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $parameters['id'] = $exceptId;
        }
        $statement = $this->pdo->prepare($sql . ' LIMIT 1');
        $statement->execute($parameters);
        return (bool) $statement->fetchColumn();
    }

    public function create(array $vacancy, int $adminId): int
    {
        $statement = $this->pdo->prepare("INSERT INTO vacancies (title, slug, department, location, employment_type, summary, body, translations, application_email, closing_at, status, published_at, author_id) VALUES (:title, :slug, :department, :location, :employment_type, :summary, :body, CAST(:translations AS JSONB), :application_email, :closing_at, :status, CASE WHEN :published_status = 'published' THEN COALESCE(:published_at, NOW()) ELSE NULL END, :author_id) RETURNING id");
        $statement->execute(array_merge($vacancy, [
            'translations' => json_encode($vacancy['translations'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'published_status' => $vacancy['status'],
            'published_at' => $vacancy['published_at'] ?? null,
            'author_id' => $adminId,
        ]));
        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $vacancy): void
    {
        $statement = $this->pdo->prepare("UPDATE vacancies SET title = :title, slug = :slug, department = :department, location = :location, employment_type = :employment_type, summary = :summary, body = :body, translations = CAST(:translations AS JSONB), application_email = :application_email, closing_at = :closing_at, status = :status, published_at = CASE WHEN :published_status = 'draft' THEN NULL ELSE COALESCE(:published_at, CASE WHEN published_at > NOW() THEN NOW() ELSE COALESCE(published_at, NOW()) END) END, updated_at = NOW() WHERE id = :id");
        $statement->execute(array_merge($vacancy, [
            'translations' => json_encode($vacancy['translations'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'published_status' => $vacancy['status'],
            'published_at' => $vacancy['published_at'] ?? null,
            'id' => $id,
        ]));
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM vacancies WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function updateCover(int $id, ?string $coverImage): void
    {
        $statement = $this->pdo->prepare('UPDATE vacancies SET cover_image = :cover_image, updated_at = NOW() WHERE id = :id');
        $statement->execute(['cover_image' => $coverImage, 'id' => $id]);
    }
}
