<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Shared\Contracts\ReportExporterInterface;
use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Auth\SanctumTokenService;
use App\Infrastructure\Permission\PermissionSynchronizer;
use App\Infrastructure\Persistence\Models\Employee;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Permission;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use App\Infrastructure\Persistence\Models\UserPermissionOverride;
use App\Infrastructure\Persistence\Repositories\EloquentEmployeeRepository;
use App\Infrastructure\Persistence\Repositories\EloquentModuleRepository;
use App\Infrastructure\Persistence\Repositories\EloquentRoleRepository;
use App\Infrastructure\Persistence\Repositories\EloquentUserRepository;
use App\Infrastructure\Reports\ReportExporter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Puertos (interfaces de Domain/Application) → adaptadores (Infrastructure).
     *
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        TokenServiceInterface::class => SanctumTokenService::class,
        PermissionSynchronizerInterface::class => PermissionSynchronizer::class,
        ReportExporterInterface::class => ReportExporter::class,
    ];

    /** @var array<class-string, class-string> */
    public array $bindings = [
        UserRepositoryInterface::class => EloquentUserRepository::class,
        RoleRepositoryInterface::class => EloquentRoleRepository::class,
        ModuleRepositoryInterface::class => EloquentModuleRepository::class,
        EmployeeRepositoryInterface::class => EloquentEmployeeRepository::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureModels();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configureDocumentation();
    }

    /**
     * Eager loading estricto: cualquier lazy loading lanza excepción fuera de producción
     * (en producción solo se registra en el log para no tirar requests).
     */
    private function configureModels(): void
    {
        $production = $this->app->isProduction();

        Model::preventLazyLoading();
        Model::preventSilentlyDiscardingAttributes(! $production);
        Model::preventAccessingMissingAttributes(! $production);

        if ($production) {
            Model::handleLazyLoadingViolationUsing(static function (Model $model, string $relation): void {
                Log::warning('Lazy loading detectado', ['model' => $model::class, 'relation' => $relation]);
            });
        }

        // Desacopla la BD de los namespaces (model_type = "user", no la clase completa)
        Relation::enforceMorphMap([
            'user' => User::class,
            'role' => Role::class,
            'permission' => Permission::class,
            'module' => Module::class,
            'user_permission_override' => UserPermissionOverride::class,
            'employee' => Employee::class,
        ]);
    }

    private function configureAuthorization(): void
    {
        // El Super Administrador pasa cualquier verificación de permisos
        Gate::before(static fn ($user) => $user instanceof User && $user->isSuperAdmin() ? true : null);
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', static fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('login', static fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('refresh', static fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        // Evita adivinar la contraseña actual por fuerza bruta desde una sesión robada
        RateLimiter::for('password', static fn (Request $request) => Limit::perMinute(5)->by((string) $request->user()?->id));
    }

    /**
     * Documentación OpenAPI (dedoc/scramble) → /docs/api y /docs/api.json
     */
    private function configureDocumentation(): void
    {
        // Seguridad Bearer: config/scramble.php → security_strategy (rutas con auth:sanctum).
        // Fuera de "local" la documentación solo es visible si API_DOCS_PUBLIC=true
        Gate::define('viewApiDocs', static fn (?User $user = null): bool => (bool) config('api.docs_public'));
    }
}
