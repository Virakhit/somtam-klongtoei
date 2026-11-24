param(
    [Parameter(Mandatory = $true)] [string] $Cloudflared,
    [Parameter(Mandatory = $true)] [string] $Origin
)

$tunnelUrl = $null
$tunnelConnected = $false
$browserAttempted = $false
# cloudflared writes normal connection logs to stderr in Windows PowerShell.
$ErrorActionPreference = 'Continue'

& $Cloudflared tunnel --url $Origin --loglevel info 2>&1 | ForEach-Object {
    $line = $_.ToString()
    Write-Host $line

    if (-not $browserAttempted) {
        if ($line -match '\|\s*(https://[a-z0-9-]+\.trycloudflare\.com)\s*\|') {
            $tunnelUrl = $Matches[1]
        }
        if ($line -match 'Registered tunnel connection') {
            $tunnelConnected = $true
        }
        if ($tunnelUrl -and $tunnelConnected) {
            $browserAttempted = $true
            try {
                Start-Process -FilePath $tunnelUrl -ErrorAction Stop
            } catch {
                Write-Warning "Could not open your default browser. Open $tunnelUrl manually."
            }
        }
    }
}

exit $LASTEXITCODE
