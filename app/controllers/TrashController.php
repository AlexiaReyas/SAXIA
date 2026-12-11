<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/TrashRepository.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';

final class TrashController
{
    public static function index(): void
    {
        require_role(['admin']);
        Flight::render('admin/trash', ['items' => (new TrashRepository())->items()]);
    }

    public static function restore(string $type, string $id): void
    {
        require_role(['admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $repository = new TrashRepository();
        try {
            $restored = $repository->restore($type, (int) $id);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE')) {
                $_SESSION['flash_error'] = 'Restauration impossible : cette adresse e-mail est déjà utilisée.';
                Flight::redirect('/admin/trash');
                return;
            }
            throw $exception;
        }
        if (!$restored) {
            $_SESSION['flash_error'] = 'Restauration impossible : élément introuvable ou catégorie parente supprimée.';
            Flight::redirect('/admin/trash');
            return;
        }
        AuditLogger::record($type . '.restored', $type, (int) $id);
        $_SESSION['flash'] = 'Élément restauré.';
        Flight::redirect('/admin/trash');
    }

    public static function permanentlyDelete(string $type, string $id): void
    {
        require_role(['admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $repository = new TrashRepository();
        $imagePath = $type === 'product' ? $repository->productImagePath((int) $id) : null;
        $result = $repository->permanentlyDelete($type, (int) $id);
        if ($result === 'not_found') {
            Flight::notFound();
            return;
        }
        if ($result === 'in_use') {
            $_SESSION['flash_error'] = 'Suppression définitive impossible : cet élément est encore lié à des données.';
            Flight::redirect('/admin/trash');
            return;
        }
        if ($imagePath !== null && preg_match('/\Auploads\/products\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $imagePath)) {
            $path = dirname(__DIR__, 2) . '/public/' . $imagePath;
            if (is_file($path) && !unlink($path)) {
                error_log('Impossible de supprimer une photo de produit définitivement supprimé : ' . $path);
            }
        }
        AuditLogger::record($type . '.permanently_deleted', $type, (int) $id);
        $_SESSION['flash'] = 'Élément supprimé définitivement.';
        Flight::redirect('/admin/trash');
    }
}
