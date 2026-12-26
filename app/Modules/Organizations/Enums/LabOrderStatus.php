<?php

namespace App\Modules\Organizations\Enums;

enum LabOrderStatus: string
{
    case Ordered = 'ordered';
    case Collected = 'collected';
    case Ready = 'ready';
    case Delivered = 'delivered';

    /** One step forward, or back to undo a wrong tap. Only an uploaded report makes a test ready. */
    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Ordered => [self::Collected],
            self::Collected => [self::Ordered],
            self::Ready => [self::Delivered],
            self::Delivered => [self::Ready],
        }, true);
    }

    public function hasReport(): bool
    {
        return $this === self::Ready || $this === self::Delivered;
    }
}
