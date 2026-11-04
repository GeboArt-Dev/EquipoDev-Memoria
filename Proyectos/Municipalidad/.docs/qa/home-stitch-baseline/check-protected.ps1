$ErrorActionPreference = 'Stop'
$baseline = Get-Content -LiteralPath (Join-Path $PSScriptRoot 'protected-hashes.json') -Raw -Encoding UTF8 | ConvertFrom-Json
$changed = @($baseline | Where-Object {
    -not (Test-Path -LiteralPath $_.Path -PathType Leaf) -or
    (Get-FileHash -LiteralPath $_.Path -Algorithm SHA256).Hash -ne $_.Hash
})
if ($changed.Count -gt 0) {
    $changed | Select-Object -ExpandProperty Path
    throw "Se modificaron $($changed.Count) archivos protegidos."
}
Write-Output "Integridad comprobada: $($baseline.Count) archivos protegidos sin cambios."
