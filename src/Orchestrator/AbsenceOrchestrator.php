<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\PermissionPolicy;
use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AbsenceRepository;
use App\Repository\AuditRepository;
use App\Repository\EmployeeRepository;
use App\Repository\SettingsRepository;

final class AbsenceOrchestrator
{
    public function __construct(
        private readonly AbsenceRepository $absences,
        private readonly EmployeeRepository $employees,
        private readonly SettingsRepository $settings,
        private readonly AuditRepository $audit
    ) {}

    public function index(): void
    {
        $companyId = (int) SessionManager::companyId();
        $search = trim((string) ($_GET['q'] ?? ''));
        $typeId = trim((string) ($_GET['type'] ?? ''));
        $viewMode = in_array($_GET['view'] ?? '', ['list', 'timeline', 'calendar'], true) ? (string) $_GET['view'] : 'list';

        View::render('absences/index', [
            'title' => 'Ausências',
            'absences' => $this->absences->listByCompany($companyId, $search, $typeId),
            'types' => $this->settings->getAbsenceTypes($companyId),
            'employees' => $this->employees->listByCompany($companyId),
            'search' => $search,
            'typeId' => $typeId,
            'viewMode' => $viewMode,
        ]);
    }

    public function create(): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];

        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        if (!PermissionPolicy::allows($user, 'absences.approve')) {
            $own = $this->employees->findByUserId($companyId, (int) $user['id']);
            $employeeId = $own ? (int) $own['id'] : 0;
        }

        $typeId = (int) ($_POST['absence_type_id'] ?? 0);
        $start = (string) ($_POST['start_date'] ?? '');
        $end = (string) ($_POST['end_date'] ?? '');
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($employeeId <= 0 || $typeId <= 0 || $start === '' || $end === '' || $end < $start) {
            flash_set('danger', 'Datas ou dados inválidos para marcação de ausência.');
            redirect('/days-off');
        }

        $days = $this->calculateWorkingDays($companyId, $start, $end);
        $this->absences->create($companyId, $employeeId, $typeId, $start, $end, $days, $notes);
        $this->audit->log($companyId, (int) $user['id'], 'absence.requested', "Ausência solicitada ({$start} a {$end}, {$days} dia(s))");
        flash_set('success', "Ausência registada ({$days} dia(s) contabilizado(s)).");
        redirect('/days-off');
    }

    public function decide(array $params): void
    {
        $user = SessionManager::user();
        $companyId = (int) $user['company_id'];
        $id = (int) ($params['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');

        $this->absences->updateStatus($companyId, $id, $status, (int) $user['id']);
        $this->audit->log($companyId, (int) $user['id'], 'absence.decided', "Ausência #{$id} marcada como {$status}");
        flash_set('success', 'Estado da ausência atualizado.');
        redirect('/days-off');
    }

    public function annualMap(): void
    {
        $companyId = (int) SessionManager::companyId();
        $year = (int) ($_GET['year'] ?? date('Y'));
        View::render('absences/map', [
            'title' => "Mapa de Férias Anual {$year}",
            'year' => $year,
            'balances' => $this->absences->annualVacationBalance($companyId, $year),
        ]);
    }

    private function calculateWorkingDays(int $companyId, string $start, string $end): float
    {
        $cfg = $this->settings->getGeneral($companyId);
        $workDays = [
            1 => (int) $cfg['work_mon'] === 1,
            2 => (int) $cfg['work_tue'] === 1,
            3 => (int) $cfg['work_wed'] === 1,
            4 => (int) $cfg['work_thu'] === 1,
            5 => (int) $cfg['work_fri'] === 1,
            6 => (int) $cfg['work_sat'] === 1,
            7 => (int) $cfg['work_sun'] === 1,
        ];

        $holidayDates = [];
        if ((int) $cfg['holidays_as_working_days'] === 0) {
            foreach ($this->settings->getHolidays($companyId, false) as $h) {
                $holidayDates[] = (string) $h['holiday_date'];
            }
        }

        $count = 0;
        $cursor = new \DateTimeImmutable($start);
        $endDt = new \DateTimeImmutable($end);
        while ($cursor <= $endDt) {
            $isoDay = (int) $cursor->format('N');
            $isoDate = $cursor->format('Y-m-d');
            if (($workDays[$isoDay] ?? false) && !in_array($isoDate, $holidayDates, true)) {
                $count++;
            }
            $cursor = $cursor->modify('+1 day');
        }

        return (float) max(1, $count);
    }
}
