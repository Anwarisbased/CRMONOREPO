<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $campaign_id
 * @property string $title
 * @property string|null $description
 * @property int $trigger_count_threshold
 * @property int $points_reward
 * @property bool $is_milestone
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class CampaignStep extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'title',
        'description',
        'trigger_count_threshold',
        'points_reward',
        'is_milestone',
    ];

    protected $casts = [
        'trigger_count_threshold' => 'integer',
        'points_reward' => 'integer',
        'is_milestone' => 'boolean',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}