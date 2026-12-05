<?php

namespace App\Http\Controllers;

use App\Enums\LetterStatus;
use App\Models\AcceptanceLetter;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcceptanceLetterDownloadController extends Controller
{
    public function draft(AcceptanceLetter $letter): StreamedResponse
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return $this->download($letter, $letter->draft_path, 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    public function final(AcceptanceLetter $letter): StreamedResponse
    {
        Gate::authorize('downloadFinal', $letter);

        return $this->publicFinal($letter);
    }

    public function publicFinal(AcceptanceLetter $letter): StreamedResponse
    {
        abort_unless($letter->status === LetterStatus::ISSUED, 404, 'Surat penerimaan belum tersedia.');

        return $this->download($letter, $letter->final_path, 'pdf', 'application/pdf');
    }

    private function download(AcceptanceLetter $letter, ?string $path, string $extension, string $mime): StreamedResponse
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            throw new HttpResponseException(response()->view('public.letter-unavailable', [], 404));
        }
        $code = preg_replace('/[^A-Za-z0-9_-]/', '-', $letter->application->tracking_code);

        return Storage::disk('local')->download($path, "Surat-Penerimaan-{$code}.{$extension}", [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store',
        ]);
    }
}
