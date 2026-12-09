(function (global) {
    'use strict';

    // Ligação automática de produção (apenas URL público e Publishable Key; segurança garantida por RLS no Supabase)
    const SUPABASE_URL = 'https://onwwrerrweltcronnzlz.supabase.co';
    const SUPABASE_KEY = 'sb_publishable_idG_ChcEG51_NWK56TSTig_oXsjQdt6';
    const SESSION_TOKEN_KEY = 'nexohr_single_session_token';
    const SESSION_ACTIVITY_KEY = 'nexohr_last_activity_ms';
    const SESSION_TTL_MS = 3600 * 1000;

    let clientInstance = null;

    function getClient() {
        if (!clientInstance) {
            clientInstance = global.supabase.createClient(SUPABASE_URL, SUPABASE_KEY, {
                auth: {
                    persistSession: true,
                    autoRefreshToken: true,
                    detectSessionInUrl: true,
                    storageKey: 'nexohr-auth-session'
                }
            });
        }
        return clientInstance;
    }

    function createEphemeralClient() {
        return global.supabase.createClient(SUPABASE_URL, SUPABASE_KEY, {
            auth: {
                persistSession: false,
                autoRefreshToken: false,
                detectSessionInUrl: false
            }
        });
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatMoney(amount) {
        const num = Number(amount || 0);
        return num.toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
    }

    function generateRandomHex(bytesLen) {
        const arr = new Uint8Array(bytesLen || 32);
        global.crypto.getRandomValues(arr);
        return Array.from(arr, (b) => b.toString(16).padStart(2, '0')).join('');
    }

    async function sha256Hex(text) {
        const enc = new TextEncoder().encode(String(text));
        const buf = await global.crypto.subtle.digest('SHA-256', enc);
        return Array.from(new Uint8Array(buf), (b) => b.toString(16).padStart(2, '0')).join('');
    }

    function getStoredToken() {
        return global.localStorage.getItem(SESSION_TOKEN_KEY) || '';
    }

    function setStoredToken(token) {
        global.localStorage.setItem(SESSION_TOKEN_KEY, token);
        global.localStorage.setItem(SESSION_ACTIVITY_KEY, String(Date.now()));
    }

    function clearStoredToken() {
        global.localStorage.removeItem(SESSION_TOKEN_KEY);
        global.localStorage.removeItem(SESSION_ACTIVITY_KEY);
    }

    function touchActivity() {
        global.localStorage.setItem(SESSION_ACTIVITY_KEY, String(Date.now()));
    }

    function isLocallyExpired() {
        const last = Number(global.localStorage.getItem(SESSION_ACTIVITY_KEY) || '0');
        return last > 0 && (Date.now() - last) > SESSION_TTL_MS;
    }

    async function establishSingleSession() {
        const sb = getClient();
        let rawToken = getStoredToken();
        if (!rawToken) {
            rawToken = generateRandomHex(32);
            setStoredToken(rawToken);
        }
        const tokenHash = await sha256Hex(rawToken);
        const ua = (global.navigator && global.navigator.userAgent) ? global.navigator.userAgent.slice(0, 255) : 'browser';
        const { data, error } = await sb.rpc('establish_single_session', {
            p_token_hash: tokenHash,
            p_user_agent: ua
        });
        if (error) {
            throw error;
        }
        touchActivity();
        return data;
    }

    async function validateSingleSession() {
        const sb = getClient();
        const { data: sessionData } = await sb.auth.getSession();
        if (!sessionData || !sessionData.session) {
            return { valid: false, reason: 'unauthenticated' };
        }
        if (isLocallyExpired()) {
            await signOutClean('expired');
            return { valid: false, reason: 'session_expired' };
        }
        const rawToken = getStoredToken();
        if (!rawToken) {
            return { valid: false, reason: 'unauthenticated' };
        }
        const tokenHash = await sha256Hex(rawToken);
        const { data, error } = await sb.rpc('validate_single_session', { p_token_hash: tokenHash });
        if (error || !data) {
            return { valid: false, reason: 'unauthenticated' };
        }
        if (data.valid) {
            touchActivity();
        }
        return data;
    }

    async function signOutClean(reason) {
        const sb = getClient();
        try {
            const rawToken = getStoredToken();
            if (rawToken) {
                const tokenHash = await sha256Hex(rawToken);
                await sb.rpc('revoke_current_session', {
                    p_token_hash: tokenHash,
                    p_reason: reason || 'logout'
                });
            }
        } catch (_) {
            // Silencioso em produção
        }
        clearStoredToken();
        try {
            await sb.auth.signOut();
        } catch (_) {
            // Silencioso
        }
    }

    function friendlyError(err, fallbackMsg) {
        const msg = String((err && err.message) || '');
        if (/Invalid login credentials/i.test(msg)) {
            return 'Credenciais inválidas. Verifique o email e a palavra-passe.';
        }
        if (/Email not confirmed/i.test(msg)) {
            return 'Confirme o seu email através da ligação enviada para a sua caixa de entrada antes de entrar.';
        }
        if (/User already registered/i.test(msg)) {
            return 'Já existe uma conta registada com este endereço de email.';
        }
        if (/Limite de colaboradores/i.test(msg) || /Sem permissão/i.test(msg) || /Informe /i.test(msg)) {
            return msg;
        }
        return fallbackMsg || 'Não foi possível concluir a operação neste momento. Tente novamente.';
    }

    function renderAlert(container, type, message) {
        if (!container) return;
        if (!message) {
            container.innerHTML = '';
            return;
        }
        container.innerHTML = '<div class="nx-alert nx-alert-' + escapeHtml(type) + '">' + escapeHtml(message) + '</div>';
    }

    global.NexoCore = {
        getClient,
        createEphemeralClient,
        escapeHtml,
        formatMoney,
        establishSingleSession,
        validateSingleSession,
        signOutClean,
        friendlyError,
        renderAlert,
        clearStoredToken,
        touchActivity
    };
})(window);
