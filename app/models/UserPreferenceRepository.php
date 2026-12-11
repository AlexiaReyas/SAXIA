<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class UserPreferenceRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function forUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'INSERT OR IGNORE INTO user_preferences (user_id) VALUES (:user_id)'
        );
        $statement->execute(['user_id' => $userId]);

        $statement = $this->pdo->prepare(
            'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $preferences = $statement->fetch();
        if ($preferences === false) {
            throw new RuntimeException('Les préférences du compte sont introuvables.');
        }
        return $preferences;
    }

    public function save(int $userId, string $language, bool $notificationsEnabled): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO user_preferences (user_id, language, notifications_enabled)
             VALUES (:user_id, :language, :notifications_enabled)
             ON CONFLICT(user_id) DO UPDATE SET
                language = excluded.language,
                notifications_enabled = excluded.notifications_enabled,
                updated_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([
            'user_id' => $userId,
            'language' => $language,
            'notifications_enabled' => $notificationsEnabled ? 1 : 0,
        ]);
    }
}
