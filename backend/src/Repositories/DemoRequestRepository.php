<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class DemoRequestRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function submittedRecently(string $email): bool
    {
        $statement = $this->pdo->prepare("SELECT 1 FROM demo_requests WHERE LOWER(contact_email) = LOWER(:email) AND created_at > NOW() - INTERVAL '60 seconds' LIMIT 1");
        $statement->execute(['email' => $email]);
        return (bool) $statement->fetchColumn();
    }

    public function create(int $postId, array $request): int
    {
        $statement = $this->pdo->prepare('INSERT INTO demo_requests (post_id, contact_name, contact_email, contact_phone, contact_type, organization, message) VALUES (:post_id, :contact_name, :contact_email, :contact_phone, :contact_type, :organization, :message) RETURNING id');
        $statement->execute([
            'post_id' => $postId,
            'contact_name' => $request['contact_name'],
            'contact_email' => $request['contact_email'],
            'contact_phone' => $request['contact_phone'],
            'contact_type' => $request['contact_type'],
            'organization' => $request['organization'],
            'message' => $request['message'],
        ]);
        return (int) $statement->fetchColumn();
    }
}
