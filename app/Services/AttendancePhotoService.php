<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Placement;
use DateTimeImmutable;
use DateTimeZone;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Validates live attendance JPEGs for InternPortalService, compares recent placement photos, and
 * produces stamped private-storage payloads.
 */
class AttendancePhotoService
{
    public const DUPLICATE = 'Foto terdeteksi sama dengan presensi sebelumnya, ambil foto langsung';

    private const IN_OUT = ['check_in', 'check_out'];

    /**
     * Validate JPEG MIME, 2 MiB size, short and long side minima of 120 and 160 px, width up to 1,280 px
     * and at most four million pixels. Validate available capture metadata, compare the unmodified image
     * hashes, and stamp the Jakarta time, intern name and GPS coordinates onto the returned JPEG.
     *
     * @param UploadedFile $file Validated upload offered to the workflow.
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @param array $coords Latitude and longitude to include in the visible photo stamp.
     * @return array{sha256: string, dhash: string, bytes: string} The original image hashes and stamped JPEG bytes.
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \RuntimeException If the document or image cannot be saved or encoded.
     */
    public function prepare(UploadedFile $file, Placement $placement, Carbon $now, array $coords): array
    {
        $bytes = $file->get();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $size = @getimagesizefromstring($bytes);
        if ($mime !== 'image/jpeg' || strlen($bytes) > 2 * 1024 * 1024 || ! $size
            || min($size[0], $size[1]) < 120 || max($size[0], $size[1]) < 160
            || $size[0] > 1280 || ! $this->reasonableDimensions($size)) {
            throw ValidationException::withMessages(['photo' => 'Foto harus berupa JPEG yang valid, maksimal 2 MB, dengan sisi pendek minimal 120 px, sisi panjang minimal 160 px, dan lebar maksimal 1280 px.']);
        }

        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'Foto JPEG tidak dapat dibaca. Ambil foto ulang.']);
        }
        $this->assertRecentExif($file, $now);
        // Compare the camera image before the varying time and GPS stamp is added.
        $sha = hash('sha256', $bytes);
        $dhash = $this->dhash($image);
        $this->assertDifferent($placement, $now, $sha, $dhash);

        $name = $placement->intern->user->name;
        $lines = [
            $now->format('d/m/Y H:i:s').' WIB',
            $name,
            sprintf('GPS: %.6F, %.6F', $coords['latitude'], $coords['longitude']),
        ];

        return ['sha256' => $sha, 'dhash' => $dhash, 'bytes' => $this->stamp($image, $lines)];
    }

    /**
     * Require positive dimensions and at most four million pixels before decoding or resizing.
     *
     * @param array $size Dimensions returned by image inspection.
     * @return bool
     */
    private function reasonableDimensions(array $size): bool
    {
        return $size[0] > 0 && $size[1] > 0 && $size[0] * $size[1] <= 4_000_000;
    }

    /**
     * If DateTimeOriginal exists, parse it exactly with a valid supplied offset or Jakarta fallback.
     * Reject malformed dates and captures more than ten minutes old.
     *
     * @param UploadedFile $file Validated upload offered to the workflow.
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function assertRecentExif(UploadedFile $file, Carbon $now): void
    {
        $exif = @exif_read_data($file->getPathname(), 'EXIF', true);
        $original = $exif['EXIF']['DateTimeOriginal'] ?? null;
        if (! is_string($original) || trim($original) === '') {
            return;
        }

        $offset = $exif['EXIF']['OffsetTimeOriginal'] ?? '';
        $zone = new DateTimeZone(is_string($offset) && preg_match('/^[+-](?:0[0-9]|1[0-4]):[0-5][0-9]$/D', $offset) ? $offset : 'Asia/Jakarta');
        $timestamp = DateTimeImmutable::createFromFormat('!Y:m:d H:i:s', trim($original), $zone);
        if (! $timestamp || $timestamp->format('Y:m:d H:i:s') !== trim($original)
            || $timestamp->getTimestamp() < $now->copy()->subMinutes(10)->getTimestamp()) {
            throw ValidationException::withMessages(['photo' => 'Waktu pengambilan foto sudah lebih dari 10 menit atau tidak valid. Ambil foto ulang.']);
        }
    }

    /**
     * Check both attendance directions for the placement from 30 days ago through today. Match raw
     * SHA-256 exactly or dHash within the configured distance, clamped to 0–64. Derive legacy hashes only
     * when both stored hashes are missing.
     *
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @param string $sha SHA-256 of the new photo's unmodified bytes.
     * @param string $dhash Hexadecimal difference hash of the new photo.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function assertDifferent(Placement $placement, Carbon $now, string $sha, string $dhash): void
    {
        $threshold = max(0, min(64, config('attendance.photo_dhash_threshold', 6)));
        $recent = Attendance::query()->where('placement_id', $placement->id)
            ->whereDate('date', '>=', $now->copy()->subDays(30)->toDateString())
            ->whereDate('date', '<=', $now->toDateString())
            ->get([
                'check_in_photo', 'check_in_photo_sha256', 'check_in_photo_dhash',
                'check_out_photo', 'check_out_photo_sha256', 'check_out_photo_dhash',
            ]);

        foreach ($recent as $row) {
            foreach (self::IN_OUT as $field) {
                $oldSha = $row->{$field.'_photo_sha256'};
                $oldDhash = $row->{$field.'_photo_dhash'};
                if (! $oldSha && ! $oldDhash && ($path = $row->{$field.'_photo'})) {
                    [$oldSha, $oldDhash] = $this->legacyHashes($path);
                }
                if ($oldSha === $sha || ($oldDhash && $this->hamming($oldDhash, $dhash) <= $threshold)) {
                    throw ValidationException::withMessages(['photo' => self::DUPLICATE]);
                }
            }
        }
    }

    /**
     * Read a private legacy image up to 2 MiB and derive hashes only when its dimensions and decode are
     * usable.
     *
     * @param string $path Path of the temporary or private file to inspect.
     * @return array{?string, ?string} SHA-256 and dHash, both null for unusable stored files.
     */
    private function legacyHashes(string $path): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($path) || $disk->size($path) > 2 * 1024 * 1024) {
            return [null, null];
        }

        $bytes = $disk->get($path);
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        $decoded = $size && $this->reasonableDimensions($size) ? @imagecreatefromstring($bytes) : false;

        return $decoded ? [hash('sha256', $bytes), $this->dhash($decoded)] : [null, null];
    }

    /**
     * Reduce to a 9-by-8 grayscale sample and encode the 64 horizontal brightness comparisons as 16 hex
     * digits.
     *
     * @param GdImage $image Decoded attendance image held in memory.
     * @return string A 16-digit hexadecimal difference hash.
     */
    private function dhash(GdImage $image): string
    {
        $sample = imagecreatetruecolor(9, 8);
        imagecopyresampled($sample, $image, 0, 0, 0, 0, 9, 8, imagesx($image), imagesy($image));
        imagefilter($sample, IMG_FILTER_GRAYSCALE);
        $hash = '';
        for ($y = 0; $y < 8; $y++) {
            $bits = 0;
            for ($x = 0; $x < 8; $x++) {
                $bits = ($bits << 1) | (int) (imagecolorat($sample, $x, $y) > imagecolorat($sample, $x + 1, $y));
            }
            $hash .= sprintf('%02x', $bits);
        }

        return $hash;
    }

    /**
     * Count differing bits between the two 16-digit hexadecimal dHashes using XOR on each nibble.
     *
     * @param string $left First 16-digit hexadecimal difference hash.
     * @param string $right Second 16-digit hexadecimal difference hash.
     * @return int Number of differing bits from 0 through 64.
     */
    private function hamming(string $left, string $right): int
    {
        $bits = [0, 1, 1, 2, 1, 2, 2, 3, 1, 2, 2, 3, 2, 3, 3, 4];
        $distance = 0;
        for ($i = 0; $i < 16; $i++) {
            $distance += $bits[hexdec($left[$i]) ^ hexdec($right[$i])];
        }

        return $distance;
    }

    /**
     * Append a dark caption panel with wrapped text using the bundled DejaVu font. Encode JPEG quality 90
     * into a temporary output buffer and close the buffer on exit.
     *
     * @param GdImage $image Decoded attendance image held in memory.
     * @param array $lines Caption lines to wrap and draw beneath the photograph.
     * @return string The stamped JPEG bytes.
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \RuntimeException If the document or image cannot be saved or encoded.
     */
    private function stamp(GdImage $image, array $lines): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        if (! function_exists('imagettftext') || ! is_file($font)) {
            throw ValidationException::withMessages(['photo' => 'Stempel foto tidak tersedia. Hubungi SDMK atau gunakan Koreksi Presensi.']);
        }

        $fontSize = min(22, max(10, (int) ($width / 32)));
        $lineHeight = $fontSize + 8;
        $padding = 8;
        $wrapped = [];
        foreach ($lines as $line) {
            $text = '';
            foreach (mb_str_split(preg_replace('/\s+/u', ' ', trim($line))) as $character) {
                $candidate = $text.$character;
                $box = imagettfbbox($fontSize, 0, $font, $candidate);
                if ($text !== '' && $box[2] > $width - 2 * $padding) {
                    $wrapped[] = $text;
                    $text = $character;
                } else {
                    $text = $candidate;
                }
            }
            $wrapped[] = $text;
        }
        $stamped = imagecreatetruecolor($width, $height + count($wrapped) * $lineHeight + 2 * $padding);
        imagefill($stamped, 0, 0, imagecolorallocate($stamped, 20, 24, 30));
        imagecopy($stamped, $image, 0, 0, 0, 0, $width, $height);
        $white = imagecolorallocate($stamped, 255, 255, 255);
        foreach ($wrapped as $index => $line) {
            imagettftext($stamped, $fontSize, 0, $padding, $height + $padding + $fontSize + $index * $lineHeight, $white, $font, $line);
        }

        ob_start();
        try {
            if (! imagejpeg($stamped, null, 90)) {
                throw new RuntimeException('Unable to encode the stamped JPEG.');
            }

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
