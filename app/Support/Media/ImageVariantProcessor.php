<?php

declare(strict_types=1);

namespace App\Support\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class ImageVariantProcessor
{
    /** @return array{webp: array<int, string>, avif: array<int, string>, lqip: string} */
    public function process(UploadedFile $file, string $directory, string $name): array
    {
        $dimensions = @getimagesize($file->getRealPath());
        if (! is_array($dimensions)) {
            throw new RuntimeException('This image could not be opened. Choose a JPG, PNG, or WebP photo.');
        }
        [$width, $height] = $dimensions;
        if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || $width * $height > 40000000) {
            throw new RuntimeException('This photo is too large to prepare. Choose a smaller image.');
        }
        $disk = Storage::disk('local');
        $source = function_exists('imagecreatefromstring') && function_exists('imagewebp') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if (! $source instanceof \GdImage && ! $this->ffmpegAvailable()) {
            throw new RuntimeException('Image preparation is not available on this server. Please contact the school administrator.');
        }
        $webp = [];
        $avif = [];
        foreach ([480, 960, 1600] as $maxWidth) {
            $scaledWidth = min($width, $maxWidth);
            if (isset($webp[$scaledWidth])) {
                continue;
            }
            $scaledHeight = max(1, (int) round($height * ($scaledWidth / $width)));
            $variant = $directory.'/'.$name.'-'.$scaledWidth.'.webp';
            if ($source instanceof \GdImage) {
                $canvas = $this->resample($source, $scaledWidth, $scaledHeight);
                ob_start();
                imagewebp($canvas, null, 82);
                $bytes = ob_get_clean();
                imagedestroy($canvas);
                if (! is_string($bytes) || ! $disk->put($variant, $bytes)) {
                    imagedestroy($source);
                    throw new RuntimeException('This photo could not be prepared. Please try again.');
                }
            } else {
                $this->encodeWithFfmpeg($file->getRealPath(), $disk->path($variant), $scaledWidth, 'webp');
            }
            $webp[$scaledWidth] = $variant;
            if (function_exists('imageavif') && $source instanceof \GdImage) {
                $canvas = $this->resample($source, $scaledWidth, $scaledHeight);
                $avifPath = $directory.'/'.$name.'-'.$scaledWidth.'.avif';
                ob_start();
                imageavif($canvas, null, 55);
                imagedestroy($canvas);
                $avifBytes = ob_get_clean();
                if (is_string($avifBytes)) {
                    $disk->put($avifPath, $avifBytes);
                    $avif[$scaledWidth] = $avifPath;
                }
            } elseif ($this->ffmpegAvailable()) {
                $avifPath = $directory.'/'.$name.'-'.$scaledWidth.'.avif';
                try {
                    $this->encodeWithFfmpeg($file->getRealPath(), $disk->path($avifPath), $scaledWidth, 'avif');
                    $avif[$scaledWidth] = $avifPath;
                } catch (RuntimeException) {
                    // WebP remains the supported fallback on hosts without an AVIF encoder.
                }
            }
        }
        $lqip = $directory.'/'.$name.'-blur.webp';
        if ($source instanceof \GdImage) {
            $tiny = $this->resample($source, 24, max(1, (int) round(24 * ($height / $width))));
            ob_start();
            imagewebp($tiny, null, 35);
            $blur = ob_get_clean();
            imagedestroy($tiny);
            imagedestroy($source);
            if (is_string($blur)) {
                $disk->put($lqip, $blur);
            }
        } else {
            $this->encodeWithFfmpeg($file->getRealPath(), $disk->path($lqip), 24, 'webp', 45);
        }

        return ['webp' => $webp, 'avif' => $avif, 'lqip' => $lqip];
    }

    private function resample(\GdImage $source, int $width, int $height): \GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $canvas;
    }

    private function ffmpegAvailable(): bool
    {
        try {
            $process = new Process(['ffmpeg', '-version']);
            $process->setTimeout(5);
            $process->run();

            return $process->isSuccessful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function encodeWithFfmpeg(string $source, string $destination, int $width, string $format, int $quality = 82): void
    {
        $directory = dirname($destination);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('This photo could not be prepared. Please try again.');
        }
        $arguments = ['ffmpeg', '-y', '-hide_banner', '-loglevel', 'error', '-i', $source, '-map_metadata', '-1', '-map_chapters', '-1', '-frames:v', '1', '-vf', 'scale='.$width.':-1:flags=lanczos'];
        if ($format === 'avif') {
            array_push($arguments, '-c:v', 'libaom-av1', '-still-picture', '1', '-crf', (string) max(20, 63 - $quality), '-b:v', '0');
        } else {
            array_push($arguments, '-c:v', 'libwebp', '-quality', (string) $quality);
        }
        $arguments[] = $destination;
        $process = new Process($arguments);
        $process->setTimeout(30);
        $process->run();
        if (! $process->isSuccessful() || ! is_file($destination)) {
            @unlink($destination);
            throw new RuntimeException('This photo could not be prepared. Please try again.');
        }
    }
}
