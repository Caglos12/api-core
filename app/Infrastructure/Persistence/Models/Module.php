<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Models;

use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Elemento del menú del sistema. Cada módulo genera 7 permisos "{key}.{accion}".
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property string|null $icon
 * @property string|null $route
 * @property int $order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = [
        'parent_id',
        'key',
        'name',
        'description',
        'icon',
        'route',
        'order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ModuleFactory
    {
        return ModuleFactory::new();
    }

    /** @return BelongsTo<Module, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Module, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order');
    }

    /** @return HasMany<Permission, $this> */
    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('modules')
            ->logOnly(['parent_id', 'key', 'name', 'icon', 'route', 'order', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
