# API Core — Laravel 12

API base con autenticación por **access token + refresh token**, **usuarios**, **perfiles (roles)**, **módulos (menú)** y **permisos por módulo/acción** con excepciones por usuario.

| Área                             | Paquete                                                   |
| -------------------------------- | --------------------------------------------------------- |
| Framework                        | Laravel 12 (PHP ≥ 8.3)                                    |
| Base de datos                    | MySQL 9                                                   |
| Caché, colas y caché de permisos | Redis (`predis/predis`)                                   |
| Autenticación                    | `laravel/sanctum`                                         |
| Roles y permisos                 | `spatie/laravel-permission`                               |
| DTOs                             | `spatie/laravel-data`                                     |
| Filtros, orden, paginación       | `spatie/laravel-query-builder`                            |
| Documentación OpenAPI            | `dedoc/scramble`                                          |
| Auditoría                        | `spatie/laravel-activitylog`                              |
| Excel / PDF                      | `maatwebsite/excel`, `spatie/laravel-pdf` (driver DomPDF) |
| Testing                          | `pestphp/pest` + PHPUnit                                  |

---

## 1. Instalación

Requisitos: PHP 8.3+ (ext. `pdo_mysql`, `mbstring`, `zip`, `gd`, `intl`), Composer 2, MySQL 9, Redis.

```bash
# 1. Dependencias
composer install

# 2. Entorno
cp .env.example .env
php artisan key:generate
#   → edita DB_*, REDIS_* y ADMIN_* en .env

# 3. Base de datos (MySQL 9)
mysql -u root -p -e "CREATE DATABASE api_core CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed

# 4. Levantar
php artisan serve
php artisan queue:work redis --queue=permissions,default   # en otra terminal (obligatorio)
```

El seeder crea:

- Menú: **Seguridad** → Usuarios (`users`), Perfiles (`roles`), Módulos (`modules`); **Auditoría** (`audit`).
- Perfiles: `super-admin` (todo), `admin` (todos los permisos), `viewer` (solo listar/ver).
- Usuario: `ADMIN_EMAIL` / `ADMIN_PASSWORD` del `.env` (por defecto `admin@admin.com` / `Admin123*`) con perfil `super-admin`.

> En producción usa Supervisor para `queue:work` y programa `php artisan schedule:run` cada minuto (limpia tokens expirados y bitácora).

### Crear el proyecto desde cero (referencia)

Así se armó este proyecto, por si quieres reproducirlo en otro repo:

```bash
composer create-project laravel/laravel:^12.0 api-core && cd api-core
composer require laravel/sanctum spatie/laravel-permission spatie/laravel-data \
  spatie/laravel-query-builder spatie/laravel-activitylog spatie/laravel-pdf dompdf/dompdf \
  maatwebsite/excel dedoc/scramble predis/predis
composer remove --dev phpunit/phpunit
composer require --dev pestphp/pest pestphp/pest-plugin-laravel --with-all-dependencies
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --tag=permission-config
php artisan vendor:publish --provider="Dedoc\Scramble\ScrambleServiceProvider" --tag=scramble-config
# (las migraciones de sanctum/permission/activitylog ya están incluidas y adaptadas en database/migrations)
```

---

## Docker

| Servicio    | Imagen                              | Puerto en tu Mac            | Función                                         |
| ----------- | ----------------------------------- | --------------------------- | ----------------------------------------------- |
| `nginx`     | nginx:1.29-alpine                   | `APP_PORT` (8000)           | Servidor web → PHP-FPM                          |
| `app`       | `Dockerfile` (target `development`) | —                           | PHP 8.4-FPM con la API                          |
| `worker`    | misma imagen                        | —                           | `queue:work redis --queue=permissions,default`  |
| `scheduler` | misma imagen                        | —                           | `schedule:work` (limpieza de tokens y bitácora) |
| `mysql`     | mysql:9.7                           | `FORWARD_DB_PORT` (3307)    | Base de datos                                   |
| `redis`     | redis:8-alpine                      | `FORWARD_REDIS_PORT` (6380) | Caché, colas, permisos                          |

```
Dockerfile               multi-stage: base → development | vendor → production → nginx
compose.yaml             desarrollo (código montado como volumen)
compose.prod.yaml        producción (imágenes inmutables, sin volúmenes de código)
docker/php/              php.ini, OPcache, pool de FPM, entrypoint y healthcheck
docker/nginx/            virtual host
Makefile                 atajos (make help)
```

### Primera vez

```bash
cp .env.example .env        # DB_USERNAME no puede ser "root" (lo crea la imagen de MySQL)
make setup                  # build + up + key:generate + migrate:fresh --seed
```

- API: http://localhost:8000/api/v1 · Docs: http://localhost:8000/docs/api
- MySQL desde TablePlus/DBeaver: `127.0.0.1:3307`, usuario/contraseña del `.env`.

### Día a día

```bash
make up / make down / make ps
make logs s=worker
make artisan cmd="route:list --path=api"
make composer cmd="require vendor/paquete"
make test
make fresh
make queue-restart        # el worker no ve cambios de código hasta reiniciarse
make sh                   # shell dentro de app
```

Sin `make`: `docker compose exec app php artisan ...`.

**Cómo conviven el `.env` y Docker:** las variables `environment:` de `compose.yaml` pisan las del `.env` dentro de los contenedores (`DB_HOST=mysql`, `DB_PORT=3306`, `REDIS_HOST=redis`, `REDIS_CLIENT=phpredis`). Así el mismo `.env` (con `DB_PORT=3307`, `REDIS_PORT=6380`) sirve para correr artisan en tu Mac contra los contenedores. Si alguna vez corriste `config:cache` en tu Mac, haz `php artisan config:clear`.

**Xdebug:** `INSTALL_XDEBUG=true` en `.env` → `make build && make up`. Se activa por request con `XDEBUG_TRIGGER` (puerto 9003).

### Producción

```bash
# En el servidor, .env con: APP_ENV=production, APP_DEBUG=false, APP_KEY, DB_USERNAME,
# DB_PASSWORD, DB_ROOT_PASSWORD, REDIS_PASSWORD (obligatorios) y APP_PORT (80 por defecto)
make prod-build
make prod-up
```

- La imagen incluye el código y `vendor` sin dependencias de dev; OPcache sin revisión de timestamps.
- Al arrancar: `php artisan optimize` (config/rutas/eventos/vistas en caché) y `app` corre `migrate --force`.
- Solo Nginx expone puerto; MySQL y Redis quedan en la red interna. Redis exige contraseña.
- Logs a `stderr` (`docker compose -f compose.prod.yaml logs`), con rotación de 10 MB × 5.
- Para publicar en un registry: `APP_IMAGE=ghcr.io/usuario/api-core APP_TAG=1.0.0 make prod-build` y `docker push`.

---

## 2. Arquitectura (Clean / Hexagonal)

```
app/
├── Domain/                      ← reglas de negocio, sin Laravel HTTP
│   ├── Auth/        Contracts/TokenServiceInterface, Exceptions, ValueObjects/TokenPair
│   ├── Module/      Contracts/ModuleRepositoryInterface, Exceptions
│   ├── Permission/  Contracts/PermissionSynchronizerInterface, Enums/PermissionAction, OverrideType
│   ├── Role/        Contracts/RoleRepositoryInterface, Exceptions
│   ├── User/        Contracts/UserRepositoryInterface, Exceptions
│   └── Shared/      Exceptions/DomainException, Enums/ExportFormat
├── Application/                 ← casos de uso (1 clase = 1 acción) + DTOs (spatie/laravel-data)
│   ├── Auth/        LoginUseCase, RefreshTokenUseCase, LogoutUseCase, GetUserMenuUseCase…
│   ├── User/        Create/Update/Delete/ToggleStatus/SyncPermissions/ResetPermissions/Export…
│   ├── Role/        Create/Update/Delete/ToggleStatus/SyncRolePermissions/Export…
│   ├── Module/      Create/Update/Delete/ToggleStatus/GetModuleTree/Export…
│   └── Permission/  GetRolePermissionMatrix, GetUserPermissionMatrix
├── Infrastructure/              ← adaptadores
│   ├── Persistence/ Models (Eloquent) + Repositories (Eloquent + QueryBuilder)
│   ├── Auth/        SanctumTokenService
│   ├── Permission/  PermissionSynchronizer
│   ├── Queue/Jobs/  SyncRoleUsersPermissionsJob (Redis, cola "permissions")
│   ├── Reports/     ReportExporter (Excel / PDF)
│   └── Cache/       MenuCache (Redis)
├── Http/                        ← entrada HTTP
│   ├── Controllers/Api/V1/      controladores delgados → casos de uso
│   ├── Requests/Api/V1/         validación (FormRequest) → toData() → DTO
│   ├── Resources/V1/            API Resources (salida)
│   └── Middleware/              ForceJsonResponse, EnsureUserIsActive
├── Support/Http/                ApiResponse, ApiExceptionRenderer
└── Providers/AppServiceProvider puertos → adaptadores, eager loading estricto, Scramble, rate limits
```

**Flujo de un request:** `Route (permission:users.create)` → `FormRequest` valida → `toData()` crea el DTO → `UseCase` (depende solo de interfaces) → `Repository`/servicios → `Resource` → respuesta estándar.

**Por qué la validación vive en FormRequest y laravel-data hace de DTO:** Scramble (versión gratuita) documenta automáticamente las reglas de los `FormRequest`, pero no las de `Data`. Así tienes docs completas sin duplicar reglas, y los casos de uso siguen recibiendo DTOs tipados.

**Eager loading estricto:** `Model::preventLazyLoading()` siempre; fuera de producción también `preventAccessingMissingAttributes` y `preventSilentlyDiscardingAttributes`. En producción un lazy loading solo se registra en el log.

**Morph map:** en la BD se guarda `model_type = "user"`, no `App\…\User` (`Relation::enforceMorphMap`).

---

## 3. Modelo de permisos

```
Módulo (key: "users")  ──genera──►  users.list · users.view · users.create · users.update
                                     users.delete · users.deactivate · users.export
Perfil  ──tiene──►  permisos (plantilla)
Usuario ──tiene──►  1 perfil  +  excepciones (grant / revoke)

Permisos efectivos del usuario = (permisos del perfil ∪ grants) − revokes
```

- Los efectivos se **materializan** como permisos directos del usuario (`model_has_permissions`); por eso la verificación es una sola consulta y un `revoke` realmente bloquea (`User::hasPermissionViaRole()` está desactivado a propósito).
- **Al actualizar los permisos de un perfil** (`PUT /roles/{id}/permissions`) se encola `SyncRoleUsersPermissionsJob` que recalcula a **todos** sus usuarios, conservando sus excepciones.
- **Al cambiar el perfil de un usuario** se descartan sus excepciones.
- Un **perfil inactivo** deja de otorgar sus permisos; un **módulo inactivo** desaparece del menú.
- `super-admin` pasa cualquier verificación (`Gate::before`) y no puede modificarse ni eliminarse.

### Proteger un módulo nuevo

1. Crea el módulo: `POST /api/v1/modules {"key":"inventory","name":"Inventario","parent_id":null,"route":"/inventario"}` → genera `inventory.*`.
2. Asigna permisos al perfil: `PUT /api/v1/roles/{id}/permissions`.
3. Protege tus rutas: `->middleware('permission:inventory.list')`.

---

## 4. Autenticación

| Token   | Vida (`.env`)                | Ability              | Uso                                             |
| ------- | ---------------------------- | -------------------- | ----------------------------------------------- |
| access  | `ACCESS_TOKEN_TTL` = 15 min  | `access-api`         | `Authorization: Bearer {access}` en toda la API |
| refresh | `REFRESH_TOKEN_TTL` = 7 días | `issue-access-token` | Solo `POST /auth/refresh`                       |

- Cada `refresh` **rota** el par (el refresh usado queda inválido).
- `logout` revoca el par actual; `logout-all` todas las sesiones.
- Desactivar o eliminar un usuario revoca todos sus tokens.
- Rate limits: login 5/min por email+IP; refresh 20/min.

Flujo del front: al recibir `401 UNAUTHENTICATED` → llamar `/auth/refresh` con el refresh token → reintentar. Si el refresh también da 401 → mandar a login.

---

## 5. Endpoints (`/api/v1`)

| Método                    | Ruta                                             | Permiso                                                |
| ------------------------- | ------------------------------------------------ | ------------------------------------------------------ |
| POST                      | `/auth/login`                                    | público                                                |
| POST                      | `/auth/refresh`                                  | refresh token                                          |
| POST                      | `/auth/logout` · `/auth/logout-all`              | access token                                           |
| GET                       | `/auth/me` · `/auth/menu`                        | access token                                           |
| GET                       | `/users` · `/users/export?format=xlsx\|pdf`      | `users.list` · `users.export`                          |
| POST                      | `/users`                                         | `users.create`                                         |
| GET · PUT/PATCH · DELETE  | `/users/{id}`                                    | `users.view` · `users.update` · `users.delete`         |
| PATCH                     | `/users/{id}/status`                             | `users.deactivate`                                     |
| GET · PUT · DELETE        | `/users/{id}/permissions`                        | `users.view` · `users.update` · `users.update` (reset) |
| GET                       | `/roles` · `/roles/export`                       | `roles.list` · `roles.export`                          |
| POST · GET · PUT · DELETE | `/roles`, `/roles/{id}`                          | `roles.create/view/update/delete`                      |
| PATCH                     | `/roles/{id}/status`                             | `roles.deactivate`                                     |
| GET · PUT                 | `/roles/{id}/permissions`                        | `roles.view` · `roles.update`                          |
| GET                       | `/modules` · `/modules/tree` · `/modules/export` | `modules.list` · `modules.list` · `modules.export`     |
| POST · GET · PUT · DELETE | `/modules`, `/modules/{id}`                      | `modules.create/view/update/delete`                    |
| PATCH                     | `/modules/{id}/status`                           | `modules.deactivate`                                   |
| GET                       | `/permissions/actions`                           | access token                                           |
| GET                       | `/activity-logs`                                 | `audit.list`                                           |

### Matriz de permisos (perfil y usuario)

```json
PUT /api/v1/roles/3/permissions
{
  "permissions": [
    { "module_id": 2, "actions": ["list", "view", "create", "update"] },
    { "module_id": 5, "actions": ["list", "export"] }
  ]
}
```

Es un reemplazo completo: los módulos que no envíes quedan sin permisos.

`GET /roles/{id}/permissions` y `GET /users/{id}/permissions` devuelven los módulos en orden de árbol (con `depth` para indentar) y por acción `true/false` (perfil) o `{allowed, inherited, override}` (usuario). Una acción `null` significa que ese permiso no existe.

### Filtros, orden y paginación

```
GET /api/v1/users?filter[search]=ana&filter[is_active]=1&filter[role_id]=2,3&sort=-created_at&per_page=20&page=2
```

Filtros o sorts no permitidos responden `400`. `per_page` máximo: `API_MAX_PER_PAGE`.

---

## 6. Respuestas estandarizadas

```jsonc
// Éxito
{ "success": true, "message": "Usuario creado correctamente.", "data": { … } }

// Paginado (formato de Laravel + success/message)
{ "success": true, "message": "OK", "data": [ … ], "links": { … }, "meta": { "current_page": 1, "per_page": 15, "total": 42, … } }

// Error
{ "success": false, "message": "Los datos proporcionados no son válidos.", "code": "VALIDATION_ERROR", "errors": { "email": ["…"] } }
```

Códigos: `VALIDATION_ERROR` 422 · `UNAUTHENTICATED` 401 · `INVALID_CREDENTIALS` 401 · `INVALID_REFRESH_TOKEN` 401 · `INVALID_TOKEN_ABILITY` 403 · `FORBIDDEN` 403 · `USER_INACTIVE` 403 · `PROTECTED_ROLE` 403 · `SELF_ACTION_NOT_ALLOWED` 403 · `NOT_FOUND` 404 · `ROLE_IN_USE` 409 · `MODULE_HAS_CHILDREN` 409 · `INVALID_MODULE_PARENT` 422 · `TOO_MANY_REQUESTS` 429 · `SERVER_ERROR` 500.

---

## 7. Documentación (Scramble)

- UI: **http://localhost:8000/docs/api** · JSON OpenAPI: **/docs/api.json**
- En `APP_ENV=local` siempre visible. En otros entornos solo con `API_DOCS_PUBLIC=true` (gate `viewApiDocs` en `AppServiceProvider`).
- Botón **Authorize**: pega el access token (esquema Bearer global; login está marcado como público con `@unauthenticated`).
- Se genera solo a partir de:
    - rutas en `routes/api/v1.php` (`config/scramble.php` → `api_path = api/v1`),
    - reglas de los `FormRequest` (cuerpo) — los comentarios `/** … */` sobre cada regla son la descripción del campo,
    - `#[QueryParameter]` en los `index`/`export` (filtros de query-builder),
    - `#[Group]` en cada controlador (secciones),
    - el PHPDoc del método (título = primera línea, descripción = resto),
    - los `JsonResource` y `@response` para estructuras calculadas (menú, matrices).
- Exportar a archivo (para Postman/Insomnia o un front generado): `php artisan scramble:export` → `api.json`.

**Versionado:** cuando exista una v2, crea `routes/api/v2.php`, `Controllers/Api/V2`, `Resources/V2`, regístrala en `routes/api.php` y en `AppServiceProvider`:

```php
Scramble::registerApi('v2', ['api_path' => 'api/v2', 'info' => ['version' => '2.0.0']]);
Scramble::registerUiRoute('docs/v2', api: 'v2');
Scramble::registerJsonSpecificationRoute('docs/v2.json', api: 'v2');
```

---

## 8. Pruebas

```bash
php artisan test            # o: ./vendor/bin/pest
./vendor/bin/pest --parallel
./vendor/bin/pest --coverage   # requiere Xdebug/PCOV
```

Usan SQLite en memoria, caché `array` y cola `sync` (ver `phpunit.xml`), así que no necesitan MySQL ni Redis. Requieren la extensión `pdo_sqlite`. Estado actual: **156 pruebas / 423 aserciones en verde**.

```
tests/
├── Unit/Domain/            puras: enum de acciones, árbol de menú, renderizador de errores
├── Unit/UseCases/          cada caso de uso invocado directamente (Login con mocks de puertos)
├── Unit/Infrastructure/    sincronizador de permisos, servicio de tokens, job de propagación
└── Feature/Api/V1/         instrumentadas HTTP: auth, users, user-permissions, roles,
                            role-permissions, modules, activity-logs, documentación
```

---

Los mensajes de validación están en español (`lang/es/validation.php`, `APP_LOCALE=es`).

## 9. Comandos útiles

```bash
php artisan permission:cache-reset          # limpiar caché de spatie/permission
php artisan queue:work redis --queue=permissions,default
php artisan queue:failed                     # jobs fallidos
php artisan sanctum:prune-expired --hours=24
php artisan activitylog:clean
php artisan scramble:export
./vendor/bin/pint                            # formato de código
```
