<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class AuditLogger
{
    public static function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $details = []
    ): void {
        $statement = Database::connection()->prepare(
            'INSERT INTO audit_logs (user_id, role, action, entity_type, entity_id, details)
             VALUES (:user_id, :role, :action, :entity_type, :entity_id, :details)'
        );
        $statement->execute([
            'user_id' => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
            'role' => isset($_SESSION['role']) ? (string) $_SESSION['role'] : null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public static function paginate(int $limit, int $offset): array
    {
        $statement = Database::connection()->prepare(
            'SELECT a.*, u.email AS actor_email FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public static function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
    }
}
