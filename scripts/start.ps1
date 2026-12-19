
$ErrorActionPreference = "Stop"

# ==========================================
# SENTAPERA - START APPLICATION
# Version 1.0.0
# ==========================================

$root = Split-Path -Parent $PSScriptRoot

Set-Location $root

$Host.UI.RawUI.WindowTitle = "Sentapera - Startup"

$webUrl = "http://localhost:8010"
$apiUrl = "http://localhost:8011"

$maxAttempts = 60
$expectedModels = 16

Clear-Host

function Write-Step {
    param([string]$Message)
    Write-Host "[INFO] $Message" -ForegroundColor Cyan
}

function Write-Success {
    param([string]$Message)
    Write-Host "[ OK ] $Message" -ForegroundColor Green
}

function Write-Failure {
    param([string]$Message)
    Write-Host "[FAIL] $Message" -ForegroundColor Red
}

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "               S E N T A P E R A            " -ForegroundColor Cyan
Write-Host "       Sentiment Analysis Research System   "
Write-Host "                Version 1.0.0               "
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

try {

    # 1. Check Docker command

    Write-Step "Checking Docker installation..."

    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
        throw "Docker is not installed or not available in PATH."
    }

    Write-Success "Docker command is available."

    # 2. Check Docker Engine

    Write-Step "Checking Docker Engine..."

    docker info 2>$null | Out-Null

    if ($LASTEXITCODE -ne 0) {
        throw "Docker Engine is not running. Start Docker first."
    }

    Write-Success "Docker Engine is running."

    # 3. Validate Docker Compose

    Write-Step "Validating Docker Compose configuration..."

    docker compose config --quiet

    if ($LASTEXITCODE -ne 0) {
        throw "Invalid Docker Compose configuration."
    }

    Write-Success "Docker Compose configuration is valid."

    # 4. Start containers

    Write-Step "Starting Sentapera containers..."

    docker compose up -d

    if ($LASTEXITCODE -ne 0) {
        throw "Failed to start Docker containers."
    }

    Write-Success "Docker containers started."

    # 5. Wait for services

    Write-Step "Waiting for application services..."

    $ready = $false

    for ($i = 1; $i -le $maxAttempts; $i++) {

        $apiReady = $false
        $webReady = $false

        try {

            $health = Invoke-RestMethod `
                -Uri "$apiUrl/health" `
                -TimeoutSec 5

            $modelsResponse = Invoke-RestMethod `
                -Uri "$apiUrl/models" `
                -TimeoutSec 5

            if ($modelsResponse.PSObject.Properties.Name -contains "models") {
                $models = @($modelsResponse.models)
            }
            elseif ($modelsResponse.PSObject.Properties.Name -contains "data") {
                $models = @($modelsResponse.data)
            }
            else {
                $models = @($modelsResponse)
            }

            $availableModels = @(
                $models | Where-Object {
                    $_.available -eq $true
                }
            ).Count

            $apiReady = (
                $null -ne $health -and
                $availableModels -eq $expectedModels
            )

        } catch {
            $apiReady = $false
        }

        try {

            $web = Invoke-WebRequest `
                -Uri $webUrl `
                -UseBasicParsing `
                -TimeoutSec 10

            $webReady = ($web.StatusCode -eq 200)

        } catch {
            $webReady = $false
        }

        $progress = [int](($i / $maxAttempts) * 100)

        Write-Progress `
            -Activity "Starting Sentapera" `
            -Status "Checking services ($i/$maxAttempts)" `
            -PercentComplete $progress

        if ($apiReady -and $webReady) {

            $ready = $true
            break

        }

        Start-Sleep -Seconds 2
    }

    Write-Progress `
        -Activity "Starting Sentapera" `
        -Completed

    if (-not $ready) {
        throw "Application services are not ready or model files are incomplete."
    }

    Write-Success "FastAPI is responding."
    Write-Success "Laravel is responding."
    Write-Success "$availableModels / $expectedModels model files available."

    # 6. Check database connection

    Write-Step "Checking database connection..."

    docker compose exec -T app php artisan migrate:status

    if ($LASTEXITCODE -ne 0) {
        throw "Laravel database connection failed."
    }

    Write-Success "Laravel database connection established."

    # 7. Display container status

    Write-Host ""
    Write-Host "CONTAINER STATUS" -ForegroundColor Yellow
    Write-Host "--------------------------------------------"

    docker compose ps

    # 8. Display application information

    Write-Host ""
    Write-Host "============================================" -ForegroundColor Green
    Write-Host "         SENTAPERA IS READY                 " -ForegroundColor Green
    Write-Host "============================================" -ForegroundColor Green

    Write-Host ""
    Write-Host "Dashboard    : $webUrl"
    Write-Host "FastAPI      : $apiUrl"
    Write-Host "Swagger UI   : $apiUrl/docs"
    Write-Host "phpMyAdmin   : http://localhost:8086"
    Write-Host "Models       : $availableModels/$expectedModels"
    Write-Host "Project      : $root"
    Write-Host "Started at   : $(Get-Date -Format 'dd-MM-yyyy HH:mm:ss')"
    Write-Host ""

    # 9. Open default browser

    Write-Step "Opening Sentapera dashboard..."

    Start-Process $webUrl

    Write-Success "Startup completed successfully."

    exit 0

} catch {

    Write-Host ""
    Write-Failure $_.Exception.Message

    Write-Host ""
    Write-Host "CONTAINER STATUS" -ForegroundColor Yellow

    docker compose ps

    Write-Host ""
    Write-Host "Troubleshooting commands:" -ForegroundColor Yellow
    Write-Host "docker compose logs --tail=50 app"
    Write-Host "docker compose logs --tail=50 api"
    Write-Host "docker compose logs --tail=50 db"
    Write-Host ""

    exit 1
}
