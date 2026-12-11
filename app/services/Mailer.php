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
        if (!self::isConfigured()) {
            throw new RuntimeException('La configuration SMTP est incomplète.');
        }

        $baseUrl = rtrim((string) (getenv('SAXIA_BASE_URL') ?: 'http://127.0.0.1:8000'), '/');
        $resetUrl = $baseUrl . '/reset-password?token=' . rawurlencode($token);
        $mailer = self::configuredMailer();
        $mailer->addAddress($recipient);
        $mailer->Subject = 'Réinitialisation de votre mot de passe Saxia';
        $mailer->isHTML(false);
        $mailer->Body = "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure et utilisable une seule fois) :\n{$resetUrl}\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n";
        $mailer->send();
    }

    public static function sendEmailVerification(string $recipient, string $token): void
    {
        $baseUrl = rtrim((string) (getenv('SAXIA_BASE_URL') ?: 'http://127.0.0.1:8000'), '/');
        $verificationUrl = $baseUrl . '/verify-email?token=' . rawurlencode($token);
        $mailer = self::configuredMailer();
        $mailer->addAddress($recipient);
        $mailer->Subject = 'Confirmez votre adresse e-mail Saxia';
        $mailer->isHTML(false);
        $mailer->Body = "Bonjour,\n\nConfirmez votre adresse e-mail en ouvrant ce lien dans les 24 heures :\n{$verificationUrl}\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n";
        $mailer->send();
    }

    public static function sendOrderStatusNotification(
        string $recipient,
        int $orderId,
        string $status,
        string $locale = 'fr'
    ): void
    {
        $mailer = self::configuredMailer();
        $mailer->addAddress($recipient);
        $statuses = [
            'en_attente' => $locale === 'en' ? 'Pending' : 'En attente',
            'confirme' => $locale === 'en' ? 'Confirmed' : 'Confirmée',
            'prepare' => $locale === 'en' ? 'Preparing' : 'En préparation',
            'livre' => $locale === 'en' ? 'Delivered' : 'Livrée',
            'annule' => $locale === 'en' ? 'Cancelled' : 'Annulée',
        ];
        $mailer->Subject = $locale === 'en' ? 'Saxia order update' : 'Mise à jour de votre commande Saxia';
        $mailer->isHTML(false);
        $statusLabel = $statuses[$status] ?? $status;
        $mailer->Body = $locale === 'en'
            ? "Your order #{$orderId} is now: {$statusLabel}.\n\nSign in to Saxia to follow its progress.\n"
            : "Votre commande #{$orderId} a maintenant le statut : {$statusLabel}.\n\nConsultez votre espace Saxia pour suivre son évolution.\n";
        $mailer->send();
    }

    private static function configuredMailer(): PHPMailer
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
        return $mailer;
    }
}
