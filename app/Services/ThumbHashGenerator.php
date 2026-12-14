<?php

declare(strict_types=1);

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Http;
use Throwable;
use Thumbhash\Thumbhash;

final class ThumbHashGenerator
{
    private const int MAX_BYTES = 2_000_000;

    private const int MAX_DIMENSION = 32;

    public function generate(string $imageUrl): ?string
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->accept('image/*')
                ->get($this->thumbnailUrl($imageUrl));

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();

            if ($body === '' || strlen($body) > self::MAX_BYTES) {
                return null;
            }

            return $this->encodeImageBytes($body);
        } catch (Throwable) {
            return null;
        }
    }

    public function thumbnailUrl(string $imageUrl): string
    {
        $parts = parse_url($imageUrl);

        if (
            ! is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || ! in_array($parts['host'] ?? null, ['www.bing.com', 'cn.bing.com'], true)
            || ($parts['path'] ?? null) !== '/th'
        ) {
            return $imageUrl;
        }

        parse_str($parts['query'] ?? '', $query);

        if (! isset($query['id']) || ! is_string($query['id']) || $query['id'] === '') {
            return $imageUrl;
        }

        $query['w'] = '32';
        $query['h'] = '18';
        $query['c'] = '7';
        $query['rs'] = '1';

        return 'https://'.$parts['host'].'/th?'.http_build_query($query);
    }

    private function encodeImageBytes(string $bytes): ?string
    {
        $source = @imagecreatefromstring($bytes);

        if (! $source instanceof GdImage) {
            return null;
        }

        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        $scale = min(1.0, self::MAX_DIMENSION / max($srcWidth, $srcHeight));
        $targetWidth = max(1, (int) round($srcWidth * $scale));
        $targetHeight = max(1, (int) round($srcHeight * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

        $rgba = [];

        for ($y = 0; $y < $targetHeight; $y++) {
            for ($x = 0; $x < $targetWidth; $x++) {
                $color = (int) imagecolorat($canvas, $x, $y);
                $rgba[] = ($color >> 16) & 255;
                $rgba[] = ($color >> 8) & 255;
                $rgba[] = $color & 255;
                $rgba[] = 255;
            }
        }

        return Thumbhash::convertHashToString(Thumbhash::RGBAToHash($targetWidth, $targetHeight, $rgba));
    }
}
