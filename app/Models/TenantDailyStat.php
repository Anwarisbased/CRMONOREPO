<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $tenant_id
 * @property \Carbon\Carbon $stat_date
 * @property int $total_scans
 * @property int $new_users
 * @property int $active_users
 * @property int $total_redemptions
 * @property int $total_gmv
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class TenantDailyStat extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'date',
        'total_scans',
        'total_gmv_cents',
        'points_outstanding',
        'orders_pending',
    ];

    protected $casts = [
        'date' => 'date',
        'total_scans' => 'integer',
        'total_gmv_cents' => 'integer',
        'points_outstanding' => 'integer',
        'orders_pending' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
