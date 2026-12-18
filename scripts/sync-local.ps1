param(
    [Parameter(Mandatory = $true)]
    [string] $TargetPluginPath
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$target = [System.IO.Path]::GetFullPath($TargetPluginPath)

if ((Split-Path -Leaf $target) -ne 'ascent-chatbot' -or
    (Split-Path -Leaf (Split-Path -Parent $target)) -ne 'plugins' -or
    (Split-Path -Leaf (Split-Path -Parent (Split-Path -Parent $target))) -ne 'wp-content' -or
    -not (Test-Path -LiteralPath (Join-Path $target 'ascent-chatbot.php'))) {
    throw 'El destino debe ser un plugin ASCENT Chatbot ya instalado en wp-content/plugins.'
}

foreach ($file in @('ascent-chatbot.php', 'autoload.php')) {
    Copy-Item -LiteralPath (Join-Path $projectRoot $file) -Destination $target -Force
}
Copy-Item -LiteralPath (Join-Path $projectRoot 'src') -Destination $target -Recurse -Force
if (Test-Path -LiteralPath (Join-Path $projectRoot 'resources')) {
    Copy-Item -LiteralPath (Join-Path $projectRoot 'resources') -Destination $target -Recurse -Force
}

Write-Output "Código actualizado en $target"
