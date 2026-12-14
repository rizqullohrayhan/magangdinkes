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

/**
 * Handles SDMK placement browsing, reassignment and cancellation through PlacementPolicy and
 * ApplicationWorkflowService.
 */
class PlacementController extends Controller
{
    /**
     * Authorize placement listing and show status and subdivision filters.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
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

    /**
     * Authorize listing and return placement table JSON.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param PlacementDataTable $dataTable Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function data(Request $request, PlacementDataTable $dataTable)
    {
        Gate::authorize('viewAny', Placement::class);

        return $dataTable->response($request);
    }

    /**
     * Authorize the bound placement, apply the validated reassignment and flash confirmation.
     *
     * @param UpdatePlacementRequest $request Validated update placement form request.
     * @param Placement $placement Route-bound placement or submitted placement ID for the operation.
     * @param ApplicationWorkflowService $workflow Transactional application and placement workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function update(
        UpdatePlacementRequest $request,
        Placement $placement,
        ApplicationWorkflowService $workflow,
    ): RedirectResponse {
        Gate::authorize('update', $placement);
        $workflow->updatePlacement($placement, $request->validated());

        return back()->with('status', 'Penempatan berhasil diperbarui.');
    }

    /**
     * Authorize the placement update ability, then cancel it to free its capacity.
     *
     * @param Placement $placement Route-bound placement or submitted placement ID for the operation.
     * @param ApplicationWorkflowService $workflow Transactional application and placement workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function cancel(\App\Http\Requests\Hr\CancelPlacementRequest $request, Placement $placement, ApplicationWorkflowService $workflow): RedirectResponse
    {
        Gate::authorize('update', $placement);
        $workflow->cancelPlacement($placement, $request->validated());

        return back()->with('status', 'Penempatan dibatalkan. Slot penempatan tersedia kembali.');
    }
}
