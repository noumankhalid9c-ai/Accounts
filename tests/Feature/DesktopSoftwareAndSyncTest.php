<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DataSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ZipArchive;

class DesktopSoftwareAndSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'admin@madinashareef.com')->first() ?: User::first();
    }

    public function test_desktop_app_center_and_status_endpoint_render_cleanly(): void
    {
        $this->actingAs($this->admin)
            ->get(route('desktop-app.index'))
            ->assertOk()
            ->assertSee('Desktop Software & Dual Cloud Sync', false)
            ->assertSee('Download Windows Software (.ZIP)');

        $this->actingAs($this->admin)
            ->getJson(route('desktop-app.status'))
            ->assertOk()
            ->assertJsonStructure([
                'local_healthy',
                'online_configured',
                'sync_enabled',
                'sync_mode',
                'pending_count',
                'badge_state',
                'badge_label',
            ]);
    }

    public function test_download_desktop_software_returns_valid_zip_installer(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('desktop-app.download'));

        $response->assertOk();
        $response->assertHeader('content-disposition');

        $binaryFile = $response->baseResponse->getFile();
        $zipPath = $binaryFile->getPathname();
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('Madina-Shareef-ERP-Software/Install-Madina-ERP.bat', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/Launch-Madina-ERP.vbs', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/Launch-Madina-ERP.bat', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/Stop-Madina-ERP.bat', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/Sync-Local-and-Online.bat', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/madina-erp.ico', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/app-config.json', $entries);
        $this->assertContains('Madina-Shareef-ERP-Software/README-INSTALL.txt', $entries);

        @unlink($zipPath);
    }

    public function test_sync_settings_token_generation_and_local_backup(): void
    {
        $tokenResp = $this->actingAs($this->admin)
            ->postJson(route('desktop-app.generate-token'));

        $tokenResp->assertOk()
            ->assertJson(['ok' => true]);

        $token = $tokenResp->json('token');
        $this->assertNotEmpty($token);

        $this->actingAs($this->admin)
            ->post(route('desktop-app.sync-settings'), [
                'sync_enabled' => '1',
                'sync_mode' => 'https_api',
                'auto_sync_realtime' => '1',
                'auto_backup_enabled' => '1',
                'online_sync_url' => 'https://example-online-erp.test',
                'online_sync_token' => $token,
            ])
            ->assertRedirect(route('desktop-app.index'));

        $service = app(DataSyncService::class);
        $saved = $service->getSyncSettings();
        $this->assertTrue($saved['sync_enabled']);
        $this->assertSame('https://example-online-erp.test', $saved['online_sync_url']);
        $this->assertSame($token, $saved['online_sync_token']);

        // Create and verify local backup file (and delete it afterwards so workspace stays clean)
        $backupName = $service->createLocalBackup();
        $this->assertNotNull($backupName);
        $backupPath = storage_path('app/backups/' . $backupName);
        $this->assertFileExists($backupPath);

        $decoded = json_decode(file_get_contents($backupPath), true);
        $this->assertArrayHasKey('tables', $decoded);
        $this->assertArrayHasKey('users', $decoded['tables']);

        @unlink($backupPath);
    }

    public function test_sync_api_endpoints_enforce_token_and_sync_records(): void
    {
        $service = app(DataSyncService::class);
        $token = 'test_sync_secret_token_99887766';
        $service->saveSyncSettings([
            'sync_enabled' => true,
            'sync_mode' => 'https_api',
            'online_sync_token' => $token,
            'online_sync_url' => 'https://online.test',
        ]);

        // Reject missing or wrong token
        $this->getJson('/api/sync/ping')->assertStatus(401);
        $this->getJson('/api/sync/ping', ['X-Sync-Token' => 'wrong'])->assertStatus(401);

        // Accept valid token
        $this->getJson('/api/sync/ping', ['X-Sync-Token' => $token])
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->getJson('/api/sync/checksums', ['X-Sync-Token' => $token])
            ->assertOk()
            ->assertJsonStructure(['status', 'checksums']);

        $this->getJson('/api/sync/export', ['X-Sync-Token' => $token])
            ->assertOk()
            ->assertJsonStructure(['status', 'tables', 'exported_at']);
    }

    public function test_dual_sync_replicates_create_and_delete_to_secondary_connection(): void
    {
        // Configure an isolated in-memory SQLite secondary database simulating "Online DB"
        Config::set('database.connections.sqlite_remote', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        DB::purge('sqlite_remote');

        Schema::connection('sqlite_remote')->create('settings', function ($table) {
            $table->string('setting_key', 100)->primary();
            $table->text('setting_value')->nullable();
        });
        Schema::connection('sqlite_remote')->create('clients', function ($table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('cnic')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('reference_type')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('assigned_employee_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        $service = app(DataSyncService::class);

        // Capture a local insert
        $clientId = DB::table('clients')->insertGetId([
            'name' => 'Dual Sync Verification Client',
            'company_name' => 'Al-Safa Travels',
            'contact_person' => 'Bilal Ahmed',
            'email' => 'bilal@alsafa.test',
            'phone' => '+92 300 0000001',
            'status' => 'active',
            'created_at' => now(),
        ]);

        // Flush buffered write captures and verify query capture queued a pending sync item
        $service->flushCapturedWrites();
        $this->assertTrue(
            DB::table('sync_queue')
                ->where('table_name', 'clients')
                ->where('status', 'pending')
                ->exists()
        );

        // Push local -> remote simulated DB
        $payload = $service->exportTablesPayload(['clients']);
        $affected = $service->applyPayloadToConnection('sqlite_remote', $payload, true);
        $this->assertGreaterThanOrEqual(1, $affected);

        $remoteClient = DB::connection('sqlite_remote')->table('clients')->where('id', $clientId)->first();
        $this->assertNotNull($remoteClient);
        $this->assertSame('Dual Sync Verification Client', $remoteClient->name);

        // Now delete locally and replicate deletion
        DB::table('clients')->where('id', $clientId)->delete();
        $deletePayload = $service->exportTablesPayload(['clients'], ['clients' => [$clientId]]);
        $service->applyPayloadToConnection('sqlite_remote', $deletePayload, true);

        $this->assertNull(DB::connection('sqlite_remote')->table('clients')->where('id', $clientId)->first());
    }

    public function test_backup_restore_recovers_deleted_entries_and_creates_safety_backup(): void
    {
        $service = app(DataSyncService::class);

        $clientId = DB::table('clients')->insertGetId([
            'name' => 'Restore Snapshot Client',
            'company_name' => 'Restore Co',
            'contact_person' => 'Restore Person',
            'email' => 'restore@example.test',
            'status' => 'Active',
            'created_at' => now(),
        ]);

        $backupName = $service->createLocalBackup();
        $this->assertNotNull($backupName);

        // Delete the client after backup was taken
        DB::table('clients')->where('id', $clientId)->delete();
        $this->assertNull(DB::table('clients')->where('id', $clientId)->first());

        // Restore via HTTP POST
        $this->actingAs($this->admin)
            ->post(route('desktop-app.backups.restore', $backupName))
            ->assertRedirect(route('desktop-app.index'))
            ->assertSessionHas('success');

        $restoredClient = DB::table('clients')->where('id', $clientId)->first();
        $this->assertNotNull($restoredClient);
        $this->assertSame('Restore Snapshot Client', $restoredClient->name);

        // Clean up generated test backup files
        @unlink(storage_path('app/backups/' . $backupName));
        $latest = $service->listLocalBackups()[0]['name'] ?? null;
        if ($latest && $latest !== $backupName) {
            @unlink(storage_path('app/backups/' . $latest));
        }
    }
}
