<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\SessionManager;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('flash_set')) {
    function flash_set(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flash_consume')) {
    /** @return array<int, array{type: string, message: string}> */
    function flash_consume(): array
    {
        $items = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($items) ? $items : [];
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        header('Location: ' . $path, true, 302);
        exit;
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        return SessionManager::user();
    }
}

if (!function_exists('format_money')) {
    function format_money(float|string|null $amount): string
    {
        return number_format((float) ($amount ?? 0), 2, ',', '.') . ' €';
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }
}
