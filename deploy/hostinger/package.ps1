param(
    [Parameter(Mandatory = $true)]
    [string]$OutputZip
)

$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$output = [System.IO.Path]::GetFullPath($OutputZip)
if ([System.IO.Path]::GetExtension($output) -ne '.zip' -or (Test-Path -LiteralPath $output)) {
    throw 'Specify a new .zip output path.'
}

$outputDirectory = Split-Path -Parent $output
$stage = Join-Path $outputDirectory ('acadence-' + [Guid]::NewGuid())
$payload = Join-Path $stage 'release'
$app = Join-Path $payload 'acadence'
$public = Join-Path $payload 'public_html'
$frontend = Join-Path $repo 'frontend'
$originalApiUrl = $env:VITE_API_URL
$originalComposerCache = $env:COMPOSER_CACHE_DIR

try {
    New-Item -ItemType Directory -Path $app, $public | Out-Null
    $env:VITE_API_URL = '/api/v1'
    Push-Location $frontend
    try {
        npm.cmd run build -- --outDir $public --emptyOutDir
        if ($LASTEXITCODE -ne 0) {
            throw 'The frontend build failed.'
        }
    } finally {
        Pop-Location
    }

    # Copy only versioned and non-ignored application files from these paths.
    $backend = Join-Path $repo 'backend'
    $files = git -C $backend -c core.quotepath=false ls-files --cached --others --exclude-standard -- app bootstrap config database resources routes public artisan composer.json composer.lock
    if ($LASTEXITCODE -ne 0) {
        throw 'Unable to enumerate backend files.'
    }
    foreach ($file in $files) {
        if ($file -match '^(bootstrap/cache/|database/(cleanup|database\.sqlite))') {
            continue
        }
        $source = Join-Path $backend $file
        if (Test-Path -LiteralPath $source -PathType Leaf) {
            $dest = Join-Path $app $file
            New-Item -ItemType Directory -Path (Split-Path -Parent $dest) -Force | Out-Null
            Copy-Item -LiteralPath $source -Destination $dest
        }
    }

    foreach ($dir in 'bootstrap/cache', 'storage/app/private', 'storage/framework/cache/data',
        'storage/framework/sessions', 'storage/framework/views', 'storage/logs') {
        New-Item -ItemType Directory -Path (Join-Path $app $dir) -Force | Out-Null
    }
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'public/index.php'), (Join-Path $PSScriptRoot 'public/.htaccess') -Destination $public
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'cron.sh'), (Join-Path $PSScriptRoot 'start.sh'), (Join-Path $PSScriptRoot 'release.sh'), (Join-Path $PSScriptRoot 'shared.env.example') -Destination $app

    $env:COMPOSER_CACHE_DIR = Join-Path $stage 'composer-cache'
    Push-Location $app
    try {
        composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
        if ($LASTEXITCODE -ne 0) {
            throw 'Composer could not install the production dependencies.'
        }
    } finally {
        Pop-Location
    }

    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $archive = [System.IO.Compression.ZipFile]::Open($output, [System.IO.Compression.ZipArchiveMode]::Create)
    try {
        foreach ($item in Get-ChildItem -LiteralPath $payload -Recurse -Force) {
            $entry = $item.FullName.Substring($payload.Length + 1).Replace('\', '/')
            if ($item.PSIsContainer) {
                $archive.CreateEntry($entry + '/') | Out-Null
            } else {
                [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $item.FullName, $entry) | Out-Null
            }
        }
    } finally {
        $archive.Dispose()
    }
    Write-Output $output
} finally {
    $env:VITE_API_URL = $originalApiUrl
    $env:COMPOSER_CACHE_DIR = $originalComposerCache
    $verifiedStage = [System.IO.Path]::GetFullPath($stage)
    $stageParent = [System.IO.Path]::GetDirectoryName($verifiedStage)
    if ([string]::Equals($stageParent, $outputDirectory, [StringComparison]::OrdinalIgnoreCase) -and
        (Split-Path -Leaf $verifiedStage) -match '^acadence-[0-9a-f-]{36}$' -and
        (Test-Path -LiteralPath $verifiedStage -PathType Container)) {
        Remove-Item -LiteralPath $verifiedStage -Recurse -Force
    }
}
