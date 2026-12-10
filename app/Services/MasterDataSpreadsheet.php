<?php

namespace App\Services;

use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Reads and checks the common spreadsheet format used by SDMK master data imports. */
class MasterDataSpreadsheet
{
    /**
     * Read the expected headers and up to 1,000 nonempty rows, retaining their source record numbers.
     *
     * @param UploadedFile $file Validated temporary XLSX or CSV upload.
     * @param list<string> $fields Expected header names in template order.
     * @param string $errorField Upload field receiving validation messages.
     * @return Generator<int, array<string, string>>
     * @throws ValidationException If the file contents do not match the template.
     */
    public function rows(UploadedFile $file, array $fields, string $errorField): Generator
    {
        $source = strtolower($file->getClientOriginalExtension()) === 'xlsx'
            ? (new MasterDataXlsxReader)->read($file, count($fields), $errorField)
            : $this->readCsv($file, $errorField);

        $count = 0;
        foreach ($source as $record => $cells) {
            if ($record === 1) {
                if ($cells === $fields) {
                    continue;
                }
                throw ValidationException::withMessages([
                    $errorField => 'Judul kolom harus sesuai template: '.implode(', ', $fields).'.',
                ]);
            }

            $cells = array_map(static fn (?string $cell): string => trim($cell ?? '', " \n\r\t"), $cells);
            $content = implode('', $cells);
            if ($content === '') {
                continue;
            }
            if (++$count > 1000) {
                throw ValidationException::withMessages([$errorField => 'Maksimal 1.000 baris data dalam satu impor.']);
            }
            if (count($cells) !== count($fields) || ! mb_check_encoding($cells, 'UTF-8') || str_contains($content, "\0")) {
                throw ValidationException::withMessages([
                    $errorField => "Baris {$record} harus berisi ".count($fields).' kolom dengan pengodean UTF-8.',
                ]);
            }

            yield $record => array_combine($fields, $cells);
        }

        if ($count === 0) {
            throw ValidationException::withMessages([$errorField => 'Berkas impor harus berisi minimal satu baris data.']);
        }
    }

    /**
     * Read UTF-8 CSV with a comma or semicolon delimiter, closing the upload on exit.
     *
     * @param UploadedFile $file Validated temporary CSV upload.
     * @param string $errorField Upload field receiving validation messages.
     * @return Generator<int, array>
     * @throws ValidationException If the file cannot be read.
     */
    private function readCsv(UploadedFile $file, string $errorField): Generator
    {
        $stream = fopen($file->getPathname(), 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages([$errorField => 'Berkas CSV tidak dapat dibaca.']);
        }

        try {
            $header = preg_replace('/^\xEF\xBB\xBF/', '', trim((string) fgets($stream)));
            $delimiter = str_contains($header, ';') ? ';' : ',';
            yield 1 => str_getcsv($header, $delimiter, '"', '');

            $record = 1;
            while (($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
                yield ++$record => $cells;
            }
        } finally {
            fclose($stream);
        }
    }
}
