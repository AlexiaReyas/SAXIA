<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/AuditLogger.php';

final class PreferencesController
{
    public static function show(): void
    {
        require_role(['cliente', 'vendeuse', 'admin']);
        $preferences = self::load((int) $_SESSION['user_id']);
        Flight::render('preferences/index', [
            'preferences' => $preferences,
            'errors' => [],
        ]);
    }

    public static function update(): void
    {
        require_role(['cliente', 'vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }

        $locale = (string) ($_POST['locale'] ?? '');
        $notifications = (string) ($_POST['order_email_notifications'] ?? '0');
        $errors = [];
        if (!in_array($locale, ['fr', 'en'], true)) {
            $errors['locale'] = 'Choisissez une langue disponible.';
        }
        if (!in_array($notifications, ['0', '1'], true)) {
            $errors['order_email_notifications'] = 'Choisissez une valeur valide.';
        }

        if ($errors) {
            Flight::render('preferences/index', [
                'preferences' => [
                    'locale' => $locale,
                    'order_email_notifications' => $notifications === '1' ? 1 : 0,
                ],
                'errors' => $errors,
            ]);
            return;
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO user_preferences (user_id, locale, order_email_notifications, updated_at)
             VALUES (:user_id, :locale, :notifications, CURRENT_TIMESTAMP)
             ON CONFLICT(user_id) DO UPDATE SET
                locale = excluded.locale,
                order_email_notifications = excluded.order_email_notifications,
                updated_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([
            'user_id' => (int) $_SESSION['user_id'],
            'locale' => $locale,
            'notifications' => (int) $notifications,
        ]);
        $_SESSION['locale'] = $locale;
        AuditLogger::record('preferences.updated', 'user', (int) $_SESSION['user_id'], [
            'locale' => $locale,
            'order_email_notifications' => (int) $notifications,
        ]);
        $_SESSION['flash'] = t('preferences.saved');
        Flight::redirect('/preferences');
    }

    private static function load(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT locale, order_email_notifications FROM user_preferences WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $preferences = $statement->fetch();
        return $preferences === false
            ? ['locale' => 'fr', 'order_email_notifications' => 0]
            : $preferences;
    }
}
