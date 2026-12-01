<?php

namespace App\Console\Commands;

use App\Services\Content\ContentPurgeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PurgeArchivedContents extends Command
{
    protected $signature = 'rupaia:purge-archived {--dry-run : Show what would be deleted without deleting anything}';

    protected $description = 'Permanently delete archived contents whose purge time has passed.';

    public function handle(ContentPurgeService $purger): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $purger->isEnabled()) {
            $this->info('Automatic purge is disabled. Nothing was deleted.');

            return self::SUCCESS;
        }

        $deleted = $skipped = $failed = 0;

        $purger->eligible()->orderBy('id')->chunkById(50, function ($contents) use ($purger, $dryRun, &$deleted, &$skipped, &$failed) {
            foreach ($contents as $content) {
                $reason = $purger->blockReason($content);

                if ($reason) {
                    $skipped++;
                    $this->line("SKIP   #{$content->id} {$content->content_title}: {$reason}");
                    continue;
                }

                if ($dryRun) {
                    $deleted++;
                    $this->line("WOULD DELETE #{$content->id} {$content->content_title}");
                    continue;
                }

                try {
                    $purger->purge($content);
                    $deleted++;
                    Log::info('Archived content purged.', ['content_id' => $content->id]);
                    $this->line("DELETED #{$content->id} {$content->content_title}");
                } catch (Throwable $e) {
                    report($e);
                    $failed++;
                    $this->error("FAILED #{$content->id}: {$e->getMessage()}");
                }
            }
        });

        $label = $dryRun ? 'would be deleted' : 'deleted';
        $this->info("Done. {$deleted} {$label}, {$skipped} skipped, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
