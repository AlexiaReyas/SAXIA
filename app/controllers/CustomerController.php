<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/CustomerRepository.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';

final class CustomerController
{
    public static function index(): void
    {
        require_role(['vendeuse', 'admin']);
        $repository = new CustomerRepository();
        $search = trim((string) ($_GET['q'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'name');
        $direction = strtolower((string) ($_GET['direction'] ?? 'asc'));
        if ($sort === 'name_desc') {
            $sort = 'name';
            $direction = 'desc';
        } elseif ($sort === 'recent') {
            $sort = 'created';
            $direction = 'desc';
        }
        if (!in_array($sort, ['name', 'email', 'phone', 'created'], true)) {
            $sort = 'name';
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $total = $repository->count($search);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);

        Flight::render('customers/index', [
            'customers' => $repository->paginate($search, $sort, $direction, $page, $perPage),
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ]);
    }

    public static function show(string $id): void
    {
        require_role(['vendeuse', 'admin']);
        $details = (new CustomerRepository())->findWithOrders((int) $id);
        if ($details === null) {
            Flight::notFound();
            return;
        }
        Flight::render('customers/show', $details);
    }

    public static function createForm(): void
    {
        require_role(['vendeuse', 'admin']);
        Flight::render('customers/form', ['customer' => null, 'errors' => [], 'old' => []]);
    }

    public static function create(): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        self::save(null);
    }

    public static function editForm(string $id): void
    {
        require_role(['vendeuse', 'admin']);
        $customer = (new CustomerRepository())->find((int) $id);
        if ($customer === null) {
            Flight::notFound();
            return;
        }
        Flight::render('customers/form', ['customer' => $customer, 'errors' => [], 'old' => $customer]);
    }

    public static function update(string $id): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        self::save((int) $id);
    }

    private static function save(?int $id): void
    {
        $repository = new CustomerRepository();
        $data = [
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name' => trim((string) ($_POST['last_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
        ];
        $errors = [];

        if ($data['first_name'] === '' || mb_strlen($data['first_name']) > 100) {
            $errors['first_name'] = 'Prénom obligatoire (100 caractères maximum).';
        }
        if ($data['last_name'] === '' || mb_strlen($data['last_name']) > 100) {
            $errors['last_name'] = 'Nom obligatoire (100 caractères maximum).';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($data['email'] !== '' && $repository->emailExists($data['email'], $id)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors) {
            Flight::render('customers/form', [
                'customer' => $id === null ? null : $repository->find($id),
                'errors' => $errors,
                'old' => $data,
            ]);
            return;
        }

        if ($id === null) {
            $customerId = $repository->create($data);
            AuditLogger::record('customer.created', 'customer', $customerId);
            $_SESSION['flash'] = 'Cliente ajoutée avec succès.';
            Flight::redirect('/customers');
            return;
        }

        if (!$repository->update($id, $data)) {
            Flight::notFound();
            return;
        }
        AuditLogger::record('customer.updated', 'customer', $id);
        $_SESSION['flash'] = 'Cliente modifiée avec succès.';
        Flight::redirect('/customers/' . $id);
    }

    public static function delete(string $id): void
    {
        require_role(['admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $repository = new CustomerRepository();
        if (!$repository->softDelete((int) $id)) {
            if ($repository->find((int) $id) !== null) {
                $_SESSION['flash_error'] = 'Cette cliente possède des commandes ou un compte associé et ne peut pas être mise dans la corbeille.';
                Flight::redirect('/customers/' . (int) $id);
                return;
            }
            Flight::notFound();
            return;
        }
        AuditLogger::record('customer.deleted', 'customer', (int) $id);
        $_SESSION['flash'] = 'Cliente déplacée dans la corbeille.';
        Flight::redirect('/admin/trash');
    }
}
