<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';
require_once dirname(__DIR__) . '/models/UserPreferenceRepository.php';

final class ProfileController
{
    public static function show(): void
    {
        require_role(['cliente', 'vendeuse', 'admin']);
        $user = self::loadUser();
        Flight::render('profile/index', ['user' => $user, 'errors' => []]);
    }

    public static function update(): void
    {
        require_role(['cliente', 'vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $pdo = Database::connection();
        $user = self::loadUser();
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $passwordQuery = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id AND is_active = 1');
        $passwordQuery->execute(['id' => $_SESSION['user_id']]);
        $passwordHash = $passwordQuery->fetchColumn();
        if (!is_string($passwordHash) ||
            !password_verify((string) ($_POST['current_password'] ?? ''), $passwordHash)) {
            Flight::render('profile/index', [
                'user' => array_merge($user, [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                ]),
                'errors' => ['current_password' => 'Le mot de passe actuel est incorrect.'],
            ]);
            return;
        }
        $errors = [];
        if ($firstName === '' || strlen($firstName) > 100) {
            $errors['first_name'] = 'Le prénom est obligatoire.';
        }
        if ($lastName === '' || strlen($lastName) > 100) {
            $errors['last_name'] = 'Le nom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        $statement = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id != :id');
        $statement->execute(['email' => $email, 'id' => $_SESSION['user_id']]);
        if ((int) $statement->fetchColumn() > 0) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        $customerEmail = $pdo->prepare(
            'SELECT COUNT(*) FROM customers
             WHERE email = :email AND (:customer_id IS NULL OR id != :customer_id)'
        );
        $customerEmail->execute([
            'email' => $email,
            'customer_id' => $user['customer_id'],
        ]);
        if ((int) $customerEmail->fetchColumn() > 0) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if ($errors) {
            Flight::render('profile/index', [
                'user' => array_merge($user, [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                ]),
                'errors' => $errors,
            ]);
            return;
        }

        $pdo->beginTransaction();
        try {
            $updateUser = $pdo->prepare(
                'UPDATE users SET email = :email, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $updateUser->execute(['email' => $email, 'id' => $_SESSION['user_id']]);
            if ($user['customer_id'] === null) {
                $createCustomer = $pdo->prepare(
                    'INSERT INTO customers (first_name, last_name, email, phone, address)
                     VALUES (:first_name, :last_name, :email, :phone, :address)'
                );
                $createCustomer->execute([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                ]);
                $customerId = (int) $pdo->lastInsertId();
                $link = $pdo->prepare('UPDATE users SET customer_id = :customer_id WHERE id = :id');
                $link->execute(['customer_id' => $customerId, 'id' => $_SESSION['user_id']]);
                $_SESSION['customer_id'] = $customerId;
            } else {
                $updateCustomer = $pdo->prepare(
                    'UPDATE customers SET first_name = :first_name, last_name = :last_name,
                        email = :email, phone = :phone, address = :address, updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND deleted_at IS NULL'
                );
                $updateCustomer->execute([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'id' => $user['customer_id'],
                ]);
            }
            AuditLogger::record('profile.updated', 'user', (int) $_SESSION['user_id']);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        $_SESSION['flash'] = 'Profil mis à jour.';
        Flight::redirect('/profile');
    }

    public static function changePassword(): void
    {
        require_role(['cliente', 'vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        public static function updatePreferences(): void
        {
            require_role(['cliente', 'vendeuse', 'admin']);
            if (!verify_csrf()) {
                Flight::halt(419, 'Session expirée');
            }
            $language = (string) ($_POST['language'] ?? '');
            $notifications = (string) ($_POST['notifications_enabled'] ?? '');
            if (!in_array($language, ['fr', 'en'], true) || !in_array($notifications, ['0', '1'], true)) {
                Flight::halt(400, 'Préférences invalides.');
            }
            $userId = (int) $_SESSION['user_id'];
            (new UserPreferenceRepository())->save($userId, $language, $notifications === '1');
            AuditLogger::record('profile.preferences_updated', 'user', $userId, [
                'language' => $language,
                'notifications_enabled' => $notifications === '1',
            ]);
            $_SESSION['flash'] = 'Préférences enregistrées.';
            Flight::redirect('/profile');
        }
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id AND is_active = 1');
        $statement->execute(['id' => $_SESSION['user_id']]);
        $hash = $statement->fetchColumn();
        if (!is_string($hash) || !password_verify($current, $hash)) {
            Flight::render('profile/index', [
                'user' => self::loadUser(),
                'errors' => ['password_current' => 'Le mot de passe actuel est incorrect.'],
            ]);
            return;
        }
        $errors = [];
        if (strlen($new) < 8) {
            $errors['new_password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'Les deux mots de passe ne correspondent pas.';
        }
        if ($errors) {
            Flight::render('profile/index', [
                'user' => self::loadUser(),
                'errors' => $errors,
            ]);
            return;
        }
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                'UPDATE users SET password_hash = :hash, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $update->execute([
                'hash' => password_hash($new, PASSWORD_DEFAULT),
                'id' => $_SESSION['user_id'],
            ]);
            AuditLogger::record('profile.password_changed', 'user', (int) $_SESSION['user_id']);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        session_regenerate_id(true);
        $_SESSION['flash'] = 'Mot de passe modifié.';
        Flight::redirect('/profile');
    }

    private static function loadUser(): array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.id, u.email, u.role, u.customer_id, c.first_name, c.last_name, c.phone, c.address
             FROM users u LEFT JOIN customers c ON c.id = u.customer_id
             WHERE u.id = :id AND u.is_active = 1 AND u.deleted_at IS NULL'
        );
        $statement->execute(['id' => $_SESSION['user_id']]);
        $user = $statement->fetch();
        if ($user === false) {
            Flight::halt(404, 'Profil introuvable');
        }
        return $user;
    }
}
