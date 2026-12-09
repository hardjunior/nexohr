<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use App\Core\Database;
use App\Core\Env;

Env::load();

$config = require __DIR__ . '/../config/database.php';
$pdo = Database::connect($config);

$splitSql = static function (string $sql): array {
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $dollarTag = null;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if (!$inSingle && !$inDouble && $dollarTag === null) {
            if ($ch === '-' && $next === '-') {
                $nl = strpos($sql, "\n", $i);
                if ($nl === false) {
                    break;
                }
                $i = $nl;
                continue;
            }
            if ($ch === '$') {
                if (preg_match('/^\$[A-Za-z0-9_]*\$/', substr($sql, $i), $m)) {
                    $dollarTag = $m[0];
                    $buffer .= $dollarTag;
                    $i += strlen($dollarTag) - 1;
                    continue;
                }
            }
            if ($ch === "'") {
                $inSingle = true;
            } elseif ($ch === '"') {
                $inDouble = true;
            } elseif ($ch === ';') {
                $stmt = trim($buffer);
                if ($stmt !== '') {
                    $statements[] = $stmt;
                }
                $buffer = '';
                continue;
            }
        } elseif ($dollarTag !== null) {
            if ($ch === '$' && substr($sql, $i, strlen($dollarTag)) === $dollarTag) {
                $buffer .= $dollarTag;
                $i += strlen($dollarTag) - 1;
                $dollarTag = null;
                continue;
            }
        } elseif ($inSingle) {
            if ($ch === "'" && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            if ($ch === "'") {
                $inSingle = false;
            }
        } elseif ($inDouble) {
            if ($ch === '"' && $next === '"') {
                $buffer .= '""';
                $i++;
                continue;
            }
            if ($ch === '"') {
                $inDouble = false;
            }
        }

        $buffer .= $ch;
    }

    $tail = trim($buffer);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
};

$runSqlFile = static function (PDO $pdo, string $path) use ($splitSql): void {
    $raw = (string) file_get_contents($path);
    foreach ($splitSql($raw) as $stmt) {
        $pdo->exec($stmt);
    }
};

$hasUsersTable = (bool) $pdo->query("SELECT to_regclass('public.users') IS NOT NULL")->fetchColumn();
if (!$hasUsersTable) {
    $runSqlFile($pdo, __DIR__ . '/001_schema.sql');
}
$runSqlFile($pdo, __DIR__ . '/002_seed.sql');

$existing = (int) $pdo->query('SELECT COUNT(*) FROM public.users')->fetchColumn();
if ($existing > 0) {
    echo "Base de dados Supabase pronta ({$existing} utilizadores registados).\n";
    exit(0);
}

$ownerEmail = strtolower(trim((string) (Env::get('PLATFORM_OWNER_EMAIL') ?? '')));
$ownerPass = (string) (Env::get('PLATFORM_OWNER_PASSWORD') ?? '');

if ($ownerEmail !== '' && filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) && strlen($ownerPass) >= 10) {
    $stmt = $pdo->prepare(
        "INSERT INTO public.users (company_id, name, email, password_hash, role, can_sell_companies, is_active)
         VALUES (NULL, ?, ?, ?, 'platform_owner', 1, 1)"
    );
    $stmt->execute([
        'Administrador da Plataforma',
        $ownerEmail,
        password_hash($ownerPass, PASSWORD_DEFAULT),
    ]);
    echo "Schema Supabase criado e Platform Owner ({$ownerEmail}) provisionado.\n";
    exit(0);
}

echo "Schema Supabase e planos comerciais criados com sucesso.\n";
