<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\MasterDataRequest;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Routes SDMK master data pages and writes through MasterDataPolicy and MasterDataService. */
class MasterDataController extends Controller
{
    /**
     * Authorize master data access and render the requested resource page.
     *
     * @param string $resource SDMK master data resource key from the route.
     * @param MasterDataService $service Resource lookup and transactional SDMK master data service.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function index(string $resource, MasterDataService $service): View
    {
        Gate::authorize('viewAny', MasterDataService::class);

        return view('hr.master-data', $service->pageData($resource));
    }

    /**
     * Authorize management, create a resource from validated fields and redirect with confirmation.
     *
     * @param MasterDataRequest $request Validated master data form request.
     * @param string $resource SDMK master data resource key from the route.
     * @param MasterDataService $service Resource lookup and transactional SDMK master data service.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function store(MasterDataRequest $request, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        $service->create($resource, $request->validated());

        return back()->with('status', $service->pageData($resource)['title'].' berhasil ditambahkan.');
    }

    /**
     * Authorize management and update the route record using resource-specific service rules.
     *
     * @param MasterDataRequest $request Validated master data form request.
     * @param string $record Master data record ID from the route, converted to an integer by the action.
     * @param string $resource SDMK master data resource key from the route.
     * @param MasterDataService $service Resource lookup and transactional SDMK master data service.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function update(MasterDataRequest $request, string $record, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        $service->update($resource, (int) $record, $request->validated());

        return back()->with('status', $service->pageData($resource)['title'].' berhasil diperbarui.');
    }

    /**
     * Authorize management and delete or deactivate the resource after service checks.
     *
     * @param string $record Master data record ID from the route, converted to an integer by the action.
     * @param string $resource SDMK master data resource key from the route.
     * @param MasterDataService $service Resource lookup and transactional SDMK master data service.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function destroy(string $record, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        $service->delete($resource, (int) $record);

        return back()->with('status', $service->pageData($resource)['title'].' berhasil diperbarui.');
    }
}
