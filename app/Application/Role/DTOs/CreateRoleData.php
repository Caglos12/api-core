<?php

declare(strict_types=1);

namespace App\Application\Role\DTOs;

use App\Application\Permission\DTOs\ModulePermissionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
final class CreateRoleData extends Data
{
    /**
     * @param  array<int, ModulePermissionData>  $permissions
     */
    public function __construct(
        public string $name,
        public string $displayName,
        public ?string $description = null,
        public bool $isActive = true,
        #[DataCollectionOf(ModulePermissionData::class)]
        public array $permissions = [],
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return [
            'name' => $this->name,
            'display_name' => $this->displayName,
            'description' => $this->description,
            'is_active' => $this->isActive,
        ];
    }
}
