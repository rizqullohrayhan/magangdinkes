<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\GeocodeRequest;
use App\Services\AddressGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class GeocodeController extends Controller
{
    public function index(GeocodeRequest $request, AddressGeocoder $geocoder): JsonResponse
    {
        Gate::authorize('viewAny', \App\Services\MasterDataService::class);

        return response()->json(['results' => $geocoder->search($request->validated('q'))]);
    }
}
