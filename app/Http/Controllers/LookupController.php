<?php

namespace App\Http\Controllers;

use App\Http\Requests\LookupRequest;
use App\Models\Application;
use App\Models\Institution;
use App\Models\Placement;
use App\Models\Project;
use App\Models\RenstraItem;
use App\Models\Supervisor;
use App\Models\User;
use App\Services\SelectLookupService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** Provide scoped display choices for large public, SDMK and supervisor form lists. */
class LookupController extends Controller
{
    /** Inject the shared paginated response builder. */
    public function __construct(private readonly SelectLookupService $lookups) {}

    /** @return JsonResponse Public institution IDs and names for the application form. */
    public function institutions(LookupRequest $request): JsonResponse
    {
        return $this->lookups->results($request, Institution::query(), 'institutions.id', 'name');
    }

    /** @return JsonResponse Account display names for the SDMK audit filter. */
    public function auditUsers(LookupRequest $request): JsonResponse
    {
        return $this->lookups->results($request, User::query(), 'users.id', 'name');
    }

    /** @return JsonResponse Supervisors used by the placement filter, including historical accounts. */
    public function placementSupervisors(LookupRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Placement::class);

        return $this->supervisors($request, Supervisor::query());
    }

    /** @return JsonResponse Supervisor choices available to the SDMK bulk acceptance form. */
    public function applicationSupervisors(LookupRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Application::class);

        return $this->supervisors($request, Supervisor::query());
    }

    /** @return JsonResponse Active supervisors assigned to the selected subdivision. */
    public function subdivisionSupervisors(LookupRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Placement::class);
        if (! $request->validated('subdivision_id')) {
            return response()->json(['results' => [], 'pagination' => ['more' => false]]);
        }

        return $this->supervisors($request, Supervisor::query()
            ->where('supervisors.subdivision_id', $request->validated('subdivision_id'))
            ->whereHas('user', fn (Builder $users) => $users->active()));
    }

    /** @return JsonResponse Active planning items available on the supervisor project page. */
    public function renstra(LookupRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Project::class);

        return $this->lookups->results(
            $request, RenstraItem::query()->active(), 'renstra_items.id', 'program_name',
            ['code', 'indicator'],
            fn ($row) => implode(' · ', array_filter([$row->code, $row->text, $row->indicator])),
        );
    }

    /** @return JsonResponse The actor's active placements that can still be added to the project. */
    public function projectPlacements(LookupRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);
        $supervisor = $request->user()->supervisor;
        abort_if($supervisor === null, 403);

        $placements = Placement::query()
            ->join('interns', 'interns.id', '=', 'placements.intern_id')
            ->join('users', 'users.id', '=', 'interns.user_id')
            ->where('placements.supervisor_id', $supervisor->id)
            ->active()
            ->whereNotIn('placements.id', $project->projectMembers()->select('placement_id'));

        return $this->lookups->results($request, $placements, 'placements.id', 'users.name');
    }

    /**
     * Join names and subdivisions before pagination to keep query count independent of result size.
     *
     * @param  Builder<Supervisor>  $query  Scoped supervisors eligible for this form.
     * @return JsonResponse Paginated display names with subdivision context.
     */
    private function supervisors(LookupRequest $request, Builder $query): JsonResponse
    {
        return $this->lookups->results(
            $request,
            $query->join('users', 'users.id', '=', 'supervisors.user_id')
                ->leftJoin('subdivisions', 'subdivisions.id', '=', 'supervisors.subdivision_id'),
            'supervisors.id', 'users.name', ['subdivisions.name as subdivision_name'],
            fn ($row) => $row->subdivision_name ? $row->text.' ('.$row->subdivision_name.')' : $row->text,
        );
    }
}
