<?php

namespace App\Jobs;

use App\Services\AcceptanceLetterService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;

class GenerateAcceptanceLetter implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $applicationId, public ?int $actor) {}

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
