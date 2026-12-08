<?php

declare(strict_types=1);

namespace App\Application\Role\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

#[MapName(SnakeCaseMapper::class)]
final class UpdateRoleData extends Data
{
    public function __construct(
        public string|Optional $name = new Optional,
        public string|Optional $displayName = new Optional,
        public string|null|Optional $description = new Optional,
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return $this->toArray();
    }
}
