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

/**
 * Processes a queued certificate_draft_request using CertificateWorkflowService and the actor's
 * current CertificatePolicy access.
 */
class GenerateCertificateDraft implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Capture the persisted request ID for queued certificate generation.
     *
     * @param int $requestId Certificate draft request ID, when the operation runs for queued work.
     */
    public function __construct(public int $requestId) {}

    /**
     * Skip requests that are absent or already failed. Recheck the requesting account's active status and
     * draft permission, then generate the PDF. Save the first validation message on the request; other
     * exceptions can follow queue retry handling.
     *
     * @param CertificateWorkflowService $workflow Draft generator invoked for the queued request.
     * @return void
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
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

    /**
     * Save a generic retryable error on the draft request when the queue reports a terminal failure.
     *
     * @param Throwable|null $exception Failure reported by the queue or the selected bulk operation.
     * @return void
     */
    public function failed(?Throwable $exception): void
    {
        CertificateDraftRequest::query()->whereKey($this->requestId)
            ->update(['error' => 'Pembuatan draft gagal. Silakan coba lagi.']);
    }
}
