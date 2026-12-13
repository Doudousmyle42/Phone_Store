# Lance le serveur de développement local (PowerShell). Usage : .\dev\serve.ps1  (depuis site\)
Set-Location (Join-Path $PSScriptRoot '..')
$port = if ($env:PORT) { $env:PORT } else { '8080' }
if (-not (Test-Path 'storage\database.sqlite')) {
  Write-Host "Base absente : lancez d'abord  php -c dev/php-dev.ini database/install.php --demo"
  exit 1
}
Write-Host "Phone Store : http://localhost:$port  (Ctrl+C pour arreter)"
php -c dev/php-dev.ini -S "localhost:$port" -t public public/index.php
