<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleCondition extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'rule_id',
        'field',
        'operator',
        'value',
    ];

    /**
     * Get the rule that owns this condition.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}