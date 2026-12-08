<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';
require_once dirname(__DIR__) . '/services/Mailer.php';

final class PasswordResetController
{
    public static function requestForm(): void
    {
        Flight::render('auth/forgot-password', [
            'error' => $_SESSION['reset_error'] ?? null,
            'message' => $_SESSION['reset_message'] ?? null,
            'oldEmail' => $_SESSION['reset_email'] ?? '',
        ]);
        unset($_SESSION['reset_error'], $_SESSION['reset_message'], $_SESSION['reset_email']);
    }

    public static function request(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        if (!Mailer::isConfigured()) {
            $_SESSION['reset_error'] = 'Le service e-mail n’est pas configuré. Contactez l’administrateur.';
            $_SESSION['reset_email'] = $email;
            Flight::redirect('/forgot-password');
            return;
        }

        $genericMessage = 'Si cette adresse est associée à un compte actif, un lien de réinitialisation sera envoyé.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['reset_message'] = $genericMessage;
            $_SESSION['reset_email'] = $email;
            Flight::redirect('/forgot-password');
            return;
        }

        $pdo = Database::connection();
        $lookup = $pdo->prepare(
            'SELECT id, email FROM users WHERE email = :email AND is_active = 1 AND deleted_at IS NULL'
        );
        $lookup->execute(['email' => $email]);
        $user = $lookup->fetch();
        if ($user === false) {
            $_SESSION['reset_message'] = $genericMessage;
            $_SESSION['reset_email'] = $email;
            Flight::redirect('/forgot-password');
            return;
        }

        $recent = $pdo->prepare(
            "SELECT COUNT(*) FROM password_reset_tokens
             WHERE user_id = :user_id AND created_at >= datetime('now', '-60 seconds')"
        );
        $recent->execute(['user_id' => $user['id']]);
        if ((int) $recent->fetchColumn() > 0) {
            $_SESSION['reset_message'] = $genericMessage;
            $_SESSION['reset_email'] = $email;
            Flight::redirect('/forgot-password');
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $insert = $pdo->prepare(
            "INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, datetime('now', '+1 hour'))"
        );
        $insert->execute(['user_id' => $user['id'], 'token_hash' => $tokenHash]);
        $tokenId = (int) $pdo->lastInsertId();

        try {
            Mailer::sendPasswordReset($user['email'], $token);
        } catch (Throwable $exception) {
            error_log('Password reset email delivery failed: ' . $exception->getMessage());
            $delete = $pdo->prepare('DELETE FROM password_reset_tokens WHERE id = :id');
            $delete->execute(['id' => $tokenId]);
            AuditLogger::record('password_reset_email_failed', 'user', (int) $user['id']);
            $_SESSION['reset_error'] = 'L’e-mail n’a pas pu être envoyé. Réessayez plus tard ou contactez l’administrateur.';
            $_SESSION['reset_email'] = $email;
            Flight::redirect('/forgot-password');
            return;
        }

        $invalidate = $pdo->prepare(
            'DELETE FROM password_reset_tokens WHERE user_id = :user_id AND id != :id'
        );
        $invalidate->execute(['user_id' => $user['id'], 'id' => $tokenId]);
        AuditLogger::record('password_reset_requested', 'user', (int) $user['id']);
        $_SESSION['reset_message'] = $genericMessage;
        $_SESSION['reset_email'] = $email;
        Flight::redirect('/forgot-password');
    }

    public static function resetForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = self::findValidToken($token) !== null;
        Flight::render('auth/reset-password', [
            'token' => $token,
            'valid' => $valid,
            'errors' => [],
        ]);
    }

    public static function reset(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        $pdo = Database::connection();
        $tokenData = self::findValidToken($token);
        if ($tokenData === null) {
            $errors['token'] = 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.';
        }
        if ($errors) {
            Flight::render('auth/reset-password', [
                'token' => $token,
                'valid' => $tokenData !== null,
                'errors' => $errors,
            ]);
            return;
        }

        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                'UPDATE users SET password_hash = :password_hash, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :user_id AND is_active = 1'
            );
            $update->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'user_id' => $tokenData['user_id'],
            ]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Le compte à réinitialiser n’est plus actif.');
            }

            $useTokens = $pdo->prepare(
                "UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP
                 WHERE user_id = :user_id AND used_at IS NULL"
            );
            $useTokens->execute(['user_id' => $tokenData['user_id']]);
            AuditLogger::record('password_reset_completed', 'user', (int) $tokenData['user_id']);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        $_SESSION['flash'] = 'Mot de passe modifié. Vous pouvez vous connecter.';
        Flight::redirect('/login');
    }

    private static function findValidToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $statement = Database::connection()->prepare(
            "SELECT t.id, t.user_id FROM password_reset_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash AND t.used_at IS NULL
               AND t.expires_at > CURRENT_TIMESTAMP AND u.is_active = 1 AND u.deleted_at IS NULL"
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }
}
