<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\OrderStatus;
use App\Repository\DashboardRepository;
use App\Repository\OrderRepository;
use App\Repository\PreferenceRepository;
use App\Repository\ProductRepository;
use App\Support\Validator;
use App\Support\Web;

class DashboardController extends Controller
{
    private const MAX_DAYS = 92;

    public function __construct(
        Web $web,
        private DashboardRepository $stats,
        private OrderRepository $orders,
        private ProductRepository $products,
        private PreferenceRepository $preferences
    ) {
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
            'pending' => array_sum(array_map([$this->stats, 'countByStatus'], OrderStatus::matching('pending'))),
            'ready' => $this->stats->countByStatus(OrderStatus::READY),
            'chart' => $this->chart($from, $to),
            'lowStock' => $this->products->countLowStock(),
            'lowStockLimit' => ProductRepository::LOW_STOCK,
            'late' => $this->orders->countLate(),
            'showAlerts' => $this->preferences->get($this->web->auth->id())['notifications'],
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
     * @return array{max:int, top:int, days:list<array{day:string,amount:int}>}
     */
    private function chart(string $from, string $to): array
    {
        $amounts = array_column($this->stats->dailyRevenue($from, $to), 'amount', 'day');
        $days = [];
        for ($day = $from; $day <= $to; $day = date('Y-m-d', (int) strtotime($day . ' +1 day'))) {
            $days[] = ['day' => $day, 'amount' => (int) ($amounts[$day] ?? 0)];
        }

        $max = max([1, ...array_column($days, 'amount')]);

        return ['max' => $max, 'top' => 4 * $this->roundStep($max / 4), 'days' => $days];
    }

    /** Pas « rond » de l'axe (1, 2, 2,5 ou 5 fois une puissance de dix), au moins égal à la valeur. */
    private function roundStep(float $value): int
    {
        $unit = 10 ** floor(log10(max(1, $value)));
        foreach ([1, 2, 2.5, 5] as $factor) {
            if ($factor * $unit >= $value) {
                return (int) ceil($factor * $unit);
            }
        }

        return (int) (10 * $unit);
    }
}
