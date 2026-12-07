<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/** Validates placement deliverable uploads by extension, detected MIME and selected file structure markers. */
class FinalProductFile implements ValidationRule
{
    private const MIME = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'zip' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
    ];

    private const OLE_STREAMS = [
        'doc' => ['WordDocument'],
        'xls' => ['Workbook', 'Book'],
        'ppt' => ['PowerPoint Document'],
    ];

    private const OPEN_XML = [
        'docx' => ['word/document.xml', 'wordprocessingml.document.main+xml'],
        'xlsx' => ['xl/workbook.xml', 'spreadsheetml.sheet.main+xml'],
        'pptx' => ['ppt/presentation.xml', 'presentationml.presentation.main+xml'],
    ];

    /**
     * Check a final report product upload against the allowed format and its contents.
     *
     * Read MIME from the temporary file and match it to the client extension.
     * Inspect generic OLE files and ZIP or Open XML containers before accepting them.
     *
     * @param string $attribute Field name supplied by the validator.
     * @param mixed $value Candidate uploaded file.
     * @param Closure $fail Validator callback invoked when format checks fail.
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('Pilih berkas hasil produk.');

            return;
        }
        $extension = strtolower($value->getClientOriginalExtension());
        $path = $value->getPathname();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! in_array($mime, self::MIME[$extension] ?? [], true)
            || ((isset(self::OPEN_XML[$extension]) || $extension === 'zip') && ! $this->validArchive($path, $extension))
            || (in_array($mime, ['application/x-ole-storage', 'application/CDFV2'], true) && ! $this->validOfficeStorage($path, $extension))) {
            $fail('Jenis berkas harus PDF, Word, Excel, PowerPoint, ZIP, PNG, atau JPEG dan sesuai dengan isinya.');
        }
    }

    /**
     * Check generic OLE bytes for the compound file signature and an expected stream marker.
     *
     * @param string $path Temporary upload path read in full.
     * @param string $extension Lowercase legacy Office extension selecting the stream markers.
     * @return bool Whether the signature and at least one UTF-16LE stream marker are found.
     */
    private function validOfficeStorage(string $path, string $extension): bool
    {
        $bytes = file_get_contents($path);
        if (! is_string($bytes) || ! str_starts_with($bytes, hex2bin('d0cf11e0a1b11ae1'))) {
            return false;
        }

        foreach (self::OLE_STREAMS[$extension] ?? [] as $stream) {
            if (str_contains($bytes, mb_convert_encoding($stream, 'UTF-16LE', 'UTF-8')."\0\0")) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check that a ZIP can be opened read-only and, for Open XML, resembles the requested subtype.
     *
     * For Office files, inspect up to 128 KiB of the content type manifest and
     * require the expected document entry. Close the handle after inspection.
     *
     * @param string $path Temporary upload file path.
     * @param string $extension Lowercase zip, docx, xlsx or pptx extension.
     * @return bool Whether the archive passes the applicable checks.
     */
    private function validArchive(string $path, string $extension): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        try {
            if ($extension === 'zip') {
                return true;
            }

            [$part, $contentType] = self::OPEN_XML[$extension];
            $types = $zip->getFromName('[Content_Types].xml', 131072);

            return is_string($types) && str_contains($types, $contentType) && $zip->locateName($part) !== false;
        } finally {
            $zip->close();
        }
    }
}
