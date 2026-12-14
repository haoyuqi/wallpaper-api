<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Wallpaper;
use App\Services\ThumbHashGenerator;
use Illuminate\Console\Command;

final class BackfillThumbHashes extends Command
{
    protected $signature = 'wallpapers:backfill-thumbhash {--limit= : Maximum number of wallpapers to process}';

    protected $description = 'Generate ThumbHash placeholders for wallpapers missing one';

    public function handle(ThumbHashGenerator $generator): int
    {
        $limitOption = $this->option('limit');
        $limit = null;

        if ($limitOption !== null) {
            if (! is_string($limitOption) || ! preg_match('/^[1-9]\d*$/', $limitOption)) {
                $this->error('The --limit option must be a positive integer.');

                return self::INVALID;
            }

            $limit = (int) $limitOption;
        }

        $query = Wallpaper::query()
            ->whereNull('thumb_hash')
            ->orderByDesc('source_date')
            ->orderByDesc('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $updated = 0;
        $skipped = 0;

        foreach ($query->get() as $wallpaper) {
            $thumbHash = $generator->generate($wallpaper->image_url);

            if ($thumbHash === null) {
                $skipped++;

                continue;
            }

            $wallpaper->forceFill(['thumb_hash' => $thumbHash])->save();
            $updated++;
        }

        $this->info("Backfill complete: {$updated} updated, {$skipped} skipped.");

        return self::SUCCESS;
    }
}
