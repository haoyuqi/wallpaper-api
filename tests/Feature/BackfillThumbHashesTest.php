<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Wallpaper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BackfillThumbHashesTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfills_missing_thumb_hashes_respects_limit_and_skips_failures(): void
    {
        $jpeg = $this->sampleJpeg();

        Http::fake([
            'https://example.test/ok.jpg' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
            'https://example.test/fail.jpg' => Http::response('', 500),
        ]);

        $already = Wallpaper::factory()->create([
            'source_date' => '2026-08-31',
            'image_url' => 'https://example.test/ok.jpg',
            'thumb_hash' => 'existing-hash',
        ]);
        $ok = Wallpaper::factory()->create([
            'source_date' => '2026-08-30',
            'image_url' => 'https://example.test/ok.jpg',
            'thumb_hash' => null,
        ]);
        $fail = Wallpaper::factory()->create([
            'source_date' => '2026-08-29',
            'image_url' => 'https://example.test/fail.jpg',
            'thumb_hash' => null,
        ]);
        $deferred = Wallpaper::factory()->create([
            'source_date' => '2026-08-28',
            'image_url' => 'https://example.test/ok.jpg',
            'thumb_hash' => null,
        ]);

        $this->artisan('wallpapers:backfill-thumbhash', ['--limit' => '2'])
            ->expectsOutputToContain('Backfill complete: 1 updated, 1 skipped.')
            ->assertExitCode(0);

        self::assertSame('existing-hash', $already->fresh()->thumb_hash);
        self::assertNotNull($ok->fresh()->thumb_hash);
        self::assertNull($fail->fresh()->thumb_hash);
        self::assertNull($deferred->fresh()->thumb_hash);
    }

    public function test_rejects_invalid_limit_option(): void
    {
        $this->artisan('wallpapers:backfill-thumbhash', ['--limit' => '0'])
            ->expectsOutputToContain('positive integer')
            ->assertExitCode(2);
    }

    private function sampleJpeg(): string
    {
        $image = imagecreatetruecolor(16, 9);
        $color = imagecolorallocate($image, 90, 140, 180);
        imagefilledrectangle($image, 0, 0, 16, 9, $color);

        ob_start();
        imagejpeg($image, null, 80);

        return (string) ob_get_clean();
    }
}
