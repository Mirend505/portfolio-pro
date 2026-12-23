<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class MediaImageOptimizer
{
    /**
     * @return array{image: string, thumbnail: string, width: int, height: int}|null
     */
    public function optimize(UploadedFile $file): ?array
    {
        if (
            ! function_exists('imagecreatefromstring')
            || ! function_exists('imagewebp')
            || $file->getMimeType() === 'image/webp'
        ) {
            return null;
        }

        $dimensions = $file->dimensions();

        if (
            ! is_array($dimensions)
            || ! isset($dimensions[0], $dimensions[1])
            || $this->exceedsSafeMemoryBudget($dimensions[0], $dimensions[1])
        ) {
            return null;
        }

        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('The uploaded image could not be read for optimization.');
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            throw new RuntimeException('The uploaded image could not be decoded for optimization.');
        }

        $optimizedImage = null;
        $thumbnailImage = null;

        try {
            $optimizedImage = $this->resize($source, 2400);
            $thumbnailImage = $this->resize($source, 640);
            $imageBytes = $this->encodeWebp($optimizedImage, 82);
            $thumbnailBytes = max(imagesx($source), imagesy($source)) <= 640
                ? $imageBytes
                : $this->encodeWebp($thumbnailImage, 76);

            return [
                'image' => $imageBytes,
                'thumbnail' => $thumbnailBytes,
                'width' => imagesx($optimizedImage),
                'height' => imagesy($optimizedImage),
            ];
        } finally {
            if ($thumbnailImage instanceof \GdImage) {
                imagedestroy($thumbnailImage);
            }

            if ($optimizedImage instanceof \GdImage) {
                imagedestroy($optimizedImage);
            }

            imagedestroy($source);
        }
    }

    private function resize(\GdImage $source, int $maxDimension): \GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1, $maxDimension / max($sourceWidth, $sourceHeight));
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $resized = imagecreatetruecolor($width, $height);

        if ($resized === false) {
            throw new RuntimeException('An optimized image could not be allocated.');
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));

        if (! imagecopyresampled($resized, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
            imagedestroy($resized);

            throw new RuntimeException('The uploaded image could not be resized.');
        }

        return $resized;
    }

    private function encodeWebp(\GdImage $image, int $quality): string
    {
        ob_start();

        try {
            if (! imagewebp($image, null, $quality)) {
                throw new RuntimeException('The optimized WebP image could not be encoded.');
            }

            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (! is_string($bytes) || $bytes === '') {
            throw new RuntimeException('The optimized WebP image is empty.');
        }

        return $bytes;
    }

    private function exceedsSafeMemoryBudget(int $width, int $height): bool
    {
        $memoryLimit = trim((string) ini_get('memory_limit'));

        if ($memoryLimit === '' || $memoryLimit === '-1') {
            return false;
        }

        $unit = strtoupper(substr($memoryLimit, -1));
        $value = (float) $memoryLimit;
        $limitBytes = (int) ($value * match ($unit) {
            'G' => 1024 ** 3,
            'M' => 1024 ** 2,
            'K' => 1024,
            default => 1,
        });
        $estimatedBytes = ($width * $height * 5) + (32 * 1024 * 1024);

        return memory_get_usage(true) + $estimatedBytes > $limitBytes * 0.85;
    }
}
