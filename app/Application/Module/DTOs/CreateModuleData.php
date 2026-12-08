<?php

declare(strict_types=1);

namespace App\Application\Module\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
final class CreateModuleData extends Data
{
    public function __construct(
        public string $key,
        public string $name,
        public ?int $parentId = null,
        public ?string $description = null,
        public ?string $icon = null,
        public ?string $route = null,
        public int $order = 0,
        public bool $isActive = true,
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return $this->toArray();
    }
}
