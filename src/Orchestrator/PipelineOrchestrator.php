<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\Csrf;
use App\Core\PermissionPolicy;
use App\Core\Router;
use App\Core\SessionManager;
use App\Core\View;
use PDO;

/**
 * Orquestrador Central do Pipeline HTTP (Padrão sandeco/reversa).
 * Executa estágios determinísticos antes de invocar o Orquestrador de Domínio:
 *   1. SecurityHeadersStage
 *   2. SingleSessionGuard
 *   3. CsrfGuard
 *   4. Subscription & Tenant Guard
 *   5. PermissionPolicy
 *   6. DomainOrchestrator Execution
 */
final class PipelineOrchestrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $appConfig,
        private readonly Router $router
    ) {}

    public function dispatch(string $method, string $uri): void
    {
        $this->applySecurityHeaders();

        $match = $this->router->match($method, $uri);
        if ($match === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Página não encontrada'], SessionManager::user() ? 'app' : 'auth');
            return;
        }

        $options = $match['options'];
        $requiresAuth = (bool) ($options['auth'] ?? true);

        if ($requiresAuth || str_starts_with(parse_url($uri, PHP_URL_PATH) ?: '/', '/setup')) {
            header('X-Robots-Tag: noindex, nofollow');
        }

        if ($requiresAuth) {
            $ttl = (int) ($this->appConfig['session']['ttl_seconds'] ?? 3600);
            $failure = SessionManager::validateActiveSession($this->pdo, $ttl);
            if ($failure !== null) {
                redirect('/login?reason=' . urlencode($failure));
            }
        }

        if ($method === 'POST') {
            Csrf::requireValid();
        }

        $user = SessionManager::user();
        if ($requiresAuth && $user !== null) {
            $allowSuspended = (bool) ($options['allow_suspended'] ?? false);
            if (!$allowSuspended && !PermissionPolicy::isCompanySubscriptionActive($user)) {
                flash_set('danger', 'A subscrição da sua empresa encontra-se suspensa ou expirada. Regularize a conta ou contacte o seu vendedor.');
                redirect('/company/account/subscription');
            }

            if (!empty($options['requires_company']) && !PermissionPolicy::hasCompanyContext($user)) {
                flash_set('warning', 'Este perfil comercial não está associado a uma empresa operacional. Use o Portal de Vendas.');
                redirect('/vendor/companies');
            }

            if (!empty($options['permission']) && !PermissionPolicy::allows($user, (string) $options['permission'])) {
                http_response_code(403);
                View::render('errors/403', ['title' => 'Acesso negado'], 'app');
                return;
            }
        }

        ($match['handler'])($match['params']);
    }

    private function applySecurityHeaders(): void
    {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self';");
        if (!empty($this->appConfig['session']['secure_cookie'])) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
