<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';

final class AuthController
{
    public static function registerForm(): void
    {
        Flight::render('auth/register', ['errors' => [], 'old' => []]);
    }

    public static function register(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        if ((int) $statement->fetchColumn() > 0) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }

        if ($errors) {
            Flight::render('auth/register', ['errors' => $errors, 'old' => ['email' => $email]]);
            return;
        }

        $statement = $pdo->prepare(
            'INSERT INTO users (email, password_hash, role) VALUES (:email, :password_hash, :role)'
        );
        $statement->execute([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'cliente',
        ]);

        $_SESSION['flash'] = 'Compte créé. Vous pouvez maintenant vous connecter.';
        Flight::redirect('/login');
    }

    public static function loginForm(): void
    {
        Flight::render('auth/login', ['error' => $_SESSION['auth_error'] ?? null]);
        unset($_SESSION['auth_error']);
    }

    public static function login(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $statement = Database::connection()->prepare(
            'SELECT id, password_hash, role, customer_id FROM users
             WHERE email = :email AND is_active = 1 AND deleted_at IS NULL'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if ($user === false || !password_verify($password, $user['password_hash'])) {
            $_SESSION['auth_error'] = 'E-mail ou mot de passe incorrect.';
            Flight::redirect('/login');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['customer_id'] = $user['customer_id'] !== null ? (int) $user['customer_id'] : null;
        $_SESSION['flash'] = 'Connexion réussie.';
        Flight::redirect('/');
    }

    public static function logout(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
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
