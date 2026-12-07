<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DataSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncApiController extends Controller
{
    public function __construct(protected DataSyncService $syncService)
    {
    }

    public function ping(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSyncToken($request)) {
            return $denied;
        }

        return response()->json([
            'status' => 'ok',
            'app_name' => config('app.name'),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function checksums(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSyncToken($request)) {
            return $denied;
        }

        $payload = $this->syncService->exportTablesPayload(DataSyncService::SYNC_TABLES);
        $checksums = [];
        foreach ($payload as $table => $entry) {
            $checksums[$table] = $entry['checksum'];
        }

        return response()->json([
            'status' => 'ok',
            'checksums' => $checksums,
        ]);
    }

    public function push(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSyncToken($request)) {
            return $denied;
        }

        $tables = $request->input('tables', []);
        if (!is_array($tables) || empty($tables)) {
            return response()->json(['status' => 'ok', 'affected' => 0]);
        }

        $affected = $this->syncService->applyPayloadToConnection(config('database.default'), $tables, true);

        return response()->json([
            'status' => 'ok',
            'affected' => $affected,
            'synced_at' => now()->toIso8601String(),
        ]);
    }

    public function export(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSyncToken($request)) {
            return $denied;
        }

        $tables = $this->syncService->exportTablesPayload(DataSyncService::SYNC_TABLES);

        return response()->json([
            'status' => 'ok',
            'tables' => $tables,
            'exported_at' => now()->toIso8601String(),
        ]);
    }

    protected function authorizeSyncToken(Request $request): ?JsonResponse
    {
        $expected = $this->syncService->getSyncSettings()['online_sync_token'] ?? '';
        $provided = (string) ($request->header('X-Sync-Token') ?? $request->bearerToken() ?? '');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            return response()->json([
                'status' => 'unauthorized',
                'message' => 'Invalid or missing X-Sync-Token. Configure the matching Sync Secret Token on the server.',
            ], 401);
        }

        return null;
    }
}
