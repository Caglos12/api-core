<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ActivityResource;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Activitylog\Models\Activity;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

#[Group('Auditoría', 'Bitácora de cambios (spatie/laravel-activitylog). Permiso: audit.list', weight: 6)]
final class ActivityLogController extends Controller
{
    /**
     * Bitácora de actividad.
     *
     * Permiso: `audit.list`
     */
    #[QueryParameter('filter[log_name]', 'auth, users, roles, modules, permissions', type: 'string')]
    #[QueryParameter('filter[event]', 'created, updated, deleted, login, logout, ...', type: 'string')]
    #[QueryParameter('filter[subject_type]', 'user, role, module', type: 'string')]
    #[QueryParameter('filter[subject_id]', type: 'int')]
    #[QueryParameter('filter[causer_id]', type: 'int')]
    #[QueryParameter('sort', 'created_at o -created_at', type: 'string', example: '-created_at')]
    #[QueryParameter('page', type: 'int', example: 1)]
    #[QueryParameter('per_page', type: 'int', example: 15)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $activities = QueryBuilder::for(Activity::class)
            ->with('causer')
            ->allowedFilters([
                AllowedFilter::exact('log_name'),
                AllowedFilter::exact('event'),
                AllowedFilter::exact('subject_type'),
                AllowedFilter::exact('subject_id'),
                AllowedFilter::exact('causer_id'),
            ])
            ->allowedSorts(['id', 'created_at'])
            ->defaultSort('-id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return ActivityResource::collection($activities)->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Ver registro de actividad.
     *
     * Incluye los valores anteriores (`properties.old`) y nuevos (`properties.attributes`).
     * Permiso: `audit.view`
     */
    public function show(Activity $activity): ActivityResource
    {
        return ActivityResource::make($activity->load('causer'))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }
}
