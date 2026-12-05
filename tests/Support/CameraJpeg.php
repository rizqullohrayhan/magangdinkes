<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

class CameraJpeg
{
    public static function upload(string $variant = 'original', ?string $exifDate = null): UploadedFile
    {
        $image = imagecreatetruecolor(288, 256);
        for ($row = 0; $row < 8; $row++) {
            for ($column = 0; $column < 9; $column++) {
                $tone = $variant === 'different' ? 220 - 24 * $column : 10 + 24 * $column;
                if ($variant === 'near' && $row === 0 && $column === 0) {
                    $tone = 43;
                }
                $color = imagecolorallocate($image, $tone, $tone, $tone);
                imagefilledrectangle($image, $column * 32, $row * 32, ($column + 1) * 32 - 1, ($row + 1) * 32 - 1, $color);
            }
        }

        ob_start();
        imagejpeg($image, null, 90);
        $jpeg = ob_get_clean();

        if ($exifDate !== null) {
            $tiff = "II".pack('vV', 42, 8)
                .pack('vvvVVV', 1, 0x8769, 4, 1, 26, 0)
                .pack('vvvVVV', 1, 0x9003, 2, 20, 44, 0)
                .$exifDate."\0";
            $exif = "Exif\0\0".$tiff;
            $jpeg = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        }

        return UploadedFile::fake()->createWithContent('presensi.jpg', $jpeg);
    }
}
