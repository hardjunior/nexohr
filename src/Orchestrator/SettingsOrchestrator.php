<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AuditRepository;
use App\Repository\SettingsRepository;

final class SettingsOrchestrator
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AuditRepository $audit
    ) {}

    public function general(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/settings/general', [
            'title' => 'Configurações — Gerais',
            'tab' => 'general',
            'settings' => $this->settings->getGeneral($companyId),
        ]);
    }

    public function saveGeneral(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $current = $this->settings->getGeneral($companyId);

        $section = (string) ($_POST['section'] ?? 'all');
        $payload = [
            'predefined_filters_active' => $current['predefined_filters_active'],
            'menu_personal_info' => $current['menu_personal_info'],
            'menu_expenses' => $current['menu_expenses'],
            'menu_documents' => $current['menu_documents'],
            'km_price' => $current['km_price'],
        ];

        if ($section === 'filters' || $section === 'all') {
            $payload['predefined_filters_active'] = isset($_POST['predefined_filters_active']) ? 1 : 0;
        }
        if ($section === 'menus' || $section === 'all') {
            $payload['menu_personal_info'] = isset($_POST['menu_personal_info']) ? 1 : 0;
            $payload['menu_expenses'] = isset($_POST['menu_expenses']) ? 1 : 0;
            $payload['menu_documents'] = isset($_POST['menu_documents']) ? 1 : 0;
        }
        if ($section === 'km' || $section === 'all') {
            $km = str_replace(',', '.', (string) ($_POST['km_price'] ?? '0.36'));
            $payload['km_price'] = max(0.01, (float) $km);
        }

        $this->settings->updateGeneralToggles($companyId, $payload);
        $this->audit->log($companyId, (int) $user['id'], 'settings.general_updated', "Secção '{$section}' atualizada");
        flash_set('success', 'Configurações gerais atualizadas.');
        redirect('/company/settings/general');
    }

    public function workingDays(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/settings/working_days', [
            'title' => 'Configurações — Dias de Trabalho',
            'tab' => 'working-days',
            'settings' => $this->settings->getGeneral($companyId),
        ]);
    }

    public function saveWorkingDays(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $this->settings->updateWorkingDays($companyId, [
            'work_mon' => isset($_POST['work_mon']) ? 1 : 0,
            'work_tue' => isset($_POST['work_tue']) ? 1 : 0,
            'work_wed' => isset($_POST['work_wed']) ? 1 : 0,
            'work_thu' => isset($_POST['work_thu']) ? 1 : 0,
            'work_fri' => isset($_POST['work_fri']) ? 1 : 0,
            'work_sat' => isset($_POST['work_sat']) ? 1 : 0,
            'work_sun' => isset($_POST['work_sun']) ? 1 : 0,
            'holidays_as_working_days' => isset($_POST['holidays_as_working_days']) ? 1 : 0,
        ]);
        $this->audit->log($companyId, (int) $user['id'], 'settings.working_days_updated', 'Dias de trabalho atualizados');
        flash_set('success', 'Dias de trabalho guardados.');
        redirect('/company/settings/working-days');
    }

    public function holidays(bool $extraDays = false): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/settings/holidays', [
            'title' => $extraDays ? 'Configurações — Dias Extra' : 'Configurações — Feriados',
            'tab' => $extraDays ? 'extra-days' : 'holidays',
            'extraDays' => $extraDays,
            'items' => $this->settings->getHolidays($companyId, $extraDays),
        ]);
    }

    public function saveHoliday(bool $extraDays = false): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $name = trim((string) ($_POST['name'] ?? ''));
        $date = trim((string) ($_POST['holiday_date'] ?? ''));
        if ($name === '' || $date === '') {
            flash_set('danger', 'Informe o nome e a data.');
            redirect($extraDays ? '/company/settings/extra-days' : '/company/settings/holidays');
        }
        $this->settings->createHoliday($companyId, [
            'name' => $name,
            'holiday_date' => $date,
            'recurrence' => trim((string) ($_POST['recurrence'] ?? 'Anual')),
            'country' => trim((string) ($_POST['country'] ?? 'Todos os países')),
            'region' => trim((string) ($_POST['region'] ?? 'Todas as regiões')),
        ], $extraDays);
        flash_set('success', $extraDays ? 'Dia extra adicionado.' : 'Feriado adicionado.');
        redirect($extraDays ? '/company/settings/extra-days' : '/company/settings/holidays');
    }

    public function deleteHoliday(array $params, bool $extraDays = false): void
    {
        $companyId = (int) SessionManager::companyId();
        $this->settings->deleteHoliday($companyId, (int) ($params['id'] ?? 0));
        flash_set('success', 'Registo removido.');
        redirect($extraDays ? '/company/settings/extra-days' : '/company/settings/holidays');
    }

    public function absences(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/settings/absences', [
            'title' => 'Configurações — Férias/Ausências',
            'tab' => 'absences',
            'types' => $this->settings->getAbsenceTypes($companyId),
        ]);
    }

    public function saveAbsenceType(): void
    {
        $companyId = (int) SessionManager::companyId();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash_set('danger', 'Informe o nome do tipo de ausência.');
            redirect('/company/settings/absences');
        }
        $this->settings->createAbsenceType($companyId, [
            'name' => $name,
            'days_limit' => trim((string) ($_POST['days_limit'] ?? '')),
            'period_unit' => in_array($_POST['period_unit'] ?? '', ['days', 'hours', 'days_or_hours'], true) ? $_POST['period_unit'] : 'days',
            'booking_mode' => ($_POST['booking_mode'] ?? '') === 'all_days' ? 'all_days' : 'working_days',
            'include_meal_allowance' => isset($_POST['include_meal_allowance']) ? 1 : 0,
            'is_paid' => isset($_POST['is_paid']) ? 1 : 0,
        ]);
        flash_set('success', 'Tipo de ausência criado.');
        redirect('/company/settings/absences');
    }

    public function deleteAbsenceType(array $params): void
    {
        $companyId = (int) SessionManager::companyId();
        $this->settings->deleteAbsenceType($companyId, (int) ($params['id'] ?? 0));
        flash_set('success', 'Tipo de ausência removido.');
        redirect('/company/settings/absences');
    }

    public function reminders(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/settings/reminders', [
            'title' => 'Configurações — Alertas',
            'tab' => 'reminders',
            'reminders' => $this->settings->getReminders($companyId),
        ]);
    }

    public function saveReminder(array $params): void
    {
        $companyId = (int) SessionManager::companyId();
        $id = (int) ($params['id'] ?? 0);
        $days = max(1, (int) ($_POST['days_before'] ?? 30));
        $active = isset($_POST['is_active']) ? 1 : 0;
        $this->settings->updateReminder($companyId, $id, $days, $active);
        flash_set('success', 'Alerta atualizado.');
        redirect('/company/settings/reminders');
    }

    public function messages(): void
    {
        $companyId = (int) SessionManager::companyId();
        View::render('company/messages', [
            'title' => 'Mensagens da Empresa',
            'messages' => $this->settings->getMessages($companyId),
        ]);
    }

    public function saveMessage(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $title = trim((string) ($_POST['title'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($title === '' || $body === '') {
            flash_set('danger', 'Informe título e mensagem.');
            redirect('/company/messages');
        }
        $this->settings->createMessage($companyId, (int) $user['id'], $title, $body);
        flash_set('success', 'Mensagem publicada para a empresa.');
        redirect('/company/messages');
    }
}
