<?php

namespace App\Jobs;

use App\Models\Certificate;
use App\Models\CertificateDraftRequest;
use App\Models\Placement;
use App\Models\User;
use App\Services\CertificateWorkflowService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;
use Throwable;

class GenerateCertificateDraft implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $requestId) {}

    public function handle(CertificateWorkflowService $workflow): void
    {
        $request = CertificateDraftRequest::query()->whereNull('error')->find($this->requestId);
        if (! $request) {
            return;
        }

        try {
            $actor = User::query()->findOrFail($request->actor_id);
            if (! $actor->can('create', Certificate::class) || ! $actor->is_active) {
                throw ValidationException::withMessages(['certificate' => 'Akun peminta tidak lagi memiliki akses SDMK.']);
            }
            $workflow->createDraft(Placement::query()->findOrFail($request->placement_id), $actor, requestId: $request->id);
        } catch (ValidationException $error) {
            $request->update(['error' => $error->validator->errors()->first()]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        CertificateDraftRequest::query()->whereKey($this->requestId)
            ->update(['error' => 'Pembuatan draft gagal. Silakan coba lagi.']);
    }
}
