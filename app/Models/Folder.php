<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Searchable;

class Folder extends Model
{
    use Searchable;

    public const STATUSES = ['active', 'banned'];
    public const IMAGE_TYPES = [
        'photo'        => 'Photo',
        'illustration' => 'Illustration',
        'icon'         => 'Icon',
        'logo'         => 'Logo / Brand',
        'infographic'  => 'Diagram / Chart / Infographic',
        'other'        => 'Other'
    ];

    public const SORT_OPTIONS = [
        'newest'       => 'Newest',
        'oldest'       => 'Oldest',
        'price_asc'    => 'Price: low to high',
        'price_desc'   => 'Price: high to low',
        'best_selling' => 'Best selling',
    ];

    protected $fillable = [
        'seller_id',
        'parent_id',
        'license_id',
        'folder_name',
        'folder_description',
        'visibility',
        'is_bundle',
        'bundle_price',
        'allow_individual_sale',
        'status',
        'image_type'
    ];

    protected function casts(): array
    {
        return [
            'is_bundle' => 'boolean',
            'allow_individual_sale' => 'boolean',
            'bundle_price' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function parent()
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    public function license()
    {
        return $this->belongsTo(License::class, 'license_id');
    }

    public function children()
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    public function contents()
    {
        return $this->hasMany(Content::class, 'folder_id');
    }

    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function scopeWithSoldCount($query)
    {
        return $query->withCount([
            'transactionItems as sold_count' => fn($item) => $item->where('item_type', 'bundle')->sold(),
        ]);
    }

    public function updateVisibilityRecursive(string $visibility): void
    {
        // Update Visibilitas Folder ini
        $this->visibility = $visibility;
        $this->save();

        // Update semua konten di folder ini
        $this->contents()->update(['visibility' => $visibility,]);

        // Rekursif ke seluruh subfolder
        foreach ($this->children as $child) {
            $child->updateVisibilityRecursive($visibility);
        }
    }

    public function updateStatusRecursive(string $status): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException("Unsupported folder status: {$status}");
        }

        $this->update([
            'status' => $status,
        ]);

        [$from, $to] = $status === 'banned'
            ? ['active', 'banned']
            : ['banned', 'active'];

        $this->contents()
            ->where('status', $from)
            ->update(['status' => $to]);

        // Rekursif ke seluruh subfolder
        foreach ($this->children as $child) {
            $child->updateStatusRecursive($status);
        }
    }

    public function hasDirectSingleSaleContent(): bool
    {
        return $this->contents()
            ->where('sale_type', 'single_sale')
            ->exists();
    }

    public function hasPurchasableBundleContents(): bool
    {
        return $this->contents()
            ->where('status', 'active')
            ->where('visibility', 'public')
            ->where('sale_type', 'multi_sale')
            ->where('sale_status', 'available')
            ->exists();
    }

    public function getBundleContents()
    {
        return $this->contents()
            ->where('status', 'active')
            ->where('visibility', 'public')
            ->where('sale_type', 'multi_sale')
            ->where('sale_status', 'available')
            ->get();
    }

    public function syncDirectContentLicenses(): void
    {
        if (! $this->is_bundle || ! $this->license_id) {
            return;
        }

        $this->contents()->update([
            'license_id' => $this->license_id,
        ]);
    }

    public function allFolderIds(): array
    {
        $ids = [$this->id];
        $parentIds = [$this->id];

        while (! empty($parentIds)) {
            $childIds = Folder::whereIn('parent_id', $parentIds)
                ->whereNotIn('id', $ids)
                ->pluck('id')
                ->all();

            $ids = array_merge($ids, $childIds);
            $parentIds = $childIds;
        }

        return $ids;
    }

    public function scopeCatalogBundles($query)
    {
        return $query->where('is_bundle', true)
            ->where('visibility', 'public')
            ->where('status', 'active')
            ->whereNotNull('bundle_price')
            ->whereNotNull('license_id')
            ->whereHas('contents', fn($content) => $content->catalog()->where('sale_type', 'multi_sale'));
    }

    public function scopeFilterCatalog($query, array $filters)
    {
        return $query
            ->search($filters['q'] ?? null, ['folder_name', 'folder_description'])
            ->when($filters['license'] ?? null, fn($query, $id) => $query->where('license_id', $id))
            ->when($filters['seller'] ?? null, fn($query, $id) => $query->where('seller_id', $id))
            ->when(isset($filters['min_price']), fn($query) => $query->where('bundle_price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn($query) => $query->where('bundle_price', '<=', $filters['max_price']))
            ->when($filters['image_type'] ?? null, fn($query, $type) => $query->where('image_type', $type));
    }

    public function scopeApplySort($query, ?string $sort)
    {
        return match ($sort) {
            'oldest'       => $query->orderBy('created_at')->orderBy('id'),
            'price_asc'    => $query->orderByRaw('bundle_price IS NULL')->orderBy('bundle_price')->orderByDesc('id'),
            'price_desc'   => $query->orderByRaw('bundle_price IS NULL')->orderByDesc('bundle_price')->orderByDesc('id'),
            'best_selling' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            default        => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    public function scopeWithCoverPath($query)
    {
        return $query->select('folders.*')->addSelect([
            'cover_path' => Content::query()
                ->select('path_low_res')
                ->catalog()
                ->whereColumn('contents.folder_id', 'folders.id')
                ->orderBy('contents.id')
                ->limit(1),
        ]);
    }
}
