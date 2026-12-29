<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

final readonly class RankedSearch
{
    private string $term;

    /** @param  list<string|Expression>|Closure(EloquentBuilder|QueryBuilder, string): mixed  $match */
    public function __construct(?string $term, private array|Closure $match)
    {
        $this->term = addcslashes(trim((string) $term), '%_\\');
    }

    public function __invoke(EloquentBuilder|QueryBuilder $query): void
    {
        if ($this->term === '') {
            return;
        }

        $query->where(fn ($inner) => $this->matching($inner, "%{$this->term}%"));
        $this->order($query);
    }

    public function order(EloquentBuilder|QueryBuilder $query): void
    {
        if ($this->term === '') {
            return;
        }

        [$exact, $exactBindings] = $this->condition($query, $this->term);
        [$starts, $startsBindings] = $this->condition($query, "{$this->term}%");

        $query->orderByRaw("CASE WHEN {$exact} THEN 0 WHEN {$starts} THEN 1 ELSE 2 END", [...$exactBindings, ...$startsBindings]);
    }

    /** @param  array<?string>  $values */
    public static function rank(?string $term, array $values): ?int
    {
        $term = mb_strtolower(trim((string) $term));
        $texts = array_map(fn (?string $value): string => mb_strtolower(trim((string) $value)), $values);

        return match (true) {
            $term === '', in_array($term, $texts, true) => 0,
            array_any($texts, fn (string $text): bool => str_starts_with($text, $term)) => 1,
            array_any($texts, fn (string $text): bool => str_contains($text, $term)) => 2,
            default => null,
        };
    }

    private function matching(EloquentBuilder|QueryBuilder $query, string $pattern): void
    {
        if ($this->match instanceof Closure) {
            ($this->match)($query, $pattern);

            return;
        }

        $query->whereAny($this->match, 'like', $pattern);
    }

    /** @return array{0: string, 1: list<mixed>} */
    private function condition(EloquentBuilder|QueryBuilder $query, string $pattern): array
    {
        $probe = $query instanceof EloquentBuilder ? $query->getModel()->newQueryWithoutScopes() : $query->newQuery()->from($query->from);
        $probe->where(fn ($inner) => $this->matching($inner, $pattern));
        $base = $probe instanceof EloquentBuilder ? $probe->getQuery() : $probe;

        return [substr($base->getGrammar()->compileWheres($base), strlen('where ')), $base->getBindings()];
    }
}
