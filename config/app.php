<?php

declare(strict_types=1);

use App\Core\Env;

$appUrl = rtrim((string) (Env::get('APP_URL') ?? ''), '/');
if ($appUrl === '') {
    $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'nexohr.pt');
    if (!preg_match('/^[a-zA-Z0-9.\-:]+$/', $host)) {
        $host = 'nexohr.pt';
    }
    $appUrl = $scheme . '://' . $host;
}

return [
    'app_name' => Env::get('APP_NAME', 'NexoHR') ?? 'NexoHR',
    'env' => Env::get('APP_ENV', 'production') ?? 'production',
    'base_url' => $appUrl,
    'seo' => [
        'site_name' => 'NexoHR',
        'domain' => 'nexohr.pt',
        'locale' => 'pt_PT',
        'lang' => 'pt-PT',
        'default_title' => 'NexoHR — Software de Gestão de Recursos Humanos, Férias e Despesas | Portugal',
        'default_description' => 'Software SaaS multi-empresa de Gestão de Recursos Humanos em Portugal. Controle férias, feriados, mapa de KM, despesas, equipas e acessos com segurança empresarial.',
        'default_keywords' => 'software gestão recursos humanos, software RH Portugal, mapa de férias online, gestão de ausências, mapa de quilómetros, despesas colaboradores, plataforma RH SaaS, NexoHR',
        'og_image' => '/assets/img/hero-workspace.jpg',
        'twitter_handle' => '@nexohr_pt',
    ],
    'supabase' => [
        'url' => rtrim((string) (Env::get('SUPABASE_URL') ?? Env::get('project_url') ?? ''), '/'),
        'publishable_key' => Env::get('SUPABASE_PUBLISHABLE_KEY') ?? Env::get('SUPABASE_ANON_KEY') ?? Env::get('publichable_key') ?? '',
    ],
    'session' => [
        'name' => 'NEXOHR_SID',
        'ttl_seconds' => (int) (Env::get('SESSION_TTL', '3600') ?? 3600),
        'secure_cookie' => ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || str_starts_with($appUrl, 'https://')),
    ],
    'security' => [
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'setup_token' => Env::get('SETUP_TOKEN'),
    ],
];
