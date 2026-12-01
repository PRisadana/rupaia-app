<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\Content\ContentPurgeService;
use Illuminate\Support\Facades\Log;

class ArchivedContentController extends Controller
{
    public function index(Request $request, ContentPurgeService $purger)
    {
        $contents = $request->user()->contents()
            ->onlyTrashed()
            ->withSoldCount()
            ->orderByDesc('deleted_at')
            ->paginate(12);

        $folders = $request->user()->folders()->orderBy('folder_name')->get();
        $purgeEnabled = $purger->isEnabled();

        return view('dashboard.archive.index', compact('contents', 'folders', 'purgeEnabled'));
    }

    public function restore(Request $request, int $content)
    {
        $content = Content::onlyTrashed()
            ->where('seller_id', $request->user()->id)
            ->findOrFail($content);

        $this->authorize('restore', $content);

        $validated = $request->validate([
            'folder_id' => [
                'required',
                Rule::exists('folders', 'id')->where('seller_id', $request->user()->id),
            ],
        ]);

        $folder = Folder::where('id', $validated['folder_id'])
            ->where('seller_id', $request->user()->id)
            ->firstOrFail();

        $content->folder_id = $folder->id;
        $content->visibility = $folder->visibility;
        $content->purge_at = null;

        if ($folder->is_bundle) {
            $content->license_id = $folder->license_id;
        }

        $content->restore();

        return redirect()
            ->route('archive.index')
            ->with('success', 'Content restored. Showcase and cart entries from before the deletion are not restored.');
    }

    public function forceDestroy(Request $request, int $content)
    {
        $content = Content::onlyTrashed()
            ->where('seller_id', $request->user()->id)
            ->findOrFail($content);

        $this->authorize('forceDelete', $content);

        if ($content->transactionItems()->inPendingTransaction()->exists()) {
            return back()->withErrors([
                'content' => 'This content belongs to a payment that is still being processed. Please try again later.',
            ]);
        }

        $title = $content->content_title;

        $content->forceDelete();

        Log::info('Archived content permanently deleted by seller.', [
            'content_id' => $content->id,
            'seller_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('archive.index')
            ->with('success', "\"{$title}\" was permanently deleted. Buyers can still download their purchased copy until their download period ends.");
    }
}
