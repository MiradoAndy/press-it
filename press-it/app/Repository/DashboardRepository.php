<?php

declare(strict_types=1);

namespace App\Repository;

/** Indicateurs. Un dépôt annulé ou supprimé ne compte pas dans les montants. */
class DashboardRepository extends Repository
{
    private const ACTIVE = "deleted_at IS NULL AND status <> 'cancelled'";

    public function depositsOn(string $day): int
    {
        return $this->scalar('SELECT COUNT(*) FROM orders WHERE ' . self::ACTIVE . ' AND date(created_at) = ?', [$day]);
    }

    public function revenue(string $from, string $to): int
    {
        return $this->scalar(
            'SELECT COALESCE(SUM(total), 0) FROM orders WHERE ' . self::ACTIVE
            . ' AND date(created_at) BETWEEN ? AND ?',
            [$from, $to]
        );
    }

    public function countByStatus(string $status): int
    {
        return $this->scalar('SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = ?', [$status]);
    }

    /** @return list<array<string,mixed>> */
    public function dailyRevenue(string $from, string $to): array
    {
        return $this->all(
            'SELECT date(created_at) AS day, SUM(total) AS amount FROM orders WHERE ' . self::ACTIVE
            . ' AND date(created_at) BETWEEN ? AND ? GROUP BY date(created_at) ORDER BY day',
            [$from, $to]
        );
    }
}
