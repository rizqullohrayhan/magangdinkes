<?php

namespace App\Services;

use App\Enums\ActivityLogStatus;
use App\Models\Evaluation;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

/** Fill the original field supervisor template with approved placement activities. */
class LogbookDocxService
{
    /**
     * Generate a private attachment and release the PHPWord copy on failure or after sending.
     *
     * @param Evaluation $evaluation Locked evaluation authorized by the downloadForm policy.
     * @return BinaryFileResponse One-time Word attachment.
     * @throws ValidationException When no approved activities exist.
     * @throws Throwable If generation or response preparation fails.
     */
    public function download(Evaluation $evaluation): BinaryFileResponse
    {
        $placement = $evaluation->placement;
        $logs = $placement->activityLogs()->status(ActivityLogStatus::APPROVED)
            ->orderBy('date')->orderBy('start_time')->orderBy('id')->get(['date', 'description']);
        if ($logs->isEmpty()) {
            throw ValidationException::withMessages(['logbook' => 'Belum ada log yang divalidasi']);
        }

        $placement->loadMissing(['intern.user', 'intern.institution', 'supervisor.user', 'subdivision']);
        $intern = $placement->intern;
        $supervisor = $placement->supervisor;
        $fields = [
            'year' => $placement->start_date->year,
            'subdivision' => $placement->subdivision?->name,
            'nama_mahasiswa' => $intern->user->name,
            'nama_pembimbing' => $supervisor?->user?->name,
            'jabatan_pembimbing' => $supervisor?->position,
            'universitas' => $intern->institution?->name ?: $intern->institution_name,
            'jurusan' => $intern->major,
            'tgl_surat' => now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y'),
            'nip_pembimbing' => $supervisor?->employee_number,
        ];

        $escaping = Settings::isOutputEscapingEnabled();
        $previousDirectory = Settings::getTempDir();
        $directory = storage_path('app/private/logbook-'.Str::uuid());
        $path = $directory.'.docx';
        try {
            // Isolate even the temporary copy created before the constructor returns.
            File::ensureDirectoryExists($directory, 0700);
            Settings::setTempDir($directory);
            Settings::setOutputEscapingEnabled(true);
            $template = new TemplateProcessor(resource_path('templates/logbook-harian-pembimbing-lapangan.docx'));
            $template->cloneRow('no', $logs->count());
            foreach ($fields as $key => $value) {
                $template->setValue($key, $this->text($value));
            }
            foreach ($logs as $index => $log) {
                $row = $index + 1;
                $template->setValue("no#{$row}", (string) $row);
                $template->setValue("tgl_kegiatan#{$row}", $log->date->locale('id')->translatedFormat('l, j F Y'));
                // TemplateProcessor converts line breaks to Word breaks after XML escaping.
                $template->setValue("kegiatan#{$row}", $this->text($log->description));
            }
            $template->saveAs($path);
            $this->repeatActivityHeader($path);
            clearstatcache(true, $path);

            return response()->download($path, 'logbook-harian-'.$intern->documentSuffix().'.docx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $error) {
            File::delete($path);
            throw $error;
        } finally {
            unset($template);
            Settings::setTempDir($previousDirectory);
            Settings::setOutputEscapingEnabled($escaping);
            File::deleteDirectory($directory);
        }
    }

    /**
     * Repeat the four-column heading on subsequent pages of the generated copy only.
     *
     * @param string $path Private output file.
     * @return void
     * @throws \RuntimeException If the expected activity table cannot be read or saved.
     */
    private function repeatActivityHeader(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Dokumen logbook tidak dapat dibuka.');
        }
        try {
            $document = new DOMDocument();
            $document->loadXML($zip->getFromName('word/document.xml'), LIBXML_NONET);
            $xpath = new DOMXPath($document);
            $header = $xpath->query('//w:tbl/w:tr[1][count(w:tc)=4]')->item(0);
            if (! $header) {
                throw new \RuntimeException('Tabel kegiatan tidak ditemukan.');
            }
            $properties = $xpath->query('w:trPr', $header)->item(0)
                ?? $header->insertBefore($document->createElementNS($header->namespaceURI, 'w:trPr'), $header->firstChild);
            if (! $xpath->query('w:tblHeader', $properties)->length) {
                $properties->appendChild($document->createElementNS($header->namespaceURI, 'w:tblHeader'));
            }
            // DOM normalizes quote entities in text nodes. Preserve PHPWord's explicit escaping.
            $xml = preg_replace_callback('/>([^<]+)</u', static fn (array $match): string =>
                '>'.str_replace(['"', "'"], ['&quot;', '&apos;'], $match[1]).'<', $document->saveXML());
            if (! $zip->addFromString('word/document.xml', $xml)) {
                throw new \RuntimeException('Dokumen logbook tidak dapat disimpan.');
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Exclude invalid XML controls and prevent user text from becoming a template macro.
     *
     * @param mixed $value Database field.
     * @return string Plain text for PHPWord to escape.
     */
    private function text(mixed $value): string
    {
        $text = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value);

        return filled($text) ? str_replace('${', "$\u{200B}{", $text) : '-';
    }
}
