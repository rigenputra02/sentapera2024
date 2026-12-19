$root = Split-Path -Parent $PSScriptRoot
Set-Location $root
docker compose stop
if ($LASTEXITCODE -ne 0) {
    throw "Failed to stop Sentapera."
}
Write-Host "Sentapera stopped."
Write-Host "Database and model files are preserved."
