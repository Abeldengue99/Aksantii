<?php
declare(strict_types=1);

namespace Aksanti\Repositories;

use PDO;

final class AdminRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name, email, password_hash FROM admins WHERE LOWER(email) = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $admin = $statement->fetch();

        return $admin ?: null;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name, email FROM admins WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $admin = $statement->fetch();

        return $admin ?: null;
    }
}
