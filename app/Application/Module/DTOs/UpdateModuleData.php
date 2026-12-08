<?php

declare(strict_types=1);

namespace App\Application\Module\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/** La "key" es inmutable: de ella dependen los nombres de los permisos. */
#[MapName(SnakeCaseMapper::class)]
final class UpdateModuleData extends Data
{
    public function __construct(
        public string|Optional $name = new Optional,
        public int|null|Optional $parentId = new Optional,
        public string|null|Optional $description = new Optional,
        public string|null|Optional $icon = new Optional,
        public string|null|Optional $route = new Optional,
        public int|Optional $order = new Optional,
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return $this->toArray();
    }
}
