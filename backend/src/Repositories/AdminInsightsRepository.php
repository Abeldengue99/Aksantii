<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class AdminInsightsRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function inbox(int $limit = 250): array
    {
        $limit = min(500, max(1, $limit));
        $sql = "SELECT * FROM (
                  SELECT 'demo' AS kind, d.id, d.post_id AS content_id, p.title AS content_title,
                         d.contact_name AS person_name, d.contact_email AS email, d.contact_phone AS phone,
                         d.contact_type AS detail, d.organization, d.message, NULL::varchar AS profile_url,
                         NULL::varchar AS cv_storage_key, NULL::varchar AS cv_original_name,
                         NULL::varchar AS certificate_storage_key, NULL::varchar AS certificate_original_name,
                         d.status, d.created_at, d.updated_at
                  FROM demo_requests d JOIN posts p ON p.id = d.post_id
                  UNION ALL
                  SELECT 'application' AS kind, a.id, a.vacancy_id AS content_id, v.title AS content_title,
                         a.candidate_name AS person_name, a.candidate_email AS email, a.candidate_phone AS phone,
                         'Candidatura' AS detail, NULL::varchar AS organization, a.message, a.profile_url,
                         a.cv_storage_key, a.cv_original_name, a.certificate_storage_key, a.certificate_original_name,
                         a.status, a.created_at, a.updated_at
                  FROM vacancy_applications a JOIN vacancies v ON v.id = a.vacancy_id
                ) inbox ORDER BY created_at DESC LIMIT {$limit}";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function setInboxStatus(string $kind, int $id, string $status): bool
    {
        if (!in_array($kind, ['demo', 'application'], true) || !in_array($status, ['new', 'in_progress', 'resolved'], true)) {
            return false;
        }
        $table = $kind === 'demo' ? 'demo_requests' : 'vacancy_applications';
        $statement = $this->pdo->prepare("UPDATE {$table} SET status = :status, updated_at = NOW() WHERE id = :id");
        $statement->execute(['status' => $status, 'id' => $id]);
        if ($statement->rowCount() > 0) {
            return true;
        }
        $exists = $this->pdo->prepare("SELECT 1 FROM {$table} WHERE id = :id");
        $exists->execute(['id' => $id]);
        return (bool) $exists->fetchColumn();
    }

    public function snapshot(string $type, int $id, array $snapshot, int $adminId): void
    {
        $statement = $this->pdo->prepare('INSERT INTO content_revisions (entity_type, entity_id, snapshot, admin_id) VALUES (:type, :id, CAST(:snapshot AS JSONB), :admin_id)');
        $statement->execute([
            'type' => $type,
            'id' => $id,
            'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'admin_id' => $adminId,
        ]);
    }

    public function revisions(int $limit = 200): array
    {
        $limit = min(500, max(1, $limit));
        return $this->pdo->query("SELECT r.id, r.entity_type, r.entity_id, r.snapshot, r.created_at, a.name AS admin_name,
                                         CASE WHEN r.entity_type = 'post'
                                              THEN EXISTS (SELECT 1 FROM posts p WHERE p.id = r.entity_id)
                                              ELSE EXISTS (SELECT 1 FROM vacancies v WHERE v.id = r.entity_id)
                                         END AS can_restore
                                  FROM content_revisions r LEFT JOIN admins a ON a.id = r.admin_id
                                  ORDER BY r.created_at DESC LIMIT {$limit}")->fetchAll();
    }

    public function revision(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM content_revisions WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function restoreRevision(int $id): ?array
    {
        $revision = $this->revision($id);
        if ($revision === null) {
            return null;
        }
        $snapshot = $revision['snapshot'] ?? [];
        if (is_string($snapshot)) {
            $snapshot = json_decode($snapshot, true) ?: [];
        }
        return is_array($snapshot) ? $snapshot : null;
    }

    public function audit(int $adminId, string $action, string $type, ?int $entityId, string $summary): void
    {
        $statement = $this->pdo->prepare('INSERT INTO admin_audit_log (admin_id, action, entity_type, entity_id, summary) VALUES (:admin_id, :action, :type, :entity_id, :summary)');
        $statement->execute(['admin_id' => $adminId, 'action' => $action, 'type' => $type, 'entity_id' => $entityId, 'summary' => mb_substr($summary, 0, 500, 'UTF-8')]);
    }

    public function activity(int $limit = 100): array
    {
        $limit = min(250, max(1, $limit));
        return $this->pdo->query("SELECT l.id, l.action, l.entity_type, l.entity_id, l.summary, l.created_at, a.name AS admin_name
                                  FROM admin_audit_log l LEFT JOIN admins a ON a.id = l.admin_id
                                  ORDER BY l.created_at DESC LIMIT {$limit}")->fetchAll();
    }
}
