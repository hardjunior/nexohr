#!/bin/sh
set -e

echo "[NexoHR] A validar ligação automática ao Supabase PostgreSQL..."
php -r '
require "/var/www/html/src/autoload.php";
App\Core\Env::load("/var/www/html/.env");
$cfg = require "/var/www/html/config/database.php";
for ($i = 0; $i < 20; $i++) {
    try {
        App\Core\Database::connect($cfg);
        exit(0);
    } catch (Throwable $e) {
        sleep(2);
    }
}
fwrite(STDERR, "[NexoHR] Não foi possível estabelecer ligação à base de dados.\n");
exit(1);
'

echo "[NexoHR] A sincronizar schema e catálogo de planos..."
php /var/www/html/database/install.php

echo "[NexoHR] A iniciar Apache..."
exec apache2-foreground
