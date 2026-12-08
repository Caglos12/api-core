<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use App\Domain\Permission\Enums\OverrideType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $permission_id
 * @property OverrideType $type
 */
class UserPermissionOverride extends Model
{
    protected $fillable = [
        'user_id',
        'permission_id',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'permission_id' => 'integer',
            'type' => OverrideType::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Permission, $this> */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }
}
