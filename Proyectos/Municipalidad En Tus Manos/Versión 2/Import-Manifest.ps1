$manifest = Get-Content ".\MunicipalidadManifest.txt" -Raw

$pattern = '(?s)=== FILE:\s*(.*?) ===\s*(.*?)=== END FILE ==='

$matches = [regex]::Matches($manifest, $pattern)

foreach ($match in $matches)
{
    $filePath = $match.Groups[1].Value.Trim()
    $content  = $match.Groups[2].Value.Trim()

    $directory = Split-Path $filePath -Parent

    if ($directory -and !(Test-Path $directory))
    {
        New-Item -ItemType Directory -Path $directory -Force | Out-Null
    }

    $content | Out-File `
        -FilePath $filePath `
        -Encoding UTF8

    Write-Host "✅ Creado: $filePath" -ForegroundColor Green
}

Write-Host ""
Write-Host "🚀 Importación completada." -ForegroundColor Cyan
