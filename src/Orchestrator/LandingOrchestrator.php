<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AuditRepository;
use App\Repository\CompanyRepository;
use App\Repository\UserRepository;
use PDO;

/**
 * Orquestrador da Página Inicial Comercial (/), SEO técnico (/sitemap.xml, /robots.txt)
 * e Provisionamento Inicial protegido (/setup).
 */
final class LandingOrchestrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $appConfig,
        private readonly CompanyRepository $companies,
        private readonly UserRepository $users,
        private readonly AuditRepository $audit
    ) {}

    public function home(): void
    {
        $plans = $this->companies->allPlans();
        $seo = $this->appConfig['seo'] ?? [];
        $baseUrl = rtrim((string) ($this->appConfig['base_url'] ?? 'https://nexohr.pt'), '/');

        $faqs = [
            [
                'q' => 'Como funciona o período experimental de 30 dias grátis do NexoHR?',
                'a' => 'Pode criar a conta da sua empresa em menos de um minuto e testar gratuitamente todas as funcionalidades principais (colaboradores, férias, feriados, despesas e mapa de quilómetros) durante 30 dias, sem cartão de crédito obrigatório.',
            ],
            [
                'q' => 'Os dados da minha empresa ficam isolados de outras empresas?',
                'a' => 'Sim. Cada empresa opera num ambiente estritamente isolado por identificador único de organização, com controlo de acessos por perfil (Administrador, RH, Gestor de Equipa e Colaborador) e registo completo de auditoria.',
            ],
            [
                'q' => 'O sistema calcula férias descontando fins de semana e feriados portugueses?',
                'a' => 'Sim. Pode configurar os dias úteis da sua empresa, adicionar feriados nacionais, municipais ou dias extra, e o NexoHR contabiliza automaticamente apenas os dias úteis aplicáveis em cada pedido de ausência.',
            ],
            [
                'q' => 'Como funciona o Acesso Único por utilizador?',
                'a' => 'Por motivos de segurança e conformidade, cada conta mantém apenas uma sessão ativa em simultâneo. Se um utilizador iniciar sessão num novo dispositivo, a sessão anterior é revogada automaticamente.',
            ],
            [
                'q' => 'É possível exportar mapas de férias e despesas para Excel?',
                'a' => 'Sim. O NexoHR inclui 5 relatórios operacionais prontos a exportar em formato CSV compatível com Excel, além do Mapa Anual de Férias pronto para impressão.',
            ],
        ];

        $offers = [];
        foreach ($plans as $plan) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => (string) ($plan['name'] ?? ''),
                'price' => number_format((float) ($plan['price_monthly'] ?? 0), 2, '.', ''),
                'priceCurrency' => 'EUR',
                'availability' => 'https://schema.org/InStock',
                'url' => $baseUrl . '/create-account?plan=' . (int) ($plan['id'] ?? 1),
            ];
        }

        $faqEntities = [];
        foreach ($faqs as $item) {
            $faqEntities[] = [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'],
                ],
            ];
        }

        $structuredData = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    'name' => 'NexoHR',
                    'url' => $baseUrl . '/',
                    'logo' => $baseUrl . '/favicon.svg',
                ],
                [
                    '@type' => 'WebSite',
                    'name' => 'NexoHR',
                    'url' => $baseUrl . '/',
                    'inLanguage' => 'pt-PT',
                ],
                [
                    '@type' => 'SoftwareApplication',
                    'name' => 'NexoHR',
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'inLanguage' => 'pt-PT',
                    'url' => $baseUrl . '/',
                    'description' => (string) ($seo['default_description'] ?? ''),
                    'offers' => $offers,
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ],
            ],
        ];

        View::render('home', [
            'title' => (string) ($seo['default_title'] ?? 'NexoHR — Software de Gestão de Recursos Humanos'),
            'description' => (string) ($seo['default_description'] ?? ''),
            'keywords' => (string) ($seo['default_keywords'] ?? ''),
            'canonicalPath' => '/',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'appConfig' => $this->appConfig,
            'plans' => $plans,
            'faqs' => $faqs,
            'structuredDataJson' => json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ], 'landing');
    }

    public function sitemap(): void
    {
        $baseUrl = rtrim((string) ($this->appConfig['base_url'] ?? 'https://nexohr.pt'), '/');
        $today = gmdate('Y-m-d');

        $urls = [
            ['loc' => $baseUrl . '/', 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $baseUrl . '/create-account', 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['loc' => $baseUrl . '/login', 'changefreq' => 'monthly', 'priority' => '0.6'],
        ];

        header('Content-Type: application/xml; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');

        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            echo "  <url>\n";
            echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            echo "    <lastmod>{$today}</lastmod>\n";
            echo "    <changefreq>{$u['changefreq']}</changefreq>\n";
            echo "    <priority>{$u['priority']}</priority>\n";
            echo "  </url>\n";
        }
        echo "</urlset>\n";
    }

    public function robots(): void
    {
        $baseUrl = rtrim((string) ($this->appConfig['base_url'] ?? 'https://nexohr.pt'), '/');

        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');

        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Allow: /create-account\n";
        echo "Disallow: /setup\n";
        echo "Disallow: /company/\n";
        echo "Disallow: /employees/\n";
        echo "Disallow: /teams/\n";
        echo "Disallow: /days-off\n";
        echo "Disallow: /expenses\n";
        echo "Disallow: /reports/\n";
        echo "Disallow: /vendor/\n";
        echo "Disallow: /logout\n";
        echo "\n";
        echo "Sitemap: {$baseUrl}/sitemap.xml\n";
    }

    public function showSetup(): void
    {
        if (!$this->isSetupAuthorized((string) ($_GET['token'] ?? ''))) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Página não encontrada', 'robots' => 'noindex, nofollow'], 'auth');
            return;
        }

        View::render('auth/setup', [
            'title' => 'Configuração Inicial — NexoHR',
            'robots' => 'noindex, nofollow',
            'setupToken' => (string) ($_GET['token'] ?? ''),
        ], 'auth');
    }

    public function completeSetup(): void
    {
        $submittedToken = (string) ($_POST['setup_token'] ?? '');
        if (!$this->isSetupAuthorized($submittedToken)) {
            http_response_code(403);
            exit('Acesso indisponível.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || $password !== $confirm) {
            flash_set('danger', 'Informe um nome válido, email válido e palavra-passe forte com mínimo de 10 caracteres (confirmação igual).');
            redirect('/setup' . ($submittedToken !== '' ? '?token=' . urlencode($submittedToken) : ''));
        }

        $userId = $this->users->createPlatformOwner($name, $email, $password);
        SessionManager::establishSingleSession($this->pdo, $userId);
        $this->audit->log(null, $userId, 'platform.setup_completed', "Platform Owner inicial ({$email}) criado");

        flash_set('success', 'Plataforma configurada com sucesso!');
        redirect('/vendor/companies');
    }

    private function isSetupAuthorized(string $providedToken): bool
    {
        if ($this->users->countAll() > 0) {
            return false;
        }

        $expectedToken = (string) ($this->appConfig['security']['setup_token'] ?? '');
        $env = (string) ($this->appConfig['env'] ?? 'production');

        if ($expectedToken !== '') {
            return $providedToken !== '' && hash_equals($expectedToken, $providedToken);
        }

        // Em produção sem SETUP_TOKEN explícito, /setup permanece fechado para visitantes públicos.
        return $env !== 'production';
    }
}
