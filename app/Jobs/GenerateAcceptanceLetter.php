<?php

namespace App\Jobs;

use App\Services\AcceptanceLetterService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;

/**
 * Queues draft generation after SDMK accepts an application and reports missing prerequisites to the
 * application log.
 */
class GenerateAcceptanceLetter implements ShouldQueue
{
    use Queueable;

    /**
     * Capture the application and optional audit actor for queued letter generation.
     *
     * @param int $applicationId Primary key of the application that owns the letter.
     * @param int|null $actor User who initiates the operation and is recorded as its actor.
     */
    public function __construct(public int $applicationId, public ?int $actor) {}

    /**
     * Generate the acceptance letter through AcceptanceLetterService. Log validation details as a notice
     * so SDMK can resolve prerequisites and retry manually.
     *
     * @param AcceptanceLetterService $letters Draft generator invoked for the accepted application.
     * @return void
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \RuntimeException If the document or image cannot be saved or encoded.
     */
    public function handle(AcceptanceLetterService $letters): void
    {
        try {
            $letters->generate($this->applicationId, $this->actor);
        } catch (ValidationException $error) {
            // SDMK can complete the missing prerequisites and generate from the letter list.
            logger()->notice('Acceptance letter draft requires SDMK action.', [
                'application_id' => $this->applicationId,
                'errors' => $error->errors(),
            ]);
        }
    }
}
