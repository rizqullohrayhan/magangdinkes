<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Jobs\GenerateCertificateDraft;
use App\Models\CertificateDraftRequest;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

class CertificateDraftQueue
{
    public function dispatch(array $ids, User $actor): int
    {
        $count = 0;
        foreach ($ids as $id) {
            $request = DB::transaction(function () use ($id, $actor): ?CertificateDraftRequest {
                $placement = Placement::query()->lockForUpdate()->find($id);
                if (! $placement || $placement->certificate()->where('status', '!=', CertificateStatus::REJECTED)->exists()) {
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
