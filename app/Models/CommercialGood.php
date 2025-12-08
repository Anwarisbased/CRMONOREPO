<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $sku
 * @property int|null $msrp_cents
 * @property int|null $points_awarded
 * @property array|null $attributes
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class CommercialGood extends Model
{
    use HasFactory;

    protected $table = 'commercial_goods';

    protected $fillable = [
        'name',
        'sku',
        'msrp_cents',
        'points_awarded',
        'attributes',
        'is_active',
    ];

    protected $casts = [
        'attributes' => 'array',
        'is_active' => 'boolean',
    ];
}
