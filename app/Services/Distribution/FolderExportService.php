<?php

namespace App\Services\Distribution;

use App\Models\Folder;
use App\Support\PrivateStorage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class FolderExportService
{
    public const MAX_FILES = 200;

    public function path(Folder $folder): string
    {
        return "seller_exports/{$folder->seller_id}/folder_{$folder->id}.zip";
    }

    public function status(Folder $folder): array
    {
        $state = Cache::get($this->cacheKey($folder));

        if (in_array($state, ['processing', 'failed'], true)) {
            return ['state' => $state, 'generated_at' => null];
        }

        $disk = PrivateStorage::disk();
        $path = $this->path($folder);

        if ($disk->exists($path)) {
            return [
                'state' => 'ready',
                'generated_at' => Carbon::createFromTimestamp($disk->lastModified($path)),
            ];
        }

        return ['state' => 'none', 'generated_at' => null];
    }

    public function markProcessing(Folder $folder): bool
    {
        if (Cache::get($this->cacheKey($folder)) === 'failed') {
            Cache::forget($this->cacheKey($folder));
        }

        return Cache::add($this->cacheKey($folder), 'processing', now()->addMinutes(15));
    }

    public function markFailed(Folder $folder): void
    {
        Cache::put($this->cacheKey($folder), 'failed', now()->addHour());
    }

    public function clearState(Folder $folder): void
    {
        Cache::forget($this->cacheKey($folder));
    }

    public function generate(Folder $folder): string
    {
        $contents = $folder->contents()->orderBy('id')->get();

        if ($contents->isEmpty()) {
            throw new RuntimeException('Folder has no content to export.');
        }

        if ($contents->count() > self::MAX_FILES) {
            throw new RuntimeException('Folder has too many files to export at once.');
        }

        $disk = PrivateStorage::disk();
        $zipPath = $this->path($folder);

        $tempDir = storage_path('app/tmp/' . Str::uuid());
        File::ensureDirectoryExists($tempDir);
        $tempZip = $tempDir . DIRECTORY_SEPARATOR . 'export.zip';

        $zip = new ZipArchive();

        if ($zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            File::deleteDirectory($tempDir);

            throw new RuntimeException('Unable to create the ZIP file.');
        }

        try {
            $added = 0;

            foreach ($contents as $content) {
                if (! $content->path_hi_res || ! $disk->exists($content->path_hi_res)) {
                    Log::warning('Folder export skipped a missing file.', ['content_id' => $content->id]);
                    continue;
                }

                $source = PrivateStorage::localPath($content->path_hi_res, $tempDir);
                $extension = pathinfo($content->path_hi_res, PATHINFO_EXTENSION);
                $entryName = $content->id . '_' . (Str::slug($content->content_title) ?: 'content')
                    . ($extension ? '.' . $extension : '');

                $zip->addFile($source, $entryName);
                $zip->setCompressionName($entryName, ZipArchive::CM_STORE);
                $added++;
            }

            if ($added === 0) {
                throw new RuntimeException('No original file could be added to the ZIP.');
            }

            if (! $zip->close()) {
                throw new RuntimeException('Unable to finalize the ZIP file.');
            }

            $stream = fopen($tempZip, 'rb');

            try {
                if ($disk->put($zipPath, $stream) === false) {
                    throw new RuntimeException('Unable to store the ZIP file.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } catch (Throwable $e) {
            try {
                $zip->close();
            } catch (Throwable) {
                //
            }

            throw $e;
        } finally {
            File::deleteDirectory($tempDir);
        }

        return $zipPath;
    }

    private function cacheKey(Folder $folder): string
    {
        return 'folder-export:' . $folder->id;
    }
}
