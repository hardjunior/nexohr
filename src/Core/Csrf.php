<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function verify(?string $submitted): bool
    {
        $stored = (string) ($_SESSION['_csrf_token'] ?? '');
        if ($stored === '' || $submitted === null || $submitted === '') {
            return false;
        }
        return hash_equals($stored, $submitted);
    }

    public static function requireValid(): void
    {
        $submitted = isset($_POST['_csrf_token']) ? (string) $_POST['_csrf_token'] : null;
        if (!self::verify($submitted)) {
            http_response_code(403);
            exit('Pedido inválido: falha na verificação CSRF.');
        }
    }
}
