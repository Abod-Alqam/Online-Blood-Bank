$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
docker info --format '{{.ServerVersion}}'
if ($LASTEXITCODE -ne 0) { throw 'Start Docker Desktop first.' }
if (!(Test-Path -LiteralPath .env)) {
    $dbSecret = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
    $apiSecret = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
    @(
        'DB_HOST=db'
        'DB_PORT=3306'
        'DB_USER=root'
        "DB_PASSWORD=$dbSecret"
        "INTERNAL_API_KEY=$apiSecret"
        'API_GATEWAY_URL=http://gateway:8000'
        'USER_SERVICE_URL=http://user-service:8001'
        'BLOOD_SERVICE_URL=http://blood-service:8002'
        'REQUEST_SERVICE_URL=http://request-service:8003'
        'NOTIFICATION_SERVICE_URL=http://notification-service:8004'
    ) | Set-Content -LiteralPath .env -Encoding ASCII
}
docker compose -p bloodportfolio config --quiet
if ($LASTEXITCODE -ne 0) { throw 'Compose configuration failed.' }
docker compose -p bloodportfolio up -d --build
if ($LASTEXITCODE -ne 0) { throw 'Build or startup failed.' }
docker compose -p bloodportfolio ps
for ($i=0; $i -lt 20; $i++) {
    try {
        & "$PSScriptRoot/tests/smoke.ps1"
        return
    } catch {
        if ($i -eq 19) { throw }
        Start-Sleep -Seconds 3
    }
}
