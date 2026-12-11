<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';
require_once dirname(__DIR__) . '/models/EmailVerificationService.php';
require_once dirname(__DIR__) . '/services/Mailer.php';

final class EmailVerificationController
{
    public static function show(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        Flight::render('auth/verify-email', [
            'token' => $token,
            'valid' => EmailVerificationService::isValid($token),
            'errors' => [],
        ]);
    }

    public static function verify(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $token = trim((string) ($_POST['token'] ?? ''));
        $userId = EmailVerificationService::verify($token);
        if ($userId === null) {
            Flight::render('auth/verify-email', [
                'token' => $token,
                'valid' => false,
                'errors' => ['token' => 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouvel e-mail.'],
            ]);
            return;
        }

        AuditLogger::record('email_verified', 'user', $userId);
        $_SESSION['flash'] = 'Adresse e-mail confirmée. Vous pouvez vous connecter.';
        Flight::redirect('/login');
    }

    public static function resendForm(): void
    {
        Flight::render('auth/resend-verification', ['error' => null, 'oldEmail' => '']);
    }

    public static function resend(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::render('auth/resend-verification', [
                'error' => 'Saisissez une adresse e-mail valide.',
                'oldEmail' => $email,
            ]);
            return;
        }

        $pdo = Database::connection();
        $lookup = $pdo->prepare(
            'SELECT id, email FROM users
             WHERE email = :email AND email_verified_at IS NULL
               AND is_active = 1 AND deleted_at IS NULL'
        );
        $lookup->execute(['email' => $email]);
        $user = $lookup->fetch();
        $genericMessage = 'Si cette adresse correspond à un compte non confirmé, un nouveau lien sera envoyé.';

        if ($user !== false) {
            $recent = $pdo->prepare(
                "SELECT COUNT(*) FROM email_verification_tokens
                 WHERE user_id = :user_id AND created_at >= datetime('now', '-60 seconds')"
            );
            $recent->execute(['user_id' => $user['id']]);
            if ((int) $recent->fetchColumn() === 0) {
                try {
                    $token = EmailVerificationService::issue((int) $user['id']);
                    Mailer::sendEmailVerification($user['email'], $token);
                    AuditLogger::record('email_verification_resent', 'user', (int) $user['id']);
                } catch (Throwable $exception) {
                    error_log('Email verification resend failed: ' . $exception->getMessage());
                    AuditLogger::record('email_verification_delivery_failed', 'user', (int) $user['id']);
                    Flight::render('auth/resend-verification', [
                        'error' => 'Le service e-mail est indisponible. Réessayez plus tard ou contactez l’administrateur.',
                        'oldEmail' => $email,
                    ]);
                    return;
                }
            }
        }

        Flight::render('auth/resend-verification', [
            'error' => null,
            'oldEmail' => $email,
            'message' => $genericMessage,
        ]);
    }
}
