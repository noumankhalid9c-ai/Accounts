<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\DataSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

class DesktopAppController extends Controller
{
    public function __construct(protected DataSyncService $syncService)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $settings = $this->syncService->getSyncSettings();
        $status = $this->syncService->getStatusSummary();
        $canManageSync = Auth::user() && (Auth::user()->isSuperAdmin() || Auth::user()->canDo('settings.edit'));

        return view('desktop.index', compact('settings', 'status', 'canManageSync'));
    }

    public function status(): JsonResponse
    {
        return response()->json($this->syncService->getStatusSummary());
    }

    public function saveSyncSettings(Request $request)
    {
        $this->authorizeManageSync();

        $validated = $request->validate([
            'sync_mode' => 'required|in:https_api,mysql_online',
            'online_sync_url' => 'nullable|url|max:255',
            'online_sync_token' => 'nullable|string|max:255',
            'online_db_host' => 'nullable|string|max:255',
            'online_db_port' => 'nullable|integer|min:1|max:65535',
            'online_db_database' => 'nullable|string|max:120',
            'online_db_username' => 'nullable|string|max:120',
            'online_db_password' => 'nullable|string|max:255',
            'sync_enabled' => 'nullable|boolean',
            'auto_sync_realtime' => 'nullable|boolean',
            'auto_backup_enabled' => 'nullable|boolean',
        ]);

        $validated['sync_enabled'] = $request->boolean('sync_enabled');
        $validated['auto_sync_realtime'] = $request->boolean('auto_sync_realtime');
        $validated['auto_backup_enabled'] = $request->boolean('auto_backup_enabled');

        $this->syncService->saveSyncSettings($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'sync_settings_updated',
            'module' => 'settings',
            'table_name' => 'settings',
            'record_id' => 0,
            'ip_address' => $request->ip(),
            'description' => 'Updated Local + Online Dual Sync configuration (' . $validated['sync_mode'] . ')',
            'created_at' => now(),
        ]);

        return redirect()->route('desktop-app.index')
            ->with('success', 'Dual Local + Online Sync settings saved successfully.');
    }

    public function generateToken(): JsonResponse
    {
        $this->authorizeManageSync();

        $token = Str::random(48);
        $this->syncService->saveSyncSettings([
            'sync_mode' => $this->syncService->getSyncSettings()['sync_mode'],
            'sync_enabled' => $this->syncService->getSyncSettings()['sync_enabled'],
            'auto_sync_realtime' => $this->syncService->getSyncSettings()['auto_sync_realtime'],
            'auto_backup_enabled' => $this->syncService->getSyncSettings()['auto_backup_enabled'],
            'online_sync_url' => $this->syncService->getSyncSettings()['online_sync_url'],
            'online_db_host' => $this->syncService->getSyncSettings()['online_db_host'],
            'online_db_port' => $this->syncService->getSyncSettings()['online_db_port'],
            'online_db_database' => $this->syncService->getSyncSettings()['online_db_database'],
            'online_db_username' => $this->syncService->getSyncSettings()['online_db_username'],
            'online_sync_token' => $token,
        ]);

        return response()->json([
            'ok' => true,
            'token' => $token,
            'message' => 'New Sync Secret Token generated and saved. Copy and paste this exact token into your Online server settings.',
        ]);
    }

    public function testConnection(Request $request): JsonResponse
    {
        $this->authorizeManageSync();

        $override = [];
        if ($request->filled('sync_mode')) {
            $override['sync_mode'] = $request->input('sync_mode');
        }
        if ($request->filled('online_sync_url')) {
            $override['online_sync_url'] = rtrim((string) $request->input('online_sync_url'), '/');
        }
        if ($request->filled('online_sync_token') && $request->input('online_sync_token') !== '••••••••') {
            $override['online_sync_token'] = $request->input('online_sync_token');
        }
        if ($request->filled('online_db_host')) {
            $override['online_db_host'] = $request->input('online_db_host');
            $override['online_db_port'] = $request->input('online_db_port', '3306');
            $override['online_db_database'] = $request->input('online_db_database');
            $override['online_db_username'] = $request->input('online_db_username');
        }
        if ($request->filled('online_db_password') && $request->input('online_db_password') !== '••••••••') {
            $override['online_db_password'] = $request->input('online_db_password');
        }

        return response()->json($this->syncService->testConnection($override ?: null));
    }

    public function syncNow(Request $request)
    {
        $this->authorizeManageSync();

        $direction = $request->input('direction', 'full');
        $result = match ($direction) {
            'push' => $this->syncService->pushToOnline(Auth::id(), false),
            'pull' => $this->syncService->pullFromOnline(Auth::id()),
            default => $this->syncService->syncFull(Auth::id()),
        };

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['status'] === 'success',
                'result' => $result,
                'summary' => $this->syncService->getStatusSummary(),
            ]);
        }

        $flashType = $result['status'] === 'success' ? 'success' : 'error';
        return redirect()->route('desktop-app.index')->with($flashType, $result['message']);
    }

    public function autoSync(): JsonResponse
    {
        $settings = $this->syncService->getSyncSettings();
        if (!$settings['sync_enabled'] || !$settings['auto_sync_realtime'] || !$this->syncService->isOnlineTargetConfigured($settings)) {
            return response()->json([
                'ok' => true,
                'skipped' => true,
                'summary' => $this->syncService->getStatusSummary(),
            ]);
        }

        $pendingCount = DB::table('sync_queue')->where('status', 'pending')->count();
        if ($pendingCount > 0) {
            $this->syncService->pushToOnline(Auth::id(), true);
        }

        return response()->json([
            'ok' => true,
            'skipped' => false,
            'summary' => $this->syncService->getStatusSummary(),
        ]);
    }

    public function backupNow(Request $request)
    {
        $this->authorizeManageSync();

        $file = $this->syncService->createLocalBackup();
        if ($file) {
            DB::table('sync_runs')->insert([
                'direction' => 'backup',
                'mode' => 'local_backup',
                'status' => 'success',
                'records_pushed' => 0,
                'records_pulled' => 0,
                'backup_file' => $file,
                'message' => "Manual local backup created: {$file}",
                'triggered_by' => Auth::id(),
                'created_at' => now(),
            ]);

            return redirect()->route('desktop-app.index')
                ->with('success', "Local backup saved to storage/app/backups/{$file}");
        }

        return redirect()->route('desktop-app.index')
            ->with('error', 'Failed to create local backup file.');
    }

    public function downloadBackup(string $file)
    {
        $this->authorizeManageSync();

        if (!preg_match('/^madina-erp-backup-[0-9_-]+\.json$/', $file)) {
            abort(404);
        }

        $path = storage_path('app/backups/' . $file);
        if (!file_exists($path)) {
            abort(404);
        }

        return response()->download($path, $file, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function restoreBackup(Request $request, string $file)
    {
        $this->authorizeManageSync();

        $result = $this->syncService->restoreFromBackup($file, Auth::id());

        if (($result['status'] ?? 'failed') === 'success') {
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'backup_restored',
                'module' => 'settings',
                'table_name' => 'settings',
                'record_id' => 0,
                'ip_address' => $request->ip(),
                'description' => $result['message'],
                'created_at' => now(),
            ]);

            return redirect()->route('desktop-app.index')->with('success', $result['message']);
        }

        return redirect()->route('desktop-app.index')->with('error', $result['message'] ?? 'Backup restore failed.');
    }

    /**
     * Build and download a standalone Windows Desktop Software Installer ZIP package.
     */
    public function downloadPackage(Request $request)
    {
        $appUrl = $request->getSchemeAndHttpHost();
        $appName = config('app.name', 'Madina Shareef Travels & Tours');
        $settings = $this->syncService->getSyncSettings();
        $onlineUrl = $settings['online_sync_url'] ?: $appUrl;

        $tempDir = storage_path('app/temp_desktop_pkg');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $zipPath = $tempDir . DIRECTORY_SEPARATOR . 'Madina-Shareef-ERP-Desktop-Software.zip';
        if (file_exists($zipPath)) {
            @unlink($zipPath);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect()->route('desktop-app.index')
                ->with('error', 'Unable to build desktop installer archive.');
        }

        $folder = 'Madina-Shareef-ERP-Software/';

        // 1. app-config.json
        $configJson = json_encode([
            'app_name' => $appName,
            'primary_url' => $appUrl,
            'online_url' => $onlineUrl,
            'local_project_hint' => base_path(),
            'generated_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $zip->addFromString($folder . 'app-config.json', $configJson);

        // 2. Icon file
        $icoPath = public_path('assets/icons/madina-erp.ico');
        if (file_exists($icoPath)) {
            $zip->addFile($icoPath, $folder . 'madina-erp.ico');
        }

        // 3. One-click Windows Installer script
        $installBat = $this->buildInstallBat($appUrl, $onlineUrl, base_path());
        $zip->addFromString($folder . 'Install-Madina-ERP.bat', $installBat);

        // 4. Silent VBScript Launcher
        $launchVbs = $this->buildLaunchVbs();
        $zip->addFromString($folder . 'Launch-Madina-ERP.vbs', $launchVbs);

        // 5. Launch batch helper (auto starts local server if local install, or connects online)
        $launchBat = $this->buildLaunchBat($appUrl, $onlineUrl, base_path());
        $zip->addFromString($folder . 'Launch-Madina-ERP.bat', $launchBat);

        // 6. Stop Local Engine script
        $stopBat = $this->buildStopBat();
        $zip->addFromString($folder . 'Stop-Madina-ERP.bat', $stopBat);

        // 7. Manual Sync & Backup script
        $syncBat = $this->buildSyncBat(base_path());
        $zip->addFromString($folder . 'Sync-Local-and-Online.bat', $syncBat);

        // 8. Plain-English README
        $readme = $this->buildReadmeTxt($appName, $appUrl, $onlineUrl);
        $zip->addFromString($folder . 'README-INSTALL.txt', $readme);

        $zip->close();

        return response()->download($zipPath, 'Madina-Shareef-ERP-Desktop-Software.zip')->deleteFileAfterSend(true);
    }

    protected function authorizeManageSync(): void
    {
        $user = Auth::user();
        if (!$user || (!$user->isSuperAdmin() && !$user->canDo('settings.edit'))) {
            abort(403, 'You do not have permission to modify sync settings.');
        }
    }

    protected function buildInstallBat(string $appUrl, string $onlineUrl, string $localHint): string
    {
        $psCommand = <<<'POWERSHELL'
$AppDir = Join-Path $env:LOCALAPPDATA "MadinaShareefERP"
if (-not (Test-Path $AppDir)) { New-Item -ItemType Directory -Path $AppDir -Force | Out-Null }
$SourceDir = Split-Path -Parent $MyInvocation.MyCommand.Path
@("Launch-Madina-ERP.bat", "Launch-Madina-ERP.vbs", "Stop-Madina-ERP.bat", "Sync-Local-and-Online.bat", "app-config.json", "madina-erp.ico") | ForEach-Object {
    $src = Join-Path $SourceDir $_
    if (Test-Path $src) { Copy-Item $src (Join-Path $AppDir $_) -Force }
}
$WshShell = New-Object -ComObject WScript.Shell
$DesktopDir = [Environment]::GetFolderPath("Desktop")
if ([string]::IsNullOrWhiteSpace($DesktopDir) -or -not (Test-Path $DesktopDir)) { $DesktopDir = Join-Path $env:USERPROFILE "Desktop" }
$StartMenuDir = Join-Path $env:APPDATA "Microsoft\Windows\Start Menu\Programs"
$Targets = @(
    (Join-Path $DesktopDir "Madina Shareef ERP.lnk"),
    (Join-Path $StartMenuDir "Madina Shareef ERP.lnk")
)
$IconFile = Join-Path $AppDir "madina-erp.ico"
$VbsFile = Join-Path $AppDir "Launch-Madina-ERP.vbs"
foreach ($ShortcutPath in $Targets) {
    $s = $WshShell.CreateShortcut($ShortcutPath)
    $s.TargetPath = "wscript.exe"
    $s.Arguments = "`"$VbsFile`""
    $s.WorkingDirectory = $AppDir
    if (Test-Path $IconFile) { $s.IconLocation = $IconFile }
    $s.Description = "Madina Shareef Travels & Tours ERP Software"
    $s.Save()
}
Write-Host "Installed to: $AppDir" -ForegroundColor Green
Write-Host "Desktop & Start Menu shortcuts created!" -ForegroundColor Cyan
POWERSHELL;

        $encodedPs = base64_encode(mb_convert_encoding($psCommand, 'UTF-16LE', 'UTF-8'));

        return "@echo off\r\n"
            . "title Installing Madina Shareef ERP Software...\r\n"
            . "cd /d \"%~dp0\"\r\n"
            . "echo ========================================================\r\n"
            . "echo   Madina Shareef Travels ^& Tours - Desktop Installer\r\n"
            . "echo ========================================================\r\n"
            . "echo.\r\n"
            . "powershell -NoProfile -ExecutionPolicy Bypass -EncodedCommand {$encodedPs}\r\n"
            . "echo.\r\n"
            . "echo Launching Madina Shareef ERP Software...\r\n"
            . "start \"\" wscript.exe \"%LOCALAPPDATA%\\MadinaShareefERP\\Launch-Madina-ERP.vbs\"\r\n"
            . "pause\r\n";
    }

    protected function buildLaunchVbs(): string
    {
        return "Set objShell = CreateObject(\"WScript.Shell\")\r\n"
            . "Set fso = CreateObject(\"Scripting.FileSystemObject\")\r\n"
            . "strDir = fso.GetParentFolderName(WScript.ScriptFullName)\r\n"
            . "objShell.Run Chr(34) & strDir & \"\\Launch-Madina-ERP.bat\" & Chr(34), 0, False\r\n";
    }

    protected function buildLaunchBat(string $appUrl, string $onlineUrl, string $localHint): string
    {
        $escapedHint = str_replace('/', '\\', $localHint);

        return "@echo off\r\n"
            . "setlocal enabledelayedexpansion\r\n"
            . "set \"TARGET_URL={$appUrl}\"\r\n"
            . "set \"LOCAL_DIR={$escapedHint}\"\r\n"
            . "if not exist \"%LOCAL_DIR%\\artisan\" set \"LOCAL_DIR=%~dp0\"\r\n"
            . "if exist \"%LOCAL_DIR%\\artisan\" (\r\n"
            . "    set \"PHP_CMD=php\"\r\n"
            . "    where php >nul 2>&1\r\n"
            . "    if errorlevel 1 (\r\n"
            . "        if exist \"C:\\xampp\\php\\php.exe\" set \"PHP_CMD=C:\\xampp\\php\\php.exe\"\r\n"
            . "    )\r\n"
            . "    netstat -ano | findstr /R /C:\":8000 .*LISTENING\" >nul 2>&1\r\n"
            . "    if errorlevel 1 (\r\n"
            . "        pushd \"%LOCAL_DIR%\"\r\n"
            . "        start /b \"\" \"!PHP_CMD!\" artisan serve --host=0.0.0.0 --port=8000 >nul 2>&1\r\n"
            . "        popd\r\n"
            . "        timeout /t 2 /nobreak >nul\r\n"
            . "    )\r\n"
            . "    set \"TARGET_URL=http://127.0.0.1:8000\"\r\n"
            . ")\r\n"
            . "set \"EDGE_PATH=C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe\"\r\n"
            . "if not exist \"%EDGE_PATH%\" set \"EDGE_PATH=C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe\"\r\n"
            . "set \"CHROME_PATH=C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe\"\r\n"
            . "if not exist \"%CHROME_PATH%\" set \"CHROME_PATH=C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe\"\r\n"
            . "if exist \"%EDGE_PATH%\" (\r\n"
            . "    start \"\" \"%EDGE_PATH%\" --app=\"%TARGET_URL%\" --window-size=1440,900\r\n"
            . "    exit /b 0\r\n"
            . ")\r\n"
            . "if exist \"%CHROME_PATH%\" (\r\n"
            . "    start \"\" \"%CHROME_PATH%\" --app=\"%TARGET_URL%\" --window-size=1440,900\r\n"
            . "    exit /b 0\r\n"
            . ")\r\n"
            . "start \"\" \"%TARGET_URL%\"\r\n"
            . "exit /b 0\r\n";
    }

    protected function buildStopBat(): string
    {
        return "@echo off\r\n"
            . "echo Stopping Madina Shareef ERP local server...\r\n"
            . "for /f \"tokens=5\" %%a in ('netstat -aon ^| findstr \":8000\" ^| findstr \"LISTENING\"') do (\r\n"
            . "    taskkill /F /PID %%a >nul 2>&1\r\n"
            . ")\r\n"
            . "echo Local engine stopped.\r\n"
            . "timeout /t 2 /nobreak >nul\r\n";
    }

    protected function buildSyncBat(string $localHint): string
    {
        $escapedHint = str_replace('/', '\\', $localHint);

        return "@echo off\r\n"
            . "set \"LOCAL_DIR={$escapedHint}\"\r\n"
            . "set \"PHP_CMD=php\"\r\n"
            . "where php >nul 2>&1\r\n"
            . "if errorlevel 1 (\r\n"
            . "    if exist \"C:\\xampp\\php\\php.exe\" set \"PHP_CMD=C:\\xampp\\php\\php.exe\"\r\n"
            . ")\r\n"
            . "if exist \"%LOCAL_DIR%\\artisan\" (\r\n"
            . "    pushd \"%LOCAL_DIR%\"\r\n"
            . "    \"%PHP_CMD%\" artisan app:sync-online --direction=full\r\n"
            . "    popd\r\n"
            . ") else (\r\n"
            . "    echo Local workspace not found on this PC. Online sync runs directly on the cloud server.\r\n"
            . ")\r\n"
            . "pause\r\n";
    }

    protected function buildReadmeTxt(string $appName, string $appUrl, string $onlineUrl): string
    {
        return "{$appName} - Windows Desktop Software\r\n"
            . "====================================================\r\n\r\n"
            . "1. INSTALLATION:\r\n"
            . "   - Extract all files from this ZIP folder.\r\n"
            . "   - Double-click 'Install-Madina-ERP.bat'.\r\n"
            . "   - A 'Madina Shareef ERP' software icon will be added to your Windows Desktop and Start Menu.\r\n\r\n"
            . "2. DUAL STORAGE (LOCAL + ONLINE):\r\n"
            . "   - Every invoice, booking, ticket, voucher, and client record saves immediately to your Local Database.\r\n"
            . "   - Open 'Desktop & Cloud Sync' inside the app to connect your Online Server URL ({$onlineUrl}) or Online MySQL.\r\n"
            . "   - Once connected, every save automatically replicates to your Online Cloud Server and creates local JSON backups.\r\n\r\n"
            . "3. MANUAL SYNC:\r\n"
            . "   - Run 'Sync-Local-and-Online.bat' anytime, or click 'Sync Now' inside the app.\r\n\r\n"
            . "Generated from: {$appUrl}\r\n";
    }
}
