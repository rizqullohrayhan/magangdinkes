<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLocation;
use App\Models\Supervisor;
use App\Services\SubdivisionQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Supplies subdivision, supervisor, attendance location and quota options for the SDMK placement form. */
class PlacementOptionsController extends Controller
{
    /**
     * Validate an ordered period and optional placement ID excluded from usage. Return each subdivision's
     * remaining capacity, eligible supervisors, and active shared or subdivision-specific locations.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param SubdivisionQuotaService $quotas Source of quota and subdivision availability.
     * @return JsonResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function __invoke(Request $request, SubdivisionQuotaService $quotas): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'placement_id' => ['nullable', 'integer', 'exists:placements,id'],
        ]);

        $subdivisions = $quotas->options(
            $validated['start_date'],
            $validated['end_date'],
            $validated['placement_id'] ?? null,
        );

        $subdivisionIds = $subdivisions->modelKeys();
        $supervisors = Supervisor::query()->whereIn('subdivision_id', $subdivisionIds)
            ->whereHas('user', /** Require an active user for an eligible supervisor. */ fn ($query) => $query->active())->with('user:id,name')->orderBy('id')->get(['id', 'user_id', 'subdivision_id'])->groupBy('subdivision_id');
        $locations = AttendanceLocation::query()->active()
            ->where(/** Include both shared and subdivision-specific attendance locations. */ fn ($query) => $query->whereNull('subdivision_id')->orWhereIn('subdivision_id', $subdivisionIds))
            ->orderBy('name')->get(['id', 'name', 'subdivision_id']);
        $sharedLocations = $locations->whereNull('subdivision_id')->toBase()->map(/** Map each shared location to an ID and name. */ fn (AttendanceLocation $location): array => ['id' => $location->id, 'name' => $location->name]);

        $options = $subdivisions->map(/** Compose one subdivision option with capacity and scoped resources. */ function ($subdivision) use ($supervisors, $locations, $sharedLocations): array {
            return [
                'id' => $subdivision->id,
                'name' => $subdivision->name,
                'division' => $subdivision->division->name,
                'remaining' => $subdivision->period_remaining,
                'capacity' => $subdivision->period_quota,
                'usage_changes' => (object) $subdivision->usage_changes,
                'has_quota' => $subdivision->has_period_quota,
                'supervisors' => ($supervisors->get($subdivision->id) ?? collect())
                    ->map(/** Map eligible supervisors to their account display names. */ fn (Supervisor $supervisor): array => ['id' => $supervisor->id, 'name' => $supervisor->user->name])->values()->all(),
                'locations' => $sharedLocations->merge($locations->where('subdivision_id', $subdivision->id)
                    ->map(/** Map subdivision attendance locations to IDs and names. */ fn (AttendanceLocation $location): array => ['id' => $location->id, 'name' => $location->name]))->values()->all(),
            ];
        });

        return response()->json(['subdivisions' => $options]);
    }
}
