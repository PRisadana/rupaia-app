<?php

namespace App\Services\Archive;

use App\Models\CartItem;
use App\Models\Content;
use App\Models\ShowcaseItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ContentArchiveService
{
    public const GRACE_DAYS = 2;

    public function removeBySeller(Content $content): string
    {
        if (! $content->hasPurchaseHistory()) {
            $content->forceDelete();

            return 'deleted';
        }

        $this->archive($content);

        return 'archived';
    }

    public function archive(Content $content, ?Carbon $purgeAt = null): void
    {
        DB::transaction(function () use ($content, $purgeAt) {
            ShowcaseItem::where('content_id', $content->id)->delete();
            CartItem::where('content_id', $content->id)->delete();

            $content->forceFill([
                'purge_at' => $purgeAt ?? $this->purgeAt($content),
            ])->save();

            $content->delete();
        });
    }

    public function purgeAt(Content $content): Carbon
    {
        $lastExpiry = $content->transactionItems()->max('download_expires_at');

        $base = $lastExpiry && Carbon::parse($lastExpiry)->isFuture()
            ? Carbon::parse($lastExpiry)
            : now();

        return $base->addDays(self::GRACE_DAYS);
    }
}
