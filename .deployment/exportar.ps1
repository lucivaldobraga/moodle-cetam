param([string]$Docker = 'C:\Program Files\Docker\Docker\resources\bin\docker.exe')
$ErrorActionPreference = 'Stop'
$project = Split-Path $PSScriptRoot -Parent
$destination = Join-Path $PSScriptRoot ('private\snapshot-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
New-Item -ItemType Directory -Path $destination -Force | Out-Null
function Invoke-Docker([string[]]$Arguments) {
    & $Docker @Arguments
    if ($LASTEXITCODE -ne 0) { throw ('Falha no Docker: ' + ($Arguments -join ' ')) }
}
Push-Location $project
$maintenance = $false
$cronStopped = $false
try {
    Invoke-Docker -Arguments @('compose','exec','-T','-u','www-data','moodle','php','/var/www/html/admin/cli/maintenance.php','--enable')
    $maintenance = $true
    Invoke-Docker -Arguments @('compose','stop','tarefas')
    $cronStopped = $true
    Invoke-Docker -Arguments @('compose','exec','-T','banco','pg_dump','-U','moodle','-d','moodle','-Fc','-f','/tmp/moodleead-database.dump')
    Invoke-Docker -Arguments @('compose','exec','-T','moodle','tar','--exclude=./config.php','-czf','/tmp/moodleead-code.tgz','-C','/var/www/html','.')
    Invoke-Docker -Arguments @('compose','exec','-T','moodle','tar','--exclude=./cache','--exclude=./localcache','--exclude=./sessions','--exclude=./temp','--exclude=./trashdir','-czf','/tmp/moodleead-data.tgz','-C','/var/www/moodledata','.')
    Invoke-Docker -Arguments @('compose','exec','-T','moodle','tar','-czf','/tmp/moodleead-piloto.tgz','-C','/opt/cetam-piloto','.')
    $appContainer = (& $Docker compose ps -q moodle).Trim()
    $dbContainer = (& $Docker compose ps -q banco).Trim()
    Invoke-Docker -Arguments @('cp',"${appContainer}:/tmp/moodleead-code.tgz",(Join-Path $destination 'code.tgz'))
    Invoke-Docker -Arguments @('cp',"${appContainer}:/tmp/moodleead-data.tgz",(Join-Path $destination 'data.tgz'))
    Invoke-Docker -Arguments @('cp',"${appContainer}:/tmp/moodleead-piloto.tgz",(Join-Path $destination 'piloto.tgz'))
    Invoke-Docker -Arguments @('cp',"${dbContainer}:/tmp/moodleead-database.dump",(Join-Path $destination 'database.dump'))
    $checksums = foreach ($name in @('code.tgz','data.tgz','piloto.tgz','database.dump')) {
        $hash = (Get-FileHash -LiteralPath (Join-Path $destination $name) -Algorithm SHA256).Hash.ToLowerInvariant()
        "$hash  $name"
    }
    [System.IO.File]::WriteAllText((Join-Path $destination 'SHA256SUMS'), (($checksums -join "`n") + "`n"), [System.Text.UTF8Encoding]::new($false))
    Write-Output ('Cópia consistente criada em: ' + $destination)
} finally {
    if ($maintenance) {
        & $Docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/maintenance.php --disable
    }
    if ($cronStopped) {
        & $Docker compose start tarefas
    }
    Pop-Location
}
