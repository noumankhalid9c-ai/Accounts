<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DataSyncService
{
    /**
     * Recursion guard so internal sync/queue operations do not re-trigger capture.
     */
    public static bool $suppressCapture = false;

    /**
     * Track whether an auto-sync terminating callback is already registered for this request.
     */
    public static bool $terminatingRegistered = false;

    /**
     * In-memory buffer of captured write events so DB::listen never alters PDO::lastInsertId().
     */
    public static array $pendingCaptures = [];

    /**
     * Tables excluded from query capture and replication.
     */
    public const EXCLUDED_TABLES = [
        'migrations',
        'sync_queue',
        'sync_runs',
        'password_reset_tokens',
        'personal_access_tokens',
        'failed_jobs',
        'jobs',
        'sessions',
        'cache',
        'cache_locks',
    ];

    /**
     * Ordered list of syncable tables (parent tables before child tables).
     */
    public const SYNC_TABLES = [
        'roles',
        'permissions',
        'role_permissions',
        'users',
        'user_permissions',
        'settings',
        'security_settings',
        'airlines',
        'airports',
        'service_types',
        'expense_categories',
        'clients',
        'b2b_agents',
        'b2b_invoices',
        'agent_commission_payments',
        'bookings',
        'booking_payments',
        'travel_groups',
        'group_clients',
        'group_flights',
        'group_hotels',
        'group_transports',
        'travel_vouchers',
        'customers',
        'crm_leads',
        'crm_followups',
        'crm_activities',
        'crm_lead_comments',
        'marketing_campaigns',
        'airline_tickets',
        'ticket_passengers',
        'ticket_flight_segments',
        'ticket_invoices',
        'ticket_payments',
        'polio_certificate_invoices',
        'polio_invoice_payments',
        'employees',
        'salaries',
        'recurring_expenses',
        'monthly_expenses',
        'monthly_expense_payments',
        'expenses',
        'petty_cash_days',
        'petty_cash_transactions',
        'daily_cash_registers',
        'services',
        'resources',
        'resource_allocations',
        'domains',
        'hosting_accounts',
        'quotations',
        'quotation_items',
        'quotation_activity_logs',
        'invoices',
        'invoice_items',
        'payments',
        'receipts',
        'audit_logs',
        'login_histories',
    ];

    public function getPrimaryKey(string $table): string
    {
        return $table === 'settings' ? 'setting_key' : 'id';
    }

    public function getSyncSettings(): array
    {
        $rows = [];
        try {
            if (Schema::hasTable('settings')) {
                $rows = DB::table('settings')
                    ->where('setting_key', 'like', 'sync_%')
                    ->pluck('setting_value', 'setting_key')
                    ->toArray();
            }
        } catch (\Throwable $e) {
            $rows = [];
        }

        $token = $this->decryptSetting($rows['sync_online_token'] ?? '') ?: (string) env('ONLINE_SYNC_TOKEN', '');
        $dbPassword = $this->decryptSetting($rows['sync_online_db_password'] ?? '') ?: (string) env('ONLINE_DB_PASSWORD', '');

        return [
            'sync_enabled' => ($rows['sync_enabled'] ?? '0') === '1',
            'sync_mode' => $rows['sync_mode'] ?? 'https_api', // https_api | mysql_online
            'auto_sync_realtime' => ($rows['auto_sync_realtime'] ?? '1') === '1',
            'auto_backup_enabled' => ($rows['auto_backup_enabled'] ?? '1') === '1',
            'online_sync_url' => rtrim((string) ($rows['sync_online_url'] ?? env('ONLINE_SYNC_URL', '')), '/'),
            'online_sync_token' => $token,
            'has_token' => $token !== '',
            'online_db_host' => (string) ($rows['sync_online_db_host'] ?? env('ONLINE_DB_HOST', '')),
            'online_db_port' => (string) ($rows['sync_online_db_port'] ?? env('ONLINE_DB_PORT', '3306')),
            'online_db_database' => (string) ($rows['sync_online_db_database'] ?? env('ONLINE_DB_DATABASE', '')),
            'online_db_username' => (string) ($rows['sync_online_db_username'] ?? env('ONLINE_DB_USERNAME', '')),
            'online_db_password' => $dbPassword,
            'has_db_password' => $dbPassword !== '',
            'last_synced_at' => $rows['sync_last_synced_at'] ?? null,
            'last_sync_status' => $rows['sync_last_status'] ?? 'not_configured',
            'last_sync_message' => $rows['sync_last_message'] ?? 'Online sync has not been configured yet.',
        ];
    }

    public function saveSyncSettings(array $input): void
    {
        self::$suppressCapture = true;
        try {
            $pairs = [
                'sync_enabled' => !empty($input['sync_enabled']) ? '1' : '0',
                'sync_mode' => in_array($input['sync_mode'] ?? '', ['https_api', 'mysql_online'], true)
                    ? $input['sync_mode']
                    : 'https_api',
                'auto_sync_realtime' => !empty($input['auto_sync_realtime']) ? '1' : '0',
                'auto_backup_enabled' => !empty($input['auto_backup_enabled']) ? '1' : '0',
                'sync_online_url' => rtrim(trim((string) ($input['online_sync_url'] ?? '')), '/'),
                'sync_online_db_host' => trim((string) ($input['online_db_host'] ?? '')),
                'sync_online_db_port' => trim((string) ($input['online_db_port'] ?? '3306')) ?: '3306',
                'sync_online_db_database' => trim((string) ($input['online_db_database'] ?? '')),
                'sync_online_db_username' => trim((string) ($input['online_db_username'] ?? '')),
            ];

            if (!empty($input['online_sync_token']) && $input['online_sync_token'] !== '••••••••') {
                $pairs['sync_online_token'] = $this->encryptSetting(trim((string) $input['online_sync_token']));
            }
            if (!empty($input['online_db_password']) && $input['online_db_password'] !== '••••••••') {
                $pairs['sync_online_db_password'] = $this->encryptSetting((string) $input['online_db_password']);
            }

            foreach ($pairs as $key => $value) {
                DB::table('settings')->updateOrInsert(
                    ['setting_key' => $key],
                    ['setting_value' => $value]
                );
            }
        } finally {
            self::$suppressCapture = false;
        }
    }

    public function getOrGenerateApiToken(): string
    {
        $settings = $this->getSyncSettings();
        if (!empty($settings['online_sync_token'])) {
            return $settings['online_sync_token'];
        }

        $token = Str::random(48);
        self::$suppressCapture = true;
        try {
            DB::table('settings')->updateOrInsert(
                ['setting_key' => 'sync_online_token'],
                ['setting_value' => $this->encryptSetting($token)]
            );
        } finally {
            self::$suppressCapture = false;
        }

        return $token;
    }

    public function isOnlineTargetConfigured(?array $settings = null): bool
    {
        $s = $settings ?? $this->getSyncSettings();
        if ($s['sync_mode'] === 'mysql_online') {
            return $s['online_db_host'] !== '' && $s['online_db_database'] !== '' && $s['online_db_username'] !== '';
        }

        return $s['online_sync_url'] !== '' && $s['online_sync_token'] !== '';
    }

    /**
     * Capture mutating SQL queries into sync_queue without impacting user saves.
     */
    public function captureQuery(string $sql, array $bindings = []): void
    {
        if (self::$suppressCapture) {
            return;
        }

        $trimmed = ltrim($sql);
        if (!preg_match('/^(insert|update|delete|replace)\b/i', $trimmed, $opMatch)) {
            return;
        }

        $operationSql = strtolower($opMatch[1]);
        $table = $this->extractTableFromSql($trimmed, $operationSql);
        if (!$table || in_array($table, self::EXCLUDED_TABLES, true) || !in_array($table, self::SYNC_TABLES, true)) {
            return;
        }

        // Ignore internal sync setting updates so sync metadata writes don't loop
        if ($table === 'settings') {
            $joinedBindings = implode('|', array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $bindings));
            if (str_contains($sql, 'sync_') || str_contains($joinedBindings, 'sync_')) {
                return;
            }
        }

        $operation = $operationSql === 'delete' ? 'delete' : 'upsert';
        $recordId = $this->extractRecordIdFromSql($trimmed, $bindings, $operationSql);
        $key = $table . '|' . $operation . '|' . ($recordId ?? '');

        self::$pendingCaptures[$key] = [
            'table_name' => $table,
            'record_id' => $recordId !== null ? (string) $recordId : null,
            'operation' => $operation,
        ];

        if (!self::$terminatingRegistered) {
            self::$terminatingRegistered = true;
            app()->terminating(function () {
                $this->tryAutoSyncOnTerminate();
            });
        }
    }

    /**
     * Persist any in-memory captured write events into sync_queue safely outside query listeners.
     */
    public function flushCapturedWrites(): void
    {
        if (empty(self::$pendingCaptures)) {
            return;
        }

        $items = self::$pendingCaptures;
        self::$pendingCaptures = [];

        self::$suppressCapture = true;
        try {
            if (!Schema::hasTable('sync_queue')) {
                return;
            }

            foreach ($items as $item) {
                $exists = DB::table('sync_queue')
                    ->where('table_name', $item['table_name'])
                    ->where('operation', $item['operation'])
                    ->where('status', 'pending')
                    ->where(function ($q) use ($item) {
                        if ($item['record_id'] === null) {
                            $q->whereNull('record_id');
                        } else {
                            $q->where('record_id', $item['record_id']);
                        }
                    })
                    ->exists();

                if (!$exists) {
                    DB::table('sync_queue')->insert([
                        'table_name' => $item['table_name'],
                        'record_id' => $item['record_id'],
                        'operation' => $item['operation'],
                        'status' => 'pending',
                        'attempts' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::debug('Sync capture flush skipped: ' . $e->getMessage());
        } finally {
            self::$suppressCapture = false;
        }
    }

    public function tryAutoSyncOnTerminate(): void
    {
        try {
            $this->flushCapturedWrites();

            $settings = $this->getSyncSettings();
            if (!$settings['sync_enabled'] || !$settings['auto_sync_realtime'] || !$this->isOnlineTargetConfigured($settings)) {
                return;
            }

            $pendingCount = Schema::hasTable('sync_queue')
                ? DB::table('sync_queue')->where('status', 'pending')->count()
                : 0;

            if ($pendingCount > 0) {
                $this->pushToOnline(null, true);
            }
        } catch (\Throwable $e) {
            Log::debug('Auto-sync on terminate deferred: ' . $e->getMessage());
        }
    }

    public function getStatusSummary(): array
    {
        $this->flushCapturedWrites();
        $settings = $this->getSyncSettings();
        $pendingCount = 0;
        $recentRuns = collect();
        $localHealthy = true;

        try {
            DB::connection()->getPdo();
            if (Schema::hasTable('sync_queue')) {
                $pendingCount = DB::table('sync_queue')->where('status', 'pending')->count();
            }
            if (Schema::hasTable('sync_runs')) {
                $recentRuns = DB::table('sync_runs')->orderByDesc('id')->limit(10)->get();
            }
        } catch (\Throwable $e) {
            $localHealthy = false;
        }

        $configured = $this->isOnlineTargetConfigured($settings);
        $backups = $this->listLocalBackups();

        if (!$configured || !$settings['sync_enabled']) {
            $badgeState = 'local_only';
            $badgeLabel = 'Local Saved • Online Not Configured';
        } elseif ($pendingCount > 0 && $settings['last_sync_status'] === 'failed') {
            $badgeState = 'offline_queued';
            $badgeLabel = "Local Saved • {$pendingCount} Queued (Offline)";
        } elseif ($pendingCount > 0) {
            $badgeState = 'pending';
            $badgeLabel = "Local Saved • {$pendingCount} Pending Sync";
        } else {
            $badgeState = 'synced';
            $badgeLabel = 'Local + Online Synced';
        }

        return [
            'local_healthy' => $localHealthy,
            'online_configured' => $configured,
            'sync_enabled' => $settings['sync_enabled'],
            'sync_mode' => $settings['sync_mode'],
            'auto_sync_realtime' => $settings['auto_sync_realtime'],
            'pending_count' => $pendingCount,
            'last_synced_at' => $settings['last_synced_at'],
            'last_sync_status' => $settings['last_sync_status'],
            'last_sync_message' => $settings['last_sync_message'],
            'badge_state' => $badgeState,
            'badge_label' => $badgeLabel,
            'recent_runs' => $recentRuns,
            'backups' => $backups,
            'latest_backup' => $backups[0] ?? null,
        ];
    }

    public function testConnection(?array $overrideSettings = null): array
    {
        $settings = $overrideSettings ? array_merge($this->getSyncSettings(), $overrideSettings) : $this->getSyncSettings();

        if (!$this->isOnlineTargetConfigured($settings)) {
            return [
                'ok' => false,
                'message' => 'Please enter your Online Sync URL + Secret Token (or Online MySQL credentials) first.',
            ];
        }

        if ($settings['sync_mode'] === 'mysql_online') {
            try {
                $this->configureOnlineMysqlConnection($settings);
                DB::connection('mysql_online')->getPdo();
                $tables = DB::connection('mysql_online')->select('SHOW TABLES');

                return [
                    'ok' => true,
                    'message' => 'Connected directly to Online MySQL (' . $settings['online_db_host'] . ' / ' . count($tables) . ' tables found).',
                ];
            } catch (\Throwable $e) {
                return [
                    'ok' => false,
                    'message' => 'Online MySQL connection failed: ' . $e->getMessage(),
                ];
            }
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders(['X-Sync-Token' => $settings['online_sync_token']])
                ->get($settings['online_sync_url'] . '/api/sync/ping');

            if ($response->successful() && ($response->json('status') === 'ok')) {
                return [
                    'ok' => true,
                    'message' => 'Connected to Online Cloud Server (' . ($response->json('app_name') ?? $settings['online_sync_url']) . ').',
                ];
            }

            return [
                'ok' => false,
                'message' => 'Online server responded with HTTP ' . $response->status() . ': ' . ($response->json('message') ?? Str::limit($response->body(), 150)),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Could not reach Online Server: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Push local tables and queued deletions to the Online server/DB.
     */
    public function pushToOnline(?int $userId = null, bool $quickMode = false): array
    {
        $this->flushCapturedWrites();
        $settings = $this->getSyncSettings();
        if (!$this->isOnlineTargetConfigured($settings)) {
            return $this->recordSyncRun('push', 'local_backup', 'skipped', 0, 0, 'Online target is not configured.', $userId);
        }

        $backupFile = null;
        if ($settings['auto_backup_enabled'] && !$quickMode) {
            $backupFile = $this->createLocalBackup();
        }

        // Collect pending deletions & dirty tables
        $pendingItems = Schema::hasTable('sync_queue')
            ? DB::table('sync_queue')->where('status', 'pending')->get()
            : collect();

        $dirtyTables = $pendingItems->pluck('table_name')->unique()->values()->all();
        $deletionsByTable = [];
        foreach ($pendingItems->where('operation', 'delete') as $del) {
            $deletionsByTable[$del->table_name][] = $del->record_id;
        }

        // If quickMode and queue has dirty tables, sync dirty tables first; otherwise check all tables by checksum
        $tablesToCheck = ($quickMode && count($dirtyTables) > 0) ? $dirtyTables : self::SYNC_TABLES;

        try {
            $localSnapshot = $this->exportTablesPayload($tablesToCheck, $deletionsByTable);

            if ($settings['sync_mode'] === 'mysql_online') {
                $this->configureOnlineMysqlConnection($settings);
                $pushed = $this->applyPayloadToConnection('mysql_online', $localSnapshot);
            } else {
                $pushed = $this->pushPayloadOverHttp($settings, $localSnapshot);
            }

            self::$suppressCapture = true;
            try {
                if (Schema::hasTable('sync_queue')) {
                    DB::table('sync_queue')
                        ->where('status', 'pending')
                        ->whereIn('table_name', $tablesToCheck)
                        ->update([
                            'status' => 'synced',
                            'synced_at' => now(),
                            'last_error' => null,
                            'updated_at' => now(),
                        ]);
                }
            } finally {
                self::$suppressCapture = false;
            }

            $msg = "Synced {$pushed} records to Online ({$settings['sync_mode']}).";
            $this->updateSyncStatusSettings('success', $msg);

            return $this->recordSyncRun('push', $settings['sync_mode'], 'success', $pushed, 0, $msg, $userId, $backupFile);
        } catch (\Throwable $e) {
            self::$suppressCapture = true;
            try {
                if (Schema::hasTable('sync_queue')) {
                    DB::table('sync_queue')
                        ->where('status', 'pending')
                        ->increment('attempts', 1, ['last_error' => Str::limit($e->getMessage(), 250)]);
                }
            } finally {
                self::$suppressCapture = false;
            }

            $msg = 'Online sync deferred (saved locally): ' . $e->getMessage();
            $this->updateSyncStatusSettings('failed', $msg);

            return $this->recordSyncRun('push', $settings['sync_mode'], 'failed', 0, 0, $msg, $userId, $backupFile);
        }
    }

    /**
     * Pull updates from Online server/DB into Local DB cleanly.
     */
    public function pullFromOnline(?int $userId = null): array
    {
        $settings = $this->getSyncSettings();
        if (!$this->isOnlineTargetConfigured($settings)) {
            return $this->recordSyncRun('pull', 'local_backup', 'skipped', 0, 0, 'Online target is not configured.', $userId);
        }

        $backupFile = null;
        if ($settings['auto_backup_enabled']) {
            $backupFile = $this->createLocalBackup();
        }

        try {
            if ($settings['sync_mode'] === 'mysql_online') {
                $this->configureOnlineMysqlConnection($settings);
                $remotePayload = $this->exportTablesPayload(self::SYNC_TABLES, [], 'mysql_online');
            } else {
                $remotePayload = $this->pullPayloadOverHttp($settings);
            }

            $pulled = $this->applyPayloadToConnection(config('database.default'), $remotePayload, false);

            $msg = "Pulled {$pulled} records from Online into Local database.";
            $this->updateSyncStatusSettings('success', $msg);

            return $this->recordSyncRun('pull', $settings['sync_mode'], 'success', 0, $pulled, $msg, $userId, $backupFile);
        } catch (\Throwable $e) {
            $msg = 'Pull from Online failed: ' . $e->getMessage();
            $this->updateSyncStatusSettings('failed', $msg);

            return $this->recordSyncRun('pull', $settings['sync_mode'], 'failed', 0, 0, $msg, $userId, $backupFile);
        }
    }

    /**
     * Perform full two-way sync: Push local changes, then pull any newer online updates.
     */
    public function syncFull(?int $userId = null): array
    {
        $push = $this->pushToOnline($userId, false);
        if ($push['status'] === 'failed') {
            return $push;
        }

        $pull = $this->pullFromOnline($userId);

        return [
            'status' => $pull['status'],
            'records_pushed' => $push['records_pushed'],
            'records_pulled' => $pull['records_pulled'],
            'backup_file' => $push['backup_file'] ?? $pull['backup_file'],
            'message' => "Sync Complete — Pushed: {$push['records_pushed']}, Pulled: {$pull['records_pulled']}.",
        ];
    }

    /**
     * Build JSON payload for specified tables (excluding sensitive sync config keys).
     */
    public function exportTablesPayload(array $tables, array $deletionsByTable = [], ?string $connection = null): array
    {
        $conn = $connection ?? config('database.default');
        $payload = [];

        foreach ($tables as $table) {
            if (!Schema::connection($conn)->hasTable($table)) {
                continue;
            }

            $query = DB::connection($conn)->table($table);
            if ($table === 'settings') {
                $query->where('setting_key', 'not like', 'sync_%');
            }

            $rows = $query->get()->map(fn ($r) => (array) $r)->values()->all();
            $pk = $this->getPrimaryKey($table);
            $presentIds = array_values(array_filter(array_map(fn ($r) => $r[$pk] ?? null, $rows), fn ($v) => $v !== null));

            $payload[$table] = [
                'pk' => $pk,
                'rows' => $rows,
                'present_ids' => $presentIds,
                'deleted_ids' => $deletionsByTable[$table] ?? [],
                'checksum' => md5(json_encode($rows)),
            ];
        }

        return $payload;
    }

    /**
     * Apply exported payload onto target DB connection safely (preserving foreign keys & types).
     */
    public function applyPayloadToConnection(string $connection, array $payload, bool $applyDeletions = true): int
    {
        $affected = 0;
        $driver = DB::connection($connection)->getDriverName();

        self::$suppressCapture = true;
        try {
            if ($driver === 'mysql') {
                DB::connection($connection)->statement('SET FOREIGN_KEY_CHECKS = 0');
            }

            foreach (self::SYNC_TABLES as $table) {
                if (!isset($payload[$table]) || !Schema::connection($connection)->hasTable($table)) {
                    continue;
                }

                $entry = $payload[$table];
                $pk = $entry['pk'] ?? $this->getPrimaryKey($table);
                $columns = Schema::connection($connection)->getColumnListing($table);
                $rows = $entry['rows'] ?? [];

                foreach ($rows as $row) {
                    $filtered = array_intersect_key((array) $row, array_flip($columns));
                    if (!array_key_exists($pk, $filtered)) {
                        continue;
                    }

                    // Keep local sync settings untouched if settings table
                    if ($table === 'settings' && str_starts_with((string) $filtered[$pk], 'sync_')) {
                        continue;
                    }

                    $pkVal = $filtered[$pk];
                    $updateData = $filtered;
                    unset($updateData[$pk]);

                    DB::connection($connection)->table($table)->updateOrInsert(
                        [$pk => $pkVal],
                        $updateData
                    );
                    $affected++;
                }

                if ($applyDeletions && !empty($entry['deleted_ids'])) {
                    $ids = $entry['deleted_ids'];
                    if (in_array('*', $ids, true) && isset($entry['present_ids'])) {
                        $delQuery = DB::connection($connection)->table($table);
                        if ($table === 'settings') {
                            $delQuery->where('setting_key', 'not like', 'sync_%');
                        }
                        if (count($entry['present_ids']) > 0) {
                            $delQuery->whereNotIn($pk, $entry['present_ids'])->delete();
                        } else {
                            $delQuery->delete();
                        }
                    } else {
                        $numericOrStringIds = array_values(array_filter($ids, fn ($id) => $id !== null && $id !== '*'));
                        if (count($numericOrStringIds) > 0) {
                            DB::connection($connection)->table($table)->whereIn($pk, $numericOrStringIds)->delete();
                        }
                    }
                }
            }
        } finally {
            if ($driver === 'mysql') {
                try {
                    DB::connection($connection)->statement('SET FOREIGN_KEY_CHECKS = 1');
                } catch (\Throwable $e) {
                    // ignore
                }
            }
            self::$suppressCapture = false;
        }

        return $affected;
    }

    protected function pushPayloadOverHttp(array $settings, array $payload): int
    {
        $totalPushed = 0;

        // Fetch remote checksums first to skip unchanged tables
        $checksumResp = Http::timeout(8)
            ->acceptJson()
            ->withHeaders(['X-Sync-Token' => $settings['online_sync_token']])
            ->get($settings['online_sync_url'] . '/api/sync/checksums');

        $remoteChecksums = $checksumResp->successful() ? ($checksumResp->json('checksums') ?? []) : [];

        $filteredPayload = [];
        foreach ($payload as $table => $data) {
            $hasDeletes = !empty($data['deleted_ids']);
            if (!$hasDeletes && isset($remoteChecksums[$table]) && $remoteChecksums[$table] === $data['checksum']) {
                continue;
            }
            $filteredPayload[$table] = $data;
        }

        if (empty($filteredPayload)) {
            return 0;
        }

        // Send in batches of 8 tables so HTTP body never hits upload limits
        foreach (array_chunk($filteredPayload, 8, true) as $chunk) {
            $resp = Http::timeout(25)
                ->acceptJson()
                ->withHeaders(['X-Sync-Token' => $settings['online_sync_token']])
                ->post($settings['online_sync_url'] . '/api/sync/push', [
                    'tables' => $chunk,
                ]);

            if (!$resp->successful()) {
                throw new \RuntimeException('HTTP ' . $resp->status() . ': ' . ($resp->json('message') ?? Str::limit($resp->body(), 180)));
            }

            $totalPushed += (int) ($resp->json('affected') ?? 0);
        }

        return $totalPushed;
    }

    protected function pullPayloadOverHttp(array $settings): array
    {
        $resp = Http::timeout(30)
            ->acceptJson()
            ->withHeaders(['X-Sync-Token' => $settings['online_sync_token']])
            ->get($settings['online_sync_url'] . '/api/sync/export');

        if (!$resp->successful()) {
            throw new \RuntimeException('HTTP ' . $resp->status() . ': ' . ($resp->json('message') ?? Str::limit($resp->body(), 180)));
        }

        return $resp->json('tables') ?? [];
    }

    protected function configureOnlineMysqlConnection(array $settings): void
    {
        Config::set('database.connections.mysql_online.host', $settings['online_db_host']);
        Config::set('database.connections.mysql_online.port', $settings['online_db_port'] ?: '3306');
        Config::set('database.connections.mysql_online.database', $settings['online_db_database']);
        Config::set('database.connections.mysql_online.username', $settings['online_db_username']);
        Config::set('database.connections.mysql_online.password', $settings['online_db_password']);
        DB::purge('mysql_online');
    }

    public function createLocalBackup(): ?string
    {
        try {
            $backupDir = storage_path('app/backups');
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }

            $filename = 'madina-erp-backup-' . now()->format('Y-m-d_H-i-s') . '.json';
            $payload = $this->exportTablesPayload(self::SYNC_TABLES);
            $bundle = [
                'app_name' => config('app.name'),
                'exported_at' => now()->toIso8601String(),
                'tables' => $payload,
            ];

            file_put_contents($backupDir . DIRECTORY_SEPARATOR . $filename, json_encode($bundle, JSON_PRETTY_PRINT));

            // Keep only latest 30 backups
            $files = glob($backupDir . DIRECTORY_SEPARATOR . 'madina-erp-backup-*.json') ?: [];
            rsort($files);
            foreach (array_slice($files, 30) as $oldFile) {
                @unlink($oldFile);
            }

            return $filename;
        } catch (\Throwable $e) {
            Log::warning('Local backup failed: ' . $e->getMessage());
            return null;
        }
    }

    public function listLocalBackups(): array
    {
        $backupDir = storage_path('app/backups');
        if (!is_dir($backupDir)) {
            return [];
        }

        $files = glob($backupDir . DIRECTORY_SEPARATOR . 'madina-erp-backup-*.json') ?: [];
        rsort($files);

        $list = [];
        foreach (array_slice($files, 0, 15) as $path) {
            $list[] = [
                'name' => basename($path),
                'size_kb' => round(filesize($path) / 1024, 1),
                'created_at' => date('Y-m-d H:i:s', filemtime($path)),
            ];
        }

        return $list;
    }

    /**
     * Restore database entries from a saved local backup JSON snapshot.
     * Automatically saves a pre-restore safety backup first.
     */
    public function restoreFromBackup(string $filename, ?int $userId = null): array
    {
        if (!preg_match('/^madina-erp-backup-[0-9_-]+\.json$/', $filename)) {
            return ['status' => 'failed', 'message' => 'Invalid backup filename.'];
        }

        $path = storage_path('app/backups/' . $filename);
        if (!file_exists($path)) {
            return ['status' => 'failed', 'message' => 'Backup file not found.'];
        }

        $decoded = json_decode(file_get_contents($path), true);
        $tables = $decoded['tables'] ?? null;
        if (!is_array($tables) || empty($tables)) {
            return ['status' => 'failed', 'message' => 'Backup file is empty or invalid.'];
        }

        $safetyBackup = $this->createLocalBackup();
        $conn = config('database.default');
        $driver = DB::connection($conn)->getDriverName();
        $restored = 0;

        self::$suppressCapture = true;
        try {
            if ($driver === 'mysql') {
                DB::connection($conn)->statement('SET FOREIGN_KEY_CHECKS = 0');
            }

            foreach (self::SYNC_TABLES as $table) {
                if (!isset($tables[$table]) || !Schema::connection($conn)->hasTable($table)) {
                    continue;
                }

                $rows = $tables[$table]['rows'] ?? [];
                $columns = Schema::connection($conn)->getColumnListing($table);

                if ($table === 'settings') {
                    DB::connection($conn)->table($table)->where('setting_key', 'not like', 'sync_%')->delete();
                } else {
                    DB::connection($conn)->table($table)->delete();
                }

                $batch = [];
                foreach ($rows as $row) {
                    $filtered = array_intersect_key((array) $row, array_flip($columns));
                    if ($table === 'settings' && str_starts_with((string) ($filtered['setting_key'] ?? ''), 'sync_')) {
                        continue;
                    }
                    if (!empty($filtered)) {
                        $batch[] = $filtered;
                        $restored++;
                    }
                    if (count($batch) >= 100) {
                        DB::connection($conn)->table($table)->insert($batch);
                        $batch = [];
                    }
                }
                if (!empty($batch)) {
                    DB::connection($conn)->table($table)->insert($batch);
                }
            }
        } catch (\Throwable $e) {
            return $this->recordSyncRun('restore', 'local_backup', 'failed', 0, 0, 'Restore failed: ' . $e->getMessage(), $userId, $safetyBackup);
        } finally {
            if ($driver === 'mysql') {
                try {
                    DB::connection($conn)->statement('SET FOREIGN_KEY_CHECKS = 1');
                } catch (\Throwable $e) {
                    // ignore
                }
            }
            self::$suppressCapture = false;
        }

        $msg = "Restored {$restored} records from {$filename}." . ($safetyBackup ? " Safety backup saved: {$safetyBackup}." : '');
        return $this->recordSyncRun('restore', 'local_backup', 'success', 0, $restored, $msg, $userId, $safetyBackup);
    }

    protected function recordSyncRun(
        string $direction,
        string $mode,
        string $status,
        int $pushed,
        int $pulled,
        string $message,
        ?int $userId = null,
        ?string $backupFile = null
    ): array {
        self::$suppressCapture = true;
        try {
            if (Schema::hasTable('sync_runs')) {
                DB::table('sync_runs')->insert([
                    'direction' => $direction,
                    'mode' => $mode,
                    'status' => $status,
                    'records_pushed' => $pushed,
                    'records_pulled' => $pulled,
                    'backup_file' => $backupFile,
                    'message' => Str::limit($message, 500),
                    'triggered_by' => $userId,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // ignore
        } finally {
            self::$suppressCapture = false;
        }

        return [
            'status' => $status,
            'records_pushed' => $pushed,
            'records_pulled' => $pulled,
            'backup_file' => $backupFile,
            'message' => $message,
        ];
    }

    protected function updateSyncStatusSettings(string $status, string $message): void
    {
        self::$suppressCapture = true;
        try {
            if (!Schema::hasTable('settings')) {
                return;
            }
            $updates = [
                'sync_last_status' => $status,
                'sync_last_message' => Str::limit($message, 450),
            ];
            if ($status === 'success') {
                $updates['sync_last_synced_at'] = now()->toDateTimeString();
            }
            foreach ($updates as $k => $v) {
                DB::table('settings')->updateOrInsert(['setting_key' => $k], ['setting_value' => $v]);
            }
        } finally {
            self::$suppressCapture = false;
        }
    }

    protected function extractTableFromSql(string $sql, string $op): ?string
    {
        $patterns = [
            'insert' => '/^insert\s+(?:ignore\s+)?into\s+[`"\[]?([a-zA-Z0-9_]+)[`"\]]?/i',
            'replace' => '/^replace\s+into\s+[`"\[]?([a-zA-Z0-9_]+)[`"\]]?/i',
            'update' => '/^update\s+[`"\[]?([a-zA-Z0-9_]+)[`"\]]?/i',
            'delete' => '/^delete\s+from\s+[`"\[]?([a-zA-Z0-9_]+)[`"\]]?/i',
        ];

        if (isset($patterns[$op]) && preg_match($patterns[$op], $sql, $m)) {
            return $m[1];
        }

        return null;
    }

    protected function extractRecordIdFromSql(string $sql, array $bindings, string $op): ?string
    {
        if ($op === 'delete') {
            if (preg_match('/where\s+[`"\[]?id[`"\]]?\s*=\s*(\?|\d+)/i', $sql, $m)) {
                if ($m[1] === '?' && count($bindings) > 0) {
                    $last = end($bindings);
                    return is_scalar($last) ? (string) $last : '*';
                }
                return is_numeric($m[1]) ? (string) $m[1] : '*';
            }
            return '*';
        }

        return null;
    }

    protected function encryptSetting(string $plain): string
    {
        if ($plain === '') {
            return '';
        }

        return 'enc:' . Crypt::encryptString($plain);
    }

    protected function decryptSetting(?string $stored): string
    {
        if (empty($stored)) {
            return '';
        }

        if (str_starts_with($stored, 'enc:')) {
            try {
                return Crypt::decryptString(substr($stored, 4));
            } catch (\Throwable $e) {
                return '';
            }
        }

        return $stored;
    }
}
