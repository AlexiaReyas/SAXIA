<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';
require_once dirname(__DIR__) . '/services/Mailer.php';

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

        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        if ((int) $statement->fetchColumn() > 0) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }

        if ($errors) {
            Flight::render('auth/register', [
                'errors' => $errors,
                'old' => compact('email', 'firstName', 'lastName'),
            ]);
            return;
        }

        $verificationToken = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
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
            $verification = $pdo->prepare(
                "INSERT INTO email_verification_tokens (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, datetime('now', '+24 hours'))"
            );
            $verification->execute([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $verificationToken),
            ]);
            AuditLogger::record('user.registered', 'user', $userId, ['role' => 'cliente']);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        try {
            Mailer::sendEmailVerification($email, $verificationToken);
            $_SESSION['flash'] = 'Compte créé. Consultez votre boîte e-mail pour vérifier votre adresse avant de vous connecter.';
        } catch (Throwable $exception) {
            error_log('Email verification delivery failed: ' . $exception->getMessage());
            AuditLogger::record('email_verification_delivery_failed', 'user', $userId);
            $_SESSION['flash_error'] = 'Compte créé, mais le courriel de vérification n’a pas pu être envoyé. Vérifiez la configuration e-mail puis demandez un nouveau lien.';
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
            AuditLogger::record('auth.email_not_verified', 'user', (int) $user['id']);
            $_SESSION['auth_error'] = 'Vérifiez votre adresse e-mail avant de vous connecter.';
            $_SESSION['auth_email'] = $email;
            Flight::redirect('/login');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['customer_id'] = $user['customer_id'] !== null ? (int) $user['customer_id'] : null;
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

    public static function verifyEmailForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1 &&
            self::findValidVerificationToken($token) !== null;
        Flight::render('auth/verify-email', ['token' => $token, 'valid' => $valid]);
    }

    public static function verifyEmail(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $token = trim((string) ($_POST['token'] ?? ''));
        if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            $_SESSION['flash_error'] = 'Lien de vérification invalide ou expiré.';
            Flight::redirect('/login');
            return;
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $verification = self::findValidVerificationToken($token);
            if ($verification === null) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Lien de vérification invalide, expiré ou déjà utilisé.';
                Flight::redirect('/login');
                return;
            }
            $updateUser = $pdo->prepare(
                'UPDATE users SET email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :user_id AND email_verified_at IS NULL'
            );
            $updateUser->execute(['user_id' => $verification['user_id']]);
            $markUsed = $pdo->prepare(
                'UPDATE email_verification_tokens SET used_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND used_at IS NULL'
            );
            $markUsed->execute(['id' => $verification['id']]);
            AuditLogger::record('user.email_verified', 'user', (int) $verification['user_id']);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        $_SESSION['flash'] = 'Adresse e-mail vérifiée. Vous pouvez vous connecter.';
        Flight::redirect('/login');
    }

    public static function resendVerification(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        $genericMessage = 'Si un compte non vérifié correspond à cette adresse, un nouveau lien sera envoyé.';
        $pdo = Database::connection();
        $deliveryError = !Mailer::isConfigured();
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false && !$deliveryError) {
            $lookup = $pdo->prepare(
                'SELECT id, email FROM users
                 WHERE email = :email AND email_verified_at IS NULL
                   AND is_active = 1 AND deleted_at IS NULL'
            );
            $lookup->execute(['email' => $email]);
            $user = $lookup->fetch();
            if ($user !== false) {
                $recent = $pdo->prepare(
                    "SELECT COUNT(*) FROM email_verification_tokens
                     WHERE user_id = :user_id AND created_at >= datetime('now', '-60 seconds')"
                );
                $recent->execute(['user_id' => $user['id']]);
                if ((int) $recent->fetchColumn() === 0) {
                    $token = bin2hex(random_bytes(32));
                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = :user_id')
                            ->execute(['user_id' => $user['id']]);
                        $insert = $pdo->prepare(
                            "INSERT INTO email_verification_tokens (user_id, token_hash, expires_at)
                             VALUES (:user_id, :token_hash, datetime('now', '+24 hours'))"
                        );
                        $insert->execute([
                            'user_id' => $user['id'],
                            'token_hash' => hash('sha256', $token),
                        ]);
                        $pdo->commit();
                        Mailer::sendEmailVerification($user['email'], $token);
                        AuditLogger::record('user.email_verification_resent', 'user', (int) $user['id']);
                    } catch (Throwable $exception) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('Email verification resend failed: ' . $exception->getMessage());
                        $deliveryError = true;
                    }
                }
            }
        }
        if ($deliveryError) {
            $_SESSION['flash_error'] = 'Le service e-mail est indisponible. Réessayez plus tard ou contactez l’administrateur.';
        } else {
            $_SESSION['flash'] = $genericMessage;
        }
        Flight::redirect('/login');
    }

    private static function findValidVerificationToken(string $token): ?array
    {
        $statement = Database::connection()->prepare(
            "SELECT t.id, t.user_id FROM email_verification_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash AND t.used_at IS NULL
               AND t.expires_at > CURRENT_TIMESTAMP AND u.email_verified_at IS NULL
               AND u.is_active = 1 AND u.deleted_at IS NULL"
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }
}
