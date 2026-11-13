<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class UserPreference extends BaseModel
{
    protected string $table = 'user_preferences';

    /**
     * Ambil preferensi pengguna atau buat nilai default jika belum ada.
     */
    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();

        if ($row) {
            return $this->formatPreferences($row);
        }

        // Buat record default
        $this->createDefault($userId);
        return $this->getDefaults($userId);
    }

    public function updatePreferences(int $userId, array $data): bool
    {
        // Pastikan record ada
        $this->getForUser($userId);

        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET
                dashboard_period = :period,
                widget_health_score = :w_health,
                widget_spending_patterns = :w_patterns,
                widget_saving_recommendations = :w_saving,
                widget_budget_recommendations = :w_budget,
                widget_quick_simulation = :w_sim,
                widget_trend_chart = :w_trend,
                widget_accounts_list = :w_acc,
                widget_recent_transactions = :w_recent,
                ai_enabled = :ai_enabled,
                personalization_enabled = :pers_enabled,
                notif_budget_alert = :n_budget,
                notif_bill_due = :n_bill,
                notif_savings_target = :n_savings,
                notif_spending_increase = :n_spending,
                notif_pattern_change = :n_pattern,
                notif_monthly_summary = :n_summary
            WHERE user_id = :uid
        ");

        return $stmt->execute([
            'uid'           => $userId,
            'period'        => in_array($data['dashboard_period'] ?? '', ['this_month', 'last_month', 'last_30_days', 'last_90_days'], true) ? $data['dashboard_period'] : 'this_month',
            'w_health'      => !empty($data['widget_health_score']) ? 1 : 0,
            'w_patterns'    => !empty($data['widget_spending_patterns']) ? 1 : 0,
            'w_saving'      => !empty($data['widget_saving_recommendations']) ? 1 : 0,
            'w_budget'      => !empty($data['widget_budget_recommendations']) ? 1 : 0,
            'w_sim'         => !empty($data['widget_quick_simulation']) ? 1 : 0,
            'w_trend'       => !empty($data['widget_trend_chart']) ? 1 : 0,
            'w_acc'         => !empty($data['widget_accounts_list']) ? 1 : 0,
            'w_recent'      => !empty($data['widget_recent_transactions']) ? 1 : 0,
            'ai_enabled'    => !empty($data['ai_enabled']) ? 1 : 0,
            'pers_enabled'  => !empty($data['personalization_enabled']) ? 1 : 0,
            'n_budget'      => !empty($data['notif_budget_alert']) ? 1 : 0,
            'n_bill'        => !empty($data['notif_bill_due']) ? 1 : 0,
            'n_savings'     => !empty($data['notif_savings_target']) ? 1 : 0,
            'n_spending'    => !empty($data['notif_spending_increase']) ? 1 : 0,
            'n_pattern'     => !empty($data['notif_pattern_change']) ? 1 : 0,
            'n_summary'     => !empty($data['notif_monthly_summary']) ? 1 : 0,
        ]);
    }

    private function createDefault(int $userId): void
    {
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO {$this->table} (
                user_id, dashboard_period,
                widget_health_score, widget_spending_patterns, widget_saving_recommendations,
                widget_budget_recommendations, widget_quick_simulation, widget_trend_chart,
                widget_accounts_list, widget_recent_transactions,
                ai_enabled, personalization_enabled,
                notif_budget_alert, notif_bill_due, notif_savings_target,
                notif_spending_increase, notif_pattern_change, notif_monthly_summary
            ) VALUES (
                :uid, 'this_month',
                1, 1, 1, 1, 1, 1, 1, 1,
                1, 1,
                1, 1, 1, 1, 1, 1
            )
        ");
        $stmt->execute(['uid' => $userId]);
    }

    private function getDefaults(int $userId): array
    {
        return [
            'id' => null,
            'user_id' => $userId,
            'dashboard_period' => 'this_month',
            'widget_health_score' => 1,
            'widget_spending_patterns' => 1,
            'widget_saving_recommendations' => 1,
            'widget_budget_recommendations' => 1,
            'widget_quick_simulation' => 1,
            'widget_trend_chart' => 1,
            'widget_accounts_list' => 1,
            'widget_recent_transactions' => 1,
            'ai_enabled' => 1,
            'personalization_enabled' => 1,
            'notif_budget_alert' => 1,
            'notif_bill_due' => 1,
            'notif_savings_target' => 1,
            'notif_spending_increase' => 1,
            'notif_pattern_change' => 1,
            'notif_monthly_summary' => 1,
        ];
    }

    private function formatPreferences(array $row): array
    {
        foreach ([
            'widget_health_score', 'widget_spending_patterns', 'widget_saving_recommendations',
            'widget_budget_recommendations', 'widget_quick_simulation', 'widget_trend_chart',
            'widget_accounts_list', 'widget_recent_transactions',
            'ai_enabled', 'personalization_enabled',
            'notif_budget_alert', 'notif_bill_due', 'notif_savings_target',
            'notif_spending_increase', 'notif_pattern_change', 'notif_monthly_summary'
        ] as $col) {
            $row[$col] = (int)($row[$col] ?? 1);
        }
        return $row;
    }
}
