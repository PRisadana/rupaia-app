<?php

namespace App\Http\Controllers\Catalog;

use App\Models\User;
use App\Models\Content;
use App\Models\ShowcaseItem;
use App\Models\Folder;
use App\Models\Tags;
use App\Models\License;
use App\Models\Rating;
use App\Http\Requests\CatalogFilterRequest;
use App\Services\Rating\RatingService;
use App\Http\Controllers\Controller;

class HomeController extends Controller
{

    public function index(CatalogFilterRequest $request)
    {
        $perPage = (int) config('marketplace.catalog_per_page', 100);
        $filters = $request->validated();
        $type = $filters['type'] ?? 'content';

        $contents = null;
        $bundles = null;

        if ($type === 'bundle') {
            $bundles = Folder::catalogBundles()
                ->filterCatalog($filters)
                ->with([
                    'user',
                    'license',
                    'contents' => fn($content) => $content->catalog(),
                ])
                ->latest()
                ->paginate($perPage)
                ->withQueryString();
        } else {
            $contents = Content::catalog()
                ->filterCatalog($filters)
                ->with('user', 'tags', 'folder', 'license')
                ->latest()
                ->paginate($perPage)
                ->withQueryString();
        }

        $tags = Tags::whereHas('contents', fn($content) => $content->catalog())
            ->orderBy('tag_name')
            ->get();

        $licenses = License::where('is_active', true)->orderBy('name')->get();

        $sellers = User::where('role', 'seller')
            ->whereHas('contents', fn($content) => $content->catalog())
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('welcome', compact('contents', 'bundles', 'type', 'tags', 'licenses', 'sellers'));
    }

    public function showDetailContent(Content $content, RatingService $ratingService)
    {
        if ($content->visibility !== 'public' || $content->status !== 'active' || $content->sale_status !== 'available') {
            abort(404);
        }

        $content->load('user', 'tags', 'folder', 'license', 'folder.license');

        $tagIds = $content->tags->pluck('id');

        $relatedContents = Content::catalog()
            ->with('folder')
            ->where('folder_id', $content->folder_id)
            ->whereKeyNot($content->id)
            ->latest()
            ->take(12)
            ->get();

        $relatedBySellerTags = $tagIds->isEmpty() ? collect() : Content::catalog()
            ->with('folder')
            ->where('seller_id', $content->seller_id)
            ->whereKeyNot($content->id)
            ->whereNotIn('id', $relatedContents->pluck('id'))
            ->whereHas('tags', fn($query) => $query->whereIn('tags.id', $tagIds))
            ->latest()
            ->take(12)
            ->get();

        $relatedByTags = $tagIds->isEmpty() ? collect() : Content::catalog()
            ->with('folder')
            ->where('seller_id', '!=', $content->seller_id)
            ->whereHas('tags', fn($query) => $query->whereIn('tags.id', $tagIds))
            ->latest()
            ->take(12)
            ->get();

        $ratingSummary = $ratingService->summaryForContent($content->id);

        return view('dashboard.content.show-detail-content', compact(
            'content',
            'relatedContents',
            'relatedBySellerTags',
            'relatedByTags',
            'ratingSummary'
        ));
    }

    public function showShowcase(User $user)
    {
        $showcaseItems = $user->showcaseItems()
            ->where('status', 'active')
            ->latest()
            ->get();

        return view('dashboard.content.show-author', compact('user', 'showcaseItems'));
    }

    public function showPublishedContent(User $user)
    {
        $contents = $user->contents()
            ->where('visibility', 'public')
            ->where('sale_status', 'available')
            ->where('status', 'active')
            ->with('tags', 'folder', 'license')
            ->latest()
            ->paginate(99);

        return view('dashboard.content.show-author-published-content', compact('user', 'contents'));
    }

    public function showDetailShowcase(ShowcaseItem $showcaseItem)
    {
        if ($showcaseItem->status !== 'active') {
            abort(404);
        }

        $showcaseItem->load('user', 'content');

        return view('dashboard.showcase.show-detail-showcase', compact('showcaseItem'));
    }

    public function showPublishedFolder(Folder $folder, RatingService $ratingService)
    {
        if ($folder->visibility !== 'public' || $folder->status !== 'active') {
            abort(404);
        }

        $folder->load('user', 'parent', 'license');

        $subfolders = $folder->children()
            ->where('visibility', 'public')
            ->where('status', 'active')
            ->with('license')
            ->latest()
            ->get();

        $contents = $folder->contents()
            ->where('visibility', 'public')
            ->where('status', 'active')
            ->where('sale_status', 'available')
            ->with('user', 'tags', 'license')
            ->latest()
            ->paginate(12);

        $hasPurchasableBundleContents = $folder->is_bundle
            ? $folder->hasPurchasableBundleContents()
            : false;

        $ratingSummary = $folder->is_bundle
            ? $ratingService->summaryForBundle($folder->id)
            : null;

        $breadcrumbs = collect();
        $tempFolder = $folder;

        while ($tempFolder) {
            if ($tempFolder->visibility === 'public' && $tempFolder->status === 'active') {
                $breadcrumbs->prepend($tempFolder);
            }
            $tempFolder = $tempFolder->parent;
        }

        return view('dashboard.folder.show-published-folder', compact('folder', 'subfolders', 'contents', 'breadcrumbs', 'hasPurchasableBundleContents', 'ratingSummary'));
    }

    public function showPublishedFolders(User $user)
    {
        $folders = $user->folders()
            ->where('visibility', 'public')
            ->where('status', 'active')
            ->whereHas('contents', fn($content) => $content->catalog())
            ->withCoverPath()
            ->latest('id')
            ->paginate(12);

        return view('dashboard.folder.show-author-published-folder', compact('user', 'folders'));
    }
}
