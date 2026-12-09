<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class SettingsRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function getGeneral(int $companyId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM company_settings WHERE company_id = ? LIMIT 1');
        $stmt->execute([$companyId]);
        return $stmt->fetch() ?: [
            'company_id' => $companyId,
            'predefined_filters_active' => 0,
            'menu_personal_info' => 1,
            'menu_expenses' => 1,
            'menu_documents' => 1,
            'km_price' => '0.36',
            'work_mon' => 1,
            'work_tue' => 1,
            'work_wed' => 1,
            'work_thu' => 1,
            'work_fri' => 1,
            'work_sat' => 0,
            'work_sun' => 0,
            'holidays_as_working_days' => 0,
        ];
    }

    public function updateGeneralToggles(int $companyId, array $fields): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE company_settings
             SET predefined_filters_active = ?, menu_personal_info = ?, menu_expenses = ?, menu_documents = ?, km_price = ?
             WHERE company_id = ?'
        );
        $stmt->execute([
            (int) $fields['predefined_filters_active'],
            (int) $fields['menu_personal_info'],
            (int) $fields['menu_expenses'],
            (int) $fields['menu_documents'],
            number_format((float) $fields['km_price'], 2, '.', ''),
            $companyId,
        ]);
    }

    public function updateWorkingDays(int $companyId, array $days): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE company_settings
             SET work_mon = ?, work_tue = ?, work_wed = ?, work_thu = ?, work_fri = ?, work_sat = ?, work_sun = ?, holidays_as_working_days = ?
             WHERE company_id = ?'
        );
        $stmt->execute([
            (int) ($days['work_mon'] ?? 0),
            (int) ($days['work_tue'] ?? 0),
            (int) ($days['work_wed'] ?? 0),
            (int) ($days['work_thu'] ?? 0),
            (int) ($days['work_fri'] ?? 0),
            (int) ($days['work_sat'] ?? 0),
            (int) ($days['work_sun'] ?? 0),
            (int) ($days['holidays_as_working_days'] ?? 0),
            $companyId,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getReminders(int $companyId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM company_reminders WHERE company_id = ? ORDER BY id ASC');
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function updateReminder(int $companyId, int $id, int $daysBefore, int $isActive): void
    {
        $stmt = $this->pdo->prepare('UPDATE company_reminders SET days_before = ?, is_active = ? WHERE id = ? AND company_id = ?');
        $stmt->execute([$daysBefore, $isActive, $id, $companyId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getAbsenceTypes(int $companyId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM absence_types WHERE company_id = ? ORDER BY id ASC');
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function createAbsenceType(int $companyId, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO absence_types (company_id, name, days_limit, period_unit, booking_mode, include_meal_allowance, is_paid)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $companyId,
            $data['name'],
            $data['days_limit'] !== '' ? (int) $data['days_limit'] : null,
            $data['period_unit'],
            $data['booking_mode'],
            (int) $data['include_meal_allowance'],
            (int) $data['is_paid'],
        ]);
    }

    public function deleteAbsenceType(int $companyId, int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM absence_types WHERE id = ? AND company_id = ?');
        $stmt->execute([$id, $companyId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getHolidays(int $companyId, bool $extraDays): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM holidays WHERE company_id = ? AND is_extra_day = ? ORDER BY holiday_date ASC');
        $stmt->execute([$companyId, $extraDays ? 1 : 0]);
        return $stmt->fetchAll();
    }

    public function createHoliday(int $companyId, array $data, bool $extraDay): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO holidays (company_id, name, holiday_date, recurrence, country, region, is_extra_day) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $companyId,
            $data['name'],
            $data['holiday_date'],
            $data['recurrence'] ?: 'Anual',
            $data['country'] ?: 'Todos os países',
            $data['region'] ?: 'Todas as regiões',
            $extraDay ? 1 : 0,
        ]);
    }

    public function deleteHoliday(int $companyId, int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM holidays WHERE id = ? AND company_id = ?');
        $stmt->execute([$id, $companyId]);
    }

    /** @return array<int, array<string, mixed>> */
    public function getMessages(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT m.*, u.name AS author_name FROM company_messages m JOIN users u ON u.id = m.author_user_id WHERE m.company_id = ? ORDER BY m.id DESC'
        );
        $stmt->execute([$companyId]);
        return $stmt->fetchAll();
    }

    public function createMessage(int $companyId, int $authorId, string $title, string $body): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO company_messages (company_id, author_user_id, title, body) VALUES (?, ?, ?, ?)');
        $stmt->execute([$companyId, $authorId, $title, $body]);
    }
}
