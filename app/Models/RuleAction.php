<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleAction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'rule_id',
        'action',
        'parameters',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var list<string>
     */
    protected function casts(): array
    {
        return [
            'parameters' => 'array',
        ];
    }

    /**
     * Get the rule that owns this action.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}