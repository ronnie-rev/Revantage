<?php

namespace App\Console\Commands;

use App\Models\DocumentVersion;
use App\Services\DocumentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class MigratePrivateDocumentsCommand extends Command
{
    protected $signature = 'credentialing:migrate-private-documents';

    protected $description = 'Move existing public-disk documents and email attachments to private storage and encrypt unencrypted versions.';

    public function handle(DocumentService $documentService): int
    {
        $publicDisk = Storage::disk('public');
        $targetDiskName = $documentService->storageDiskName();
        $targetDisk = Storage::disk($targetDiskName);
        $shouldEncrypt = $documentService->encryptionEnabled();

        $moved = 0;
        $encrypted = 0;

        foreach (['documents', 'practice-documents', 'email-attachments'] as $directory) {
            if (! $publicDisk->exists($directory)) {
                continue;
            }

            foreach ($publicDisk->allFiles($directory) as $relativePath) {
                $contents = $publicDisk->get($relativePath);
                if ($contents !== null && ! $targetDisk->exists($relativePath)) {
                    $targetDisk->put($relativePath, $contents);
                }
                $publicDisk->delete($relativePath);
                $moved++;
            }
        }

        if ($shouldEncrypt) {
            DocumentVersion::where('is_encrypted', false)
                ->whereNotNull('file_path')
                ->chunkById(100, function ($versions) use ($targetDisk, &$encrypted): void {
                    foreach ($versions as $version) {
                        if (! $targetDisk->exists($version->file_path)) {
                            continue;
                        }

                        $raw = $targetDisk->get($version->file_path);
                        if ($raw !== null) {
                            $targetDisk->put($version->file_path, Crypt::encryptString($raw));
                            $version->update(['is_encrypted' => true]);
                            $encrypted++;
                        }
                    }
                });
        }

        $this->info("Migrated {$moved} file(s) from public disk to '{$targetDiskName}'; encrypted {$encrypted} document version(s).");

        return self::SUCCESS;
    }
}
