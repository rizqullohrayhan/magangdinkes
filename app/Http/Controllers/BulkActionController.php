<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkActionRequest;
use App\Services\BulkDecisionService;
use Illuminate\Http\RedirectResponse;

class BulkActionController extends Controller
{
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
