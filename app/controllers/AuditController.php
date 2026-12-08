<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/AuditLogger.php';

final class AuditController
{
    public static function index(): void
    {
        require_role(['admin']);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;
        $total = AuditLogger::count();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('audit/index', [
            'entries' => AuditLogger::paginate($perPage, ($page - 1) * $perPage),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }
}
