(function (global) {
    'use strict';

    const CONSENT_KEY = 'nexohr_cookie_consent_v1';

    function readConsent() {
        try {
            const raw = global.localStorage.getItem(CONSENT_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (_) {
            return null;
        }
    }

    function applyConsentMode(consent) {
        if (typeof global.gtag === 'function') {
            global.gtag('consent', 'update', {
                analytics_storage: consent && consent.analytics ? 'granted' : 'denied',
                ad_storage: consent && consent.marketing ? 'granted' : 'denied',
                ad_user_data: consent && consent.marketing ? 'granted' : 'denied',
                ad_personalization: consent && consent.marketing ? 'granted' : 'denied'
            });
        }
    }

    function saveConsent(analytics, marketing) {
        const record = {
            necessary: true,
            analytics: Boolean(analytics),
            marketing: Boolean(marketing),
            updatedAt: new Date().toISOString()
        };
        try {
            global.localStorage.setItem(CONSENT_KEY, JSON.stringify(record));
        } catch (_) {}
        applyConsentMode(record);
        hideBanner();
        return record;
    }

    function hideBanner() {
        const el = document.getElementById('nx-cookie-banner');
        if (el) el.remove();
        const modal = document.getElementById('nx-cookie-modal');
        if (modal) modal.remove();
    }

    function openPreferencesModal() {
        hideBanner();
        const current = readConsent() || { analytics: false, marketing: false };
        const modal = document.createElement('div');
        modal.id = 'nx-cookie-modal';
        modal.className = 'nx-consent-backdrop';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', 'Preferências de Privacidade e Cookies');
        modal.innerHTML = `
            <div class="nx-consent-modal">
                <h2 style="margin:0 0 8px;font-size:19px;color:var(--color-primary-deep);">Preferências de Privacidade (RGPD)</h2>
                <p style="margin:0 0 16px;font-size:13px;color:var(--color-text-secondary);line-height:1.55;">
                    Utilizamos apenas armazenamento técnico essencial para autenticação segura e sessão única. Os cookies opcionais permanecem desativados por defeito até à sua autorização expressa. Saiba mais na <a href="/cookies/">Política de Cookies</a> e <a href="/privacidade/">Política de Privacidade</a>.
                </p>
                <div class="nx-consent-option">
                    <div>
                        <strong>Estritamente Necessários</strong>
                        <p>Sessão autenticada, segurança e registo desta escolha de privacidade. Sempre ativo.</p>
                    </div>
                    <span class="nx-badge nx-badge-success">Sempre Ativo</span>
                </div>
                <label class="nx-consent-option" style="cursor:pointer;">
                    <div>
                        <strong>Estatística e Desempenho</strong>
                        <p>Ajuda a medir páginas visitadas de forma agregada (desativado por defeito).</p>
                    </div>
                    <input type="checkbox" id="nx-consent-analytics" ${current.analytics ? 'checked' : ''}>
                </label>
                <label class="nx-consent-option" style="cursor:pointer;">
                    <div>
                        <strong>Marketing e Personalização</strong>
                        <p>Partilha de campanhas ou anúncios relevantes (atualmente não utilizado; desativado por defeito).</p>
                    </div>
                    <input type="checkbox" id="nx-consent-marketing" ${current.marketing ? 'checked' : ''}>
                </label>
                <div class="nx-consent-actions" style="margin-top:18px;">
                    <button type="button" id="nx-modal-reject" class="nx-btn nx-btn-outline">Rejeitar Opcionais</button>
                    <button type="button" id="nx-modal-save" class="nx-btn nx-btn-teal">Guardar Preferências</button>
                    <button type="button" id="nx-modal-accept" class="nx-btn nx-btn-amber">Aceitar Todos</button>
                </div>
            </div>`;
        document.body.appendChild(modal);

        document.getElementById('nx-modal-reject').addEventListener('click', () => saveConsent(false, false));
        document.getElementById('nx-modal-accept').addEventListener('click', () => saveConsent(true, true));
        document.getElementById('nx-modal-save').addEventListener('click', () => {
            saveConsent(
                document.getElementById('nx-consent-analytics').checked,
                document.getElementById('nx-consent-marketing').checked
            );
        });
    }

    function showBanner() {
        if (document.getElementById('nx-cookie-banner')) return;
        const banner = document.createElement('aside');
        banner.id = 'nx-cookie-banner';
        banner.className = 'nx-consent-banner';
        banner.setAttribute('aria-label', 'Aviso de Cookies e Privacidade');
        banner.innerHTML = `
            <div class="nx-consent-banner-inner">
                <div style="flex:1;min-width:240px;">
                    <strong style="display:block;margin-bottom:4px;color:var(--color-primary-deep);">Privacidade &amp; Cookies (RGPD / UE)</strong>
                    <p style="margin:0;font-size:13px;color:var(--color-text-secondary);line-height:1.5;">
                        O NexoHR utiliza armazenamento estritamente necessário para funcionamento seguro da plataforma. Não ativamos rastreamento opcional sem o seu consentimento prévio. Consulte a <a href="/privacidade/">Política de Privacidade</a> e a <a href="/cookies/">Política de Cookies</a>.
                    </p>
                </div>
                <div class="nx-consent-actions">
                    <button type="button" id="nx-banner-prefs" class="nx-btn nx-btn-outline nx-btn-sm">Personalizar</button>
                    <button type="button" id="nx-banner-reject" class="nx-btn nx-btn-outline nx-btn-sm">Rejeitar Opcionais</button>
                    <button type="button" id="nx-banner-accept" class="nx-btn nx-btn-amber nx-btn-sm">Aceitar Todos</button>
                </div>
            </div>`;
        document.body.appendChild(banner);

        document.getElementById('nx-banner-prefs').addEventListener('click', openPreferencesModal);
        document.getElementById('nx-banner-reject').addEventListener('click', () => saveConsent(false, false));
        document.getElementById('nx-banner-accept').addEventListener('click', () => saveConsent(true, true));
    }

    document.addEventListener('DOMContentLoaded', () => {
        const existing = readConsent();
        applyConsentMode(existing);
        if (!existing) {
            showBanner();
        }
        document.querySelectorAll('[data-open-cookie-prefs]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                openPreferencesModal();
            });
        });
    });

    global.NexoConsent = {
        get: readConsent,
        openPreferences: openPreferencesModal
    };
})(window);
