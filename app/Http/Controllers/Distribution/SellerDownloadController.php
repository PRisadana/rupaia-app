<?php

namespace App\Http\Controllers\Distribution;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Support\PrivateStorage;
use Illuminate\Support\Str;
use App\Jobs\GenerateFolderExportJob;
use App\Models\Folder;
use App\Services\Distribution\FolderExportService;

class SellerDownloadController extends Controller
{
    public function content(Content $content)
    {
        $this->authorize('download', $content);

        $disk = PrivateStorage::disk();

        if (! $content->path_hi_res || ! $disk->exists($content->path_hi_res)) {
            return back()->withErrors(['download' => 'The original file is unavailable.']);
        }

        $downloadName = Str::slug($content->content_title) ?: 'content-' . $content->id;
        $extension = pathinfo($content->path_hi_res, PATHINFO_EXTENSION);

        if ($extension) {
            $downloadName .= '.' . $extension;
        }

        return $disk->download($content->path_hi_res, $downloadName);
    }

    public function requestFolderExport(Folder $folder, FolderExportService $exports)
    {
        $this->authorize('download', $folder);

        if (! $folder->contents()->exists()) {
            return back()->withErrors(['export' => 'This folder has no content to export.']);
        }

        if (! $exports->markProcessing($folder)) {
            return back()->with('success', 'Your ZIP is already being prepared.');
        }

        GenerateFolderExportJob::dispatch($folder->id);

        return back()->with('success', 'Your ZIP is being prepared. This page refreshes automatically.');
    }

    public function downloadFolderExport(Folder $folder, FolderExportService $exports)
    {
        $this->authorize('download', $folder);

        $disk = PrivateStorage::disk();
        $path = $exports->path($folder);

        if (! $disk->exists($path)) {
            return back()->withErrors(['export' => 'The ZIP file is not ready yet.']);
        }

        return $disk->download($path, (Str::slug($folder->folder_name) ?: 'folder-' . $folder->id) . '.zip');
    }
}
