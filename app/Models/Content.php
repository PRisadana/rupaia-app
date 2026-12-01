<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use App\Models\Concerns\Searchable;
use App\Support\PrivateStorage;

class Content extends Model
{
    use HasFactory;
    use Searchable;
    use SoftDeletes;

    public const SORT_OPTIONS = [
        'newest'       => 'Newest',
        'oldest'       => 'Oldest',
        'price_asc'    => 'Price: low to high',
        'price_desc'   => 'Price: high to low',
        'best_selling' => 'Best selling',
    ];

    protected $fillable = [
        'seller_id',
        'folder_id',
        'license_id',

        'content_title',
        'content_description',
        'price',
        'sale_type',
        'sale_status',

        'path_hi_res',
        'path_low_res',
        'visibility',
        'status',

        'perceptual_hash',
        'similar_content_id',
        'similarity_distance',
        'moderation_score',
        'moderation_category',
        'validation_reason',
        'validated_at',

        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'moderation_score' => 'decimal:4',
        'validated_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'purge_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tags::class, 'content_tags', 'content_id', 'tag_id');
    }

    protected static function booted(): void
    {
        static::forceDeleting(function (Content $content) {
            $stillReferenced = TransactionItem::query()
                ->where('final_file_path', $content->path_hi_res)
                ->exists();

            if (! $stillReferenced) {
                PrivateStorage::disk()->delete($content->path_hi_res);
            }

            Storage::disk('public')->delete($content->path_low_res);

            $content->tags()->detach();
        });
    }

    public function showcaseItems()
    {
        return $this->hasMany(ShowcaseItem::class, 'content_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'content_id');
    }

    public function license()
    {
        return $this->belongsTo(License::class, 'license_id');
    }

    public function similarContent()
    {
        return $this->belongsTo(Content::class, 'similar_content_id')->withTrashed();
    }

    public function similarContents()
    {
        return $this->hasMany(Content::class, 'similar_content_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function scopeWithSoldCount($query)
    {
        return $query->withCount([
            'transactionItems as sold_count' => fn($item) => $item->sold(),
        ]);
    }

    public function scopeCatalog($query)
    {
        return $query->where('visibility', 'public')
            ->where('status', 'active')
            ->where('sale_status', 'available');
    }

    public function scopeFilterCatalog($query, array $filters)
    {
        return $query
            ->when($filters['q'] ?? null, function ($query, $keyword) {
                $query->where(function ($group) use ($keyword) {
                    $group->search($keyword, ['content_title', 'content_description'])
                        ->orWhereHas('tags', fn($tag) => $tag->search($keyword, ['tag_name']));
                });
            })
            ->when($filters['tag'] ?? null, function ($query, $tagId) {
                $query->whereHas('tags', fn($tag) => $tag->where('tags.id', $tagId));
            })
            ->when($filters['license'] ?? null, fn($query, $id) => $query->where('license_id', $id))
            ->when($filters['seller'] ?? null, fn($query, $id) => $query->where('seller_id', $id))
            ->when($filters['sale_type'] ?? null, fn($query, $type) => $query->where('sale_type', $type))
            ->when(isset($filters['min_price']), fn($query) => $query->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn($query) => $query->where('price', '<=', $filters['max_price']))
            ->when($filters['image_type'] ?? null, function ($query, $type) {
                $query->whereHas('folder', fn($folder) => $folder->where('image_type', $type));
            });
    }

    public function scopeFilterAdmin($query, array $filters)
    {
        return $query
            ->when($filters['status'] ?? null, fn($q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, function ($q, $keyword) {
                $q->where(function ($group) use ($keyword) {
                    $group->search($keyword, ['content_title'])
                        ->orWhereHas('user', fn($seller) => $seller->search($keyword, ['name']));
                });
            });
    }

    public function scopeApplySort($query, ?string $sort)
    {
        return match ($sort) {
            'oldest'       => $query->orderBy('created_at')->orderBy('id'),
            'price_asc'    => $query->orderBy('price')->orderByDesc('id'),
            'price_desc'   => $query->orderByDesc('price')->orderByDesc('id'),
            'best_selling' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            default        => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    public function isSoldPremium(): bool
    {
        return $this->sale_type === 'single_sale' && $this->sale_status === 'sold_out';
    }

    public function hasPurchaseHistory(): bool
    {
        return $this->transactionItems()
            ->whereHas('transaction', fn($transaction) => $transaction->where('payment_status', 'success'))
            ->exists();
    }
}
