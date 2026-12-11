<?php

declare(strict_types=1);

final class IdempotencyGuard
{
    public static function actorKey(?int $userId): string
    {
        return $userId !== null
            ? 'user:' . $userId
            : 'session:' . hash('sha256', session_id());
    }

    public static function validKey(mixed $value): ?string
    {
        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) === 1
            ? $value
            : null;
    }

    public static function completed(PDO $pdo, string $actorKey, string $action, string $requestKey): ?int
    {
        $statement = $pdo->prepare(
            'SELECT resource_id FROM idempotency_requests
             WHERE actor_key = :actor_key AND action = :action AND request_key = :request_key'
        );
        $statement->execute([
            'actor_key' => $actorKey,
            'action' => $action,
            'request_key' => $requestKey,
        ]);
        $resourceId = $statement->fetchColumn();
        return $resourceId === false || $resourceId === null ? null : (int) $resourceId;
    }

    public static function claim(
        PDO $pdo,
        string $actorKey,
        string $action,
        string $requestKey
    ): ?int {
        $insert = $pdo->prepare(
            'INSERT INTO idempotency_requests (actor_key, action, request_key)
             VALUES (:actor_key, :action, :request_key)
             ON CONFLICT(actor_key, action, request_key) DO NOTHING'
        );
        $insert->execute([
            'actor_key' => $actorKey,
            'action' => $action,
            'request_key' => $requestKey,
        ]);
        if ($insert->rowCount() === 1) {
            return null;
        }

        $resourceId = self::completed($pdo, $actorKey, $action, $requestKey);
        if ($resourceId === null) {
            throw new RuntimeException('La requête identique est en cours de traitement.');
        }
        return $resourceId;
    }

    public static function complete(
        PDO $pdo,
        string $actorKey,
        string $action,
        string $requestKey,
        int $resourceId
    ): void {
        $statement = $pdo->prepare(
            'UPDATE idempotency_requests SET resource_id = :resource_id
             WHERE actor_key = :actor_key AND action = :action AND request_key = :request_key'
        );
        $statement->execute([
            'resource_id' => $resourceId,
            'actor_key' => $actorKey,
            'action' => $action,
            'request_key' => $requestKey,
        ]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Impossible d’enregistrer le résultat de la requête idempotente.');
        }
    }
}
