# Design — configuracoes-da-empresa

- `SettingsOrchestrator` centraliza as 6 sub-abas de `/company/settings/*` mais `/company/messages`, todas filtradas por `company_id` da sessão e protegidas por `PermissionPolicy('settings.manage')`.
