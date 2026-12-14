# Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin.
# Starts the website and internal HTTP provider in hidden processes.
param(
    [string]$PhpBinary = 'C:\xampp\php\php.exe'
)

$ErrorActionPreference = 'Stop'
$workspacePath = Split-Path -Parent $PSScriptRoot
$applicationPath = Join-Path $workspacePath 'internship-system'
if (-not (Test-Path -LiteralPath $PhpBinary -PathType Leaf)) {
    throw 'XAMPP PHP was not found. Supply its executable path using -PhpBinary.'
}
$phpVersion = & $PhpBinary -r 'echo PHP_VERSION;'
if ($LASTEXITCODE -ne 0) {
    throw 'The selected XAMPP PHP could not start.'
}
Write-Output "Using PHP $phpVersion ($PhpBinary)."
$logDirectory = Join-Path $workspacePath '.tools'
New-Item -ItemType Directory -Path $logDirectory -Force | Out-Null
foreach ($serverPort in @(8002, 8001)) {
    if (Get-NetTCPConnection -LocalPort $serverPort -State Listen -ErrorAction SilentlyContinue) {
        Write-Output "Port $serverPort is already listening; the existing process was left running."
        continue
    }
    Start-Process -FilePath $PhpBinary -ArgumentList @('-d', 'post_max_size=128M', '-d', 'upload_max_filesize=10M', '-S', "127.0.0.1:$serverPort", '-t', 'public', 'public/router.php') `
        -WorkingDirectory $applicationPath -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logDirectory "server-$serverPort.out.log") `
        -RedirectStandardError (Join-Path $logDirectory "server-$serverPort.err.log") | Out-Null
    Write-Output "Started native PHP server on port $serverPort."
}
Write-Output 'Open http://127.0.0.1:8001. Keep XAMPP MySQL running.'


