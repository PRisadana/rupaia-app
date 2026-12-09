<?php

namespace App\Http\Controllers\Archive;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\User;
use App\Services\Archive\ContentPurgeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminPurgeSettingController extends Controller
{
    public function edit(ContentPurgeService $purger)
    {
        $lastChange = $purger->lastChange();

        return view('admin.setting.purge', [
            'enabled' => $purger->isEnabled(),
            'archivedCount' => Content::onlyTrashed()->count(),
            'dueCount' => $purger->eligible()->count(),
            'changedAt' => $lastChange ? Carbon::parse($lastChange['changed_at']) : null,
            'changedBy' => $lastChange ? User::find($lastChange['changed_by'])?->name : null,
        ]);
    }

    public function update(Request $request, ContentPurgeService $purger)
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $validated['enabled'];

        $purger->setEnabled($enabled, $request->user()->id);

        Log::warning('Automatic purge setting changed.', [
            'enabled' => $enabled,
            'changed_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.setting.purge.edit')
            ->with('success', $enabled
                ? 'Automatic purge is now ON. Eligible archived contents will be permanently deleted daily at 03:00.'
                : 'Automatic purge is now OFF. Nothing will be deleted automatically.');
    }
}
