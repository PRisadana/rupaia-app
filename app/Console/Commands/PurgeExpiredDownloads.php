<?php

namespace App\Console\Commands;

use App\Services\Content\ContentPurgeService;
use App\Services\Distribution\FinalFileCleanupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PurgeExpiredDownloads extends Command
{
    protected $signature = 'rupaia:purge-expired-downloads {--dry-run : Show what would be deleted without deleting anything}';

    protected $description = "Delete buyers' final files whose download period ended.";

    public function handle(FinalFileCleanupService $cleaner, ContentPurgeService $purger): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $purger->isEnabled()) {
            $this->info('Automatic purge is disabled. Nothing was deleted.');

            return self::SUCCESS;
        }

        $deleted = $failed = 0;

        $cleaner->expired()->orderBy('id')->chunkById(100, function ($items) use ($cleaner, $dryRun, &$deleted, &$failed) {
            foreach ($items as $item) {
                if ($dryRun) {
                    $deleted++;
                    $this->line("WOULD DELETE item #{$item->id}: {$item->final_file_path}");
                    continue;
                }

                try {
                    $path = $item->final_file_path;
                    $cleaner->delete($item);
                    $deleted++;
                    Log::info('Expired final file deleted.', ['transaction_item_id' => $item->id, 'path' => $path]);
                    $this->line("DELETED item #{$item->id}: {$path}");
                } catch (Throwable $e) {
                    report($e);
                    $failed++;
                    $this->error("FAILED item #{$item->id}: {$e->getMessage()}");
                }
            }
        });

        $label = $dryRun ? 'would be deleted' : 'deleted';
        $this->info("Done. {$deleted} {$label}, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
