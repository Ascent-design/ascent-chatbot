param(
    [string] $OutputPath = ''
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
if ([string]::IsNullOrWhiteSpace($OutputPath)) {
    $pluginFile = Get-Content -LiteralPath (Join-Path $projectRoot 'ascent-chatbot.php') -Raw
    if ($pluginFile -notmatch '(?m)^\s*\*\s*Version:\s*(\d+\.\d+\.\d+)\s*$') {
        throw 'No se encontró la versión del plugin.'
    }
    $OutputPath = Join-Path $projectRoot ("dist\ascent-chatbot-" + $Matches[1] + '.zip')
}
$OutputPath = [System.IO.Path]::GetFullPath($OutputPath)

$stagingRoot = Join-Path $env:TEMP ('ascent-chatbot-package-' + [guid]::NewGuid().ToString('N'))
$pluginRoot = Join-Path $stagingRoot 'ascent-chatbot'

try {
    New-Item -ItemType Directory -Path $pluginRoot -Force | Out-Null

    foreach ($file in @('ascent-chatbot.php', 'autoload.php', 'composer.json', 'README.md')) {
        Copy-Item -LiteralPath (Join-Path $projectRoot $file) -Destination $pluginRoot
    }
    Copy-Item -LiteralPath (Join-Path $projectRoot 'src') -Destination $pluginRoot -Recurse
    if (Test-Path -LiteralPath (Join-Path $projectRoot 'resources')) {
        Copy-Item -LiteralPath (Join-Path $projectRoot 'resources') -Destination $pluginRoot -Recurse
    }
    if (Test-Path -LiteralPath (Join-Path $projectRoot 'docs')) {
        Copy-Item -LiteralPath (Join-Path $projectRoot 'docs') -Destination $pluginRoot -Recurse
    }

    $composer = Get-Command composer -ErrorAction SilentlyContinue
    if ($null -ne $composer) {
        Push-Location $pluginRoot
        try {
            & $composer.Source install --no-dev --optimize-autoloader --no-interaction --no-progress
            if ($LASTEXITCODE -ne 0) {
                throw 'Composer no pudo generar el autoloader de producción.'
            }
        } finally {
            Pop-Location
        }
    }

    $parent = Split-Path -Parent $OutputPath
    New-Item -ItemType Directory -Path $parent -Force | Out-Null
    if (Test-Path -LiteralPath $OutputPath) {
        Remove-Item -LiteralPath $OutputPath -Force
    }

    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [System.IO.Compression.ZipFile]::CreateFromDirectory(
        $stagingRoot,
        $OutputPath,
        [System.IO.Compression.CompressionLevel]::Optimal,
        $false
    )

    $archive = [System.IO.Compression.ZipFile]::OpenRead($OutputPath)
    try {
        $entries = @($archive.Entries | ForEach-Object FullName)
        if ($entries -notcontains 'ascent-chatbot/ascent-chatbot.php' -or
            $entries -notcontains 'ascent-chatbot/autoload.php' -or
            $entries -notcontains 'ascent-chatbot/src/Core/Plugin.php') {
            throw 'El ZIP no contiene todos los archivos obligatorios.'
        }
        if (@($entries | Where-Object { $_ -match '(^|/)(\.git|tests|dev)(/|$)' }).Count -gt 0) {
            throw 'El ZIP contiene archivos excluidos.'
        }
    } finally {
        $archive.Dispose()
    }

    Write-Output $OutputPath
} finally {
    $resolvedTemp = [System.IO.Path]::GetFullPath($env:TEMP).TrimEnd('\') + '\'
    $resolvedStage = [System.IO.Path]::GetFullPath($stagingRoot)
    if ($resolvedStage.StartsWith($resolvedTemp, [System.StringComparison]::OrdinalIgnoreCase) -and
        (Split-Path -Leaf $resolvedStage) -like 'ascent-chatbot-package-*' -and
        (Test-Path -LiteralPath $resolvedStage)) {
        Remove-Item -LiteralPath $resolvedStage -Recurse -Force
    }
}
