<?php

declare(strict_types=1);

namespace App\Domain\Permission\Enums;

/**
 * Las 7 acciones que se generan automáticamente para cada módulo.
 * El nombre final del permiso es "{modulo.key}.{accion}", ej. "users.create".
 */
enum PermissionAction: string
{
    /** Listar registros */
    case List = 'list';
    /** Ver detalle */
    case View = 'view';
    /** Crear */
    case Create = 'create';
    /** Editar */
    case Update = 'update';
    /** Eliminar */
    case Delete = 'delete';
    /** Activar / desactivar */
    case Deactivate = 'deactivate';
    /** Exportar (PDF / Excel) */
    case Export = 'export';

    public function label(): string
    {
        return match ($this) {
            self::List => 'Listar',
            self::View => 'Ver',
            self::Create => 'Crear',
            self::Update => 'Editar',
            self::Delete => 'Eliminar',
            self::Deactivate => 'Desactivar',
            self::Export => 'Exportar',
        };
    }

    public function permissionFor(string $moduleKey): string
    {
        return "{$moduleKey}.{$this->value}";
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $a) => $a->value, self::cases());
    }
}
