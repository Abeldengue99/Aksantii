<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class PostRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function published(string $category = '', int $limit = 12, int $offset = 0): array
    {
        $where = "status = 'published' AND published_at <= NOW()";
        $parameters = [];
        if (in_array($category, ['news', 'project'], true)) {
            $where .= ' AND category = :category';
            $parameters['category'] = $category;
        }

        $statement = $this->pdo->prepare(
            "SELECT id, title, slug, category, summary, body, translations, cover_image, demo_enabled, status, published_at, created_at
             FROM posts WHERE {$where} ORDER BY published_at DESC, id DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, title, slug, category, summary, body, translations, cover_image, demo_enabled, status, published_at, created_at
             FROM posts WHERE slug = :slug AND status = 'published' AND published_at <= NOW() LIMIT 1"
        );
        $statement->execute(['slug' => $slug]);
        $post = $statement->fetch();

        return $post ?: null;
    }

    public function allForAdmin(): array
    {
        return $this->pdo->query(
            'SELECT posts.id, posts.title, posts.slug, posts.category, posts.summary, posts.body,
                    posts.cover_image, posts.demo_enabled, posts.status, posts.published_at,
                    posts.created_at, posts.updated_at,
                    (SELECT COUNT(*) FROM demo_requests WHERE demo_requests.post_id = posts.id) AS demo_request_count
             FROM posts ORDER BY posts.updated_at DESC, posts.id DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM posts WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $post = $statement->fetch();

        return $post ?: null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM posts WHERE slug = :slug';
        $parameters = ['slug' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $parameters['id'] = $exceptId;
        }
        $sql .= ' LIMIT 1';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return (bool) $statement->fetchColumn();
    }

    public function create(array $post, int $adminId): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO posts (title, slug, category, summary, body, translations, status, demo_enabled, published_at, author_id)
             VALUES (:title, :slug, :category, :summary, :body, CAST(:translations AS JSONB), :status, :demo_enabled,
             CASE WHEN :status_publish = 'published' THEN COALESCE(:published_at, NOW()) ELSE NULL END, :author_id)
             RETURNING id"
        );
        $statement->execute([
            'title' => $post['title'],
            'slug' => $post['slug'],
            'category' => $post['category'],
            'summary' => $post['summary'],
            'body' => $post['body'],
            'translations' => json_encode($post['translations'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => $post['status'],
            'demo_enabled' => $post['demo_enabled'] ? 'true' : 'false',
            'status_publish' => $post['status'],
            'published_at' => $post['published_at'] ?? null,
            'author_id' => $adminId,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $post): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE posts SET title = :title, slug = :slug, category = :category,
             summary = :summary, body = :body, translations = CAST(:translations AS JSONB), status = :status, demo_enabled = :demo_enabled,
             published_at = CASE
               WHEN :published_status = 'draft' THEN NULL
               ELSE COALESCE(:published_at, CASE WHEN published_at > NOW() THEN NOW() ELSE COALESCE(published_at, NOW()) END)
             END,
             updated_at = NOW()
             WHERE id = :id"
        );
        $statement->execute([
            'title' => $post['title'],
            'slug' => $post['slug'],
            'category' => $post['category'],
            'summary' => $post['summary'],
            'body' => $post['body'],
            'translations' => json_encode($post['translations'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => $post['status'],
            'demo_enabled' => $post['demo_enabled'] ? 'true' : 'false',
            'published_status' => $post['status'],
            'published_at' => $post['published_at'] ?? null,
            'id' => $id,
        ]);
    }

    public function updateCover(int $id, ?string $coverImage): void
    {
        $statement = $this->pdo->prepare('UPDATE posts SET cover_image = :cover_image, updated_at = NOW() WHERE id = :id');
        $statement->execute(['cover_image' => $coverImage, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM posts WHERE id = :id');
        $statement->execute(['id' => $id]);
    }
}
