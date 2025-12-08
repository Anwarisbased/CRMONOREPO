<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReferralInviteeSignedUp
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $referrer;

    public User $invitee;

    public function __construct(User $referrer, User $invitee)
    {
        $this->referrer = $referrer;
        $this->invitee = $invitee;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
