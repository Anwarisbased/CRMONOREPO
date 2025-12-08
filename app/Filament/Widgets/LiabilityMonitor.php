<?php

namespace App\Filament\Widgets;

use App\Models\TenantDailyStat;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class LiabilityMonitor extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        // Get the latest stats for each tenant to sum up current liability
        // We need the most recent record for each tenant
        $latestDates = TenantDailyStat::select('tenant_id', DB::raw('MAX(date) as max_date'))
            ->groupBy('tenant_id');

        $stats = TenantDailyStat::joinSub($latestDates, 'latest_stats', function ($join) {
            $join->on('tenant_daily_stats.tenant_id', '=', 'latest_stats.tenant_id')
                 ->on('tenant_daily_stats.date', '=', 'latest_stats.max_date');
        })->get();

        $totalPointsOutstanding = $stats->sum('points_outstanding');
        $totalOrdersPending = $stats->sum('orders_pending');
        $totalScansToday = $stats->sum('total_scans');

        return [
            Stat::make('Total Points Outstanding', number_format($totalPointsOutstanding))
                ->description('Total liability across all brands')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),
            
            Stat::make('Pending Orders', number_format($totalOrdersPending))
                ->description('Orders waiting for fulfillment')
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning'),

            Stat::make('Total Scans Today', number_format($totalScansToday))
                ->description('Activity across all brands')
                ->descriptionIcon('heroicon-m-qr-code')
                ->color('success'),
        ];
    }
}
