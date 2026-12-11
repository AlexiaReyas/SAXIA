<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';
require_once dirname(__DIR__) . '/models/EmailVerificationService.php';
require_once dirname(__DIR__) . '/models/IdempotencyGuard.php';
require_once dirname(__DIR__) . '/services/Mailer.php';

final class AuthController
{
    public static function registerForm(): void
    {
        Flight::render('auth/register', [
            'errors' => [],
            'old' => [],
            'requestKey' => new_request_key(),
        ]);
    }

    public static function register(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $requestKey = IdempotencyGuard::validKey($_POST['request_key'] ?? null);
        if ($requestKey === null) {
            Flight::halt(400, 'Jeton de requête invalide.');
        }
        $pdo = Database::connection();
        $actorKey = IdempotencyGuard::actorKey(null);
        $existingId = IdempotencyGuard::completed($pdo, $actorKey, 'auth.register', $requestKey);
        if ($existingId !== null) {
            $_SESSION['flash'] = 'Cette inscription a déjà été reçue. Confirmez votre adresse e-mail pour vous connecter.';
            Flight::redirect('/login');
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if ($firstName === '' || strlen($firstName) > 100) {
            $errors['first_name'] = 'Le prénom est obligatoire.';
        }
        if ($lastName === '' || strlen($lastName) > 100) {
            $errors['last_name'] = 'Le nom est obligatoire.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        $statement = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        if ((int) $statement->fetchColumn() > 0) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }

        if ($errors) {
            Flight::render('auth/register', [
                'errors' => $errors,
                'old' => compact('email', 'firstName', 'lastName'),
                'requestKey' => $requestKey,
            ]);
            return;
        }

        $pdo->beginTransaction();
        try {
            $existingId = IdempotencyGuard::claim($pdo, $actorKey, 'auth.register', $requestKey);
            if ($existingId !== null) {
                $pdo->rollBack();
                $_SESSION['flash'] = 'Cette inscription a déjà été reçue. Confirmez votre adresse e-mail pour vous connecter.';
                Flight::redirect('/login');
                return;
            }
            $customerLookup = $pdo->prepare(
                'SELECT id FROM customers WHERE email = :email AND deleted_at IS NULL AND is_active = 1'
            );
            $customerLookup->execute(['email' => $email]);
            $customerId = $customerLookup->fetchColumn();
            if ($customerId === false) {
                $createCustomer = $pdo->prepare(
                    'INSERT INTO customers (first_name, last_name, email) VALUES (:first_name, :last_name, :email)'
                );
                $createCustomer->execute([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                ]);
                $customerId = (int) $pdo->lastInsertId();
            } else {
                $linkedAccount = $pdo->prepare(
                    'SELECT COUNT(*) FROM users WHERE customer_id = :customer_id AND deleted_at IS NULL'
                );
                $linkedAccount->execute(['customer_id' => $customerId]);
                if ((int) $linkedAccount->fetchColumn() > 0) {
                    $pdo->rollBack();
                    Flight::render('auth/register', [
                        'errors' => ['email' => 'Cette adresse est déjà liée à un compte.'],
                        'old' => compact('email', 'firstName', 'lastName'),
                        'requestKey' => $requestKey,
                    ]);
                    return;
                }
            }

            $statement = $pdo->prepare(
                'INSERT INTO users (email, password_hash, role, customer_id)
                 VALUES (:email, :password_hash, :role, :customer_id)'
            );
            $statement->execute([
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'cliente',
                'customer_id' => $customerId,
            ]);
            $userId = (int) $pdo->lastInsertId();
            $preference = $pdo->prepare('INSERT INTO user_preferences (user_id) VALUES (:user_id)');
            $preference->execute(['user_id' => $userId]);
            IdempotencyGuard::complete($pdo, $actorKey, 'auth.register', $requestKey, $userId);
            AuditLogger::record('user.registered', 'user', $userId, ['role' => 'cliente']);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        try {
            $token = EmailVerificationService::issue($userId);
            Mailer::sendEmailVerification($email, $token);
            AuditLogger::record('email_verification_sent', 'user', $userId);
            $_SESSION['flash'] = 'Compte créé. Consultez votre e-mail pour confirmer votre adresse avant de vous connecter.';
        } catch (Throwable $exception) {
            error_log('Email verification delivery failed: ' . $exception->getMessage());
            $deleteTokens = Database::connection()->prepare(
                'DELETE FROM email_verification_tokens WHERE user_id = :user_id AND used_at IS NULL'
            );
            $deleteTokens->execute(['user_id' => $userId]);
            AuditLogger::record('email_verification_delivery_failed', 'user', $userId);
            $_SESSION['flash_error'] = 'Compte créé, mais l’e-mail de confirmation n’a pas pu être envoyé. Configurez le service e-mail puis demandez un nouvel envoi.';
        }
        Flight::redirect('/login');
    }

    public static function loginForm(): void
    {
        Flight::render('auth/login', [
            'error' => $_SESSION['auth_error'] ?? null,
            'oldEmail' => $_SESSION['auth_email'] ?? '',
        ]);
        unset($_SESSION['auth_error'], $_SESSION['auth_email']);
    }

    public static function login(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = Database::connection()->prepare(
            'SELECT id, password_hash, role, customer_id, email_verified_at FROM users
             WHERE email = :email AND is_active = 1 AND deleted_at IS NULL'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if ($user === false || !password_verify($password, $user['password_hash'])) {
            AuditLogger::record('auth.login_failed', 'authentication');
            $_SESSION['auth_error'] = 'E-mail ou mot de passe incorrect.';
            $_SESSION['auth_email'] = $email;
            Flight::redirect('/login');
            return;
        }

        if ($user['email_verified_at'] === null) {
            $_SESSION['auth_error'] = 'Confirmez votre adresse e-mail avant de vous connecter.';
            $_SESSION['auth_email'] = $email;
            Flight::redirect('/login');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['customer_id'] = $user['customer_id'] !== null ? (int) $user['customer_id'] : null;
        $preference = Database::connection()->prepare(
            'SELECT locale FROM user_preferences WHERE user_id = :user_id'
        );
        $preference->execute(['user_id' => $user['id']]);
        $locale = $preference->fetchColumn();
        $_SESSION['locale'] = in_array($locale, ['fr', 'en'], true) ? $locale : 'fr';
        AuditLogger::record('auth.login_succeeded', 'user', (int) $user['id']);
        $_SESSION['flash'] = 'Connexion réussie.';
        Flight::redirect('/');
    }

    public static function logout(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        AuditLogger::record('auth.logout', 'user', (int) $_SESSION['user_id']);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        $_SESSION['flash'] = 'Vous êtes déconnecté.';
        Flight::redirect('/');
    }
}
