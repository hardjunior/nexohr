(function (global) {
    'use strict';

    const core = global.NexoCore;
    const sb = core.getClient();
    const esc = core.escapeHtml;
    const fmtMoney = core.formatMoney;

    const ROLE_PERMS = {
        platform_owner: ['platform.manage', 'vendor.sell', 'vendor.manage_companies'],
        vendor: ['vendor.sell', 'vendor.manage_companies'],
        company_admin: [
            'company.manage', 'settings.manage', 'billing.manage',
            'employees.view', 'employees.manage', 'teams.manage',
            'absences.view', 'absences.request', 'absences.approve',
            'expenses.view', 'expenses.submit', 'expenses.approve',
            'reports.export', 'messages.manage'
        ],
        hr_manager: [
            'settings.manage', 'employees.view', 'employees.manage', 'teams.manage',
            'absences.view', 'absences.request', 'absences.approve',
            'expenses.view', 'expenses.submit', 'expenses.approve',
            'reports.export', 'messages.manage'
        ],
        team_manager: [
            'employees.view', 'absences.view', 'absences.request', 'absences.approve',
            'expenses.view', 'expenses.submit', 'expenses.approve', 'reports.export'
        ],
        employee: ['employees.self', 'absences.view', 'absences.request', 'expenses.view', 'expenses.submit']
    };

    const state = {
        user: null,
        company: null,
        settings: null,
        flash: null,
        sessionTimer: null
    };

    function allows(perm) {
        const u = state.user;
        if (!u) return false;
        if (perm === 'vendor.sell' || perm === 'vendor.manage_companies') {
            return u.role === 'platform_owner' || Number(u.can_sell_companies) === 1;
        }
        return (ROLE_PERMS[u.role] || []).includes(perm);
    }

    function hasCompany() {
        return Boolean(state.user && state.user.company_id && state.company);
    }

    function isCompanyActive() {
        if (!hasCompany()) return true;
        return ['trial', 'active'].includes(String(state.company.subscription_status || 'trial'));
    }

    function setFlash(type, message) {
        state.flash = { type, message };
    }

    function consumeFlashHtml() {
        if (!state.flash) return '';
        const html = '<div class="nx-alert nx-alert-' + esc(state.flash.type) + '">' + esc(state.flash.message) + '</div>';
        state.flash = null;
        return html;
    }

    function redirectToLogin(reason) {
        if (state.sessionTimer) {
            clearInterval(state.sessionTimer);
            state.sessionTimer = null;
        }
        const suffix = reason ? '?reason=' + encodeURIComponent(reason) : '';
        global.location.replace('/login/' + suffix);
    }

    async function loadWorkspace() {
        const { data, error } = await sb.rpc('get_my_workspace');
        if (error || !data || !data.user) {
            throw new Error('Sessão inválida.');
        }
        state.user = data.user;
        state.company = data.company;
        state.settings = data.settings || {
            predefined_filters_active: 0,
            menu_personal_info: 1,
            menu_expenses: 1,
            menu_documents: 1,
            km_price: 0.36,
            work_mon: 1, work_tue: 1, work_wed: 1, work_thu: 1, work_fri: 1, work_sat: 0, work_sun: 0,
            holidays_as_working_days: 0
        };
    }

    function renderTopbar(hashPath) {
        const u = state.user;
        const topbar = document.getElementById('app-topbar');
        const initials = String(u.name || 'U').slice(0, 2).toUpperCase();
        const hc = hasCompany();
        const canSell = allows('vendor.sell');
        const homeHref = hc ? '#/employees/list' : '#/vendor/companies';

        let navHtml = '';
        if (hc) {
            navHtml += `
                <div class="nx-nav-item"><a class="nx-nav-link ${hashPath.startsWith('/employees') ? 'active' : ''}" href="#/employees/list">Colaboradores</a></div>
                <div class="nx-nav-item"><a class="nx-nav-link ${hashPath.startsWith('/teams') ? 'active' : ''}" href="#/teams/list">Equipas</a></div>
                <div class="nx-nav-item"><a class="nx-nav-link ${hashPath.startsWith('/days-off') ? 'active' : ''}" href="#/days-off">Ausências</a></div>
                <div class="nx-nav-item"><a class="nx-nav-link ${hashPath.startsWith('/expenses') ? 'active' : ''}" href="#/expenses">Despesas</a></div>`;
            if (allows('reports.export')) {
                navHtml += `
                <div class="nx-nav-item">
                    <a class="nx-nav-link ${hashPath.startsWith('/reports') ? 'active' : ''}" href="#/reports/employees-data">Relatórios ▾</a>
                    <div class="nx-dropdown">
                        <a href="#/reports/employees-data">Dados dos Colaboradores</a>
                        <a href="#/reports/employees-update-data">Dados Atualizados</a>
                        <a href="#/reports/annual-days-off">Balanço Anual de Férias</a>
                        <a href="#/reports/employees-days-off">Férias / Ausências</a>
                        <a href="#/reports/expenses">Despesas &amp; KM</a>
                    </div>
                </div>`;
            }
            navHtml += `
                <div class="nx-nav-item">
                    <a class="nx-nav-link ${hashPath.startsWith('/company') ? 'active' : ''}" href="#/company/messages">Empresa ▾</a>
                    <div class="nx-dropdown">
                        <a href="#/company/messages">Mensagem de Empresa</a>
                        ${allows('settings.manage') ? '<a href="#/company/settings/general">Configurações</a>' : ''}
                        ${allows('billing.manage') ? '<a href="#/company/account/subscription">Conta &amp; Subscrição</a>' : ''}
                        ${allows('company.manage') ? '<a href="#/company/security">Segurança &amp; Sessão Única</a>' : ''}
                    </div>
                </div>`;
        }
        if (canSell) {
            navHtml += `<div class="nx-nav-item"><a class="nx-nav-link ${hashPath.startsWith('/vendor') ? 'active' : ''}" href="#/vendor/companies">Vendas &amp; Empresas</a></div>`;
        }

        topbar.innerHTML = `
            <div class="nx-topbar-inner">
                <a class="nx-brand" href="${homeHref}">
                    <svg width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <rect x="2" y="2" width="28" height="28" rx="6" fill="#00abc1"/>
                        <path d="M9 22V10L16 17L23 10V22" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>NEXO<small>HR</small></span>
                </a>
                <nav class="nx-nav">${navHtml}</nav>
                <div class="nx-user-area">
                    ${hc ? `<span class="nx-pill-company">${esc(state.company.name)}</span>` : ''}
                    <div class="nx-nav-item">
                        <button type="button" class="nx-avatar-btn">
                            <span class="nx-avatar-circle">${esc(initials)}</span>
                            <span>${esc(u.name)}</span>
                            <span>▾</span>
                        </button>
                        <div class="nx-dropdown" style="right:0;left:auto;">
                            <span style="display:flex;align-items:center;gap:6px;padding:8px 16px;font-size:11px;color:#0ea3b7;font-weight:700;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                Sessão Única Ativa
                            </span>
                            ${hc && allows('company.manage') ? '<a href="#/company/security">Auditoria de Sessão</a>' : ''}
                            <button type="button" id="logout-btn">Encerrar sessão</button>
                        </div>
                    </div>
                </div>
            </div>`;
        topbar.style.display = 'block';

        const logoutBtn = document.getElementById('logout-btn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async () => {
                await core.signOutClean('logout');
                redirectToLogin('');
            });
        }

        const pillBox = document.getElementById('app-trial-pill');
        if (hc && state.company.subscription_status === 'trial') {
            pillBox.innerHTML = `
                <div class="nx-trial-pill no-print">
                    <span>30 Dias grátis (Em teste)</span>
                    <a class="nx-btn nx-btn-white nx-btn-sm" href="#/company/account/subscription">Comprar Agora</a>
                </div>`;
        } else {
            pillBox.innerHTML = '';
        }
    }

    function bindToggles(root) {
        root.querySelectorAll('[data-toggle-target]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-toggle-target'));
                if (target) {
                    target.style.display = target.style.display === 'none' ? 'block' : 'none';
                }
            });
        });
    }

    function showDenied(root) {
        root.innerHTML = `
            <div class="nx-container" style="padding:60px 24px;">
                <div class="nx-card" style="text-align:center;max-width:520px;margin:0 auto;">
                    <h1 style="margin-top:0;color:var(--color-danger);">403 — Acesso Negado</h1>
                    <p>Não possui permissão para aceder a este módulo ou recurso da empresa.</p>
                    <a class="nx-btn nx-btn-teal" href="${hasCompany() ? '#/employees/list' : '#/vendor/companies'}">Voltar ao Início</a>
                </div>
            </div>`;
    }

    // ==================== COLABORADORES ====================
    async function renderEmployees(root) {
        const canManage = allows('employees.manage');
        const [{ data: allEmps }, { data: usersList }] = await Promise.all([
            sb.from('employees').select('*').eq('company_id', state.company.id).order('full_name', { ascending: true }),
            canManage
                ? sb.from('users').select('id, role, email').eq('company_id', state.company.id)
                : Promise.resolve({ data: [] })
        ]);
        const employees = allEmps || [];
        const userMap = new Map((usersList || []).map((u) => [u.id, u]));

        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Colaboradores</h1>
                        ${canManage ? '<div class="nx-hero-actions"><button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-emp-box">Adicionar Colaborador</button></div>' : ''}
                    </div>
                    <form id="emp-filter-form" class="nx-filterbar">
                        <select id="emp-status-filter">
                            <option value="">Nome / Todos</option>
                            ${Number(state.settings.predefined_filters_active) === 1 ? '<option value="active">Ativos</option><option value="inactive">Inativos</option>' : ''}
                        </select>
                        <input id="emp-search-input" type="text" placeholder="Procurar...">
                        <button type="submit">Aplicar</button>
                    </form>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    <div id="emp-inline-alert"></div>
                    ${canManage ? `
                    <div id="new-emp-box" class="nx-card" style="display:none;">
                        <div class="nx-card-head"><h2 class="nx-card-title">Adicionar Colaborador (${Number(state.company.active_employees_count)} / ${Number(state.company.max_employees)} do plano)</h2></div>
                        <form id="new-emp-form">
                            <div class="nx-form-grid">
                                <div class="nx-field"><label>Nome Completo *</label><input class="nx-input" name="full_name" required></div>
                                <div class="nx-field"><label>Código</label><input class="nx-input" name="employee_code"></div>
                                <div class="nx-field"><label>Cargo</label><input class="nx-input" name="job_title"></div>
                                <div class="nx-field"><label>Email</label><input class="nx-input" type="email" name="email"></div>
                                <div class="nx-field"><label>Telefone</label><input class="nx-input" name="work_phone"></div>
                                <div class="nx-field">
                                    <label>Gestor</label>
                                    <select class="nx-select" name="manager_id">
                                        <option value="">Sem gestor</option>
                                        ${employees.map((ae) => `<option value="${ae.id}">${esc(ae.full_name)}</option>`).join('')}
                                    </select>
                                </div>
                                <div class="nx-field"><label>Dias de Férias/Ano</label><input class="nx-input" type="number" name="annual_vacation_days" value="22"></div>
                                <div class="nx-field">
                                    <label>Papel na Empresa</label>
                                    <select class="nx-select" name="role">
                                        <option value="employee">Colaborador</option>
                                        <option value="team_manager">Gestor</option>
                                        <option value="hr_manager">Recursos Humanos</option>
                                        <option value="company_admin">Administrador</option>
                                    </select>
                                </div>
                            </div>
                            <div style="display:flex;gap:16px;align-items:center;margin-bottom:14px;flex-wrap:wrap;">
                                <label><input type="checkbox" name="create_login" checked> Criar conta de acesso ao portal</label>
                                <input class="nx-input" type="password" name="password" placeholder="Senha inicial (mín. 8)" style="max-width:240px;">
                            </div>
                            <button type="submit" class="nx-btn nx-btn-amber">Guardar Colaborador</button>
                        </form>
                    </div>` : ''}
                    <div id="emp-cards" class="nx-grid-cards"></div>
                </div>
            </main>`;

        bindToggles(root);
        const cardsBox = document.getElementById('emp-cards');
        const renderCards = (q, st) => {
            const ql = (q || '').toLowerCase();
            const list = employees.filter((e) => {
                const matchQ = !ql || (e.full_name || '').toLowerCase().includes(ql) || (e.job_title || '').toLowerCase().includes(ql) || (e.employee_code || '').toLowerCase().includes(ql);
                const matchS = !st || e.status === st;
                return matchQ && matchS;
            });
            if (!list.length) {
                cardsBox.innerHTML = '<div class="nx-card" style="grid-column:1/-1;text-align:center;color:var(--color-text-muted);">Sem colaboradores encontrados.</div>';
                return;
            }
            cardsBox.innerHTML = list.map((emp) => `
                <a href="#/employees/profile/${emp.id}" class="nx-person-card" style="color:inherit;text-decoration:none;">
                    <div class="nx-person-avatar">${esc((emp.full_name || 'C').slice(0, 2).toUpperCase())}</div>
                    <div style="font-size:16px;font-weight:600;">${esc(emp.full_name)}</div>
                    <div style="font-size:12px;color:var(--color-text-secondary);margin-top:4px;">${esc(emp.job_title || 'Colaborador')}</div>
                    ${emp.employee_code ? `<div style="font-size:11px;color:var(--color-text-muted);margin-top:6px;">${esc(emp.employee_code)}</div>` : ''}
                </a>`).join('');
        };
        renderCards('', '');

        document.getElementById('emp-filter-form').addEventListener('submit', (e) => {
            e.preventDefault();
            renderCards(document.getElementById('emp-search-input').value, document.getElementById('emp-status-filter').value);
        });

        const form = document.getElementById('new-emp-form');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(form);
                const alertEl = document.getElementById('emp-inline-alert');
                core.renderAlert(alertEl, '', '');
                const email = String(fd.get('email') || '').trim().toLowerCase();
                const pwd = String(fd.get('password') || '');
                const wantsLogin = fd.get('create_login') !== null;

                let authUid = null;
                try {
                    if (wantsLogin && email) {
                        if (pwd.length < 8) {
                            core.renderAlert(alertEl, 'danger', 'Para criar login, defina uma palavra-passe com mínimo de 8 caracteres.');
                            return;
                        }
                        const eph = core.createEphemeralClient();
                        const { data: su, error: suErr } = await eph.auth.signUp({
                            email,
                            password: pwd,
                            options: { emailRedirectTo: global.location.origin + '/login/' }
                        });
                        if (suErr || !su.user) {
                            core.renderAlert(alertEl, 'danger', core.friendlyError(suErr, 'Não foi possível criar o acesso do colaborador.'));
                            return;
                        }
                        authUid = su.user.id;
                    }

                    const { data: newId, error } = await sb.rpc('create_company_employee', {
                        p_full_name: String(fd.get('full_name') || '').trim(),
                        p_employee_code: String(fd.get('employee_code') || '').trim() || null,
                        p_job_title: String(fd.get('job_title') || '').trim() || null,
                        p_email: email || null,
                        p_work_phone: String(fd.get('work_phone') || '').trim() || null,
                        p_manager_id: fd.get('manager_id') ? Number(fd.get('manager_id')) : null,
                        p_annual_vacation_days: Number(fd.get('annual_vacation_days') || 22),
                        p_country: 'Portugal',
                        p_role: String(fd.get('role') || 'employee'),
                        p_auth_user_id: authUid
                    });
                    if (error) {
                        core.renderAlert(alertEl, 'danger', core.friendlyError(error));
                        return;
                    }
                    await loadWorkspace();
                    setFlash('success', 'Colaborador adicionado com sucesso.');
                    global.location.hash = '#/employees/profile/' + newId;
                } catch (err) {
                    core.renderAlert(alertEl, 'danger', core.friendlyError(err));
                }
            });
        }
        void userMap;
    }

    async function renderEmployeeProfile(root, empId, subTab) {
        const tab = subTab || 'personal';
        const { data: emp, error } = await sb
            .from('employees')
            .select('*')
            .eq('id', empId)
            .eq('company_id', state.company.id)
            .maybeSingle();

        if (error || !emp) {
            root.innerHTML = '<div class="nx-container" style="padding:48px 24px;"><div class="nx-card"><h2>Colaborador não encontrado</h2><a class="nx-btn nx-btn-teal" href="#/employees/list">Voltar</a></div></div>';
            return;
        }

        const canManage = allows('employees.manage');
        const isSelf = Number(emp.user_id) === Number(state.user.id);
        if (!allows('employees.view') && !isSelf) {
            showDenied(root);
            return;
        }

        const [{ data: allEmps }, { data: docs }, { data: absences }, { data: expenses }, { data: empUser }] = await Promise.all([
            sb.from('employees').select('id, full_name').eq('company_id', state.company.id).order('full_name'),
            sb.from('employee_documents').select('*').eq('company_id', state.company.id).eq('employee_id', empId).order('id', { ascending: false }),
            sb.from('absences').select('*, absence_types(name)').eq('company_id', state.company.id).eq('employee_id', empId).order('start_date', { ascending: false }),
            sb.from('expenses').select('*').eq('company_id', state.company.id).eq('employee_id', empId).order('expense_date', { ascending: false }),
            emp.user_id ? sb.from('users').select('role, is_active, email').eq('id', emp.user_id).maybeSingle() : Promise.resolve({ data: null })
        ]);

        const base = `#/employees/profile/${empId}`;
        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>${esc(emp.full_name)}</h1>
                        <div class="nx-hero-actions"><a class="nx-btn nx-btn-white" href="#/employees/list">← Colaboradores</a></div>
                    </div>
                </div>
                <div class="nx-subtabs">
                    <div class="nx-container nx-subtabs-inner">
                        ${Number(state.settings.menu_personal_info) ? `<a class="nx-subtab ${tab === 'personal' ? 'active' : ''}" href="${base}?tab=personal">Informação Pessoal</a>` : ''}
                        <a class="nx-subtab ${tab === 'professional' ? 'active' : ''}" href="${base}?tab=professional">Informação Profissional</a>
                        <a class="nx-subtab ${tab === 'absences' ? 'active' : ''}" href="${base}?tab=absences">Ausências</a>
                        ${Number(state.settings.menu_expenses) ? `<a class="nx-subtab ${tab === 'expenses' ? 'active' : ''}" href="${base}?tab=expenses">Despesas</a>` : ''}
                        ${Number(state.settings.menu_documents) ? `<a class="nx-subtab ${tab === 'documents' ? 'active' : ''}" href="${base}?tab=documents">Documentos</a>` : ''}
                        ${canManage && emp.user_id ? `<a class="nx-subtab ${tab === 'account' ? 'active' : ''}" href="${base}?tab=account">Conta &amp; Permissões</a>` : ''}
                    </div>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    <div id="profile-alert"></div>
                    <div id="profile-body"></div>
                </div>
            </main>`;

        const body = document.getElementById('profile-body');
        const alertEl = document.getElementById('profile-alert');

        if (tab === 'personal') {
            body.innerHTML = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Informação Pessoal</h2></div>
                    <form id="personal-form">
                        <div class="nx-form-grid">
                            <div class="nx-field"><label>Nome Completo *</label><input class="nx-input" name="full_name" value="${esc(emp.full_name)}" required></div>
                            <div class="nx-field"><label>Estado Civil</label><input class="nx-input" name="marital_status" value="${esc(emp.marital_status)}"></div>
                            <div class="nx-field"><label>Nacionalidade</label><input class="nx-input" name="nationality" value="${esc(emp.nationality)}"></div>
                            <div class="nx-field"><label>Data de Nascimento</label><input class="nx-input" type="date" name="birth_date" value="${esc(emp.birth_date)}"></div>
                            <div class="nx-field"><label>Email Pessoal</label><input class="nx-input" type="email" name="personal_email" value="${esc(emp.personal_email)}"></div>
                            <div class="nx-field"><label>Telemóvel</label><input class="nx-input" name="personal_phone" value="${esc(emp.personal_phone)}"></div>
                            <div class="nx-field"><label>Morada</label><input class="nx-input" name="personal_address" value="${esc(emp.personal_address)}"></div>
                            <div class="nx-field"><label>NIF</label><input class="nx-input" name="tax_number" value="${esc(emp.tax_number)}"></div>
                            <div class="nx-field"><label>Segurança Social</label><input class="nx-input" name="social_security_number" value="${esc(emp.social_security_number)}"></div>
                            <div class="nx-field"><label>Banco</label><input class="nx-input" name="bank_name" value="${esc(emp.bank_name)}"></div>
                            <div class="nx-field"><label>IBAN</label><input class="nx-input" name="iban" value="${esc(emp.iban)}"></div>
                            <div class="nx-field"><label>Contacto de Emergência</label><input class="nx-input" name="emergency_name" value="${esc(emp.emergency_name)}"></div>
                        </div>
                        <button type="submit" class="nx-btn nx-btn-amber">Guardar Dados Pessoais</button>
                    </form>
                </div>`;
            document.getElementById('personal-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(e.target);
                const { error: updErr } = await sb.from('employees').update({
                    full_name: String(fd.get('full_name') || '').trim(),
                    marital_status: fd.get('marital_status') || null,
                    nationality: fd.get('nationality') || null,
                    birth_date: fd.get('birth_date') || null,
                    personal_email: fd.get('personal_email') || null,
                    personal_phone: fd.get('personal_phone') || null,
                    personal_address: fd.get('personal_address') || null,
                    tax_number: fd.get('tax_number') || null,
                    social_security_number: fd.get('social_security_number') || null,
                    bank_name: fd.get('bank_name') || null,
                    iban: fd.get('iban') || null,
                    emergency_name: fd.get('emergency_name') || null
                }).eq('id', empId).eq('company_id', state.company.id);
                core.renderAlert(alertEl, updErr ? 'danger' : 'success', updErr ? core.friendlyError(updErr) : 'Informação pessoal atualizada.');
            });
        } else if (tab === 'professional') {
            body.innerHTML = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Informação Profissional</h2></div>
                    <form id="prof-form">
                        <div class="nx-form-grid">
                            <div class="nx-field"><label>Código</label><input class="nx-input" name="employee_code" value="${esc(emp.employee_code)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>Cargo</label><input class="nx-input" name="job_title" value="${esc(emp.job_title)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>Email Profissional</label><input class="nx-input" name="work_email" value="${esc(emp.work_email)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>Telefone Profissional</label><input class="nx-input" name="work_phone" value="${esc(emp.work_phone)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field">
                                <label>Gestor Direto</label>
                                <select class="nx-select" name="manager_id" ${canManage ? '' : 'disabled'}>
                                    <option value="">Sem gestor</option>
                                    ${(allEmps || []).filter((x) => x.id !== empId).map((x) => `<option value="${x.id}" ${Number(emp.manager_id) === x.id ? 'selected' : ''}>${esc(x.full_name)}</option>`).join('')}
                                </select>
                            </div>
                            <div class="nx-field"><label>Salário Base (€)</label><input class="nx-input" type="number" step="0.01" name="base_salary" value="${esc(emp.base_salary)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>Subsídio de Alimentação (€)</label><input class="nx-input" type="number" step="0.01" name="meal_allowance" value="${esc(emp.meal_allowance)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>Dias de Férias Anuais</label><input class="nx-input" type="number" name="annual_vacation_days" value="${esc(emp.annual_vacation_days ?? 22)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>Fim de Contrato</label><input class="nx-input" type="date" name="contract_end_date" value="${esc(emp.contract_end_date)}" ${canManage ? '' : 'disabled'}></div>
                            <div class="nx-field"><label>País</label><input class="nx-input" name="country" value="${esc(emp.country || 'Portugal')}" ${canManage ? '' : 'disabled'}></div>
                        </div>
                        ${canManage ? '<button type="submit" class="nx-btn nx-btn-amber">Guardar Dados Profissionais</button>' : ''}
                    </form>
                </div>`;
            const profForm = document.getElementById('prof-form');
            if (canManage && profForm) {
                profForm.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const fd = new FormData(profForm);
                    const { error: updErr } = await sb.from('employees').update({
                        employee_code: fd.get('employee_code') || null,
                        job_title: fd.get('job_title') || null,
                        work_email: fd.get('work_email') || null,
                        work_phone: fd.get('work_phone') || null,
                        manager_id: fd.get('manager_id') ? Number(fd.get('manager_id')) : null,
                        base_salary: fd.get('base_salary') !== '' ? Number(fd.get('base_salary')) : null,
                        meal_allowance: fd.get('meal_allowance') !== '' ? Number(fd.get('meal_allowance')) : null,
                        annual_vacation_days: Number(fd.get('annual_vacation_days') || 22),
                        contract_end_date: fd.get('contract_end_date') || null,
                        country: fd.get('country') || 'Portugal'
                    }).eq('id', empId).eq('company_id', state.company.id);
                    core.renderAlert(alertEl, updErr ? 'danger' : 'success', updErr ? core.friendlyError(updErr) : 'Informação profissional atualizada.');
                });
            }
        } else if (tab === 'absences') {
            body.innerHTML = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Histórico de Ausências</h2><a class="nx-btn nx-btn-teal nx-btn-sm" href="#/days-off">Marcar Ausência</a></div>
                    <table class="nx-table">
                        <thead><tr><th>Tipo</th><th>Período</th><th>Dias</th><th>Estado</th></tr></thead>
                        <tbody>${(absences || []).map((a) => `<tr><td>${esc(a.absence_types ? a.absence_types.name : '-')}</td><td>${esc(a.start_date)} → ${esc(a.end_date)}</td><td>${esc(a.total_days)}</td><td><span class="nx-badge">${esc(a.status)}</span></td></tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--color-text-muted);">Sem registos.</td></tr>'}</tbody>
                    </table>
                </div>`;
        } else if (tab === 'expenses') {
            body.innerHTML = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Despesas do Colaborador</h2><a class="nx-btn nx-btn-teal nx-btn-sm" href="#/expenses">Nova Despesa</a></div>
                    <table class="nx-table">
                        <thead><tr><th>Data</th><th>Descrição</th><th>Valor</th><th>Estado</th></tr></thead>
                        <tbody>${(expenses || []).map((x) => `<tr><td>${esc(x.expense_date)}</td><td>${esc(x.description)}</td><td>${fmtMoney(x.amount)}</td><td><span class="nx-badge">${esc(x.status)}</span></td></tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--color-text-muted);">Sem registos.</td></tr>'}</tbody>
                    </table>
                </div>`;
        } else if (tab === 'documents') {
            body.innerHTML = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Documentos</h2></div>
                    <form id="doc-form" class="nx-form-grid" style="margin-bottom:18px;">
                        <div class="nx-field"><label>Título *</label><input class="nx-input" name="title" required></div>
                        <div class="nx-field"><label>Categoria</label><input class="nx-input" name="category" value="Contrato"></div>
                        <div class="nx-field"><label>Referência / Ligação Segura *</label><input class="nx-input" name="file_ref" required placeholder="Ex: Contrato_2026.pdf"></div>
                        <div class="nx-field" style="display:flex;align-items:flex-end;"><button type="submit" class="nx-btn nx-btn-amber">Registar Documento</button></div>
                    </form>
                    <table class="nx-table">
                        <thead><tr><th>Título</th><th>Categoria</th><th>Referência</th><th>Data</th></tr></thead>
                        <tbody>${(docs || []).map((d) => `<tr><td>${esc(d.title)}</td><td>${esc(d.category)}</td><td><code>${esc(d.file_ref)}</code></td><td>${esc(String(d.created_at).slice(0, 10))}</td></tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--color-text-muted);">Sem documentos.</td></tr>'}</tbody>
                    </table>
                </div>`;
            document.getElementById('doc-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(e.target);
                const { error: dErr } = await sb.from('employee_documents').insert({
                    company_id: state.company.id,
                    employee_id: empId,
                    title: String(fd.get('title') || '').trim(),
                    category: String(fd.get('category') || 'Geral').trim(),
                    file_ref: String(fd.get('file_ref') || '').trim()
                });
                if (dErr) {
                    core.renderAlert(alertEl, 'danger', core.friendlyError(dErr));
                    return;
                }
                setFlash('success', 'Documento registado.');
                renderEmployeeProfile(root, empId, 'documents');
            });
        } else if (tab === 'account' && canManage && empUser) {
            body.innerHTML = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Conta &amp; Permissões (${esc(empUser.email)})</h2></div>
                    <form id="role-form" style="max-width:360px;">
                        <div class="nx-field">
                            <label>Papel na Empresa</label>
                            <select class="nx-select" name="role">
                                <option value="employee" ${empUser.role === 'employee' ? 'selected' : ''}>Colaborador</option>
                                <option value="team_manager" ${empUser.role === 'team_manager' ? 'selected' : ''}>Gestor de Equipa</option>
                                <option value="hr_manager" ${empUser.role === 'hr_manager' ? 'selected' : ''}>Recursos Humanos</option>
                                <option value="company_admin" ${empUser.role === 'company_admin' ? 'selected' : ''}>Administrador</option>
                            </select>
                        </div>
                        <div class="nx-field">
                            <label><input type="checkbox" name="is_active" ${Number(empUser.is_active) === 1 ? 'checked' : ''}> Conta Ativa</label>
                        </div>
                        <button type="submit" class="nx-btn nx-btn-amber">Atualizar Permissões</button>
                    </form>
                </div>`;
            document.getElementById('role-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(e.target);
                const { error: rErr } = await sb.rpc('update_employee_role', {
                    p_employee_id: empId,
                    p_role: String(fd.get('role') || 'employee'),
                    p_is_active: fd.get('is_active') !== null ? 1 : 0
                });
                core.renderAlert(alertEl, rErr ? 'danger' : 'success', rErr ? core.friendlyError(rErr) : 'Conta e permissões atualizadas.');
            });
        }
    }

    // ==================== EQUIPAS ====================
    async function renderTeams(root) {
        const canManage = allows('teams.manage');
        const { data: teams } = await sb.from('teams').select('*').eq('company_id', state.company.id).order('name');
        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Equipas</h1>
                        ${canManage ? '<div class="nx-hero-actions"><button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-team-box">Nova Equipa</button></div>' : ''}
                    </div>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    <div id="team-alert"></div>
                    ${canManage ? `
                    <div id="new-team-box" class="nx-card" style="display:none;">
                        <form id="team-form" class="nx-form-grid">
                            <div class="nx-field"><label>Nome da Equipa *</label><input class="nx-input" name="name" required></div>
                            <div class="nx-field"><label>Descrição</label><input class="nx-input" name="description"></div>
                            <div class="nx-field" style="display:flex;align-items:flex-end;"><button type="submit" class="nx-btn nx-btn-amber">Criar Equipa</button></div>
                        </form>
                    </div>` : ''}
                    <div class="nx-card">
                        <table class="nx-table">
                            <thead><tr><th>Nome</th><th>Descrição</th>${canManage ? '<th>Ações</th>' : ''}</tr></thead>
                            <tbody>${(teams || []).map((t) => `
                                <tr>
                                    <td><strong>${esc(t.name)}</strong></td>
                                    <td>${esc(t.description || '-')}</td>
                                    ${canManage ? `<td><button type="button" class="nx-btn nx-btn-danger nx-btn-sm" data-del-team="${t.id}">Remover</button></td>` : ''}
                                </tr>`).join('') || '<tr><td colspan="3" style="text-align:center;color:var(--color-text-muted);">Sem equipas criadas.</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>`;
        bindToggles(root);
        const form = document.getElementById('team-form');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(form);
                const { error } = await sb.from('teams').insert({
                    company_id: state.company.id,
                    name: String(fd.get('name') || '').trim(),
                    description: String(fd.get('description') || '').trim() || null
                });
                if (error) {
                    core.renderAlert(document.getElementById('team-alert'), 'danger', core.friendlyError(error));
                    return;
                }
                setFlash('success', 'Equipa criada.');
                renderTeams(root);
            });
        }
        root.querySelectorAll('[data-del-team]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                await sb.from('teams').delete().eq('id', Number(btn.getAttribute('data-del-team'))).eq('company_id', state.company.id);
                setFlash('success', 'Equipa removida.');
                renderTeams(root);
            });
        });
    }

    // ==================== AUSÊNCIAS & MAPA DE FÉRIAS ====================
    function countWorkingDays(startStr, endStr, holidaysList) {
        const cfg = state.settings;
        const workMap = {
            1: Number(cfg.work_mon) === 1,
            2: Number(cfg.work_tue) === 1,
            3: Number(cfg.work_wed) === 1,
            4: Number(cfg.work_thu) === 1,
            5: Number(cfg.work_fri) === 1,
            6: Number(cfg.work_sat) === 1,
            0: Number(cfg.work_sun) === 1
        };
        const holidaySet = new Set(Number(cfg.holidays_as_working_days) === 0 ? holidaysList.map((h) => h.holiday_date) : []);
        let count = 0;
        const cur = new Date(startStr + 'T00:00:00');
        const end = new Date(endStr + 'T00:00:00');
        while (cur <= end) {
            const iso = cur.toISOString().slice(0, 10);
            if (workMap[cur.getDay()] && !holidaySet.has(iso)) count++;
            cur.setDate(cur.getDate() + 1);
        }
        return Math.max(1, count);
    }

    async function renderAbsences(root) {
        const canApprove = allows('absences.approve');
        const [{ data: types }, { data: emps }, { data: abs }, { data: holidays }] = await Promise.all([
            sb.from('absence_types').select('*').eq('company_id', state.company.id).order('id'),
            sb.from('employees').select('id, full_name').eq('company_id', state.company.id).order('full_name'),
            sb.from('absences').select('*, employees(full_name), absence_types(name)').eq('company_id', state.company.id).order('start_date', { ascending: false }),
            sb.from('holidays').select('holiday_date').eq('company_id', state.company.id).eq('is_extra_day', 0)
        ]);
        const list = abs || [];
        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Ausências</h1>
                        <div class="nx-hero-actions">
                            <a class="nx-btn nx-btn-white" href="#/days-off/map">Imprimir Mapa de Férias Anual</a>
                            <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-abs-box">Adicionar Ausência</button>
                        </div>
                    </div>
                    <form id="abs-filter-form" class="nx-filterbar">
                        <select id="abs-type-filter">
                            <option value="">Todos os tipos</option>
                            ${(types || []).map((t) => `<option value="${t.id}">${esc(t.name)}</option>`).join('')}
                        </select>
                        <input id="abs-q-filter" type="text" placeholder="Procurar colaborador...">
                        <button type="submit">Aplicar</button>
                    </form>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    <div id="abs-alert"></div>
                    <div id="new-abs-box" class="nx-card" style="display:none;">
                        <div class="nx-card-head"><h2 class="nx-card-title">Agendar Ausência / Férias</h2></div>
                        <form id="abs-form">
                            <div class="nx-form-grid">
                                ${canApprove ? `
                                <div class="nx-field">
                                    <label>Colaborador *</label>
                                    <select class="nx-select" name="employee_id" required>
                                        ${(emps || []).map((e) => `<option value="${e.id}">${esc(e.full_name)}</option>`).join('')}
                                    </select>
                                </div>` : ''}
                                <div class="nx-field">
                                    <label>Tipo de Ausência *</label>
                                    <select class="nx-select" name="absence_type_id" required>
                                        ${(types || []).map((t) => `<option value="${t.id}">${esc(t.name)}</option>`).join('')}
                                    </select>
                                </div>
                                <div class="nx-field"><label>Data Início *</label><input class="nx-input" type="date" name="start_date" required></div>
                                <div class="nx-field"><label>Data Fim *</label><input class="nx-input" type="date" name="end_date" required></div>
                                <div class="nx-field"><label>Notas</label><input class="nx-input" name="notes"></div>
                            </div>
                            <button type="submit" class="nx-btn nx-btn-amber">Submeter Ausência</button>
                        </form>
                    </div>
                    <div class="nx-card">
                        <div class="nx-card-head"><h2 class="nx-card-title">Registos de Ausências</h2></div>
                        <div id="abs-table-wrap"></div>
                    </div>
                </div>
            </main>`;
        bindToggles(root);

        const drawTable = (q, typeId) => {
            const ql = (q || '').toLowerCase();
            const filtered = list.filter((a) => {
                const name = (a.employees && a.employees.full_name) ? a.employees.full_name : '';
                return (!ql || name.toLowerCase().includes(ql)) && (!typeId || String(a.absence_type_id) === String(typeId));
            });
            const wrap = document.getElementById('abs-table-wrap');
            if (!filtered.length) {
                wrap.innerHTML = '<p style="text-align:center;color:var(--color-text-muted);padding:30px 0;">Sem ausências registadas.</p>';
                return;
            }
            wrap.innerHTML = `
                <table class="nx-table">
                    <thead><tr><th>Colaborador</th><th>Tipo</th><th>Período</th><th>Dias Úteis</th><th>Estado</th><th>Ações</th></tr></thead>
                    <tbody>
                        ${filtered.map((a) => `
                        <tr>
                            <td>${esc(a.employees ? a.employees.full_name : '-')}</td>
                            <td>${esc(a.absence_types ? a.absence_types.name : '-')}</td>
                            <td>${esc(a.start_date)} → ${esc(a.end_date)}</td>
                            <td>${esc(a.total_days)}</td>
                            <td><span class="nx-badge ${a.status === 'approved' ? 'nx-badge-success' : (a.status === 'pending' ? 'nx-badge-warn' : 'nx-badge-danger')}">${esc(a.status)}</span></td>
                            <td>${canApprove && a.status === 'pending' ? `
                                <button type="button" class="nx-btn nx-btn-teal nx-btn-sm" data-abs-decide="${a.id}" data-status="approved">Aprovar</button>
                                <button type="button" class="nx-btn nx-btn-danger nx-btn-sm" data-abs-decide="${a.id}" data-status="rejected">Rejeitar</button>` : ''}
                            </td>
                        </tr>`).join('')}
                    </tbody>
                </table>`;
            wrap.querySelectorAll('[data-abs-decide]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = Number(btn.getAttribute('data-abs-decide'));
                    const status = btn.getAttribute('data-status');
                    await sb.from('absences').update({ status, approved_by_user_id: state.user.id }).eq('id', id).eq('company_id', state.company.id);
                    await sb.rpc('log_audit_event', { p_event_type: 'absence.decided', p_description: `Ausência #${id} marcada como ${status}` });
                    setFlash('success', 'Estado da ausência atualizado.');
                    renderAbsences(root);
                });
            });
        };
        drawTable('', '');

        document.getElementById('abs-filter-form').addEventListener('submit', (e) => {
            e.preventDefault();
            drawTable(document.getElementById('abs-q-filter').value, document.getElementById('abs-type-filter').value);
        });

        document.getElementById('abs-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const start = String(fd.get('start_date') || '');
            const end = String(fd.get('end_date') || '');
            const empId = canApprove ? Number(fd.get('employee_id')) : Number(state.user.employee_id || 0);
            if (!empId || !start || !end || end < start) {
                core.renderAlert(document.getElementById('abs-alert'), 'danger', 'Datas ou dados inválidos para marcação de ausência.');
                return;
            }
            const days = countWorkingDays(start, end, holidays || []);
            const { error } = await sb.from('absences').insert({
                company_id: state.company.id,
                employee_id: empId,
                absence_type_id: Number(fd.get('absence_type_id')),
                start_date: start,
                end_date: end,
                total_days: days,
                notes: String(fd.get('notes') || '').trim() || null,
                status: 'pending'
            });
            if (error) {
                core.renderAlert(document.getElementById('abs-alert'), 'danger', core.friendlyError(error));
                return;
            }
            await sb.rpc('log_audit_event', { p_event_type: 'absence.requested', p_description: `Ausência solicitada (${start} a ${end}, ${days} dia(s))` });
            setFlash('success', `Ausência registada (${days} dia(s) contabilizado(s)).`);
            renderAbsences(root);
        });
    }

    async function renderAnnualMap(root) {
        const year = new Date().getFullYear();
        const { data: balances } = await sb.rpc('calculate_vacation_balance', { p_year: year });
        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Mapa de Férias Anual (${year})</h1>
                        <div class="nx-hero-actions no-print">
                            <button type="button" class="nx-btn nx-btn-amber" id="print-map-btn">Imprimir Mapa</button>
                            <a class="nx-btn nx-btn-white" href="#/days-off">Voltar</a>
                        </div>
                    </div>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    <div class="nx-card">
                        <table class="nx-table">
                            <thead><tr><th>Código</th><th>Colaborador</th><th>Direito Anual</th><th>Dias Gozados (Aprovados)</th><th>Dias Livres</th></tr></thead>
                            <tbody>
                                ${(balances || []).map((b) => {
                                    const left = Math.max(0, Number(b.annual_vacation_days) - Number(b.used_days));
                                    return `<tr><td>${esc(b.employee_code || '-')}</td><td><strong>${esc(b.full_name)}</strong></td><td>${Number(b.annual_vacation_days)}</td><td>${Number(b.used_days).toFixed(1)}</td><td><strong>${left.toFixed(1)}</strong></td></tr>`;
                                }).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>`;
        document.getElementById('print-map-btn').addEventListener('click', () => global.print());
    }

    // ==================== DESPESAS & MAPA DE KM ====================
    async function renderExpenses(root) {
        const canApprove = allows('expenses.approve');
        const [{ data: emps }, { data: expenses }] = await Promise.all([
            sb.from('employees').select('id, full_name').eq('company_id', state.company.id).order('full_name'),
            sb.from('expenses').select('*, employees(full_name)').eq('company_id', state.company.id).order('expense_date', { ascending: false })
        ]);
        const rate = Number(state.settings.km_price || 0.36);
        const today = new Date().toISOString().slice(0, 10);

        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Despesas &amp; Mapa de KM</h1>
                        <div class="nx-hero-actions"><button type="button" class="nx-btn nx-btn-amber" data-toggle-target="new-exp-box">Registar Despesa / KM</button></div>
                    </div>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    <div id="exp-alert"></div>
                    <div id="new-exp-box" class="nx-card" style="display:none;">
                        <div class="nx-card-head"><h2 class="nx-card-title">Registar Despesa (Taxa KM da Empresa: ${fmtMoney(rate)}/km)</h2></div>
                        <form id="exp-form">
                            <div class="nx-form-grid">
                                ${canApprove ? `
                                <div class="nx-field"><label>Colaborador *</label><select class="nx-select" name="employee_id" required>${(emps || []).map((e) => `<option value="${e.id}">${esc(e.full_name)}</option>`).join('')}</select></div>` : ''}
                                <div class="nx-field"><label>Modalidade</label><select class="nx-select" name="expense_kind"><option value="general">Despesa Geral</option><option value="km_map">Mapa de KM</option></select></div>
                                <div class="nx-field"><label>Categoria</label><input class="nx-input" name="category" value="Viagem / Alimentação"></div>
                                <div class="nx-field"><label>Data *</label><input class="nx-input" type="date" name="expense_date" value="${today}" required></div>
                                <div class="nx-field"><label>Valor (€) (se Geral)</label><input class="nx-input" type="number" step="0.01" name="amount" value="0.00"></div>
                                <div class="nx-field"><label>Distância KM (prev: <span id="km-prev">0,00 €</span>)</label><input class="nx-input" type="number" step="0.1" id="km-dist-inp" name="distance_km"></div>
                            </div>
                            <div class="nx-field"><label>Descrição *</label><input class="nx-input" name="description" required></div>
                            <button type="submit" class="nx-btn nx-btn-amber">Submeter Despesa</button>
                        </form>
                    </div>
                    <div class="nx-card">
                        <table class="nx-table">
                            <thead><tr><th>Data</th><th>Colaborador</th><th>Tipo</th><th>Descrição</th><th>KM</th><th>Valor</th><th>Estado</th><th>Ações</th></tr></thead>
                            <tbody>
                                ${(expenses || []).map((x) => `
                                <tr>
                                    <td>${esc(x.expense_date)}</td>
                                    <td>${esc(x.employees ? x.employees.full_name : '-')}</td>
                                    <td>${x.expense_kind === 'km_map' ? 'Mapa de KM' : 'Geral'}</td>
                                    <td>${esc(x.description)}</td>
                                    <td>${x.distance_km ? esc(x.distance_km) + ' km' : '-'}</td>
                                    <td><strong>${fmtMoney(x.amount)}</strong></td>
                                    <td><span class="nx-badge ${x.status === 'approved' || x.status === 'paid' ? 'nx-badge-success' : (x.status === 'pending' ? 'nx-badge-warn' : 'nx-badge-danger')}">${esc(x.status)}</span></td>
                                    <td>${canApprove && x.status === 'pending' ? `
                                        <button type="button" class="nx-btn nx-btn-teal nx-btn-sm" data-exp-decide="${x.id}" data-status="approved">Aprovar</button>
                                        <button type="button" class="nx-btn nx-btn-danger nx-btn-sm" data-exp-decide="${x.id}" data-status="rejected">Rejeitar</button>` : ''}
                                    </td>
                                </tr>`).join('') || '<tr><td colspan="8" style="color:var(--color-text-muted);text-align:center;">Sem despesas registadas.</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>`;
        bindToggles(root);
        const distInp = document.getElementById('km-dist-inp');
        const kmPrev = document.getElementById('km-prev');
        if (distInp && kmPrev) {
            distInp.addEventListener('input', () => {
                const d = parseFloat((distInp.value || '0').replace(',', '.')) || 0;
                kmPrev.textContent = fmtMoney(d * rate);
            });
        }
        root.querySelectorAll('[data-exp-decide]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const id = Number(btn.getAttribute('data-exp-decide'));
                const status = btn.getAttribute('data-status');
                await sb.from('expenses').update({ status, approved_by_user_id: state.user.id }).eq('id', id).eq('company_id', state.company.id);
                await sb.rpc('log_audit_event', { p_event_type: 'expense.decided', p_description: `Despesa #${id} marcada como ${status}` });
                setFlash('success', 'Estado da despesa atualizado.');
                renderExpenses(root);
            });
        });
        document.getElementById('exp-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const empId = canApprove ? Number(fd.get('employee_id')) : Number(state.user.employee_id || 0);
            const kind = fd.get('expense_kind') === 'km_map' ? 'km_map' : 'general';
            const desc = String(fd.get('description') || '').trim();
            if (!empId || !desc) {
                core.renderAlert(document.getElementById('exp-alert'), 'danger', 'Informe o colaborador e a descrição.');
                return;
            }
            const dist = kind === 'km_map' ? Math.max(0.1, Number(fd.get('distance_km') || 0)) : null;
            const kmRate = kind === 'km_map' ? rate : null;
            const amount = kind === 'km_map' ? Number((dist * rate).toFixed(2)) : Math.max(0.01, Number(fd.get('amount') || 0));
            const { error } = await sb.from('expenses').insert({
                company_id: state.company.id,
                employee_id: empId,
                expense_kind: kind,
                category: String(fd.get('category') || 'Geral').trim(),
                expense_date: String(fd.get('expense_date') || today),
                description: desc,
                distance_km: dist,
                km_rate: kmRate,
                amount,
                status: 'pending'
            });
            if (error) {
                core.renderAlert(document.getElementById('exp-alert'), 'danger', core.friendlyError(error));
                return;
            }
            await sb.rpc('log_audit_event', { p_event_type: 'expense.created', p_description: `Despesa (${kind}) de ${amount} EUR registada` });
            setFlash('success', 'Despesa registada com sucesso.');
            renderExpenses(root);
        });
    }

    // ==================== RELATÓRIOS & CSV ====================
    async function renderReports(root, type) {
        if (!allows('reports.export')) { showDenied(root); return; }
        const reportType = type || 'employees-data';
        const year = new Date().getFullYear();
        let rows = [];

        if (reportType === 'employees-data' || reportType === 'employees-update-data') {
            const { data } = await sb.from('employees').select('employee_code, full_name, job_title, work_email, work_phone, annual_vacation_days, country, status').eq('company_id', state.company.id).order('full_name');
            rows = data || [];
        } else if (reportType === 'annual-days-off') {
            const { data } = await sb.rpc('calculate_vacation_balance', { p_year: year });
            rows = data || [];
        } else if (reportType === 'employees-days-off') {
            const { data } = await sb.from('absences').select('start_date, end_date, total_days, status, employees(full_name), absence_types(name)').eq('company_id', state.company.id).order('start_date', { ascending: false });
            rows = (data || []).map((a) => ({
                colaborador: a.employees ? a.employees.full_name : '',
                tipo: a.absence_types ? a.absence_types.name : '',
                inicio: a.start_date,
                fim: a.end_date,
                dias: a.total_days,
                estado: a.status
            }));
        } else if (reportType === 'expenses') {
            const { data } = await sb.from('expenses').select('expense_date, expense_kind, category, description, distance_km, amount, status, employees(full_name)').eq('company_id', state.company.id).order('expense_date', { ascending: false });
            rows = (data || []).map((x) => ({
                data: x.expense_date,
                colaborador: x.employees ? x.employees.full_name : '',
                tipo: x.expense_kind,
                categoria: x.category,
                descricao: x.description,
                km: x.distance_km ?? '',
                valor: x.amount,
                estado: x.status
            }));
        }

        const headers = rows.length ? Object.keys(rows[0]) : [];
        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Relatórios</h1>
                        <div class="nx-hero-actions"><button type="button" id="export-csv-btn" class="nx-btn nx-btn-amber">Exportar CSV (Excel)</button></div>
                    </div>
                </div>
                <div class="nx-subtabs">
                    <div class="nx-container nx-subtabs-inner">
                        <a class="nx-subtab ${reportType === 'employees-data' ? 'active' : ''}" href="#/reports/employees-data">Dados dos Colaboradores</a>
                        <a class="nx-subtab ${reportType === 'employees-update-data' ? 'active' : ''}" href="#/reports/employees-update-data">Dados Atualizados</a>
                        <a class="nx-subtab ${reportType === 'annual-days-off' ? 'active' : ''}" href="#/reports/annual-days-off">Balanço Anual de Férias</a>
                        <a class="nx-subtab ${reportType === 'employees-days-off' ? 'active' : ''}" href="#/reports/employees-days-off">Férias / Ausências</a>
                        <a class="nx-subtab ${reportType === 'expenses' ? 'active' : ''}" href="#/reports/expenses">Despesas &amp; KM</a>
                    </div>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    <div class="nx-card" style="overflow-x:auto;">
                        ${rows.length ? `
                        <table class="nx-table">
                            <thead><tr>${headers.map((h) => `<th>${esc(h)}</th>`).join('')}</tr></thead>
                            <tbody>${rows.map((r) => `<tr>${headers.map((h) => `<td>${esc(r[h])}</td>`).join('')}</tr>`).join('')}</tbody>
                        </table>` : '<p style="text-align:center;color:var(--color-text-muted);padding:30px 0;">Sem dados para este relatório.</p>'}
                    </div>
                </div>
            </main>`;

        document.getElementById('export-csv-btn').addEventListener('click', () => {
            if (!rows.length) return;
            const csvCell = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
            const lines = [headers.map(csvCell).join(';')].concat(rows.map((r) => headers.map((h) => csvCell(r[h])).join(';')));
            const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'nexohr-' + reportType + '.csv';
            link.click();
        });
    }

    // ==================== EMPRESA: MENSAGENS, CONFIGURAÇÕES, CONTA, SEGURANÇA ====================
    async function renderMessages(root) {
        const canManage = allows('messages.manage');
        const { data: msgs } = await sb.from('company_messages').select('*, users(name)').eq('company_id', state.company.id).order('id', { ascending: false });
        root.innerHTML = `
            <section class="nx-hero"><div class="nx-container"><div class="nx-hero-top"><h1>Mensagens da Empresa</h1></div></div></section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    ${canManage ? `
                    <div class="nx-card">
                        <div class="nx-card-head"><h2 class="nx-card-title">Publicar Comunicado</h2></div>
                        <form id="msg-form">
                            <div class="nx-field"><label>Título *</label><input class="nx-input" name="title" required></div>
                            <div class="nx-field"><label>Mensagem *</label><textarea class="nx-textarea" name="body" rows="3" required></textarea></div>
                            <button type="submit" class="nx-btn nx-btn-amber">Publicar Comunicado</button>
                        </form>
                    </div>` : ''}
                    ${(msgs || []).map((m) => `
                    <div class="nx-card">
                        <div class="nx-card-head">
                            <h2 class="nx-card-title">${esc(m.title)}</h2>
                            <small style="color:var(--color-text-muted);">${esc(m.users ? m.users.name : 'RH')} • ${esc(String(m.created_at).slice(0, 16).replace('T', ' '))}</small>
                        </div>
                        <p style="margin:0;white-space:pre-line;">${esc(m.body)}</p>
                    </div>`).join('') || '<div class="nx-card" style="text-align:center;color:var(--color-text-muted);">Sem comunicados publicados.</div>'}
                </div>
            </main>`;
        const form = document.getElementById('msg-form');
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(form);
                await sb.from('company_messages').insert({
                    company_id: state.company.id,
                    author_user_id: state.user.id,
                    title: String(fd.get('title') || '').trim(),
                    body: String(fd.get('body') || '').trim()
                });
                setFlash('success', 'Comunicado publicado.');
                renderMessages(root);
            });
        }
    }

    async function renderSettings(root, sub) {
        if (!allows('settings.manage')) { showDenied(root); return; }
        const tab = sub || 'general';
        const tabsHtml = `
            <div class="nx-subtabs">
                <div class="nx-container nx-subtabs-inner">
                    <a class="nx-subtab ${tab === 'general' ? 'active' : ''}" href="#/company/settings/general">Gerais</a>
                    <a class="nx-subtab ${tab === 'working-days' ? 'active' : ''}" href="#/company/settings/working-days">Dias de Trabalho</a>
                    <a class="nx-subtab ${tab === 'holidays' ? 'active' : ''}" href="#/company/settings/holidays">Feriados</a>
                    <a class="nx-subtab ${tab === 'extra-days' ? 'active' : ''}" href="#/company/settings/extra-days">Dias Extra</a>
                    <a class="nx-subtab ${tab === 'absences' ? 'active' : ''}" href="#/company/settings/absences">Férias/Ausências</a>
                    <a class="nx-subtab ${tab === 'reminders' ? 'active' : ''}" href="#/company/settings/reminders">Alertas</a>
                </div>
            </div>`;
        let inner = '';

        if (tab === 'general') {
            const s = state.settings;
            inner = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Configurações Gerais &amp; Mapa de KM</h2></div>
                    <form id="cfg-general-form">
                        <div class="nx-form-grid">
                            <div class="nx-field"><label><input type="checkbox" name="predefined_filters_active" ${Number(s.predefined_filters_active) ? 'checked' : ''}> Ativar filtros pré-definidos</label></div>
                            <div class="nx-field"><label><input type="checkbox" name="menu_personal_info" ${Number(s.menu_personal_info) ? 'checked' : ''}> Menu: Informação pessoal</label></div>
                            <div class="nx-field"><label><input type="checkbox" name="menu_expenses" ${Number(s.menu_expenses) ? 'checked' : ''}> Menu: Despesas</label></div>
                            <div class="nx-field"><label><input type="checkbox" name="menu_documents" ${Number(s.menu_documents) ? 'checked' : ''}> Menu: Documentos</label></div>
                            <div class="nx-field"><label>Preço por km (€)</label><input class="nx-input" type="number" step="0.01" min="0.01" name="km_price" value="${esc(s.km_price)}"></div>
                        </div>
                        <button type="submit" class="nx-btn nx-btn-amber">Guardar Configurações</button>
                    </form>
                </div>`;
        } else if (tab === 'working-days') {
            const s = state.settings;
            inner = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Dias Úteis da Empresa</h2></div>
                    <form id="cfg-days-form">
                        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:16px;">
                            <label><input type="checkbox" name="work_mon" ${Number(s.work_mon) ? 'checked' : ''}> Segunda</label>
                            <label><input type="checkbox" name="work_tue" ${Number(s.work_tue) ? 'checked' : ''}> Terça</label>
                            <label><input type="checkbox" name="work_wed" ${Number(s.work_wed) ? 'checked' : ''}> Quarta</label>
                            <label><input type="checkbox" name="work_thu" ${Number(s.work_thu) ? 'checked' : ''}> Quinta</label>
                            <label><input type="checkbox" name="work_fri" ${Number(s.work_fri) ? 'checked' : ''}> Sexta</label>
                            <label><input type="checkbox" name="work_sat" ${Number(s.work_sat) ? 'checked' : ''}> Sábado</label>
                            <label><input type="checkbox" name="work_sun" ${Number(s.work_sun) ? 'checked' : ''}> Domingo</label>
                        </div>
                        <div class="nx-field"><label><input type="checkbox" name="holidays_as_working_days" ${Number(s.holidays_as_working_days) ? 'checked' : ''}> Contabilizar feriados como dias úteis</label></div>
                        <button type="submit" class="nx-btn nx-btn-amber">Guardar Dias</button>
                    </form>
                </div>`;
        } else if (tab === 'holidays' || tab === 'extra-days') {
            const isExtra = tab === 'extra-days';
            const { data: items } = await sb.from('holidays').select('*').eq('company_id', state.company.id).eq('is_extra_day', isExtra ? 1 : 0).order('holiday_date');
            inner = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">${isExtra ? 'Adicionar Dia Extra' : 'Adicionar Feriado'}</h2></div>
                    <form id="cfg-hol-form" class="nx-form-grid">
                        <div class="nx-field"><label>Nome *</label><input class="nx-input" name="name" required></div>
                        <div class="nx-field"><label>Data *</label><input class="nx-input" type="date" name="holiday_date" required></div>
                        <div class="nx-field"><label>Recorrência</label><input class="nx-input" name="recurrence" value="Anual"></div>
                        <div class="nx-field" style="display:flex;align-items:flex-end;"><button type="submit" class="nx-btn nx-btn-amber">Adicionar</button></div>
                    </form>
                    <table class="nx-table" style="margin-top:16px;">
                        <thead><tr><th>Nome</th><th>Data</th><th>Recorrência</th><th>Ações</th></tr></thead>
                        <tbody>${(items || []).map((h) => `<tr><td>${esc(h.name)}</td><td>${esc(h.holiday_date)}</td><td>${esc(h.recurrence)}</td><td><button type="button" class="nx-btn nx-btn-danger nx-btn-sm" data-del-hol="${h.id}">Remover</button></td></tr>`).join('')}</tbody>
                    </table>
                </div>`;
        } else if (tab === 'absences') {
            const { data: types } = await sb.from('absence_types').select('*').eq('company_id', state.company.id).order('id');
            inner = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Tipos de Férias e Ausências</h2></div>
                    <form id="cfg-abs-form" class="nx-form-grid">
                        <div class="nx-field"><label>Nome *</label><input class="nx-input" name="name" required></div>
                        <div class="nx-field"><label>Limite Anual (dias)</label><input class="nx-input" type="number" name="days_limit"></div>
                        <div class="nx-field"><label>Remunerada</label><select class="nx-select" name="is_paid"><option value="1">Sim</option><option value="0">Não</option></select></div>
                        <div class="nx-field" style="display:flex;align-items:flex-end;"><button type="submit" class="nx-btn nx-btn-amber">Criar Tipo</button></div>
                    </form>
                    <table class="nx-table" style="margin-top:16px;">
                        <thead><tr><th>Nome</th><th>Limite</th><th>Remunerada</th><th>Ações</th></tr></thead>
                        <tbody>${(types || []).map((t) => `<tr><td>${esc(t.name)}</td><td>${t.days_limit ?? '-'}</td><td>${Number(t.is_paid) ? 'Sim' : 'Não'}</td><td><button type="button" class="nx-btn nx-btn-danger nx-btn-sm" data-del-abstype="${t.id}">Remover</button></td></tr>`).join('')}</tbody>
                    </table>
                </div>`;
        } else if (tab === 'reminders') {
            const { data: reminders } = await sb.from('company_reminders').select('*').eq('company_id', state.company.id).order('id');
            inner = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Alertas Automáticos</h2></div>
                    ${(reminders || []).map((r) => `
                        <form class="cfg-rem-form" data-rem-id="${r.id}" style="display:flex;gap:14px;align-items:center;padding:10px 0;border-bottom:1px solid var(--color-border);flex-wrap:wrap;">
                            <strong style="min-width:120px;">${esc(r.label)}</strong>
                            <label>Dias de antecedência: <input class="nx-input" type="number" min="1" name="days_before" value="${Number(r.days_before)}" style="width:90px;display:inline-block;"></label>
                            <label><input type="checkbox" name="is_active" ${Number(r.is_active) ? 'checked' : ''}> Ativo</label>
                            <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Guardar</button>
                        </form>`).join('')}
                </div>`;
        }

        root.innerHTML = `
            <section class="nx-hero"><div class="nx-container"><div class="nx-hero-top"><h1>Configurações</h1></div></div>${tabsHtml}</section>
            <main class="nx-main"><div class="nx-container">${consumeFlashHtml()}${inner}</div></main>`;

        const gForm = document.getElementById('cfg-general-form');
        if (gForm) {
            gForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(gForm);
                await sb.from('company_settings').update({
                    predefined_filters_active: fd.get('predefined_filters_active') ? 1 : 0,
                    menu_personal_info: fd.get('menu_personal_info') ? 1 : 0,
                    menu_expenses: fd.get('menu_expenses') ? 1 : 0,
                    menu_documents: fd.get('menu_documents') ? 1 : 0,
                    km_price: Math.max(0.01, Number(fd.get('km_price') || 0.36))
                }).eq('company_id', state.company.id);
                await loadWorkspace();
                setFlash('success', 'Configurações gerais atualizadas.');
                renderSettings(root, 'general');
            });
        }
        const dForm = document.getElementById('cfg-days-form');
        if (dForm) {
            dForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(dForm);
                await sb.from('company_settings').update({
                    work_mon: fd.get('work_mon') ? 1 : 0,
                    work_tue: fd.get('work_tue') ? 1 : 0,
                    work_wed: fd.get('work_wed') ? 1 : 0,
                    work_thu: fd.get('work_thu') ? 1 : 0,
                    work_fri: fd.get('work_fri') ? 1 : 0,
                    work_sat: fd.get('work_sat') ? 1 : 0,
                    work_sun: fd.get('work_sun') ? 1 : 0,
                    holidays_as_working_days: fd.get('holidays_as_working_days') ? 1 : 0
                }).eq('company_id', state.company.id);
                await loadWorkspace();
                setFlash('success', 'Dias de trabalho guardados.');
                renderSettings(root, 'working-days');
            });
        }
        const hForm = document.getElementById('cfg-hol-form');
        if (hForm) {
            hForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(hForm);
                await sb.from('holidays').insert({
                    company_id: state.company.id,
                    name: String(fd.get('name') || '').trim(),
                    holiday_date: String(fd.get('holiday_date') || ''),
                    recurrence: String(fd.get('recurrence') || 'Anual'),
                    is_extra_day: tab === 'extra-days' ? 1 : 0
                });
                setFlash('success', 'Registo adicionado.');
                renderSettings(root, tab);
            });
        }
        root.querySelectorAll('[data-del-hol]').forEach((b) => b.addEventListener('click', async () => {
            await sb.from('holidays').delete().eq('id', Number(b.getAttribute('data-del-hol'))).eq('company_id', state.company.id);
            setFlash('success', 'Registo removido.');
            renderSettings(root, tab);
        }));
        const aForm = document.getElementById('cfg-abs-form');
        if (aForm) {
            aForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(aForm);
                await sb.from('absence_types').insert({
                    company_id: state.company.id,
                    name: String(fd.get('name') || '').trim(),
                    days_limit: fd.get('days_limit') !== '' ? Number(fd.get('days_limit')) : null,
                    is_paid: Number(fd.get('is_paid') || 1)
                });
                setFlash('success', 'Tipo de ausência criado.');
                renderSettings(root, 'absences');
            });
        }
        root.querySelectorAll('[data-del-abstype]').forEach((b) => b.addEventListener('click', async () => {
            await sb.from('absence_types').delete().eq('id', Number(b.getAttribute('data-del-abstype'))).eq('company_id', state.company.id);
            setFlash('success', 'Tipo removido.');
            renderSettings(root, 'absences');
        }));
        root.querySelectorAll('.cfg-rem-form').forEach((f) => f.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(f);
            await sb.from('company_reminders').update({
                days_before: Math.max(1, Number(fd.get('days_before') || 30)),
                is_active: fd.get('is_active') ? 1 : 0
            }).eq('id', Number(f.getAttribute('data-rem-id'))).eq('company_id', state.company.id);
            setFlash('success', 'Alerta atualizado.');
            renderSettings(root, 'reminders');
        }));
    }

    async function renderAccount(root, sub) {
        if (!allows('billing.manage')) { showDenied(root); return; }
        const tab = sub || 'billing';
        const [{ data: plans }, { data: invoices }] = await Promise.all([
            sb.from('plans').select('*').eq('is_active', 1).order('price_monthly'),
            sb.from('invoices').select('*, plans(name)').eq('company_id', state.company.id).order('id', { ascending: false })
        ]);
        const c = state.company;
        const tabsHtml = `
            <div class="nx-subtabs">
                <div class="nx-container nx-subtabs-inner">
                    <a class="nx-subtab ${tab === 'billing' ? 'active' : ''}" href="#/company/account">Dados de Faturação</a>
                    <a class="nx-subtab ${tab === 'subscription' ? 'active' : ''}" href="#/company/account/subscription">Subscrição</a>
                    <a class="nx-subtab ${tab === 'invoices' ? 'active' : ''}" href="#/company/account/invoices">Minhas Faturas</a>
                </div>
            </div>`;
        let body = '';
        if (tab === 'subscription') {
            body = `
                <div class="nx-card" style="text-align:center;padding:36px 24px;">
                    <h2 style="font-weight:400;margin-top:0;">${c.subscription_status === 'trial' ? 'A sua conta está em período experimental' : 'Subscrição: ' + esc(c.plan_name)}</h2>
                    <p style="color:var(--color-text-secondary);">Estado: <strong>${esc(String(c.subscription_status).toUpperCase())}</strong> • Colaboradores ativos: <strong>${Number(c.active_employees_count)} / ${Number(c.max_employees)}</strong></p>
                    <form id="upgrade-plan-form" style="display:inline-flex;gap:10px;align-items:center;margin-top:12px;flex-wrap:wrap;justify-content:center;">
                        <select class="nx-select" name="plan_id" style="width:auto;">
                            ${(plans || []).map((p) => `<option value="${p.id}" ${Number(p.id) === Number(c.plan_id) ? 'selected' : ''}>${esc(p.name)} (${fmtMoney(p.price_monthly)}/mês • ${Number(p.max_employees)} colab.)</option>`).join('')}
                        </select>
                        <button type="submit" class="nx-btn nx-btn-amber">Atualizar Plano</button>
                    </form>
                </div>`;
        } else if (tab === 'invoices') {
            body = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Minhas Faturas</h2></div>
                    <table class="nx-table">
                        <thead><tr><th>Fatura</th><th>Plano</th><th>Valor</th><th>Estado</th><th>Emitida em</th></tr></thead>
                        <tbody>${(invoices || []).map((inv) => `<tr><td>${esc(inv.invoice_number)}</td><td>${esc(inv.plans ? inv.plans.name : '-')}</td><td>${fmtMoney(inv.amount)}</td><td><span class="nx-badge nx-badge-success">${esc(inv.status)}</span></td><td>${esc(String(inv.issued_at).slice(0, 10))}</td></tr>`).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--color-text-muted);">Sem faturas emitidas.</td></tr>'}</tbody>
                    </table>
                </div>`;
        } else {
            body = `
                <div class="nx-card">
                    <div class="nx-card-head"><h2 class="nx-card-title">Dados de Faturação</h2></div>
                    <form id="billing-form">
                        <div class="nx-form-grid">
                            <div class="nx-field"><label>Empresa *</label><input class="nx-input" name="name" value="${esc(c.name)}" required></div>
                            <div class="nx-field"><label>NIF/NIPC</label><input class="nx-input" name="tax_id" value="${esc(c.tax_id)}"></div>
                            <div class="nx-field"><label>Email</label><input class="nx-input" type="email" name="billing_email" value="${esc(c.billing_email)}"></div>
                            <div class="nx-field"><label>Morada</label><input class="nx-input" name="billing_address" value="${esc(c.billing_address)}"></div>
                            <div class="nx-field"><label>País</label><input class="nx-input" name="country" value="${esc(c.country || 'Portugal')}"></div>
                        </div>
                        <button type="submit" class="nx-btn nx-btn-amber">Guardar Dados</button>
                    </form>
                </div>`;
        }
        root.innerHTML = `<section class="nx-hero"><div class="nx-container"><div class="nx-hero-top"><h1>Conta</h1></div></div>${tabsHtml}</section><main class="nx-main"><div class="nx-container">${consumeFlashHtml()}${body}</div></main>`;
        const uForm = document.getElementById('upgrade-plan-form');
        if (uForm) {
            uForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                await sb.rpc('upgrade_company_plan', { p_plan_id: Number(new FormData(uForm).get('plan_id')) });
                await loadWorkspace();
                setFlash('success', 'Plano atualizado com sucesso.');
                renderAccount(root, 'subscription');
            });
        }
        const bForm = document.getElementById('billing-form');
        if (bForm) {
            bForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(bForm);
                await sb.rpc('update_company_billing', {
                    p_name: String(fd.get('name') || ''),
                    p_tax_id: String(fd.get('tax_id') || ''),
                    p_billing_email: String(fd.get('billing_email') || ''),
                    p_billing_address: String(fd.get('billing_address') || ''),
                    p_country: String(fd.get('country') || 'Portugal')
                });
                await loadWorkspace();
                setFlash('success', 'Dados de faturação guardados.');
                renderAccount(root, 'billing');
            });
        }
    }

    async function renderSecurity(root) {
        if (!allows('company.manage')) { showDenied(root); return; }
        const [{ data: sessions }, { data: logs }] = await Promise.all([
            sb.from('user_sessions').select('*').eq('user_id', state.user.id).order('id', { ascending: false }).limit(10),
            sb.from('audit_logs').select('*').eq('company_id', state.company.id).order('id', { ascending: false }).limit(40)
        ]);
        root.innerHTML = `
            <section class="nx-hero"><div class="nx-container"><div class="nx-hero-top"><h1>Segurança &amp; Acesso Único</h1></div></div></section>
            <main class="nx-main">
                <div class="nx-container">
                    <div class="nx-card">
                        <div class="nx-card-head"><h2 class="nx-card-title">Histórico de Sessão Única (Utilizador Atual)</h2></div>
                        <table class="nx-table">
                            <thead><tr><th>Dispositivo / User-Agent</th><th>Iniciada em</th><th>Última atividade</th><th>Estado</th></tr></thead>
                            <tbody>${(sessions || []).map((s) => `
                                <tr>
                                    <td style="max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${esc(s.user_agent)}</td>
                                    <td>${esc(String(s.created_at).slice(0, 19).replace('T', ' '))}</td>
                                    <td>${esc(String(s.last_seen_at).slice(0, 19).replace('T', ' '))}</td>
                                    <td>${!s.revoked_at ? '<span class="nx-badge nx-badge-success">Sessão Única Ativa</span>' : `<span class="nx-badge nx-badge-muted">Revogada (${esc(s.revoke_reason)})</span>`}</td>
                                </tr>`).join('')}</tbody>
                        </table>
                    </div>
                    <div class="nx-card">
                        <div class="nx-card-head"><h2 class="nx-card-title">Auditoria de Segurança da Empresa</h2></div>
                        <table class="nx-table">
                            <thead><tr><th>Data</th><th>Evento</th><th>Descrição</th></tr></thead>
                            <tbody>${(logs || []).map((l) => `<tr><td>${esc(String(l.created_at).slice(0, 19).replace('T', ' '))}</td><td><code>${esc(l.event_type)}</code></td><td>${esc(l.description)}</td></tr>`).join('')}</tbody>
                        </table>
                    </div>
                </div>
            </main>`;
    }

    // ==================== PORTAL DE VENDAS (MULTI-EMPRESA) ====================
    async function renderVendorPortal(root) {
        if (!allows('vendor.sell')) { showDenied(root); return; }
        const isOwner = state.user.role === 'platform_owner';
        const [{ data: plans }, { data: companies }, { data: vendors }] = await Promise.all([
            sb.from('plans').select('*').eq('is_active', 1).order('price_monthly'),
            sb.from('companies').select('*, plans(name, price_monthly, max_employees)').order('id', { ascending: false }),
            isOwner ? sb.from('users').select('id, name, email, role, can_sell_companies, is_active').order('id') : Promise.resolve({ data: [] })
        ]);

        root.innerHTML = `
            <section class="nx-hero">
                <div class="nx-container">
                    <div class="nx-hero-top">
                        <h1>Portal de Vendas &amp; Empresas Clientes</h1>
                        <div class="nx-hero-actions">
                            <button type="button" class="nx-btn nx-btn-amber" data-toggle-target="sell-comp-box">Vender / Criar Empresa</button>
                            ${isOwner ? '<button type="button" class="nx-btn nx-btn-white" data-toggle-target="new-vend-box">Novo Vendedor</button>' : ''}
                        </div>
                    </div>
                </div>
            </section>
            <main class="nx-main">
                <div class="nx-container">
                    ${consumeFlashHtml()}
                    <div id="vendor-alert"></div>
                    <div id="sell-comp-box" class="nx-card" style="display:none;">
                        <div class="nx-card-head"><h2 class="nx-card-title">Provisionar Nova Empresa Cliente</h2></div>
                        <form id="sell-comp-form">
                            <div class="nx-form-grid">
                                <div class="nx-field"><label>Nome da Empresa *</label><input class="nx-input" name="company_name" required></div>
                                <div class="nx-field"><label>NIF / NIPC</label><input class="nx-input" name="tax_id"></div>
                                <div class="nx-field"><label>Plano Comercial *</label><select class="nx-select" name="plan_id">${(plans || []).map((p) => `<option value="${p.id}">${esc(p.name)} — ${fmtMoney(p.price_monthly)}/mês</option>`).join('')}</select></div>
                                <div class="nx-field"><label>Estado Inicial</label><select class="nx-select" name="subscription_status"><option value="active">Ativo (Pago)</option><option value="trial">Teste 30 Dias</option></select></div>
                                <div class="nx-field"><label>Nome do Administrador *</label><input class="nx-input" name="admin_name" required></div>
                                <div class="nx-field"><label>Email do Administrador *</label><input class="nx-input" type="email" name="admin_email" required></div>
                                <div class="nx-field"><label>Senha Inicial (mín. 8) *</label><input class="nx-input" type="password" name="admin_password" minlength="8" required></div>
                            </div>
                            <button type="submit" class="nx-btn nx-btn-amber">Concluir Venda &amp; Provisionar Acesso</button>
                        </form>
                    </div>
                    ${isOwner ? `
                    <div id="new-vend-box" class="nx-card" style="display:none;">
                        <div class="nx-card-head"><h2 class="nx-card-title">Autorizar Novo Vendedor / Parceiro</h2></div>
                        <form id="new-vend-form" class="nx-form-grid">
                            <div class="nx-field"><label>Nome *</label><input class="nx-input" name="name" required></div>
                            <div class="nx-field"><label>Email *</label><input class="nx-input" type="email" name="email" required></div>
                            <div class="nx-field"><label>Senha (mín. 8) *</label><input class="nx-input" type="password" name="password" minlength="8" required></div>
                            <div class="nx-field" style="display:flex;align-items:flex-end;"><button type="submit" class="nx-btn nx-btn-teal">Criar Vendedor</button></div>
                        </form>
                    </div>` : ''}
                    <div class="nx-card">
                        <div class="nx-card-head"><h2 class="nx-card-title">Empresas Geridas (Isolamento de Dados de RH Preservar-Privacidade)</h2></div>
                        <table class="nx-table">
                            <thead><tr><th>Empresa</th><th>NIF</th><th>Plano</th><th>Estado</th><th>Controlo Comercial</th></tr></thead>
                            <tbody>
                                ${(companies || []).map((c) => `
                                <tr>
                                    <td><strong>${esc(c.name)}</strong><br><small style="color:var(--color-text-muted);">${esc(c.billing_email)}</small></td>
                                    <td>${esc(c.tax_id || '-')}</td>
                                    <td>${esc(c.plans ? c.plans.name : '-')}</td>
                                    <td><span class="nx-badge ${c.subscription_status === 'active' ? 'nx-badge-success' : (c.subscription_status === 'trial' ? 'nx-badge-warn' : 'nx-badge-danger')}">${esc(c.subscription_status)}</span></td>
                                    <td>
                                        <form class="vend-access-form" data-comp-id="${c.id}" style="display:flex;gap:6px;align-items:center;">
                                            <select name="plan_id" class="nx-select" style="width:auto;padding:5px 8px;font-size:12px;">
                                                ${(plans || []).map((p) => `<option value="${p.id}" ${Number(p.id) === Number(c.plan_id) ? 'selected' : ''}>${esc(p.name)}</option>`).join('')}
                                            </select>
                                            <select name="subscription_status" class="nx-select" style="width:auto;padding:5px 8px;font-size:12px;">
                                                <option value="active" ${c.subscription_status === 'active' ? 'selected' : ''}>Ativo</option>
                                                <option value="trial" ${c.subscription_status === 'trial' ? 'selected' : ''}>Teste</option>
                                                <option value="suspended" ${c.subscription_status === 'suspended' ? 'selected' : ''}>Suspenso</option>
                                                <option value="expired" ${c.subscription_status === 'expired' ? 'selected' : ''}>Expirado</option>
                                            </select>
                                            <button type="submit" class="nx-btn nx-btn-teal nx-btn-sm">Aplicar</button>
                                        </form>
                                    </td>
                                </tr>`).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--color-text-muted);">Sem empresas registadas.</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                    ${isOwner && (vendors || []).length ? `
                    <div class="nx-card">
                        <div class="nx-card-head"><h2 class="nx-card-title">Equipa Comercial com Permissão de Venda</h2></div>
                        <table class="nx-table">
                            <thead><tr><th>Nome</th><th>Email</th><th>Papel</th><th>Permissão</th></tr></thead>
                            <tbody>${vendors.map((v) => `
                                <tr>
                                    <td>${esc(v.name)}</td>
                                    <td>${esc(v.email)}</td>
                                    <td>${esc(v.role)}</td>
                                    <td>${v.role === 'vendor' ? `
                                        <form class="toggle-vend-form" data-vid="${v.id}" style="display:flex;gap:10px;align-items:center;">
                                            <label><input type="checkbox" name="can_sell_companies" ${Number(v.can_sell_companies) ? 'checked' : ''}> Pode Vender</label>
                                            <label><input type="checkbox" name="is_active" ${Number(v.is_active) ? 'checked' : ''}> Ativo</label>
                                            <button type="submit" class="nx-btn nx-btn-outline nx-btn-sm">Guardar</button>
                                        </form>` : '<span class="nx-badge nx-badge-success">Global</span>'}
                                    </td>
                                </tr>`).join('')}</tbody>
                        </table>
                    </div>` : ''}
                </div>
            </main>`;
        bindToggles(root);
        const alertEl = document.getElementById('vendor-alert');

        document.getElementById('sell-comp-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const email = String(fd.get('admin_email') || '').trim().toLowerCase();
            const pwd = String(fd.get('admin_password') || '');
            const eph = core.createEphemeralClient();
            const { data: su, error: suErr } = await eph.auth.signUp({ email, password: pwd, options: { emailRedirectTo: global.location.origin + '/login/' } });
            if (suErr || !su.user) {
                core.renderAlert(alertEl, 'danger', core.friendlyError(suErr, 'Não foi possível criar a conta do administrador.'));
                return;
            }
            const { error } = await sb.rpc('vendor_provision_company', {
                p_company_name: String(fd.get('company_name') || '').trim(),
                p_tax_id: String(fd.get('tax_id') || '').trim() || null,
                p_admin_name: String(fd.get('admin_name') || '').trim(),
                p_admin_email: email,
                p_admin_auth_user_id: su.user.id,
                p_plan_id: Number(fd.get('plan_id')),
                p_subscription_status: String(fd.get('subscription_status') || 'active')
            });
            if (error) {
                core.renderAlert(alertEl, 'danger', core.friendlyError(error));
                return;
            }
            setFlash('success', 'Empresa provisionada com isolamento total.');
            renderVendorPortal(root);
        });

        const nvForm = document.getElementById('new-vend-form');
        if (nvForm) {
            nvForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(nvForm);
                const email = String(fd.get('email') || '').trim().toLowerCase();
                const pwd = String(fd.get('password') || '');
                const eph = core.createEphemeralClient();
                const { data: su, error: suErr } = await eph.auth.signUp({ email, password: pwd, options: { emailRedirectTo: global.location.origin + '/login/' } });
                if (suErr || !su.user) {
                    core.renderAlert(alertEl, 'danger', core.friendlyError(suErr));
                    return;
                }
                const { error } = await sb.rpc('owner_create_vendor', {
                    p_auth_user_id: su.user.id,
                    p_name: String(fd.get('name') || '').trim(),
                    p_email: email
                });
                if (error) {
                    core.renderAlert(alertEl, 'danger', core.friendlyError(error));
                    return;
                }
                setFlash('success', 'Vendedor criado com permissão de venda.');
                renderVendorPortal(root);
            });
        }

        root.querySelectorAll('.vend-access-form').forEach((f) => f.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(f);
            await sb.rpc('vendor_update_company_access', {
                p_company_id: Number(f.getAttribute('data-comp-id')),
                p_plan_id: Number(fd.get('plan_id')),
                p_status: String(fd.get('subscription_status'))
            });
            setFlash('success', 'Permissão de acesso da empresa atualizada.');
            renderVendorPortal(root);
        }));

        root.querySelectorAll('.toggle-vend-form').forEach((f) => f.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(f);
            await sb.rpc('owner_toggle_vendor', {
                p_user_id: Number(f.getAttribute('data-vid')),
                p_can_sell: fd.get('can_sell_companies') ? 1 : 0,
                p_is_active: fd.get('is_active') ? 1 : 0
            });
            setFlash('success', 'Permissão do vendedor atualizada.');
            renderVendorPortal(root);
        }));
    }

    // ==================== ROTEADOR SPA ====================
    async function dispatch() {
        const root = document.getElementById('app-root');
        const check = await core.validateSingleSession();
        if (!check || !check.valid) {
            if (check && check.reason === 'session_replaced') {
                await core.signOutClean('session_replaced');
            }
            redirectToLogin((check && check.reason) || 'unauthenticated');
            return;
        }

        let rawHash = (global.location.hash || '').replace(/^#/, '');
        if (!rawHash || rawHash === '/') {
            rawHash = hasCompany() ? '/employees/list' : '/vendor/companies';
            global.location.hash = '#' + rawHash;
        }

        const [pathPart, queryPart] = rawHash.split('?');
        const query = new URLSearchParams(queryPart || '');
        renderTopbar(pathPart);

        // Guard de subscrição suspensa/expirada
        if (hasCompany() && !isCompanyActive() && !pathPart.startsWith('/company/account')) {
            setFlash('danger', 'A subscrição da sua empresa encontra-se suspensa ou expirada. Regularize a conta ou contacte o seu vendedor.');
            global.location.hash = '#/company/account/subscription';
            return;
        }

        if (!hasCompany() && !pathPart.startsWith('/vendor')) {
            global.location.hash = '#/vendor/companies';
            return;
        }

        try {
            if (pathPart === '/employees/list') await renderEmployees(root);
            else if (pathPart.startsWith('/employees/profile/')) await renderEmployeeProfile(root, Number(pathPart.split('/')[3]), query.get('tab') || 'personal');
            else if (pathPart === '/teams/list') await renderTeams(root);
            else if (pathPart === '/days-off') await renderAbsences(root);
            else if (pathPart === '/days-off/map') await renderAnnualMap(root);
            else if (pathPart === '/expenses') await renderExpenses(root);
            else if (pathPart.startsWith('/reports/')) await renderReports(root, pathPart.split('/')[2]);
            else if (pathPart === '/company/messages') await renderMessages(root);
            else if (pathPart.startsWith('/company/settings/')) await renderSettings(root, pathPart.split('/')[3]);
            else if (pathPart === '/company/account') await renderAccount(root, 'billing');
            else if (pathPart.startsWith('/company/account/')) await renderAccount(root, pathPart.split('/')[3]);
            else if (pathPart === '/company/security') await renderSecurity(root);
            else if (pathPart.startsWith('/vendor/')) await renderVendorPortal(root);
            else await renderEmployees(root);
        } catch (err) {
            root.innerHTML = `<div class="nx-container" style="padding:48px 24px;"><div class="nx-alert nx-alert-danger">${esc(core.friendlyError(err))}</div></div>`;
        }
    }

    document.addEventListener('DOMContentLoaded', async () => {
        const storedFlash = global.sessionStorage.getItem('nexohr_flash');
        if (storedFlash) {
            try {
                state.flash = JSON.parse(storedFlash);
            } catch (_) {}
            global.sessionStorage.removeItem('nexohr_flash');
        }

        try {
            const check = await core.validateSingleSession();
            if (!check || !check.valid) {
                redirectToLogin((check && check.reason) || 'unauthenticated');
                return;
            }
            await loadWorkspace();
            await dispatch();

            global.addEventListener('hashchange', dispatch);
            state.sessionTimer = setInterval(async () => {
                const res = await core.validateSingleSession();
                if (!res || !res.valid) {
                    if (res && res.reason === 'session_replaced') {
                        await core.signOutClean('session_replaced');
                    }
                    redirectToLogin((res && res.reason) || 'session_replaced');
                }
            }, 45000);
        } catch (_) {
            redirectToLogin('unauthenticated');
        }
    });
})(window);
