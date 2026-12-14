<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Models\AcceptanceLetter;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams private acceptance letters for SDMK, accepted interns and signed public status links. */
class AcceptanceLetterDownloadController extends Controller
{
    /**
     * Authorize AcceptanceLetterPolicy manage and serve the existing DOCX draft.
     *
     * @param AcceptanceLetter $letter Acceptance letter selected for issuance or download.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function draft(AcceptanceLetter $letter): StreamedResponse
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return $this->serve($letter, $letter->draft_path, 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    /**
     * Authorize AcceptanceLetterPolicy downloadFinal before serving the issued PDF.
     *
     * @param AcceptanceLetter $letter Acceptance letter selected for issuance or download.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function final(AcceptanceLetter $letter): StreamedResponse
    {
        Gate::authorize('downloadFinal', $letter);

        return $this->publicFinal($letter);
    }

    /**
     * Serve an issued acceptance letter's PDF. The public route applies signed-link middleware before this
     * action.
     *
     * @param AcceptanceLetter $letter Acceptance letter selected for issuance or download.
     * @return StreamedResponse
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function publicFinal(AcceptanceLetter $letter): StreamedResponse
    {
        abort_unless($letter->status === LetterStatus::ISSUED, 404, 'Surat penerimaan belum tersedia.');
        abort_if($letter->is_draft_stale && $letter->application->placements()
            ->where('status', \App\Enums\PlacementStatus::CANCELLED)->exists(), 404, 'Surat penerimaan sedang diperbarui.');

        return $this->serve($letter, $letter->final_path, 'pdf', 'application/pdf');
    }

    /**
     * Serve an existing private file under its tracking code, with inline display for PDFs.
     *
     * @param AcceptanceLetter $letter Acceptance letter selected for issuance or download.
     * @param string|null $path Relative path on the private local disk.
     * @param string $extension Download filename extension matching the stored artifact.
     * @param string $mime Content type used for the download response.
     * @return StreamedResponse
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    private function serve(AcceptanceLetter $letter, ?string $path, string $extension, string $mime): StreamedResponse
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            throw new HttpResponseException(response()->view('public.letter-unavailable', [], 404));
        }
        $code = preg_replace('/[^A-Za-z0-9_-]/', '-', $letter->application->tracking_code);

        return Storage::disk('local')->response($path, "Surat-Penerimaan-{$code}.{$extension}", [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ], $mime === 'application/pdf' ? 'inline' : 'attachment');
    }
}
