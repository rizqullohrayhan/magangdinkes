<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\GeocodeRequest;
use App\Services\AddressGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** Provides SDMK address suggestions for the attendance location editor through AddressGeocoder. */
class GeocodeController extends Controller
{
    /**
     * Authorize master data listing and return address search results as JSON.
     *
     * @param GeocodeRequest $request Validated geocode form request.
     * @param AddressGeocoder $geocoder Configured address search adapter.
     * @return JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function index(GeocodeRequest $request, AddressGeocoder $geocoder): JsonResponse
    {
        Gate::authorize('viewAny', \App\Services\MasterDataService::class);

        return response()->json(['results' => $geocoder->search($request->validated('q'))]);
    }
}
