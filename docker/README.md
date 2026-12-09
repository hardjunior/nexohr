# Docker — NexoHR (PHP 8.2 Apache + Supabase PostgreSQL)

Stack Docker pronta para produção conectada automaticamente ao **Supabase PostgreSQL**, sem Composer e sem credenciais estáticas no código.

## Comandos Principais

```bash
# Subir usando o .env da raiz (obrigatório com as credenciais Supabase)
docker compose --env-file ../.env -f docker-compose.yml up -d --build

# Ver logs e estado
docker compose ps
docker compose logs -f app

# Correr testes de segurança dentro do container
docker compose exec app php tests/security_smoke_test.php

# Parar
docker compose down
```

## Fluxo no Arranque
1. O `entrypoint.sh` lê as variáveis do `.env`, valida a ligação SSL (`sslmode=require`) ao Supabase e executa `php database/install.php` de forma idempotente.
2. Caso `PLATFORM_OWNER_EMAIL` e `PLATFORM_OWNER_PASSWORD` (mín. 10 caracteres) estejam definidos no `.env`, o Administrador Inicial é provisionado automaticamente sem expor rotas de instalação pública.
3. O Apache inicia com `DocumentRoot` em `/var/www/html/public` e cabeçalhos de segurança e cache ativos.
