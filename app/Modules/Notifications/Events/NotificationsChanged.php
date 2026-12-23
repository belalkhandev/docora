<?php

namespace App\Modules\Notifications\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Tells open panels to load their notifications again. It carries no details of its own. */
final readonly class NotificationsChanged implements ShouldBroadcastNow
{
    /** @param  list<int>  $userIds */
    public function __construct(public array $userIds) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return array_map(fn (int $id): PrivateChannel => new PrivateChannel(self::channel($id)), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return 'notifications.changed';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [];
    }

    public static function channel(int|string $userId): string
    {
        return "users.{$userId}.notifications";
    }
}
