<?php

namespace App\Jobs;

use App\Models\Folder;
use App\Services\Distribution\FolderExportService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateFolderExportJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public int $uniqueFor = 900;

    public function __construct(public int $folderId) {}

    public function uniqueId(): string
    {
        return (string) $this->folderId;
    }

    public function handle(FolderExportService $exports): void
    {
        $folder = Folder::find($this->folderId);

        if (! $folder) {
            return;
        }

        $exports->generate($folder);
        $exports->clearState($folder);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Folder export failed.', [
            'folder_id' => $this->folderId,
            'error' => $exception->getMessage(),
        ]);

        if ($folder = Folder::find($this->folderId)) {
            app(FolderExportService::class)->markFailed($folder);
        }
    }
}
