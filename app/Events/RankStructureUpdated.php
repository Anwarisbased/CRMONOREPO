<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RankStructureUpdated
{
    use Dispatchable;
    use SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param  \Illuminate\Database\Eloquent\Collection  $ranks
     */
    public function __construct(
        public $ranks
    ) {}
}
