# Local development only. Re-running this script keeps the application key and database.
$ErrorActionPreference = 'Stop'
Push-Location -LiteralPath $PSScriptRoot

function Invoke-JobTrackStep {
    param([string]$Program, [string[]]$Arguments)
    & $Program @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "JobTrack setup failed at $Program $($Arguments -join ' '). Exit code $LASTEXITCODE."
    }
}

try {
    Invoke-JobTrackStep 'docker' @('compose','version')
    Invoke-JobTrackStep 'docker' @('info','--format','{{.ServerVersion}}')
    Invoke-JobTrackStep 'npm.cmd' @('--version')

    if (-not (Test-Path -LiteralPath '.env')) {
        $random = [System.Security.Cryptography.RandomNumberGenerator]::Create()
        try {
            $bytes = New-Object byte[] 32
            $random.GetBytes($bytes)
            $password = [BitConverter]::ToString($bytes).Replace('-', '')
            $template = [IO.File]::ReadAllText((Join-Path $PSScriptRoot '.env.example'))
            $text = $template.Replace('DB_PASSWORD=', "DB_PASSWORD=$password")
            [IO.File]::WriteAllText((Join-Path $PSScriptRoot '.env'), $text, [Text.UTF8Encoding]::new($false))
        } finally {
            $random.Dispose()
        }
    }

    $settings = Get-Content -LiteralPath '.env'
    if ($settings -notcontains 'APP_ENV=local' -or $settings -notcontains 'DB_CONNECTION=pgsql' -or
        $settings -notcontains 'DB_HOST=db' -or $settings -notcontains 'DB_DATABASE=jobtrack' -or
        ($settings -match '^DB_URL=.+') -or (Test-Path -LiteralPath 'bootstrap/cache/config.php')) {
        throw 'Use an uncached local configuration for the JobTrack Compose database.'
    }
    Invoke-JobTrackStep 'docker' @('compose','build','app')
    Invoke-JobTrackStep 'docker' @('compose','run','--rm','app','composer','install','--no-interaction','--prefer-dist')
    if ($settings -contains 'APP_KEY=') {
        Invoke-JobTrackStep 'docker' @('compose','run','--rm','app','php','artisan','key:generate')
    }
    Invoke-JobTrackStep 'npm.cmd' @('ci')
    Invoke-JobTrackStep 'npm.cmd' @('run','build')
    Invoke-JobTrackStep 'docker' @('compose','run','--rm','app','php','artisan','migrate','--no-interaction')
    Invoke-JobTrackStep 'docker' @('compose','up','-d','app')
    Write-Output 'JobTrack: http://127.0.0.1:8173'
} finally {
    Pop-Location
}
