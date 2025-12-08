<?php

namespace App\Jobs;

use App\Enums\ActionType;
use App\Models\ActionLog;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\TenantDailyStat;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Facades\Tenancy;

class AggregateTenantAnalytics implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $date = now()->toDateString();
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            /** @var Tenant $tenant */
            try {
                // Initialize tenancy for this tenant
                Tenancy::initialize($tenant);

                // --- TENANT CONTEXT ---

                // 1. Total Scans Today
                $totalScans = ActionLog::where('action_type', ActionType::SCAN->value)
                    ->whereDate('created_at', $date)
                    ->count();

                // 2. Total GMV Cents Today
                // We rely on the metadata 'msrp_cents' stored in ActionLog during scan
                $totalGmvCents = ActionLog::where('action_type', ActionType::SCAN->value)
                    ->whereDate('created_at', $date)
                    ->get()
                    ->sum(function ($log) {
                        return $log->meta_data['msrp_cents'] ?? 0;
                    });

                // 3. Points Outstanding (Total Liability)
                $pointsOutstanding = User::sum('points_balance');

                // 4. Orders Pending
                $ordersPending = Order::where('status', 'pending')->count();

                // --- END TENANT CONTEXT ---
                Tenancy::end();

                // Save to Central DB
                TenantDailyStat::updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'date' => $date,
                    ],
                    [
                        'total_scans' => $totalScans,
                        'total_gmv_cents' => $totalGmvCents,
                        'points_outstanding' => $pointsOutstanding,
                        'orders_pending' => $ordersPending,
                    ]
                );

                \Log::info("Aggregated stats for tenant {$tenant->id} on {$date}");

            } catch (\Exception $e) {
                \Log::error("Failed to aggregate stats for tenant {$tenant->id}: ".$e->getMessage());
                // Ensure tenancy is ended even if there's an error, to prevent pollution
                if (Tenancy::getTenant() !== null) {
                    Tenancy::end();
                }
            }
        }
    }
}
