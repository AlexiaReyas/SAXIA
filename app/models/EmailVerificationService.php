<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class EmailVerificationService
{
    public static function issue(int $userId): string
    {
        $pdo = Database::connection();
        $token = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
            $invalidate = $pdo->prepare(
                'DELETE FROM email_verification_tokens WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->execute(['user_id' => $userId]);

            $insert = $pdo->prepare(
                "INSERT INTO email_verification_tokens (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, datetime('now', '+1 day'))"
            );
            $insert->execute([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
            ]);
            $pdo->commit();
            return $token;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function isValid(string $token): bool
    {
        return self::find($token) !== null;
    }

    public static function verify(string $token): ?int
    {
        $tokenData = self::find($token);
        if ($tokenData === null) {
            return null;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $use = $pdo->prepare(
                "UPDATE email_verification_tokens SET used_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP"
            );
            $use->execute(['id' => $tokenData['id']]);
            if ($use->rowCount() !== 1) {
                $pdo->rollBack();
                return null;
            }

            $update = $pdo->prepare(
                'UPDATE users SET email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :user_id AND is_active = 1 AND deleted_at IS NULL
                   AND email_verified_at IS NULL'
            );
            $update->execute(['user_id' => $tokenData['user_id']]);
            if ($update->rowCount() !== 1) {
                $pdo->rollBack();
                return null;
            }

            $pdo->commit();
            return (int) $tokenData['user_id'];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private static function find(string $token): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        $statement = Database::connection()->prepare(
            "SELECT t.id, t.user_id FROM email_verification_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash AND t.used_at IS NULL
               AND t.expires_at > CURRENT_TIMESTAMP AND u.is_active = 1
               AND u.deleted_at IS NULL AND u.email_verified_at IS NULL"
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }
}
