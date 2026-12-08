<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\OrderStatus;
use App\Repository\DashboardRepository;
use App\Support\Validator;
use App\Support\Web;

class DashboardController extends Controller
{
    private const MAX_DAYS = 92;

    public function __construct(Web $web, private DashboardRepository $stats)
    {
        parent::__construct($web);
    }

    public function index(): void
    {
        [$from, $to] = $this->period();
        $this->render('dashboard/index', [
            'from' => $from,
            'to' => $to,
            'today' => date('Y-m-d'),
            'todayCount' => $this->stats->depositsOn(date('Y-m-d')),
            'revenue' => $this->stats->revenue($from, $to),
            'pending' => $this->stats->countByStatus(OrderStatus::DEPOSITED)
                + $this->stats->countByStatus(OrderStatus::PROCESSING),
            'ready' => $this->stats->countByStatus(OrderStatus::READY),
            'chart' => $this->chart($from, $to),
        ]);
    }

    /** @return array{0:string,1:string} Période demandée, mois en cours par défaut */
    private function period(): array
    {
        $input = new Validator($this->query() + ['from' => date('Y-m-01'), 'to' => date('Y-m-d')]);
        $from = $input->date('from', 'Début');
        $to = $input->date('to', 'Fin');
        if (!$input->passes() || $from > $to) {
            return [date('Y-m-01'), date('Y-m-d')];
        }
        $earliest = date('Y-m-d', (int) strtotime($to . ' -' . (self::MAX_DAYS - 1) . ' days'));

        return [max($from, $earliest), $to];
    }

    /**
     * Chiffre d'affaires par jour, jours sans dépôt compris.
     *
     * @return array{max:int, days:list<array{day:string,amount:int}>}
     */
    private function chart(string $from, string $to): array
    {
        $amounts = array_column($this->stats->dailyRevenue($from, $to), 'amount', 'day');
        $days = [];
        for ($day = $from; $day <= $to; $day = date('Y-m-d', (int) strtotime($day . ' +1 day'))) {
            $days[] = ['day' => $day, 'amount' => (int) ($amounts[$day] ?? 0)];
        }

        return ['max' => max([1, ...array_column($days, 'amount')]), 'days' => $days];
    }
}
