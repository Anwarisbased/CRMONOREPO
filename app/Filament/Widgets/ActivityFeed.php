<?php

namespace App\Filament\Widgets;

use App\Models\TenantDailyStat;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ActivityFeed extends ChartWidget
{
    protected static ?string $heading = 'Global Scan Activity (Last 7 Days)';
    
    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $data = [];
        $labels = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->toDateString();
            $labels[] = Carbon::parse($date)->format('M d');
            
            $count = TenantDailyStat::where('date', $date)->sum('total_scans');
            $data[] = $count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Scans',
                    'data' => $data,
                    'borderColor' => '#3b82f6', // Blue 500
                    'fill' => 'start',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
