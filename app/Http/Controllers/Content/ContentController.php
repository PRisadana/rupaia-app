<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Services\Content\ContentArchiveService;

use App\Models\Content;
use App\Models\Folder;
use App\Models\Tags;
use App\Models\License;
use App\Models\TransactionItem;
use App\Services\Content\ContentUploadService;
use App\Rules\WholeRupiah;
use throwable;

class ContentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'    => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_keys(Content::SORT_OPTIONS))],
        ]);

        $contents = $request->user()->contents()
            ->with('folder', 'tags', 'license', 'similarContent', 'reviewer')
            ->withSoldCount()
            ->search($filters['q'] ?? null, ['content_title', 'content_description'])
            ->applySort($filters['sort'] ?? null)
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.content.index', compact('contents'));
    }

    // menampilkan form untuk mengunggah konten baru
    public function create(Request $request)
    {
        // Ambil semua folder milik pengguna yang sedang login
        $folders = $request->user()->folders()->with('license')->whereNull('parent_id')->orderBy('folder_name')->get();

        $tags = Tags::orderBy('tag_name')->get();

        $licenses = License::where('is_active', true)->orderBy('name')->get();

        return view('dashboard.content.create', compact('folders', 'tags', 'licenses'));
    }

    public function store(Request $request, ContentUploadService $contentUploadService)
    {
        $user = $request->user();
        $sellerId = $user->id;

        $validated = $request->validate([
            'content_title' => 'required|string|max:255',
            'content_description' => 'nullable|string',
            'price' => ['nullable', 'numeric', 'min:0', new WholeRupiah],
            'license_id' => [
                'required',
                Rule::exists('licenses', 'id')->where(function ($query) {
                    return $query->where('is_active', true);
                }),
            ],
            'sale_type' => 'required|in:multi_sale,single_sale',
            'sale_status' => 'required|in:available,inactive',
            'folder_id' => [
                'required',
                Rule::exists('folders', 'id')->where(function ($query) use ($sellerId) {
                    return $query->where('seller_id', $sellerId);
                })
            ],
            'tag_name' => 'required|array',
            'tag_name.*' => 'exists:tags,id',
            'path_hi_res' => 'required|image|mimes:jpg,jpeg,png|max:10240',
            'policy_agreement' => ['accepted'],
        ]);

        $folder = Folder::where('id', $validated['folder_id'])
            ->where('seller_id', $user->id)
            ->firstOrFail();

        $folderRules = $contentUploadService->getFolderRules(
            $folder,
            $validated['license_id'],
            $validated['sale_type'],
            $validated['price'] ?? 0.00
        );

        $data = [
            'folder_id' => $folder->id,
            'license_id' => $folderRules['license_id'],
            'sale_type' => $folderRules['sale_type'],
            'price' => $folderRules['price'],
            'visibility' => $folderRules['visibility'],
            'content_title' => $validated['content_title'],
            'content_description' => $validated['content_description'] ?? null,
            'sale_status' => $validated['sale_status'],
            'tag_ids' => $validated['tag_name'],
        ];

        $content = $contentUploadService->upload($sellerId, $request->file('path_hi_res'), $data);

        $message = $content->status === 'pending_review'
            ? 'Content uploaded successfully, but it requires admin review.'
            : 'Content uploaded successfully.';

        return redirect()->route('content.index')->with('success', $message);
    }

    public function edit(Request $request, Content $content)
    {
        // OTORISASI: Cek apakah user ini boleh meng-update konten ini. Ini akan memanggil ContentPolicy@update
        $this->authorize('update', $content);

        $tags = Tags::orderBy('tag_name')->get();
        $currentFolder = $content->folder;

        $licenses = License::where('is_active', true)->orderBy('name')->get();

        return view('dashboard.content.edit', compact('content', 'currentFolder', 'tags', 'licenses'));
    }

    public function update(Request $request, Content $content)
    {
        // OTORISASI: Cek apakah user ini boleh meng-update konten ini. Ini akan memanggil ContentPolicy@update
        $this->authorize('update', $content);

        $validated = $request->validate([
            'content_title' => 'required|string|max:255',
            'content_description' => 'nullable|string',
            'price' => ['nullable', 'numeric', 'min:0', new WholeRupiah],
            'license_id' => [
                'required',
                Rule::exists('licenses', 'id')->where(function ($query) {
                    return $query->where('is_active', true);
                }),
            ],
            'sale_type' => 'required|in:multi_sale,single_sale',
            'sale_status' => 'required|in:available,inactive,sold_out',

            'folder_id' => [
                'required',
                Rule::exists('folders', 'id')->where(function ($query) {
                    return $query->where('seller_id', Auth::id());
                })
            ],
            'tag_name' => 'required|array',
            'tag_name.*' => 'exists:tags,id',
            'visibility' => 'required|in:public,private',
            // 'status' => 'required|in:active,deleted,banned',
        ]);

        if ($content->sale_type === 'single_sale' && $content->sale_status === 'sold_out') {
            return back()
                ->withErrors([
                    'sale_status' => 'This single sale content has been sold and cannot be sold again.'
                ])
                ->withInput();
        }

        $folder = Folder::where('id', $validated['folder_id'])
            ->where('seller_id', Auth::id())
            ->firstOrFail();

        if ($folder->is_bundle) {
            $validated['license_id'] = $folder->license_id;
        }

        if ($folder->is_bundle && $validated['sale_type'] === 'single_sale') {
            return back()
                ->withErrors([
                    'sale_type' => 'Single-sale content cannot be placed inside a bundle folder.',
                ])
                ->withInput();
        }

        if ($folder->is_bundle) {
            $validated['license_id'] = $folder->license_id;
            $validated['sale_type'] = 'multi_sale';

            if (! $folder->allow_individual_sale) {
                $validated['price'] = 0;
            }
        }

        $content->fill($validated);
        $content->save();

        // 'sync' akan mencocokkan tags di database dengan array dari form
        $content->tags()->sync($request->input('tag_name', [])); //'[]' untuk array kosong jika tidak ada yg dipilih

        return redirect()->route('content.index')->with('success', 'Content updated successfully!');
    }

    public function destroy(Content $content, ContentArchiveService $archive)
    {
        $this->authorize('delete', $content);

        if (TransactionItem::holdingContent($content->id)->exists()) {
            return back()->withErrors([
                'delete' => 'This content cannot be deleted because a buyer has a pending payment for it. Please try again later.',
            ]);
        }

        $result = $archive->removeBySeller($content);

        $message = $result === 'archived'
            ? 'This content has been purchased, so it was moved to the archive instead of being deleted.'
            : 'Content deleted successfully!';

        return redirect()->route('content.index')->with('success', $message);
    }

    public function createContentDetailFolder(Request $request,)
    {

        $user = $request->user();
        $licenses = License::where('is_active', true)->orderBy('name')->get();
        $parentId = $request->query('parent_id');

        $parentFolder = null;

        if ($parentId) {
            $parentFolder = Folder::with('license')
                ->where('id', $parentId)
                ->where('seller_id', $user->id)
                ->firstOrFail();
        }

        $tags = Tags::orderBy('tag_name')->get();

        return view('dashboard.folder.content-detail-folder-create', compact('parentFolder', 'tags', 'licenses'));
    }

    public function storeContentDetailFolder(Request $request, ContentUploadService $contentUploadService)
    {
        $validated = $request->validate([
            'content_title' => 'required|string|max:255',
            'content_description' => 'nullable|string',
            'price' => ['nullable', 'numeric', 'min:0', new WholeRupiah],
            'license_id' => [
                'required',
                Rule::exists('licenses', 'id')->where(function ($query) {
                    return $query->where('is_active', true);
                }),
            ],
            'sale_type' => 'required|in:multi_sale,single_sale',
            'sale_status' => 'required|in:available,inactive',
            'folder_id' => [
                'required',
                Rule::exists('folders', 'id')->where(function ($query) {
                    return $query->where('seller_id', Auth::id());
                })
            ],
            'tag_name' => 'required|array',
            'tag_name.*' => 'exists:tags,id',
            'path_hi_res' => 'required|image|mimes:jpg,jpeg,png|max:10240',
            'policy_agreement' => ['accepted'],
        ]);

        $user = $request->user()->id;

        $folder = Folder::where('id', $validated['folder_id'])
            ->where('seller_id', $user)
            ->firstOrFail();

        $folderRules = $contentUploadService->getFolderRules(
            $folder,
            $validated['license_id'],
            $validated['sale_type'],
            $validated['price'] ?? 0.00
        );

        $data = [
            'folder_id' => $folder->id,
            'license_id' => $folderRules['license_id'],
            'sale_type' => $folderRules['sale_type'],
            'price' => $folderRules['price'],
            'visibility' => $folderRules['visibility'],
            'content_title' => $validated['content_title'],
            'content_description' => $validated['content_description'] ?? null,
            'sale_status' => $validated['sale_status'],
            'tag_ids' => $validated['tag_name'],
        ];

        $content = $contentUploadService->upload($user, $request->file('path_hi_res'), $data);

        $message = $content->status === 'pending_review'
            ? 'Content uploaded successfully, but it requires admin review.'
            : 'Content uploaded successfully.';

        return redirect()->route('detail.folder.show', $validated['folder_id'])->with('success', $message);
    }

    public function createBatch(Request $request)
    {
        $user = $request->user();

        $folders = $user->folders()
            ->with('license')
            ->whereNull('parent_id')
            ->orderBy('folder_name')
            ->get();

        $tags = Tags::orderBy('tag_name')->get();

        $licenses = License::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('dashboard.content.batch-create', compact(
            'folders',
            'tags',
            'licenses'
        ));
    }

    public function storeBatch(Request $request, ContentUploadService $contentUploadService)
    {
        $user = $request->user();
        $sellerId = $user->id;

        $validated = $request->validate([
            'folder_id' => [
                'required',
                Rule::exists('folders', 'id')->where(function ($query) use ($sellerId) {
                    return $query->where('seller_id', $sellerId);
                }),
            ],
            'images' => ['required', 'array', 'max:50'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
            'default_description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0', new WholeRupiah],
            'license_id' => [
                'nullable',
                Rule::exists('licenses', 'id')->where(function ($query) {
                    return $query->where('is_active', true);
                }),
            ],
            'sale_type' => ['nullable', 'in:multi_sale,single_sale'],
            'sale_status' => ['required', 'in:available,inactive'],
            'tag_name' => ['required', 'array'],
            'tag_name.*' => ['exists:tags,id'],
            'policy_agreement' => ['accepted'],
        ]);

        $folder = Folder::where('id', $validated['folder_id'])
            ->where('seller_id', $sellerId)
            ->firstOrFail();

        $folderRules = $contentUploadService->getFolderRules(
            $folder,
            $validated['license_id'] ?? null,
            $validated['sale_type'] ?? null,
            $validated['price'] ?? 0.00,
            false
        );

        $description = $validated['default_description'] ?? null;

        $uploadedCount = 0;
        $pendingReviewCount = 0;
        $failedFiles = [];

        foreach ($request->file('images') as $file) {
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeTitle = str_replace(['_', '-'], ' ', $originalName);
            $contentTitle = ucwords($safeTitle);

            $data = [
                'folder_id' => $folder->id,
                'license_id' => $folderRules['license_id'],
                'sale_type' => $folderRules['sale_type'],
                'price' => $folderRules['price'],
                'visibility' => $folderRules['visibility'],
                'content_title' => $contentTitle,
                'content_description' => $description,
                'sale_status' => $validated['sale_status'],
                'tag_ids' => $validated['tag_name'],
            ];

            try {
                $content = $contentUploadService->upload($sellerId, $file, $data);

                $uploadedCount++;

                if ($content->status === 'pending_review') {
                    $pendingReviewCount++;
                }
            } catch (Throwable $e) {
                report($e);

                $failedFiles[] = $file->getClientOriginalName();
            }
        }

        if ($uploadedCount === 0) {
            return back()
                ->withErrors([
                    'images' => 'No file could be uploaded: ' . implode(', ', $failedFiles),
                ])
                ->withInput();
        }

        $message = "{$uploadedCount} content(s) uploaded successfully.";

        if ($pendingReviewCount > 0) {
            $message .= " {$pendingReviewCount} content(s) require admin review.";
        }

        if (count($failedFiles) > 0) {
            $message .= ' Failed: ' . implode(', ', $failedFiles) . '.';
        }

        return redirect()
            ->route('content.index')
            ->with('success', $message);
    }

    public function createBatchFromFolder(Request $request, Folder $folder)
    {
        $user = $request->user();

        if ($folder->seller_id !== $user->id) {
            abort(403);
        }

        $folder->load('license');

        $tags = Tags::orderBy('tag_name')->get();

        $licenses = License::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('dashboard.folder.content-detail-folder-batch-create', compact(
            'folder',
            'tags',
            'licenses'
        ));
    }

    public function storeBatchFromFolder(Request $request, Folder $folder, ContentUploadService $contentUploadService)
    {
        $user = $request->user();
        $sellerId = $user->id;

        if ($folder->seller_id !== $sellerId) {
            abort(403);
        }

        $validated = $request->validate([
            'images' => ['required', 'array', 'max:50'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
            'default_description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0', new WholeRupiah],
            'license_id' => [
                'nullable',
                Rule::exists('licenses', 'id')->where(function ($query) {
                    return $query->where('is_active', true);
                }),
            ],
            'sale_type' => ['nullable', 'in:multi_sale,single_sale'],
            'sale_status' => ['required', 'in:available,inactive'],
            'tag_name' => ['required', 'array'],
            'tag_name.*' => ['exists:tags,id'],
            'policy_agreement' => ['accepted'],
        ]);

        $folderRules = $contentUploadService->getFolderRules(
            $folder,
            $validated['license_id'] ?? null,
            $validated['sale_type'] ?? null,
            $validated['price'] ?? 0.00,
            false
        );

        $description = $validated['default_description'] ?? null;

        $uploadedCount = 0;
        $pendingReviewCount = 0;
        $failedFiles = [];

        foreach ($request->file('images') as $file) {
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeTitle = str_replace(['_', '-'], ' ', $originalName);
            $contentTitle = ucwords($safeTitle);

            $data = [
                'folder_id' => $folder->id,
                'license_id' => $folderRules['license_id'],
                'sale_type' => $folderRules['sale_type'],
                'price' => $folderRules['price'],
                'visibility' => $folderRules['visibility'],
                'content_title' => $contentTitle,
                'content_description' => $description,
                'sale_status' => $validated['sale_status'],
                'tag_ids' => $validated['tag_name'],
            ];

            try {
                $content = $contentUploadService->upload($sellerId, $file, $data);

                $uploadedCount++;

                if ($content->status === 'pending_review') {
                    $pendingReviewCount++;
                }
            } catch (Throwable $e) {
                report($e);

                $failedFiles[] = $file->getClientOriginalName();
            }
        }

        if ($uploadedCount === 0) {
            return back()
                ->withErrors([
                    'images' => 'No file could be uploaded: ' . implode(', ', $failedFiles),
                ])
                ->withInput();
        }

        $message = "{$uploadedCount} content(s) uploaded successfully.";

        if ($pendingReviewCount > 0) {
            $message .= " {$pendingReviewCount} content(s) require admin review.";
        }

        if (count($failedFiles) > 0) {
            $message .= ' Failed: ' . implode(', ', $failedFiles) . '.';
        }

        return redirect()
            ->route('detail.folder.show', $folder->id)
            ->with('success', $message);
    }

    public function contentMove(Request $request, Content $content)
    {
        $this->authorize('update', $content);

        $user = $request->user();

        $validated = $request->validate([
            'folder_id' => [
                'required',
                Rule::exists('folders', 'id')->where(function ($query) use ($user) {
                    // pastikan folder tujuan milik user yang sama
                    return $query->where('seller_id', $user->id);
                }),
            ],
        ]);

        $destinationFolderId = $validated['folder_id'];

        if ($destinationFolderId) {
            $folder = Folder::where('id', $destinationFolderId)
                ->where('seller_id', $user->id)
                ->firstOrFail();

            if ($folder->is_bundle && $content->sale_type === 'single_sale') {
                return back()
                    ->withErrors([
                        'folder_id' => 'Single-sale content cannot be moved into a bundle folder.',
                    ]);
            }

            $content->folder_id = $destinationFolderId;
            $content->visibility = $folder->visibility;

            if ($folder->is_bundle) {
                $content->license_id = $folder->license_id;
            }
        }

        $content->save();

        if ($destinationFolderId) {
            return redirect()
                ->route('detail.folder.show', $destinationFolderId)
                ->with('success', 'Content moved');
        }

        return redirect()
            ->route('folder.index')
            ->with('success', 'Content moved to root');
    }
}
