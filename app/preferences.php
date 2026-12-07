<?php
declare(strict_types=1);

const DISPLAY_OPTIONS = ['lang' => ['id', 'en'], 'theme' => ['light', 'dark']];

function preference(string $name): string
{
    $options = DISPLAY_OPTIONS[$name];
    $value = input($_GET, $name, input($_COOKIE, 'travelink_' . $name));
    return in_array($value, $options, true) ? $value : $options[0];
}

function loadPreferences(): void
{
    foreach (DISPLAY_OPTIONS as $name => $options) {
        if (in_array(input($_GET, $name), $options, true)) {
            setcookie('travelink_' . $name, preference($name), [
                'expires' => time() + 365 * 86400,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}

function preferenceUrl(string $page, string $name, string $value): string
{
    $parameters = $_GET;
    unset($parameters['lang'], $parameters['theme']);
    $fragment = $page === 'destinasi' && input($parameters, 'pulau') !== '' ? '#jelajah-pulau' : '';
    return url($page, [$name => $value] + $parameters) . $fragment;
}

function t(string $source, string|int ...$values): string
{
    if (preference('lang') === 'en') {
        static $dictionary;
        $dictionary ??= require __DIR__ . '/translations.php';
        $source = $dictionary[$source] ?? $source;
    }
    return $values ? sprintf($source, ...$values) : $source;
}

function e(string $source, string|int ...$values): string
{
    return h(t($source, ...$values));
}

function quantity(int $count, string $indonesian, string $singular, string $plural): string
{
    return $count . ' ' . (preference('lang') === 'en' ? ($count === 1 ? $singular : $plural) : $indonesian);
}
