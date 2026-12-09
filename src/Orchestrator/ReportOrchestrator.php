<?php

declare(strict_types=1);

namespace App\Orchestrator;

use App\Core\SessionManager;
use App\Core\View;
use App\Repository\AbsenceRepository;
use App\Repository\EmployeeRepository;
use App\Repository\ExpenseRepository;

final class ReportOrchestrator
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly AbsenceRepository $absences,
        private readonly ExpenseRepository $expenses
    ) {}

    public function show(string $reportType): void
    {
        $companyId = (int) SessionManager::companyId();
        $year = (int) ($_GET['year'] ?? date('Y'));
        $from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
        $to = trim((string) ($_GET['to'] ?? date('Y-m-t')));

        $rows = match ($reportType) {
            'employees-data', 'employees-update-data' => $this->employees->listByCompany($companyId),
            'annual-days-off' => $this->absences->annualVacationBalance($companyId, $year),
            'employees-days-off' => $this->absences->listByCompany($companyId),
            'expenses' => $this->expenses->listByCompany($companyId, null, $from, $to),
            default => [],
        };

        if (($_GET['export'] ?? '') === 'csv') {
            $this->exportCsv($reportType, $rows);
            return;
        }

        View::render('reports/index', [
            'title' => 'Relatórios',
            'reportType' => $reportType,
            'rows' => $rows,
            'year' => $year,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function exportCsv(string $name, array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="nexohr-' . preg_replace('/[^a-z0-9\-]/', '', $name) . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'wb');
        if ($rows !== []) {
            fputcsv($out, array_keys($rows[0]), ';');
            foreach ($rows as $row) {
                fputcsv($out, array_map(static fn($v) => (string) ($v ?? ''), $row), ';');
            }
        }
        fclose($out);
        exit;
    }
}
