<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\MasterDataRequest;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(string $resource, MasterDataService $service): View
    {
        Gate::authorize('viewAny', MasterDataService::class);

        return view('hr.master-data', $service->pageData($resource));
    }

    public function store(MasterDataRequest $request, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        $service->create($resource, $request->validated());

        return back()->with('status', $service->pageData($resource)['title'].' berhasil ditambahkan.');
    }

    public function update(MasterDataRequest $request, string $record, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        $service->update($resource, (int) $record, $request->validated());

        return back()->with('status', $service->pageData($resource)['title'].' berhasil diperbarui.');
    }

    public function destroy(string $record, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        $service->delete($resource, (int) $record);

        return back()->with('status', $service->pageData($resource)['title'].' berhasil diperbarui.');
    }
}
