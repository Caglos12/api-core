<?php

declare(strict_types=1);

namespace App\Domain\Permission\Enums;

/** Tipo de excepción de permiso por usuario respecto a su perfil. */
enum OverrideType: string
{
    /** Permiso otorgado aunque el perfil no lo tenga */
    case Grant = 'grant';
    /** Permiso retirado aunque el perfil sí lo tenga */
    case Revoke = 'revoke';
}
