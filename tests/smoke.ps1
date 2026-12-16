$ErrorActionPreference = 'Stop'
$project = 'bloodportfolio'
$base = 'http://127.0.0.1:8086/online_blood_bank/frontend/'
$r = Invoke-WebRequest -UseBasicParsing ($base + 'login.php')
if ($r.StatusCode -ne 200) { throw 'Login page failed' }
foreach ($route in @('/health','/users/health','/blood/health','/requests/health','/notifications/health')) {
    $code = '$r=file_get_contents("http://gateway:8000' + $route + '"); $j=json_decode($r,true); if(empty($j["success"])) exit(1); echo "OK";'
    # Pass PHP through stdin to avoid Windows PowerShell native quote handling.
    ('<?php ' + $code) | docker compose -p $project exec -T web php
    if ($LASTEXITCODE -ne 0) { throw "Health check failed: $route" }
    Write-Host "Passed $route"
}
Write-Host 'Basic smoke checks passed. Manual workflow checks still required.'
