-- NexoHR Base Catalog Seed (Planos comerciais para Supabase / PostgreSQL)
-- Para inicializar o schema e planos automaticamente, execute:
--   php database/install.php

INSERT INTO public.plans (id, slug, name, price_monthly, max_employees, allow_expenses, allow_reports, allow_documents) VALUES
(1, 'trial-30', 'Teste 30 Dias Grátis', 0.00, 15, 1, 1, 1),
(2, 'starter', 'Starter', 29.00, 25, 1, 1, 1),
(3, 'business', 'Business', 79.00, 100, 1, 1, 1),
(4, 'enterprise', 'Enterprise', 199.00, 1000, 1, 1, 1)
ON CONFLICT (id) DO UPDATE SET
    name = EXCLUDED.name,
    price_monthly = EXCLUDED.price_monthly,
    max_employees = EXCLUDED.max_employees,
    allow_expenses = EXCLUDED.allow_expenses,
    allow_reports = EXCLUDED.allow_reports,
    allow_documents = EXCLUDED.allow_documents;

SELECT setval(
    pg_get_serial_sequence('public.plans', 'id'),
    COALESCE((SELECT MAX(id) FROM public.plans), 1),
    true
);
