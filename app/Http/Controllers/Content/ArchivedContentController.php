<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\Content\ContentPurgeService;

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
}
