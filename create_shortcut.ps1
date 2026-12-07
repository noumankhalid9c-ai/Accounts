$DesktopPath = [Environment]::GetFolderPath('Desktop')
if ([string]::IsNullOrWhiteSpace($DesktopPath) -or -not (Test-Path $DesktopPath)) {
    $DesktopPath = Join-Path $env:USERPROFILE "Desktop"
}
if ([string]::IsNullOrWhiteSpace($DesktopPath) -or -not (Test-Path $DesktopPath)) {
    $DesktopPath = [Environment]::GetFolderPath([Environment+SpecialFolder]::DesktopDirectory)
}

$WshShell = New-Object -ComObject WScript.Shell
$AppDir = Split-Path -Parent $MyInvocation.MyCommand.Path
if ([string]::IsNullOrWhiteSpace($AppDir)) {
    $AppDir = "D:\Mact\laravel_app"
}

$ShortcutPath = Join-Path $DesktopPath "Madina Shareef ERP.lnk"
$VbsPath = Join-Path $AppDir "Launch-Desktop-App.vbs"
$IconPath = Join-Path $AppDir "public\assets\icons\madina-erp.ico"
if (-not (Test-Path $IconPath)) {
    $IconPath = Join-Path $AppDir "public\favicon.ico"
}

$Shortcut = $WshShell.CreateShortcut($ShortcutPath)
$Shortcut.TargetPath = "wscript.exe"
$Shortcut.Arguments = "`"$VbsPath`""
$Shortcut.WorkingDirectory = $AppDir
if (Test-Path $IconPath) {
    $Shortcut.IconLocation = $IconPath
}
$Shortcut.Description = "Madina Shareef Travel & Accounts Management System"
$Shortcut.Save()

Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host " [SUCCESS] Desktop Shortcut created successfully!         " -ForegroundColor Green
Write-Host " Shortcut: $ShortcutPath" -ForegroundColor Yellow
Write-Host "==========================================================" -ForegroundColor Cyan
