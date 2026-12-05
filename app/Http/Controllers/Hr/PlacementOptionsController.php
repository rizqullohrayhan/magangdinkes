<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLocation;
use App\Models\Supervisor;
use App\Services\SubdivisionQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlacementOptionsController extends Controller
{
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
            ->whereHas('user', fn ($query) => $query->active())->with('user:id,name')->orderBy('id')->get(['id', 'user_id', 'subdivision_id'])->groupBy('subdivision_id');
        $locations = AttendanceLocation::query()->active()
            ->where(fn ($query) => $query->whereNull('subdivision_id')->orWhereIn('subdivision_id', $subdivisionIds))
            ->orderBy('name')->get(['id', 'name', 'subdivision_id']);
        $sharedLocations = $locations->whereNull('subdivision_id')->toBase()->map(fn (AttendanceLocation $location): array => ['id' => $location->id, 'name' => $location->name]);

        $options = $subdivisions->map(function ($subdivision) use ($supervisors, $locations, $sharedLocations): array {
            return [
                'id' => $subdivision->id,
                'name' => $subdivision->name,
                'division' => $subdivision->division->name,
                'remaining' => $subdivision->period_remaining,
                'quota_windows' => $subdivision->quota_windows,
                'has_quota' => $subdivision->has_period_quota,
                'supervisors' => ($supervisors->get($subdivision->id) ?? collect())
                    ->map(fn (Supervisor $supervisor): array => ['id' => $supervisor->id, 'name' => $supervisor->user->name])->values()->all(),
                'locations' => $sharedLocations->merge($locations->where('subdivision_id', $subdivision->id)
                    ->map(fn (AttendanceLocation $location): array => ['id' => $location->id, 'name' => $location->name]))->values()->all(),
            ];
        });

        return response()->json(['subdivisions' => $options]);
    }
}
