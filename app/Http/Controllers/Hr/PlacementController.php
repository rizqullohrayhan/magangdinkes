<?php

namespace App\Http\Controllers\Hr;

use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UpdatePlacementRequest;
use App\Models\Placement;
use App\Services\ApplicationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlacementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,completed,cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $placements = Placement::query()
            ->with([
                'application:id,full_name,email,tracking_code',
                'intern.user:id,name,email',
                'subdivision.division',
                'supervisor.user:id,name',
                'attendanceLocation:id,name',
            ])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(fn ($query) => $query
                    ->whereHas('intern.user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('application', fn ($applicationQuery) => $applicationQuery->where('tracking_code', 'like', "%{$search}%")));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        Gate::authorize('viewAny', Placement::class);

        return view('hr.placements', [
            'placements' => $placements,
            'statuses' => PlacementStatus::cases(),
            'filters' => $filters,
            'optionsUrl' => route('hr.placement-options'),
        ]);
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
