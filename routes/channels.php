<?php

use App\Modules\Auth\Models\User;
use App\Modules\Notifications\Events\NotificationsChanged;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel(NotificationsChanged::channel('{id}'), fn (User $user, int $id): bool => $user->id === $id);
