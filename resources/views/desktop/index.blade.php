@extends('layouts.app')

@section('title', 'Desktop Software & Cloud Sync')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark mb-1">
            <i class="bi bi-pc-display-horizontal text-primary me-2"></i>Desktop Software & Dual Cloud Sync
        </h3>
        <p class="text-muted mb-0">
            Download as a standalone Windows desktop software and keep every record saved safely both <strong>Locally</strong> and <strong>Online</strong>.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('desktop-app.download') }}" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm">
            <i class="bi bi-download me-2"></i>Download Windows Software (.ZIP)
        </a>
        <button type="button" id="pwaInstallCardBtn" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
            <i class="bi bi-window-plus me-2"></i>Install App Window
        </button>
    </div>
</div>

<!-- Dual Storage Status Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                        <i class="bi bi-hdd-fill me-1"></i> Local Storage
                    </span>
                    <span class="small fw-semibold {{ $status['local_healthy'] ? 'text-success' : 'text-danger' }}">
                        {{ $status['local_healthy'] ? 'Connected' : 'Error' }}
                    </span>
                </div>
                <h5 class="fw-bold text-dark mb-1">Instant Offline-Safe Save</h5>
                <p class="text-muted small mb-3">
                    Every client, ticket, booking, voucher, expense, and receipt saves instantly to your computer's local database even if internet disconnects.
                </p>
                <div class="small text-secondary">
                    <i class="bi bi-archive me-1"></i>
                    Latest Backup:
                    <strong>{{ $status['latest_backup']['created_at'] ?? 'None yet' }}</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 rounded-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge {{ $status['online_configured'] && $status['sync_enabled'] ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }} rounded-pill px-3 py-1">
                        <i class="bi bi-cloud-check-fill me-1"></i> Online Cloud Sync
                    </span>
                    <span class="small fw-semibold text-muted">
                        {{ strtoupper($status['sync_mode'] === 'mysql_online' ? 'Direct MySQL' : 'HTTPS API') }}
                    </span>
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $status['badge_label'] }}</h5>
                <p class="text-muted small mb-3">
                    {{ $status['last_sync_message'] }}
                </p>
                <div class="d-flex justify-content-between small text-secondary">
                    <span>Pending Queue: <strong>{{ $status['pending_count'] }}</strong></span>
                    <span>Last Sync: <strong>{{ $status['last_synced_at'] ?? 'Never' }}</strong></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 rounded-4 bg-dark text-white">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <span class="badge bg-primary rounded-pill px-3 py-1 mb-2">
                        <i class="bi bi-laptop me-1"></i> Windows Software Mode
                    </span>
                    <h5 class="fw-bold mb-1">Run Like Native Software</h5>
                    <p class="small text-light opacity-75 mb-3">
                        Extract the downloaded ZIP and double-click <code>Install-Madina-ERP.bat</code> to add <strong>Madina Shareef ERP</strong> to your Desktop & Start Menu with our app icon.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if($canManageSync)
                    <form method="POST" action="{{ route('desktop-app.sync-now') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="direction" value="full">
                        <button type="submit" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-arrow-repeat me-1"></i> Sync Now
                        </button>
                    </form>
                    <form method="POST" action="{{ route('desktop-app.backup-now') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-cloud-download me-1"></i> Backup Now
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Online Sync Configuration -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-cloud-arrow-up text-primary me-2"></i>Online Cloud Sync Configuration
                </h5>
                @if($canManageSync)
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('desktop-app.sync-now') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="direction" value="push">
                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" title="Upload local records to online server">
                            <i class="bi bi-upload me-1"></i> Push Local &rarr; Online
                        </button>
                    </form>
                    <form method="POST" action="{{ route('desktop-app.sync-now') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="direction" value="pull">
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold" title="Download online records to local computer">
                            <i class="bi bi-download me-1"></i> Pull Online &rarr; Local
                        </button>
                    </form>
                </div>
                @endif
            </div>
            <div class="card-body p-4">
                <div id="syncTestAlert" class="alert d-none mb-3 small"></div>

                <form method="POST" action="{{ route('desktop-app.sync-settings') }}" id="syncSettingsForm">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <div class="form-check form-switch p-3 bg-light rounded-3 h-100">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="sync_enabled" id="syncEnabled" value="1" {{ $settings['sync_enabled'] ? 'checked' : '' }} {{ $canManageSync ? '' : 'disabled' }}>
                                <label class="form-check-label fw-semibold small" for="syncEnabled">Enable Online Sync</label>
                                <div class="text-muted mt-1" style="font-size: 0.75rem;">Mirror local saves to your online server.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch p-3 bg-light rounded-3 h-100">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="auto_sync_realtime" id="autoSyncRealtime" value="1" {{ $settings['auto_sync_realtime'] ? 'checked' : '' }} {{ $canManageSync ? '' : 'disabled' }}>
                                <label class="form-check-label fw-semibold small" for="autoSyncRealtime">Auto-Sync Real Time</label>
                                <div class="text-muted mt-1" style="font-size: 0.75rem;">Auto-push after save &amp; retry when online.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check form-switch p-3 bg-light rounded-3 h-100">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="auto_backup_enabled" id="autoBackupEnabled" value="1" {{ $settings['auto_backup_enabled'] ? 'checked' : '' }} {{ $canManageSync ? '' : 'disabled' }}>
                                <label class="form-check-label fw-semibold small" for="autoBackupEnabled">Auto Local Backups</label>
                                <div class="text-muted mt-1" style="font-size: 0.75rem;">Save local JSON snapshots before syncing.</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Connection Mode</label>
                        <select name="sync_mode" id="syncModeSelect" class="form-select" {{ $canManageSync ? '' : 'disabled' }}>
                            <option value="https_api" {{ $settings['sync_mode'] === 'https_api' ? 'selected' : '' }}>
                                HTTPS Cloud API (Recommended — Works on cPanel, Shared Hosting &amp; Firewalls)
                            </option>
                            <option value="mysql_online" {{ $settings['sync_mode'] === 'mysql_online' ? 'selected' : '' }}>
                                Direct Online MySQL Database (Remote Port 3306)
                            </option>
                        </select>
                    </div>

                    <!-- HTTPS API Fields -->
                    <div id="httpsApiFields" class="{{ $settings['sync_mode'] === 'mysql_online' ? 'd-none' : '' }}">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Online Website URL</label>
                            <input type="url" name="online_sync_url" id="onlineSyncUrl" class="form-control"
                                placeholder="https://erp.madinashareef.com"
                                value="{{ old('online_sync_url', $settings['online_sync_url']) }}"
                                {{ $canManageSync ? '' : 'readonly' }}>
                            <div class="form-text">Deploy this same project online, then enter its base URL here (no trailing slash).</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Sync Secret Token</label>
                            <div class="input-group">
                                <input type="text" name="online_sync_token" id="onlineSyncToken" class="form-control font-monospace"
                                    placeholder="Paste or generate secret token"
                                    value="{{ $settings['has_token'] ? '••••••••' : '' }}"
                                    {{ $canManageSync ? '' : 'readonly' }}>
                                @if($canManageSync)
                                <button type="button" class="btn btn-outline-secondary" id="generateTokenBtn">
                                    <i class="bi bi-key me-1"></i> Generate Token
                                </button>
                                @endif
                            </div>
                            <div class="form-text">Set the exact same Sync Secret Token on both your Local Desktop Software and your Online website.</div>
                        </div>
                    </div>

                    <!-- Direct Online MySQL Fields -->
                    <div id="mysqlOnlineFields" class="{{ $settings['sync_mode'] === 'mysql_online' ? '' : 'd-none' }}">
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small">Online MySQL Host / IP</label>
                                <input type="text" name="online_db_host" id="onlineDbHost" class="form-control"
                                    placeholder="e.g. server.yourdomain.com or 123.45.67.89"
                                    value="{{ old('online_db_host', $settings['online_db_host']) }}"
                                    {{ $canManageSync ? '' : 'readonly' }}>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Port</label>
                                <input type="number" name="online_db_port" id="onlineDbPort" class="form-control"
                                    value="{{ old('online_db_port', $settings['online_db_port'] ?: '3306') }}"
                                    {{ $canManageSync ? '' : 'readonly' }}>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Database Name</label>
                                <input type="text" name="online_db_database" id="onlineDbDatabase" class="form-control"
                                    value="{{ old('online_db_database', $settings['online_db_database']) }}"
                                    {{ $canManageSync ? '' : 'readonly' }}>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">DB Username</label>
                                <input type="text" name="online_db_username" id="onlineDbUsername" class="form-control"
                                    value="{{ old('online_db_username', $settings['online_db_username']) }}"
                                    {{ $canManageSync ? '' : 'readonly' }}>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">DB Password</label>
                                <input type="password" name="online_db_password" id="onlineDbPassword" class="form-control"
                                    placeholder="Leave blank to keep existing"
                                    value="{{ $settings['has_db_password'] ? '••••••••' : '' }}"
                                    {{ $canManageSync ? '' : 'readonly' }}>
                            </div>
                        </div>
                    </div>

                    @if($canManageSync)
                    <div class="d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Save Sync Settings
                        </button>
                        <button type="button" class="btn btn-outline-info rounded-pill px-4 fw-semibold" id="testConnectionBtn">
                            <i class="bi bi-plug me-1"></i> Test Online Connection
                        </button>
                    </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Local Backups & Sync History -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-archive text-success me-2"></i>Local Backup Snapshots</h6>
                <span class="badge bg-light text-dark border">{{ count($status['backups']) }} saved</span>
            </div>
            <div class="card-body p-0">
                @if(count($status['backups']) === 0)
                    <div class="p-4 text-center text-muted small">
                        No local backups created yet. Click <strong>Backup Now</strong> to create a full offline snapshot.
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach(array_slice($status['backups'], 0, 5) as $bk)
                        <div class="list-group-item d-flex align-items-center justify-content-between px-4 py-2">
                            <div>
                                <div class="fw-semibold small text-dark">{{ $bk['name'] }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $bk['created_at'] }} &bull; {{ $bk['size_kb'] }} KB</div>
                            </div>
                            @if($canManageSync)
                            <div class="d-flex gap-1">
                                <a href="{{ route('desktop-app.backups.download', $bk['name']) }}" class="btn btn-sm btn-light border rounded-pill px-3" title="Download Backup">
                                    <i class="bi bi-download"></i>
                                </a>
                                <form method="POST" action="{{ route('desktop-app.backups.restore', $bk['name']) }}" class="d-inline" onsubmit="return confirm('Restore all entries from {{ $bk['created_at'] }}? A safety backup of your current data will be saved automatically first.');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning text-dark rounded-pill px-3 fw-semibold" title="Restore This Backup">
                                        <i class="bi bi-arrow-counterclockwise"></i> Restore
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Sync Activity</h6>
            </div>
            <div class="card-body p-0">
                @if($status['recent_runs']->isEmpty())
                    <div class="p-4 text-center text-muted small">
                        No sync activity recorded yet.
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach($status['recent_runs'] as $run)
                        <div class="list-group-item px-4 py-2">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-semibold small text-uppercase">
                                    {{ $run->direction }} <span class="text-muted">({{ $run->mode }})</span>
                                </span>
                                <span class="badge {{ $run->status === 'success' ? 'bg-success' : ($run->status === 'skipped' ? 'bg-secondary' : 'bg-danger') }} rounded-pill">
                                    {{ ucfirst($run->status) }}
                                </span>
                            </div>
                            <div class="small text-muted mt-1">{{ $run->message }}</div>
                            <div class="text-secondary" style="font-size: 0.72rem;">{{ $run->created_at }}</div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const syncModeSelect = document.getElementById('syncModeSelect');
    const httpsFields = document.getElementById('httpsApiFields');
    const mysqlFields = document.getElementById('mysqlOnlineFields');
    const alertBox = document.getElementById('syncTestAlert');

    syncModeSelect?.addEventListener('change', function () {
        if (this.value === 'mysql_online') {
            httpsFields.classList.add('d-none');
            mysqlFields.classList.remove('d-none');
        } else {
            mysqlFields.classList.add('d-none');
            httpsFields.classList.remove('d-none');
        }
    });

    document.getElementById('generateTokenBtn')?.addEventListener('click', function () {
        const btn = this;
        btn.disabled = true;
        fetch('{{ route('desktop-app.generate-token') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            if (data.ok && data.token) {
                const input = document.getElementById('onlineSyncToken');
                input.value = data.token;
                alertBox.className = 'alert alert-success mb-3 small';
                alertBox.innerHTML = '<strong>Token Generated & Saved:</strong> <code>' + data.token + '</code><br>' + data.message;
                alertBox.classList.remove('d-none');
            }
        })
        .catch(() => { btn.disabled = false; });
    });

    document.getElementById('testConnectionBtn')?.addEventListener('click', function () {
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Testing...';

        const payload = {
            sync_mode: syncModeSelect.value,
            online_sync_url: document.getElementById('onlineSyncUrl')?.value || '',
            online_sync_token: document.getElementById('onlineSyncToken')?.value || '',
            online_db_host: document.getElementById('onlineDbHost')?.value || '',
            online_db_port: document.getElementById('onlineDbPort')?.value || '3306',
            online_db_database: document.getElementById('onlineDbDatabase')?.value || '',
            online_db_username: document.getElementById('onlineDbUsername')?.value || '',
            online_db_password: document.getElementById('onlineDbPassword')?.value || ''
        };

        fetch('{{ route('desktop-app.test-connection') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-plug me-1"></i> Test Online Connection';
            alertBox.className = 'alert ' + (data.ok ? 'alert-success' : 'alert-danger') + ' mb-3 small';
            alertBox.textContent = data.message;
            alertBox.classList.remove('d-none');
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-plug me-1"></i> Test Online Connection';
            alertBox.className = 'alert alert-danger mb-3 small';
            alertBox.textContent = 'Request failed: ' + err;
            alertBox.classList.remove('d-none');
        });
    });

    document.getElementById('pwaInstallCardBtn')?.addEventListener('click', function () {
        if (window.triggerDesktopAppInstall) {
            window.triggerDesktopAppInstall();
        }
    });
});
</script>
@endpush
