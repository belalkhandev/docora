<?php

namespace App\Modules\Desktop\Support;

use RuntimeException;

/** A change that cannot be saved. The code tells the device what to offer the person. */
final class SyncRejected extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message, public readonly bool $showRecord = false)
    {
        parent::__construct($message);
    }

    public static function notAllowed(): self
    {
        return new self('not_allowed', __('desktop::messages.not_allowed'));
    }

    public static function deleted(): self
    {
        return new self('deleted', __('desktop::messages.deleted_online'));
    }

    public static function locked(): self
    {
        return new self('locked', __('prescriptions::messages.locked_after_day'), showRecord: true);
    }
}
