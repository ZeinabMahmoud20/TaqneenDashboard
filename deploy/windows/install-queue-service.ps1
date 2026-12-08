<#
.SYNOPSIS
    يسجّل عامل طابور Laravel (php artisan queue:work) كخدمة Windows تعمل تلقائيًا
    عند إقلاع السيرفر، وترجع تشتغل من نفسها لو وقعت.

.DESCRIPTION
    يستخدم NSSM (Non-Sucking Service Manager) لإدارة الخدمة.
    إن لم يكن NSSM مثبتًا: يثبته عبر Chocolatey إن وُجد، وإلا ينزّله من nssm.cc.

.EXAMPLE
    # افتح PowerShell كمسؤول (Run as Administrator) ثم:
    powershell -ExecutionPolicy Bypass -File .\deploy\windows\install-queue-service.ps1 `
        -AppPath "D:\inetpub\TaqneenDashboard" `
        -PhpExe  "C:\Program Files\PHP\php.exe"

.EXAMPLE
    # تشغيل الخدمة تحت حساب مخصص (أفضل أمنيًا من LocalSystem):
    powershell -ExecutionPolicy Bypass -File .\deploy\windows\install-queue-service.ps1 `
        -AppPath "D:\inetpub\TaqneenDashboard" `
        -PhpExe  "C:\Program Files\PHP\php.exe" `
        -RunAsUser ".\svc_taqneen" -RunAsPassword "كلمة-المرور"

.NOTES
    بعد كل نشر/تحديث للكود:  php artisan queue:restart  ثم  Restart-Service TaqneenQueue
#>

#Requires -RunAsAdministrator

[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string] $AppPath,

    [Parameter(Mandatory = $true)]
    [string] $PhpExe,

    [string] $ServiceName = 'TaqneenQueue',
    [string] $DisplayName = 'Taqneen - Queue Worker',

    # يجب أن يكون --memory أقل من أو يساوي memory_limit في php.ini الخاص بـ CLI
    [int] $MemoryMb = 1024,
    [int] $TimeoutSeconds = 900,

    # اختياري: تشغيل الخدمة تحت حساب مخصص بدل LocalSystem
    [string] $RunAsUser = '',
    [string] $RunAsPassword = ''
)

$ErrorActionPreference = 'Stop'

function Write-Step([string] $Text) {
    Write-Host ""
    Write-Host "==> $Text" -ForegroundColor Cyan
}

# ---------------------------------------------------------------------------
# 1) التحقق من المسارات
# ---------------------------------------------------------------------------
Write-Step 'التحقق من مسار المشروع و PHP'

if (-not (Test-Path -LiteralPath $AppPath)) {
    throw "مسار المشروع غير موجود: $AppPath"
}
$AppPath = (Resolve-Path -LiteralPath $AppPath).Path

if (-not (Test-Path -LiteralPath (Join-Path $AppPath 'artisan'))) {
    throw "ملف artisan غير موجود داخل: $AppPath — تأكد أنه جذر مشروع Laravel."
}

if (-not (Test-Path -LiteralPath $PhpExe)) {
    $cmd = Get-Command $PhpExe -ErrorAction SilentlyContinue
    if ($null -eq $cmd) {
        throw "php.exe غير موجود: $PhpExe — مرّر المسار الكامل مثل 'C:\Program Files\PHP\php.exe'."
    }
    $PhpExe = $cmd.Source
}
$PhpExe = (Resolve-Path -LiteralPath $PhpExe).Path

$phpVersion = & $PhpExe -r "echo PHP_VERSION;"
Write-Host "PHP $phpVersion"
Write-Host "المشروع: $AppPath"

# ---------------------------------------------------------------------------
# 2) التحقق من memory_limit الخاص بـ CLI (مهم: الافتراضي 128M لا يكفي للاستيراد)
# ---------------------------------------------------------------------------
$memoryProbe = @'
$v = trim(ini_get('memory_limit'));
$u = strtolower(substr($v, -1));
$n = (int) $v;
if ($u === 'g') { $n *= 1024; }
if ($u === 'g' || $u === 'm') { $n *= 1024; }
if ($u === 'g' || $u === 'm' || $u === 'k') { $n *= 1024; }
echo $n;
'@

$memoryBytes = [int64](& $PhpExe -r $memoryProbe)
$neededBytes = [int64]$MemoryMb * 1MB

if ($memoryBytes -gt 0 -and $memoryBytes -lt $neededBytes) {
    Write-Warning "memory_limit الحالي لـ CLI هو $([math]::Round($memoryBytes / 1MB))M وأقل من --memory=$($MemoryMb)M."
    Write-Warning "عدّل php.ini الخاص بـ CLI (اعرف مساره بالأمر: `"$PhpExe`" --ini) واجعل memory_limit = 2048M ثم أعد تشغيل هذا السكربت."
    Write-Warning 'سنكمل التثبيت، لكن العامل قد يتوقف بسبب نقص الذاكرة أثناء معالجة ملف كبير.'
}

# ---------------------------------------------------------------------------
# 3) تجهيز NSSM
# ---------------------------------------------------------------------------
Write-Step 'تجهيز NSSM'

$nssm = $null
$cmd = Get-Command nssm -ErrorAction SilentlyContinue
if ($null -ne $cmd) {
    $nssm = $cmd.Source
}

if (-not $nssm) {
    $candidates = @(
        (Join-Path $env:ProgramData 'chocolatey\bin\nssm.exe'),
        'C:\Program Files\nssm\nssm.exe',
        'C:\nssm\nssm.exe',
        (Join-Path $PSScriptRoot 'nssm.exe')
    )
    foreach ($candidate in $candidates) {
        if (Test-Path -LiteralPath $candidate) { $nssm = $candidate; break }
    }
}

if (-not $nssm) {
    $choco = Get-Command choco -ErrorAction SilentlyContinue
    if ($null -ne $choco) {
        Write-Host 'تثبيت NSSM عبر Chocolatey...'
        & choco install nssm -y --no-progress | Out-Host
        $chocoNssm = Join-Path $env:ProgramData 'chocolatey\bin\nssm.exe'
        if (Test-Path -LiteralPath $chocoNssm) { $nssm = $chocoNssm }
    }
}

if (-not $nssm) {
    Write-Host 'تنزيل NSSM من nssm.cc...'
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    $zipPath = Join-Path $env:TEMP 'nssm.zip'
    $extractPath = Join-Path $env:TEMP 'nssm-extract'
    Invoke-WebRequest 'https://nssm.cc/release/nssm-2.24.zip' -OutFile $zipPath -UseBasicParsing
    if (Test-Path -LiteralPath $extractPath) { Remove-Item -LiteralPath $extractPath -Recurse -Force }
    Expand-Archive -LiteralPath $zipPath -DestinationPath $extractPath -Force

    $arch = 'win32'
    if ([Environment]::Is64BitOperatingSystem) { $arch = 'win64' }
    $found = Get-ChildItem -Path $extractPath -Recurse -Filter 'nssm.exe' |
        Where-Object { $_.FullName -match "\\$arch\\" } | Select-Object -First 1
    if ($null -eq $found) { throw 'تعذّر استخراج nssm.exe من الأرشيف.' }
    $nssm = $found.FullName
}

if (-not (Test-Path -LiteralPath $nssm)) { throw 'NSSM غير متاح — ثبّته يدويًا من https://nssm.cc ثم أعد المحاولة.' }
Write-Host "NSSM: $nssm"

# ---------------------------------------------------------------------------
# 4) تسجيل الخدمة أو تحديثها
# ---------------------------------------------------------------------------
Write-Step "تسجيل الخدمة: $ServiceName"

$logFile = Join-Path $AppPath 'storage\logs\queue.log'
$logDir = Split-Path -Parent $logFile
if (-not (Test-Path -LiteralPath $logDir)) {
    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
}

$workerArgs = "artisan queue:work --memory=$MemoryMb --timeout=$TimeoutSeconds --tries=1 --sleep=3"
$existing = Get-Service -Name $ServiceName -ErrorAction SilentlyContinue

if ($null -ne $existing) {
    Write-Host 'الخدمة موجودة بالفعل — سيتم تحديث إعداداتها وإعادة تشغيلها.'
    if ($existing.Status -eq 'Running') {
        & $nssm stop $ServiceName | Out-Null
    }
    & $nssm set $ServiceName Application $PhpExe | Out-Null
    & $nssm set $ServiceName AppParameters $workerArgs | Out-Null
} else {
    & $nssm install $ServiceName $PhpExe $workerArgs | Out-Null
}

& $nssm set $ServiceName AppDirectory   $AppPath   | Out-Null
& $nssm set $ServiceName DisplayName    $DisplayName | Out-Null
& $nssm set $ServiceName Description    'Laravel queue worker for /imports - restarts automatically' | Out-Null
& $nssm set $ServiceName Start          SERVICE_AUTO_START | Out-Null
& $nssm set $ServiceName AppStdout      $logFile   | Out-Null
& $nssm set $ServiceName AppStderr      $logFile   | Out-Null
& $nssm set $ServiceName AppRotateFiles 1          | Out-Null
& $nssm set $ServiceName AppRotateOnline 1         | Out-Null
& $nssm set $ServiceName AppRotateBytes 10485760   | Out-Null
& $nssm set $ServiceName AppExit Default Restart   | Out-Null
& $nssm set $ServiceName AppRestartDelay 5000      | Out-Null
& $nssm set $ServiceName AppStopMethodConsole 15000 | Out-Null
& $nssm set $ServiceName AppStopMethodWindow 5000  | Out-Null
& $nssm set $ServiceName AppStopMethodThreads 5000 | Out-Null

if ($RunAsUser) {
    Write-Host "تشغيل الخدمة تحت الحساب: $RunAsUser"
    if (-not $RunAsPassword) { throw 'مرّرت -RunAsUser بدون -RunAsPassword.' }
    & $nssm set $ServiceName ObjectName $RunAsUser $RunAsPassword | Out-Null
}

# ---------------------------------------------------------------------------
# 5) التشغيل والتحقق
# ---------------------------------------------------------------------------
Write-Step 'تشغيل الخدمة'

$service = Get-Service -Name $ServiceName
if ($service.Status -eq 'Running') {
    Restart-Service -Name $ServiceName -Force
} else {
    Start-Service -Name $ServiceName
}
Start-Sleep -Seconds 3

$service = Get-Service -Name $ServiceName
Write-Host "حالة الخدمة: $($service.Status)"

if ($service.Status -ne 'Running') {
    throw "الخدمة لم تبدأ. راجع سجل Windows Event Viewer أو السجل: $logFile"
}

Write-Step 'آخر أسطر السجل'
if (Test-Path -LiteralPath $logFile) {
    Get-Content -LiteralPath $logFile -Tail 10
} else {
    Write-Host "(لم يُنشأ سجل بعد — طبيعي لو الطابور فاضي.)"
}

Write-Host ""
Write-Host "تم. أوامر مفيدة:" -ForegroundColor Green
Write-Host "  Get-Service $ServiceName"
Write-Host "  Restart-Service $ServiceName"
Write-Host "  Get-Content `"$logFile`" -Tail 50"
Write-Host "  `"$PhpExe`" artisan queue:restart      # بعد كل نشر جديد"
