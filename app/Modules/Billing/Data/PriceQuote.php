<?php

declare(strict_types=1);

namespace App\Modules\Billing\Data;

final readonly class PriceQuote
{
    public function __construct(
        public string $product,
        public string $term,
        public float $base,
        public float $final,
        public float $saved,
        public string $source,
        public ?string $label,
        public ?string $endsAt,
        public bool $isFree,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'product' => $this->product,
            'term' => $this->term,
            'base' => $this->base,
            'final' => $this->final,
            'saved' => $this->saved,
            'source' => $this->source,
            'label' => $this->label,
            'ends_at' => $this->endsAt,
            'is_free' => $this->isFree,
        ];
    }
}
