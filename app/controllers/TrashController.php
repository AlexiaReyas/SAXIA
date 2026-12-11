<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/TrashRepository.php';
require_once dirname(__DIR__) . '/controllers/CatalogController.php';

final class TrashController
{
    public static function index(): void
    {
        require_role(['admin']);
        Flight::render('admin/trash', [
            'items' => (new TrashRepository())->items(),
            'message' => $_SESSION['trash_message'] ?? null,
        ]);
        unset($_SESSION['trash_message']);
    }

    public static function restore(string $type, string $id): void
    {
        require_role(['admin']);
        self::verifyRequest();
        if (!in_array($type, ['customer', 'product', 'category'], true)) {
            Flight::notFound();
            return;
        }
        $repository = new TrashRepository();
        $result = $repository->restore($type, (int) $id);
        $_SESSION['trash_message'] = match ($result) {
            'restored' => 'Élément restauré. Les éléments associés restent dans leur état précédent.',
            'blocked' => 'Restauration refusée : la catégorie de ce sac n’est pas active.',
            default => 'Élément introuvable dans la corbeille.',
        };
        Flight::redirect('/admin/trash');
    }

    public static function permanentlyDelete(string $type, string $id): void
    {
        require_role(['admin']);
        self::verifyRequest();
        if (!in_array($type, ['customer', 'product', 'category'], true)) {
            Flight::notFound();
            return;
        }
        $repository = new TrashRepository();
        $item = $repository->item($type, (int) $id);
        if ($item === null) {
            Flight::notFound();
            return;
        }
        $result = $repository->permanentlyDelete($type, (int) $id);
        if ($result === 'deleted') {
            if ($type === 'product' && !empty($item['image_path'])) {
                CatalogController::removeProductImage((string) $item['image_path']);
            }
            $_SESSION['trash_message'] = 'Élément supprimé définitivement.';
        } elseif ($result === 'in_use') {
            $_SESSION['trash_message'] = 'Suppression refusée : des données liées utilisent encore cet élément. Supprimez-les d’abord depuis la corbeille.';
        } else {
            $_SESSION['trash_message'] = 'Élément introuvable ou déjà traité.';
        }
        Flight::redirect('/admin/trash');
    }

    private static function verifyRequest(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
    }

}
