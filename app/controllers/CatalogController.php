<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/CatalogRepository.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';

final class CatalogController
{
    public static function publicIndex(): void
    {
        $repository = new CatalogRepository();
        $search = trim((string) ($_GET['q'] ?? ''));
        $categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
        $categoryId = $categoryId !== false && $categoryId !== null && $categoryId > 0 ? $categoryId : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;
        $total = $repository->countPublicProducts($search, $categoryId);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('catalog/public-index', [
            'products' => $repository->publicProducts($search, $categoryId, $perPage, ($page - 1) * $perPage),
            'categories' => $repository->activeCategories(),
            'search' => $search,
            'categoryId' => $categoryId,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public static function publicShow(string $id): void
    {
        $product = (new CatalogRepository())->publicProduct((int) $id);
        if ($product === null) {
            Flight::notFound();
            return;
        }
        Flight::render('catalog/public-show', ['product' => $product]);
    }

    public static function categories(): void
    {
        require_role(['vendeuse', 'admin']);
        $repository = new CatalogRepository();
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $total = $repository->countCategories($search);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('catalog/categories', [
            'categories' => $repository->categories($search, $perPage, ($page - 1) * $perPage),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public static function categoryForm(string $id = ''): void
    {
        require_role(['vendeuse', 'admin']);
        $category = $id === '' ? null : (new CatalogRepository())->category((int) $id);
        if ($id !== '' && $category === null) {
            Flight::notFound();
            return;
        }
        Flight::render('catalog/category-form', ['category' => $category, 'error' => null]);
    }

    public static function saveCategory(string $id = ''): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || strlen($name) > 100) {
            Flight::render('catalog/category-form', [
                'category' => $id === '' ? null : (new CatalogRepository())->category((int) $id),
                'error' => 'Le nom est obligatoire et limité à 100 caractères.',
            ]);
            return;
        }
        try {
            $saved = (new CatalogRepository())->saveCategory($id === '' ? null : (int) $id, $name, $description);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE')) {
                Flight::render('catalog/category-form', [
                    'category' => $id === '' ? null : (new CatalogRepository())->category((int) $id),
                    'error' => 'Une catégorie porte déjà ce nom.',
                ]);
                return;
            }
            throw $exception;
        }
        if ($id !== '' && $saved === 0) {
            Flight::notFound();
            return;
        }
        AuditLogger::record(
            $id === '' ? 'category.created' : 'category.updated',
            'category',
            $id === '' ? $saved : (int) $id
        );
        $_SESSION['flash'] = 'Catégorie enregistrée.';
        Flight::redirect('/categories');
    }

    public static function deleteCategory(string $id): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        if (!(new CatalogRepository())->deactivateCategory((int) $id)) {
            Flight::notFound();
            return;
        }
        AuditLogger::record('category.deactivated', 'category', (int) $id);
        $_SESSION['flash'] = 'Catégorie désactivée.';
        Flight::redirect('/categories');
    }

    public static function products(): void
    {
        require_role(['vendeuse', 'admin']);
        $repository = new CatalogRepository();
        $search = trim((string) ($_GET['q'] ?? ''));
        $categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
        $categoryId = $categoryId !== false && $categoryId !== null && $categoryId > 0 ? $categoryId : null;
        $stockFilter = (string) ($_GET['stock'] ?? '');
        if (!in_array($stockFilter, ['', 'low', 'available', 'empty'], true)) {
            $stockFilter = '';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $total = $repository->countProducts($search, $categoryId, $stockFilter);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('catalog/products', [
            'products' => $repository->products($search, $categoryId, $stockFilter, $perPage, ($page - 1) * $perPage),
            'categories' => $repository->activeCategories(),
            'search' => $search,
            'categoryId' => $categoryId,
            'stockFilter' => $stockFilter,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public static function productForm(string $id = ''): void
    {
        require_role(['vendeuse', 'admin']);
        $repository = new CatalogRepository();
        $product = $id === '' ? null : $repository->product((int) $id);
        if ($id !== '' && $product === null) {
            Flight::notFound();
            return;
        }
        Flight::render('catalog/product-form', [
            'product' => $product,
            'categories' => $repository->activeCategories(),
            'errors' => [],
            'old' => $product ?? [],
        ]);
    }

    public static function saveProduct(string $id = ''): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $repository = new CatalogRepository();
        $data = [
            'category_id' => filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'price_ariary' => filter_var($_POST['price_ariary'] ?? null, FILTER_VALIDATE_INT),
            'stock' => filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT),
        ];
        $errors = [];
        if ($data['category_id'] === false || $data['category_id'] === null ||
            $repository->category((int) $data['category_id']) === null) {
            $errors['category_id'] = 'Choisissez une catégorie valide.';
        }
        if ($data['name'] === '' || strlen($data['name']) > 150) {
            $errors['name'] = 'Nom obligatoire (150 caractères maximum).';
        }
        if ($data['price_ariary'] === false || $data['price_ariary'] === null || $data['price_ariary'] < 0) {
            $errors['price_ariary'] = 'Saisissez un prix positif ou nul en ariary.';
        }
        if ($data['stock'] === false || $data['stock'] === null || $data['stock'] < 0) {
            $errors['stock'] = 'Le stock doit être un nombre positif ou nul.';
        }
        if ($errors) {
            Flight::render('catalog/product-form', [
                'product' => $id === '' ? null : $repository->product((int) $id),
                'categories' => $repository->activeCategories(),
                'errors' => $errors,
                'old' => $data,
            ]);
            return;
        }
        $data['category_id'] = (int) $data['category_id'];
        $data['price_ariary'] = (int) $data['price_ariary'];
        $data['stock'] = (int) $data['stock'];
        $saved = $repository->saveProduct($id === '' ? null : (int) $id, $data);
        if ($id !== '' && $saved === 0) {
            Flight::notFound();
            return;
        }
        AuditLogger::record(
            $id === '' ? 'product.created' : 'product.updated',
            'product',
            $id === '' ? $saved : (int) $id
        );
        $_SESSION['flash'] = 'Sac enregistré.';
        Flight::redirect('/products');
    }

    public static function deleteProduct(string $id): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        if (!(new CatalogRepository())->deactivateProduct((int) $id)) {
            Flight::notFound();
            return;
        }
        AuditLogger::record('product.deactivated', 'product', (int) $id);
        $_SESSION['flash'] = 'Sac retiré du catalogue.';
        Flight::redirect('/products');
    }
}
