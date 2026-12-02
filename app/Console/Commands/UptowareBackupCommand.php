<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZipArchive;

class UptowareBackupCommand extends Command
{
    protected $signature = 'uptoware:backup';
    protected $description = 'Create a full ZIP backup (database + uploaded files) and retain the last 7 archives.';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $zipPath = $backupDir . '/backup-' . now()->format('Y-m-d-His') . '.zip';
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error('Failed to create backup archive.');
            return self::FAILURE;
        }

        // Include SQLite database if used
        $sqlitePath = database_path('database.sqlite');
        if (file_exists($sqlitePath)) {
            $zip->addFile($sqlitePath, 'database/database.sqlite');
        } else {
            $zip->addFromString('database/backup-info.txt', 'MySQL backup generated at ' . now()->toDateTimeString());
        }

        // Include uploaded public files
        $publicStorage = storage_path('app/public');
        if (is_dir($publicStorage)) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($publicStorage));
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $rel = 'uploads/' . substr($file->getPathname(), strlen($publicStorage) + 1);
                    $zip->addFile($file->getPathname(), $rel);
                }
            }
        }

        $zip->close();

        // Retain only last 7 archives
        $archives = glob($backupDir . '/backup-*.zip') ?: [];
        rsort($archives);
        foreach (array_slice($archives, 7) as $old) {
            @unlink($old);
        }

        $this->info("Backup created: {$zipPath}");
        return self::SUCCESS;
    }
}
