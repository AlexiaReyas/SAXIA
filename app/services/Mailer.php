<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public static function isConfigured(): bool
    {
        foreach (['SMTP_HOST', 'SMTP_PORT', 'SMTP_USERNAME', 'SMTP_PASSWORD', 'MAIL_FROM_EMAIL'] as $name) {
            if (getenv($name) === false || getenv($name) === '') {
                return false;
            }
        }
        return filter_var(getenv('MAIL_FROM_EMAIL'), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function sendPasswordReset(string $recipient, string $token): void
    {
        $baseUrl = rtrim((string) (getenv('SAXIA_BASE_URL') ?: 'http://127.0.0.1:8000'), '/');
        $resetUrl = $baseUrl . '/reset-password?token=' . rawurlencode($token);
        self::sendMessage(
            $recipient,
            'Réinitialisation de votre mot de passe Saxia',
            "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure et utilisable une seule fois) :\n{$resetUrl}\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n"
        );
    }

    public static function sendEmailVerification(string $recipient, string $token): void
    {
        $baseUrl = rtrim((string) (getenv('SAXIA_BASE_URL') ?: 'http://127.0.0.1:8000'), '/');
        $verificationUrl = $baseUrl . '/verify-email?token=' . rawurlencode($token);
        self::sendMessage(
            $recipient,
            'Vérifiez votre adresse e-mail Saxia',
            "Bonjour,\n\nPour activer votre compte, ouvrez ce lien (valable 24 heures et utilisable une seule fois) :\n{$verificationUrl}\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n"
        );
    }

    private static function sendMessage(string $recipient, string $subject, string $body): void
    {
        if (!self::isConfigured()) {
            throw new RuntimeException('La configuration SMTP est incomplète.');
        }
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = (string) getenv('SMTP_HOST');
        $mailer->SMTPAuth = true;
        $mailer->Username = (string) getenv('SMTP_USERNAME');
        $mailer->Password = (string) getenv('SMTP_PASSWORD');
        $mailer->Port = (int) getenv('SMTP_PORT');
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;

        $encryption = strtolower((string) (getenv('SMTP_ENCRYPTION') ?: 'tls'));
        if ($encryption === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            throw new RuntimeException('SMTP_ENCRYPTION doit valoir tls ou ssl.');
        }

        $mailer->setFrom(
            (string) getenv('MAIL_FROM_EMAIL'),
            (string) (getenv('MAIL_FROM_NAME') ?: 'Saxia')
        );
        $mailer->addAddress($recipient);
        $mailer->Subject = $subject;
        $mailer->isHTML(false);
        $mailer->Body = $body;
        $mailer->send();
    }
}
