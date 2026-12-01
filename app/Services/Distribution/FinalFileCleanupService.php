<?php

namespace App\Services\Distribution;

use App\Models\Content;
use App\Models\TransactionItem;
use App\Services\Content\ContentArchiveService;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

class FinalFileCleanupService
{
    public function expired(): Builder
    {
        return TransactionItem::query()
            ->whereNotNull('final_file_path')
            ->whereNotNull('download_expires_at')
            ->where('download_expires_at', '<=', now()->subDays(ContentArchiveService::GRACE_DAYS))
            ->whereHas('transaction', function ($transaction) {
                $transaction->where('status', 'completed')
                    ->where('payment_status', 'success');
            });
    }

    public function delete(TransactionItem $item): void
    {
        $path = $item->final_file_path;

        $isSellerSource = Content::withTrashed()->where('path_hi_res', $path)->exists();

        if (! $isSellerSource) {
            $disk = PrivateStorage::disk();
            $disk->delete($path);

            if ($disk->exists($path)) {
                throw new RuntimeException("Unable to delete final file: {$path}");
            }
        }

        $item->update(['final_file_path' => null]);
    }
}
