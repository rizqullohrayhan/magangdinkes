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

class AttendancePhotoService
{
    public const DUPLICATE = 'Foto terdeteksi sama dengan presensi sebelumnya, ambil foto langsung';

    private const IN_OUT = ['check_in', 'check_out'];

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

    private function reasonableDimensions(array $size): bool
    {
        return $size[0] > 0 && $size[1] > 0 && $size[0] * $size[1] <= 4_000_000;
    }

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

    private function hamming(string $left, string $right): int
    {
        $bits = [0, 1, 1, 2, 1, 2, 2, 3, 1, 2, 2, 3, 2, 3, 3, 4];
        $distance = 0;
        for ($i = 0; $i < 16; $i++) {
            $distance += $bits[hexdec($left[$i]) ^ hexdec($right[$i])];
        }

        return $distance;
    }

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
