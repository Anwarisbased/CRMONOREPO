<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserPointsGranted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public int $finalPoints;
    public int $newLifetimePoints;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, int $finalPoints, int $newLifetimePoints)
    {
        $this->user = $user;
        $this->finalPoints = $finalPoints;
        $this->newLifetimePoints = $newLifetimePoints;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
