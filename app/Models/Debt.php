<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Pencatatan utang (kewajiban) dan piutang (hak tagih) pengguna,
 * beserta riwayat pembayaran/cicilan.
 */
class Debt extends BaseModel
{
    protected string $table = 'debts';

    public function getAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, COALESCE(SUM(p.amount), 0) AS paid_amount
            FROM {$this->table} d
            LEFT JOIN debt_payments p ON p.debt_id = d.id
            WHERE d.user_id = :user_id
            GROUP BY d.id
        ");
        $stmt->execute(['user_id' => $userId]);

        $debts = array_map([$this, 'hydrate'], $stmt->fetchAll());

        usort($debts, function (array $a, array $b): int {
            $rank = ['overdue' => 0, 'active' => 1, 'paid' => 2];
            $byStatus = $rank[$a['status']] <=> $rank[$b['status']];
            if ($byStatus !== 0) {
                return $byStatus;
            }

            $dueA = $a['due_date'] ?? '9999-12-31';
            $dueB = $b['due_date'] ?? '9999-12-31';

            return $dueA <=> $dueB;
        });

        return $debts;
    }

    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, COALESCE(SUM(p.amount), 0) AS paid_amount
            FROM {$this->table} d
            LEFT JOIN debt_payments p ON p.debt_id = d.id
            WHERE d.id = :id AND d.user_id = :user_id
            GROUP BY d.id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function getSummary(int $userId): array
    {
        $summary = [
            'debt'       => 0.0,
            'receivable' => 0.0,
            'active'     => 0,
            'overdue'    => 0,
        ];

        foreach ($this->getAllForUser($userId) as $debt) {
            if ($debt['status'] === 'paid') {
                continue;
            }

            $summary[$debt['type']] += $debt['remaining'];
            $summary['active']++;

            if ($debt['status'] === 'overdue') {
                $summary['overdue']++;
            }
        }

        return $summary;
    }

    /**
     * Riwayat pembayaran seluruh catatan milik pengguna, dikelompokkan per debt_id.
     */
    public function getPaymentsForUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT p.*
            FROM debt_payments p
            INNER JOIN {$this->table} d ON d.id = p.debt_id
            WHERE p.user_id = :payment_user_id AND d.user_id = :debt_user_id
            ORDER BY p.payment_date DESC, p.id DESC
        ");
        $stmt->execute([
            'payment_user_id' => $userId,
            'debt_user_id'    => $userId,
        ]);

        $grouped = [];
        foreach ($stmt->fetchAll() as $payment) {
            $grouped[(int)$payment['debt_id']][] = $payment;
        }

        return $grouped;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, type, counterparty, description, amount, due_date)
            VALUES (:user_id, :type, :counterparty, :description, :amount, :due_date)
        ");

        $stmt->execute([
            'user_id'      => $data['user_id'],
            'type'         => $data['type'],
            'counterparty' => $data['counterparty'],
            'description'  => $data['description'] ?: null,
            'amount'       => (float)$data['amount'],
            'due_date'     => $data['due_date'] ?: null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateDebt(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET type = :type,
                counterparty = :counterparty,
                description = :description,
                amount = :amount,
                due_date = :due_date
            WHERE id = :id AND user_id = :user_id
        ");

        return $stmt->execute([
            'id'           => $id,
            'user_id'      => $userId,
            'type'         => $data['type'],
            'counterparty' => $data['counterparty'],
            'description'  => $data['description'] ?: null,
            'amount'       => (float)$data['amount'],
            'due_date'     => $data['due_date'] ?: null,
        ]);
    }

    public function deleteDebt(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function addPayment(int $debtId, int $userId, float $amount, string $date, ?string $notes): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO debt_payments (debt_id, user_id, amount, payment_date, notes)
            VALUES (:debt_id, :user_id, :amount, :payment_date, :notes)
        ");

        return $stmt->execute([
            'debt_id'      => $debtId,
            'user_id'      => $userId,
            'amount'       => $amount,
            'payment_date' => $date,
            'notes'        => $notes ?: null,
        ]);
    }

    private function hydrate(array $row): array
    {
        $amount = (float)$row['amount'];
        $paid = (float)$row['paid_amount'];
        $remaining = max(0.0, $amount - $paid);

        if ($remaining <= 0) {
            $status = 'paid';
            $statusLabel = 'Lunas';
        } elseif (!empty($row['due_date']) && $row['due_date'] < date('Y-m-d')) {
            $status = 'overdue';
            $statusLabel = 'Terlambat';
        } else {
            $status = 'active';
            $statusLabel = 'Berjalan';
        }

        $row['amount'] = $amount;
        $row['paid_amount'] = $paid;
        $row['remaining'] = $remaining;
        $row['status'] = $status;
        $row['status_label'] = $statusLabel;

        return $row;
    }
}
