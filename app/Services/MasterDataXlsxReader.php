<?php

namespace App\Services;

use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use ZipArchive;

/** Reads populated cells from the first worksheet of a bounded master data Excel upload. */
class MasterDataXlsxReader
{
    /**
     * Return cells in the expected columns as text, retaining worksheet row numbers.
     * Load only the first sheet, reject formula and error cells, and release the workbook on exit.
     *
     * @param UploadedFile $file Validated temporary XLSX upload.
     * @param int $columnCount Number of columns in the resource template.
     * @param string $errorField Upload field receiving validation messages.
     * @return Generator<int, list<string>>
     * @throws ValidationException If the workbook or one of its cells cannot be imported.
     */
    public function read(UploadedFile $file, int $columnCount, string $errorField): Generator
    {
        $path = $file->getPathname();
        $this->checkArchive($path, $errorField);

        $reader = new Xlsx;
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);
        try {
            $firstSheet = $reader->listWorksheetNames($path)[0] ?? null;
            if ($firstSheet === null) {
                throw ValidationException::withMessages([$errorField => 'Berkas XLSX harus berisi lembar kerja.']);
            }
            $workbook = $reader->setLoadSheetsOnly($firstSheet)->load($path);
        } catch (\PhpOffice\PhpSpreadsheet\Exception | \ErrorException) {
            throw ValidationException::withMessages([$errorField => 'Berkas XLSX tidak dapat dibaca.']);
        }

        try {
            $emptyRow = array_fill(0, $columnCount, '');
            $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
            $rows = [1 => $emptyRow];
            $sheet = $workbook->getSheet(0);
            foreach ($sheet->getCoordinates() as $address) {
                [$column, $row] = Coordinate::coordinateFromString($address);
                $columnIndex = Coordinate::columnIndexFromString($column) - 1;
                $cell = $sheet->getCell($address);
                $value = $cell->getValue();
                if (in_array($cell->getDataType(), [DataType::TYPE_FORMULA, DataType::TYPE_ERROR], true)) {
                    throw ValidationException::withMessages([$errorField => "Sel {$address} harus berisi nilai biasa tanpa rumus atau galat Excel."]);
                }
                if ($value === null || $value === '') {
                    continue;
                }
                if ($columnIndex >= $columnCount) {
                    throw ValidationException::withMessages([$errorField => "Baris {$row} hanya boleh berisi data pada kolom A sampai {$lastColumn}."]);
                }

                $rows[$row] ??= $emptyRow;
                $rows[$row][$columnIndex] = match (true) {
                    $value instanceof RichText => $value->getPlainText(),
                    is_bool($value) => $value ? '1' : '0',
                    default => (string) $value,
                };
                if (count($rows) > 1001) {
                    throw ValidationException::withMessages([$errorField => 'Maksimal 1.000 baris data dalam satu impor.']);
                }
            }
            ksort($rows, SORT_NUMERIC);

            yield from $rows;
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    /**
     * Bound the expanded package before PhpSpreadsheet reads its XML.
     *
     * @param string $path Temporary upload path.
     * @param string $errorField Upload field receiving validation messages.
     * @return void
     * @throws ValidationException If the ZIP container is invalid or exceeds the processing limits.
     */
    private function checkArchive(string $path, string $errorField): void
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages([$errorField => 'Berkas XLSX tidak valid.']);
        }

        try {
            if ($archive->numFiles > 256) {
                throw ValidationException::withMessages([$errorField => 'Struktur berkas XLSX terlalu besar.']);
            }

            $size = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $size += $archive->statIndex($index)['size'];
                if ($size > 8 * 1024 * 1024) {
                    throw ValidationException::withMessages([$errorField => 'Isi berkas XLSX melebihi 8 MB setelah diekstrak.']);
                }
            }
        } finally {
            $archive->close();
        }
    }
}
