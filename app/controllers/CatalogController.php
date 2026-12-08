<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/CatalogRepository.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';

final class CatalogController
{
    private const MAX_PRODUCT_IMAGE_BYTES = 5242880;

    public static function home(): void
    {
        $products = (new CatalogRepository())->publicProducts('', null, 3, 0);
        Flight::render('home', ['products' => $products]);
    }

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
        Flight::render('catalog/category-form', ['category' => $category, 'errors' => [], 'old' => $category ?? []]);
    }

    public static function saveCategory(string $id = ''): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $old = ['name' => $name, 'description' => $description];
        if ($name === '' || strlen($name) > 100) {
            Flight::render('catalog/category-form', [
                'category' => $id === '' ? null : (new CatalogRepository())->category((int) $id),
                'errors' => ['name' => 'Le nom est obligatoire et limité à 100 caractères.'],
                'old' => $old,
            ]);
            return;
        }
        try {
            $saved = (new CatalogRepository())->saveCategory($id === '' ? null : (int) $id, $name, $description);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE')) {
                Flight::render('catalog/category-form', [
                    'category' => $id === '' ? null : (new CatalogRepository())->category((int) $id),
                    'errors' => ['name' => 'Une catégorie porte déjà ce nom.'],
                    'old' => $old,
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
        require_role(['admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $result = (new CatalogRepository())->permanentlyDeleteCategory((int) $id);
        if ($result === 'not_found') {
            Flight::notFound();
            return;
        }
        if ($result === 'in_use') {
            $_SESSION['flash'] = 'Suppression refusée : la catégorie contient encore des sacs.';
            Flight::redirect('/categories');
            return;
        }
        AuditLogger::record('category.permanently_deleted', 'category', (int) $id);
        $_SESSION['flash'] = 'Catégorie supprimée définitivement.';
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
        $sort = (string) ($_GET['sort'] ?? 'name');
        if (!in_array($sort, ['name', 'category', 'price', 'stock'], true)) {
            $sort = 'name';
        }
        $direction = strtolower((string) ($_GET['direction'] ?? 'asc'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $total = $repository->countProducts($search, $categoryId, $stockFilter);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('catalog/products', [
            'products' => $repository->products(
                $search,
                $categoryId,
                $stockFilter,
                $sort,
                $direction,
                $perPage,
                ($page - 1) * $perPage
            ),
            'categories' => $repository->activeCategories(),
            'search' => $search,
            'categoryId' => $categoryId,
            'stockFilter' => $stockFilter,
            'sort' => $sort,
            'direction' => $direction,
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
        $oldProduct = $id === '' ? null : $repository->product((int) $id);
        try {
            $data['image_path'] = self::storeProductImage($_FILES['image'] ?? null);
        } catch (DomainException $exception) {
            Flight::render('catalog/product-form', [
                'product' => $oldProduct,
                'categories' => $repository->activeCategories(),
                'errors' => ['image' => $exception->getMessage()],
                'old' => $data,
            ]);
            return;
        }
        try {
            $saved = $repository->saveProduct($id === '' ? null : (int) $id, $data);
        } catch (Throwable $exception) {
            if ($data['image_path'] !== null) {
                self::removeProductImage($data['image_path']);
            }
            throw $exception;
        }
        if ($id !== '' && $saved === 0) {
            if ($data['image_path'] !== null) {
                self::removeProductImage($data['image_path']);
            }
            Flight::notFound();
            return;
        }
        if ($oldProduct !== null && $oldProduct['image_path'] !== null && $data['image_path'] !== null) {
            self::removeProductImage($oldProduct['image_path']);
        }
        AuditLogger::record(
            $id === '' ? 'product.created' : 'product.updated',
            'product',
            $id === '' ? $saved : (int) $id
        );
        $_SESSION['flash'] = 'Sac enregistré.';
        Flight::redirect('/products');
    }

    private static function storeProductImage(mixed $upload): ?string
    {
        if ($upload !== null && !is_array($upload)) {
            throw new DomainException('La photo reçue est invalide.');
        }
        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new DomainException('La photo dépasse la taille maximale autorisée de 5 Mo.');
        }
        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new DomainException('Le téléversement de la photo a échoué.');
        }

        $temporaryPath = (string) ($upload['tmp_name'] ?? '');
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            throw new DomainException('La photo reçue est invalide.');
        }
        $size = filesize($temporaryPath);
        if ($size === false || $size < 1 || $size > self::MAX_PRODUCT_IMAGE_BYTES) {
            throw new DomainException('La photo doit peser au maximum 5 Mo.');
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        $imageInfo = getimagesize($temporaryPath);
        if (!is_string($mimeType) || !isset($extensions[$mimeType]) ||
            $imageInfo === false || ($imageInfo['mime'] ?? null) !== $mimeType) {
            throw new DomainException('Choisissez une véritable image JPEG, PNG ou WebP.');
        }

        $directory = dirname(__DIR__, 2) . '/public/uploads/products';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier des photos produit.');
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        if (!move_uploaded_file($temporaryPath, $directory . '/' . $filename)) {
            throw new RuntimeException('Impossible d’enregistrer la photo produit.');
        }
        return 'uploads/products/' . $filename;
    }

    private static function removeProductImage(string $imagePath): void
    {
        if (!preg_match('/\Auploads\/products\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $imagePath)) {
            return;
        }
        $path = dirname(__DIR__, 2) . '/public/' . $imagePath;
        if (is_file($path) && !unlink($path)) {
            error_log('Impossible de supprimer une ancienne photo produit : ' . $path);
        }
    }

    public static function deleteProduct(string $id): void
    {
        require_role(['admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $repository = new CatalogRepository();
        $product = $repository->product((int) $id);
        if ($product === null) {
            Flight::notFound();
            return;
        }
        $result = $repository->permanentlyDeleteProduct((int) $id);
        if ($result === 'in_use') {
            $_SESSION['flash'] = 'Suppression refusée : ce sac figure dans une ou plusieurs commandes.';
            Flight::redirect('/products');
            return;
        }
        if ($result === 'not_found') {
            Flight::notFound();
            return;
        }
        if (!empty($product['image_path'])) {
            self::removeProductImage((string) $product['image_path']);
        }
        AuditLogger::record('product.permanently_deleted', 'product', (int) $id);
        $_SESSION['flash'] = 'Sac supprimé définitivement.';
        Flight::redirect('/products');
    }
}
