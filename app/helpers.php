<?php

declare(strict_types=1);

function t(string $key): string
{
    static $translations = [];
    $locale = ($_SESSION['locale'] ?? 'fr') === 'en' ? 'en' : 'fr';
    if (!isset($translations[$locale])) {
        $translations[$locale] = require __DIR__ . '/lang/' . $locale . '.php';
    }

    return $translations[$locale][$key] ?? $key;
}
