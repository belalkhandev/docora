<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Support;

final class SyncContext
{
    private ?int $deviceId = null;

    public function deviceId(): ?int
    {
        return $this->deviceId;
    }

    public function within(int $deviceId, callable $callback): mixed
    {
        $previous = $this->deviceId;
        $this->deviceId = $deviceId;

        try {
            return $callback();
        } finally {
            $this->deviceId = $previous;
        }
    }
}
