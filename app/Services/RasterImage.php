<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class RasterImage
{
    public const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    private const MAX_BYTES = 6_291_456;
    private const MAX_PIXELS = 12_000_000;

    public function upload(UploadedFile $file, string $field): GdImage
    {
        $image = $this->decode((string) file_get_contents($file->getRealPath()));
        if ($image === null) {
            throw ValidationException::withMessages([$field => 'Chọn ảnh JPEG, PNG hoặc WebP hợp lệ, tối đa 4.096 px mỗi cạnh và 12 triệu điểm ảnh.']);
        }

        return $image;
    }

    public function decode(string $bytes): ?GdImage
    {
        if (! extension_loaded('gd') || $bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], self::TYPES, true)
            || max($info[0], $info[1]) > 4096 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        return @imagecreatefromstring($bytes) ?: null;
    }
}
