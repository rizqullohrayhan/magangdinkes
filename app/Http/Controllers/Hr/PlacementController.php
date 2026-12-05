<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\PlacementDataTable;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UpdatePlacementRequest;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\Supervisor;
use App\Services\ApplicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlacementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Placement::class);

        return view('hr.placements', [
            'statuses' => PlacementStatus::cases(),
            'subdivisions' => Subdivision::query()->orderBy('name')->get(['id', 'name']),
            'supervisors' => Supervisor::query()->with('user:id,name')->orderBy('id')->get(['id', 'user_id']),
            'optionsUrl' => route('hr.placement-options'),
        ]);
    }

    public function data(Request $request, PlacementDataTable $dataTable)
    {
        Gate::authorize('viewAny', Placement::class);

        return $dataTable->response($request);
    }

    public function update(
        UpdatePlacementRequest $request,
        Placement $placement,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('update', $placement);
        $workflow->updatePlacement($placement, $request->validated());

        return back()->with('status', 'Penempatan berhasil diperbarui.');
    }

    public function cancel(Placement $placement, ApplicationWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $placement);
        $workflow->cancelPlacement($placement);

        return back()->with('status', 'Penempatan dibatalkan. Kuota periode tersedia kembali.');
    }
}
