<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\ImportMasterDataRequest;
use App\Http\Requests\Hr\MasterDataRequest;
use App\Services\MasterDataService;
use App\Services\RenstraImportService;
use App\Services\SupervisorImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Routes SDMK master data pages and writes through MasterDataPolicy and MasterDataService. */
class MasterDataController extends Controller
{
    /**
     * Download the CSV column headings accepted by the Renstra importer.
     *
     * @return Response
     * @throws \Illuminate\Auth\Access\AuthorizationException If master data management is denied.
     */
    public function renstraTemplate(): Response
    {
        Gate::authorize('manage', MasterDataService::class);

        return response(implode(',', array_keys(RenstraImportService::RULES))."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-renstra.csv"',
        ]);
    }

    /**
     * Import Renstra rows and report the counts of new and duplicate records.
     *
     * @param ImportMasterDataRequest $request Authorized request with a validated spreadsheet upload.
     * @param RenstraImportService $service Transactional Renstra importer.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If the spreadsheet contents are invalid.
     */
    public function importRenstra(ImportMasterDataRequest $request, RenstraImportService $service): RedirectResponse
    {
        $result = $service->import($request->file('renstra_file'));

        return to_route('hr.master.renstra.index')->with(
            'renstra_import_status',
            "Impor Renstra selesai. {$result['created']} data ditambahkan dan {$result['skipped']} duplikat dilewati.",
        );
    }

    /**
     * Download the CSV column headings for importing Pembimbing accounts.
     *
     * @return Response
     * @throws \Illuminate\Auth\Access\AuthorizationException If master data management is denied.
     */
    public function supervisorTemplate(): Response
    {
        Gate::authorize('manage', MasterDataService::class);

        return response(implode(',', array_keys(SupervisorImportService::RULES))."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-pembimbing.csv"',
        ]);
    }

    /**
     * Import Pembimbing accounts and report the new and duplicate row counts.
     *
     * @param ImportMasterDataRequest $request Authorized spreadsheet upload.
     * @param SupervisorImportService $service Transactional account importer.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If the spreadsheet contents are invalid.
     */
    public function importSupervisors(ImportMasterDataRequest $request, SupervisorImportService $service): RedirectResponse
    {
        $result = $service->import($request->file('supervisor_file'));

        return to_route('hr.master.supervisors.index')->with(
            'supervisors_import_status',
            "Impor Pembimbing selesai. {$result['created']} akun dibuat dan {$result['skipped']} duplikat dilewati.",
        );
    }

    /**
     * Authorize master data access and render the requested resource page.
     *
     * @param string $resource SDMK master data resource key from the route.
     * @param MasterDataService $service Resource lookup and transactional SDMK master data service.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function index(Request $request, string $resource, MasterDataService $service): View
    {
        Gate::authorize('viewAny', MasterDataService::class);

        return view('hr.master-data', $service->pageData($resource, $request->boolean('archive'), $request->integer('archive_record')));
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
    public function store(MasterDataRequest $request, string $resource, MasterDataService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('manage', MasterDataService::class);
        ['model' => $record, 'restored' => $restored] = $service->createWithResult($resource, $request->validated());
        $message = $service->pageData($resource)['title'].' berhasil ditambahkan.';
        if ($restored) {
            $key = $record->code ?? $record->name;
            $count = $service->archivedChildren($record);
            $message = "Data {$key} sebelumnya telah dihapus dan kini dipulihkan dengan data baru. {$count} data turunan masih diarsipkan.";
        }

        if ($request->expectsJson()) {
            return response()->json(['id' => $record->id, 'restored' => $restored, 'message' => $message], $restored ? 200 : 201);
        }

        return back()->with('status', $message);
    }

    /**
     * Authorize and restore only the selected archived master record.
     *
     * @throws \Illuminate\Validation\ValidationException If the record conflicts with live master data.
     */
    public function restore(string $record, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('restore', MasterDataService::class);
        $model = $service->restore($resource, (int) $record);
        $count = $service->archivedChildren($model);

        return back()->with('status', "Data berhasil dipulihkan. {$count} data turunan masih diarsipkan.");
    }

    /** @return RedirectResponse Confirmation of explicitly restored master children. */
    public function restoreChildren(string $record, string $resource, MasterDataService $service): RedirectResponse
    {
        Gate::authorize('restore', MasterDataService::class);
        $count = $service->restoreChildren($resource, (int) $record);

        return back()->with('status', "{$count} data turunan berhasil dipulihkan.");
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
