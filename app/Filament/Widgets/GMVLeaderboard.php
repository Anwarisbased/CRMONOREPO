<?php

namespace App\Filament\Widgets;

use App\Models\TenantDailyStat;
use App\Models\Tenant;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class GMVLeaderboard extends ChartWidget
{
    protected static ?string $heading = 'GMV Leaderboard (All Time)';
    
    protected static ?int $sort = 1;

    protected function getData(): array
    {
        // Aggregate total GMV per tenant from the daily stats
        $stats = TenantDailyStat::select('tenant_id', DB::raw('SUM(total_gmv_cents) as total_gmv'))
            ->groupBy('tenant_id')
            ->orderByDesc('total_gmv')
            ->limit(10)
            ->get();

        $labels = $stats->map(fn ($stat) => $stat->tenant_id)->toArray();
        $data = $stats->map(fn ($stat) => $stat->total_gmv / 100)->toArray(); // Convert cents to dollars

        return [
            'datasets' => [
                [
                    'label' => 'Total GMV ($)',
                    'data' => $data,
                    'backgroundColor' => '#10b981', // Emerald 500
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
