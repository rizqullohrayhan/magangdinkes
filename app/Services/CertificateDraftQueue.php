<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Enums\PlacementStatus;
use App\Jobs\GenerateCertificateDraft;
use App\Models\CertificateDraftRequest;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Records placement-level requests under lock and dispatches SDMK bulk certificate draft jobs. */
class CertificateDraftQueue
{
    /**
     * Process each placement ID in its own transaction. Skip missing placements, existing non-rejected
     * certificates and pending requests. Replace failed requests, dispatch a job after the transaction
     * returns and store an error if dispatch fails. Count successful dispatches.
     *
     * @param array $ids Placement IDs selected for draft generation.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @return int Number of requests whose jobs were dispatched successfully.
     */
    public function dispatch(array $ids, User $actor): int
    {
        $count = 0;
        foreach ($ids as $id) {
            $request = DB::transaction(/** Replace a failed draft request under the placement lock while preserving requests still in progress. */ function () use ($id, $actor): ?CertificateDraftRequest {
                $placement = Placement::query()->lockForUpdate()->find($id);
                if (! $placement || $placement->status === PlacementStatus::CANCELLED || $placement->certificate()->where('status', '!=', CertificateStatus::REJECTED)->exists()) {
                    return null;
                }

                $current = $placement->certificateDraftRequest()->first();
                if ($current && $current->error === null) {
                    return null;
                }
                $current?->delete();

                return $placement->certificateDraftRequest()->create(['actor_id' => $actor->id]);
            });
            if ($request === null) {
                continue;
            }

            try {
                GenerateCertificateDraft::dispatch($request->id);
                $count++;
            } catch (Throwable $error) {
                report($error);
                $request->update(['error' => 'Antrean tidak tersedia. Silakan coba lagi.']);
            }
        }

        return $count;
    }
}
