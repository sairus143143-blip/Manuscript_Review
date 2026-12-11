<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class UserModel
{
    public static function findById(PDO $pdo, int $userId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, name, email, role, account_status, created_at, profile_image
             FROM users
             WHERE id = ? AND account_status <> "deleted"'
        );
        $statement->execute([$userId]);

        return $statement->fetch() ?: null;
    }

    public static function findForLogin(PDO $pdo, string $email): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, name, email, password_hash, role, account_status, profile_image
             FROM users
             WHERE email = ? AND account_status <> "deleted"'
        );
        $statement->execute([$email]);

        return $statement->fetch() ?: null;
    }
}
