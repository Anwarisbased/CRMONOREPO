<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class RegistrationToken extends Model
{
    protected $table = 'registration_tokens';

    protected $fillable = [
        'token',
        'claim_code',
        'used_at',
    ];

    protected $dates = [
        'used_at',
        'created_at',
        'updated_at',
    ];

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function markUsed(): void
    {
        $this->used_at = Carbon::now();
        $this->save();
    }
}
