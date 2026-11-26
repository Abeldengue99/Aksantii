<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class VacancyApplicationRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $vacancyId, array $application = []): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO vacancy_applications
             (vacancy_id, candidate_name, candidate_email, candidate_phone, profile_url, message,
              cv_storage_key, cv_original_name, certificate_storage_key, certificate_original_name)
             VALUES (:vacancy_id, :candidate_name, :candidate_email, :candidate_phone, :profile_url, :message,
              :cv_storage_key, :cv_original_name, :certificate_storage_key, :certificate_original_name) RETURNING id'
        );
        $statement->execute([
            'vacancy_id' => $vacancyId,
            'candidate_name' => $application['name'] ?? null,
            'candidate_email' => $application['email'] ?? null,
            'candidate_phone' => $application['phone'] ?? null,
            'profile_url' => $application['profile_url'] ?? null,
            'message' => $application['message'] ?? '',
            'cv_storage_key' => $application['cv_storage_key'] ?? null,
            'cv_original_name' => $application['cv_original_name'] ?? null,
            'certificate_storage_key' => $application['certificate_storage_key'] ?? null,
            'certificate_original_name' => $application['certificate_original_name'] ?? null,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function attachment(int $id, string $field): ?array
    {
        if (!in_array($field, ['cv', 'certificate'], true)) {
            return null;
        }
        $keyField = $field . '_storage_key';
        $nameField = $field . '_original_name';
        $statement = $this->pdo->prepare("SELECT {$keyField} AS storage_key, {$nameField} AS original_name FROM vacancy_applications WHERE id = :id");
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row && !empty($row['storage_key']) ? $row : null;
    }
}
