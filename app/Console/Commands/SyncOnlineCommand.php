<?php

namespace App\Console\Commands;

use App\Services\DataSyncService;
use Illuminate\Console\Command;

class SyncOnlineCommand extends Command
{
    protected $signature = 'app:sync-online {--direction=full : push, pull, full, or backup}';
    protected $description = 'Create local backup and synchronize local data with the online server';

    public function handle(DataSyncService $syncService): int
    {
        $direction = strtolower((string) $this->option('direction'));

        if ($direction === 'backup') {
            $file = $syncService->createLocalBackup();
            if ($file) {
                $this->info("Local backup created: storage/app/backups/{$file}");
                return 0;
            }
            $this->error('Failed to create local backup.');
            return 1;
        }

        $result = match ($direction) {
            'push' => $syncService->pushToOnline(null, false),
            'pull' => $syncService->pullFromOnline(null),
            default => $syncService->syncFull(null),
        };

        $status = $result['status'] ?? 'failed';
        $message = $result['message'] ?? '';

        if ($status === 'success') {
            $this->info('[SYNC OK] ' . $message);
            return 0;
        }

        if ($status === 'skipped') {
            $this->warn('[SKIPPED] ' . $message);
            return 0;
        }

        $this->error('[SYNC DEFERRED] ' . $message);
        return 1;
    }
}
