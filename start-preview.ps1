$ErrorActionPreference = 'Stop'
Push-Location -LiteralPath $PSScriptRoot
try {
    $phpCommand = Get-Command php -ErrorAction SilentlyContinue
    $localPhp = Join-Path $PSScriptRoot '../../work/php/php.exe'
    if ($phpCommand) { $museumPhp = $phpCommand.Source }
    elseif (Test-Path -LiteralPath $localPhp) { $museumPhp = (Resolve-Path -LiteralPath $localPhp).Path }
    else { throw '請先安裝 PHP 8.4.1 以上，並將 php 加入 PATH。詳見 README.md。' }

    $phpVersionId = & $museumPhp -n -r 'echo PHP_VERSION_ID;'
    if ($LASTEXITCODE -ne 0 -or $phpVersionId -notmatch '^\d+$' -or [int]$phpVersionId -lt 80401) {
        throw "此專案需要 PHP 8.4.1 以上。目前使用：$museumPhp。請更新 PATH 後重新開啟 PowerShell。"
    }

    if (-not (Test-Path -LiteralPath 'vendor/autoload.php')) {
        $composerCommand = Get-Command composer -ErrorAction SilentlyContinue
        $localComposer = Join-Path $PSScriptRoot '../../work/composer.phar'
        if ($composerCommand) { & $composerCommand.Source install }
        elseif (Test-Path -LiteralPath $localComposer) { & $museumPhp $localComposer install }
        else { throw '請先安裝 Composer，再執行 composer install。詳見 README.md。' }
        if ($LASTEXITCODE -ne 0) { throw 'Composer 安裝失敗，請檢查上方訊息。' }
    }

    if (-not (Test-Path -LiteralPath '.env')) {
        Copy-Item -LiteralPath '.env.example' -Destination '.env'
        & $museumPhp artisan key:generate --no-interaction
        if ($LASTEXITCODE -ne 0) { throw '無法建立 Laravel 應用程式金鑰。' }
    }

    if (-not (Test-Path -LiteralPath 'database/database.sqlite')) {
        New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null
    }
    & $museumPhp artisan migrate --seed --force
    if ($LASTEXITCODE -ne 0) { throw '資料庫初始化失敗，請檢查上方訊息。' }
    $routerPath = Join-Path $PSScriptRoot 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
    Write-Host '開啟 http://127.0.0.1:8000；按 Ctrl+C 停止。'
    Push-Location -LiteralPath (Join-Path $PSScriptRoot 'public')
    try {
        & $museumPhp -d upload_max_filesize=100M -d post_max_size=110M -d max_execution_time=120 -S 127.0.0.1:8000 $routerPath
    } finally { Pop-Location }
} finally {
    Pop-Location
}
