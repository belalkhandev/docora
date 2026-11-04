<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Data;

use App\Modules\Reviews\Models\Review;
use Spatie\LaravelData\Data;

final class ReviewData extends Data
{
    public function __construct(
        public int $id,
        public string $patient_name,
        public int $rating,
        public string $comment,
        public bool $verified,
        public string $created_at,
    ) {}

    public static function fromModel(Review $review): self
    {
        return new self(
            $review->id,
            $review->patient_name,
            $review->rating,
            $review->comment,
            $review->verified,
            $review->created_at->toIso8601String(),
        );
    }
}
