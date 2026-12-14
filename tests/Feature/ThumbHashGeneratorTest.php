<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ThumbHashGenerator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class ThumbHashGeneratorTest extends TestCase
{
    public function test_builds_small_bing_thumbnail_url_and_preserves_other_urls(): void
    {
        $generator = new ThumbHashGenerator;

        $bing = $generator->thumbnailUrl('https://www.bing.com/th?id=OHR.Test_1920x1080.jpg&pid=hp');
        self::assertStringStartsWith('https://www.bing.com/th?', $bing);
        self::assertStringContainsString('w=32', $bing);
        self::assertStringContainsString('h=18', $bing);
        self::assertStringContainsString('c=7', $bing);
        self::assertStringContainsString('rs=1', $bing);

        self::assertSame(
            'https://static.example.test/photo.jpg',
            $generator->thumbnailUrl('https://static.example.test/photo.jpg'),
        );
        self::assertSame(
            'https://www.bing.com/th?pid=hp',
            $generator->thumbnailUrl('https://www.bing.com/th?pid=hp'),
        );
    }

    public function test_generates_thumbhash_from_fetched_image_bytes(): void
    {
        $jpeg = $this->sampleJpeg(64, 36);

        Http::fake([
            'https://www.bing.com/th*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $hash = (new ThumbHashGenerator)->generate('https://www.bing.com/th?id=OHR.Test_1920x1080.jpg');

        self::assertIsString($hash);
        self::assertNotSame('', $hash);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'w=32') && str_contains($request->url(), 'h=18'));
    }

    public function test_returns_null_on_http_error_oversized_body_invalid_image_or_exception(): void
    {
        $generator = new ThumbHashGenerator;

        Http::fake([
            'https://example.test/not-found.jpg' => Http::response('', 404),
            'https://example.test/empty.jpg' => Http::response('', 200),
            'https://example.test/invalid.jpg' => Http::response('not-an-image', 200),
            'https://example.test/throws.jpg' => static fn () => throw new RuntimeException('Network down'),
        ]);

        self::assertNull($generator->generate('https://example.test/not-found.jpg'));
        self::assertNull($generator->generate('https://example.test/empty.jpg'));
        self::assertNull($generator->generate('https://example.test/invalid.jpg'));
        self::assertNull($generator->generate('https://example.test/throws.jpg'));
    }

    private function sampleJpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($image, 120, 160, 200);
        imagefilledrectangle($image, 0, 0, $width, $height, $color);

        ob_start();
        imagejpeg($image, null, 80);

        return (string) ob_get_clean();
    }
}
