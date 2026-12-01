<?php

namespace App\Services\Content;

use App\Models\Content;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class ContentPurgeService
{
    private const SETTING_KEY = 'settings.auto_purge';

    public function isEnabled(): bool
    {
        $setting = Cache::get(self::SETTING_KEY);

        return is_array($setting)
            ? (bool) ($setting['enabled'] ?? false)
            : (bool) config('marketplace.auto_purge_enabled');
    }

    public function setEnabled(bool $enabled, int $userId): void
    {
        Cache::forever(self::SETTING_KEY, [
            'enabled' => $enabled,
            'changed_by' => $userId,
            'changed_at' => now()->toIso8601String(),
        ]);
    }

    public function lastChange(): ?array
    {
        $setting = Cache::get(self::SETTING_KEY);

        return is_array($setting) ? $setting : null;
    }

    public function eligible(): Builder
    {
        return Content::onlyTrashed()
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', now());
    }

    public function blockReason(Content $content): ?string
    {
        if ($content->transactionItems()->inPendingTransaction()->exists()) {
            return 'a transaction is still pending or being processed';
        }

        $stillDownloadable = $content->transactionItems()
            ->whereHas('transaction', fn($transaction) => $transaction->where('payment_status', 'success'))
            ->where(function ($item) {
                $item->whereNull('download_expires_at')
                    ->orWhere('download_expires_at', '>', now()->subDays(ContentArchiveService::GRACE_DAYS));
            })
            ->exists();

        return $stillDownloadable ? 'a buyer still has an active download period' : null;
    }

    public function purge(Content $content): void
    {
        $disk = PrivateStorage::disk();

        $content->transactionItems()
            ->whereNotNull('final_file_path')
            ->each(function ($item) use ($disk) {
                $disk->delete($item->final_file_path);
                $item->update(['final_file_path' => null]);
            });

        $content->forceDelete();
    }
}
