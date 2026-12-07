<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkActionRequest;
use App\Services\BulkDecisionService;
use Illuminate\Http\RedirectResponse;

/** Routes supervisor bulk review decisions to BulkDecisionService. */
class BulkActionController extends Controller
{
    /**
     * Process the validated decisions for the selected module and flash the result, skipped records and
     * any selection cap notice.
     *
     * @param BulkActionRequest $request Validated bulk action form request.
     * @param string $module Bulk module key from the route.
     * @param BulkDecisionService $service Dispatcher for individual decisions and summary reporting.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function __invoke(BulkActionRequest $request, string $module, BulkDecisionService $service): RedirectResponse
    {
        $result = $service->run($module, $request->user(), $request->validated());
        $message = "{$result['success']} berhasil, {$result['skipped_count']} dilewati.";
        if ($result['truncated']) {
            $message .= ' Pilihan dibatasi maksimal 200 data per aksi.';
        }

        return back()->with('status', $message)
            ->with('bulk_skipped', $result['skipped'])
            ->with('bulk_skipped_count', $result['skipped_count']);
    }
}
