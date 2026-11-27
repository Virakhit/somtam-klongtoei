param(
    [ValidateSet('Install', 'Initialize', 'Serve', 'Tunnel', 'Seed')]
    [string] $Mode = 'Install'
)

$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath (Split-Path -Parent $PSScriptRoot)

function Update-ProcessPath {
    $paths = @($env:Path)
    $paths += [Environment]::GetEnvironmentVariable('Path', 'Machine')
    $paths += [Environment]::GetEnvironmentVariable('Path', 'User')
    $env:Path = (($paths -join ';') -split ';' | Where-Object { $_ } | Select-Object -Unique) -join ';'
}

function Install-WinGetPackage {
    param([string] $PackageId)

    $winget = Get-Command winget.exe -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $winget) {
        try {
            Add-AppxPackage -RegisterByFamilyName -MainPackage Microsoft.DesktopAppInstaller_8wekyb3d8bbwe
        } catch {
            Write-Verbose $_
        }
        Update-ProcessPath
        $winget = Get-Command winget.exe -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
    }
    if (-not $winget) {
        throw "WinGet is required to install $PackageId. Install or update App Installer from Microsoft Store (https://apps.microsoft.com/detail/9nblggh4nns1), then run setup again."
    }

    Write-Host "Installing $PackageId with WinGet..."
    & $winget.Source install --id $PackageId --exact --source winget --silent --accept-package-agreements --accept-source-agreements
    if ($LASTEXITCODE -ne 0) {
        throw "WinGet could not install ${PackageId} (exit code $LASTEXITCODE). See the installer output above."
    }
    Update-ProcessPath
}

function Get-PhpInfo([string] $Executable) {
    $ErrorActionPreference = 'Continue'
    $info = & $Executable -r 'echo json_encode(array(PHP_VERSION_ID, PHP_BINARY, get_loaded_extensions()));' 2>$null
    if ($LASTEXITCODE -eq 0 -and $info) {
        ConvertFrom-Json -InputObject ($info -join '') -ErrorAction SilentlyContinue
    }
}

function Find-ReadyPhp([string[]] $Extensions) {
    $candidates = @(Get-Command php.exe -All -CommandType Application -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source)
    $xamppPhp = Join-Path $env:SystemDrive 'xampp\php\php.exe'
    if (Test-Path -LiteralPath $xamppPhp -PathType Leaf) { $candidates += $xamppPhp }
    # An older PHP on PATH can take precedence over the WinGet installation.
    $packageRoot = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'
    $candidates += @(Get-ChildItem -LiteralPath $packageRoot -Directory -Filter 'PHP.PHP.8.4_*' -ErrorAction SilentlyContinue |
        ForEach-Object { Join-Path $_.FullName 'php.exe' } |
        Where-Object { Test-Path -LiteralPath $_ -PathType Leaf })

    foreach ($candidate in $candidates | Select-Object -Unique) {
        $info = Get-PhpInfo $candidate
        if (-not $info -or $info[0] -lt 80401) { continue }

        $php = $info[1]
        $missing = @($Extensions | Where-Object { $_ -notin $info[2] })
        if ($missing.Count -eq 0) { return $php }

        $dlls = @($missing | ForEach-Object { Join-Path (Split-Path -Parent $php) "ext\php_$_.dll" })
        if ($dlls | Where-Object { -not (Test-Path -LiteralPath $_ -PathType Leaf) }) { continue }

        if (-not $script:phpIniDirectory) {
            $script:phpIniDirectory = Join-Path ([IO.Path]::GetTempPath()) ([guid]::NewGuid().ToString())
            New-Item -ItemType Directory -Path $script:phpIniDirectory | Out-Null
        }
        $directives = $dlls | ForEach-Object { 'extension="{0}"' -f $_ }
        [IO.File]::WriteAllLines((Join-Path $script:phpIniDirectory 'extensions.ini'), [string[]] $directives)
        $env:PHP_INI_SCAN_DIR = "$originalPhpIniScanDir;$script:phpIniDirectory"

        $configured = Get-PhpInfo $php
        if ($configured -and -not ($Extensions | Where-Object { $_ -notin $configured[2] })) {
            Write-Host "Enabled PHP extensions for this project: $($missing -join ', ')"
            return $php
        }
        $env:PHP_INI_SCAN_DIR = $originalPhpIniScanDir
    }
}

function Get-ReadyNpm {
    $ErrorActionPreference = 'Continue'
    foreach ($node in Get-Command node.exe -All -CommandType Application -ErrorAction SilentlyContinue) {
        $versionOutput = & $node.Source --version 2>$null
        if ($LASTEXITCODE -ne 0 -or $versionOutput -notmatch '^v(\d+\.\d+\.\d+)$') { continue }
        $version = [version] $Matches[1]
        # The Tailwind/Vite dependencies in package-lock.json determine the minimums.
        if (-not (($version.Major -eq 20 -and $version.Minor -ge 19) -or
                  ($version.Major -eq 22 -and $version.Minor -ge 13) -or $version -ge [version] '23.5.0')) { continue }

        $directory = Split-Path -Parent $node.Source
        $npm = Join-Path $directory 'npm.cmd'
        if (-not (Test-Path -LiteralPath $npm -PathType Leaf)) { continue }
        $previousPath = $env:Path
        $env:Path = "$directory;$previousPath"
        & $npm --version 2>$null | Out-Null
        if ($LASTEXITCODE -eq 0) { return $npm }
        $env:Path = $previousPath
    }
}

function Get-ReadyComposer([string] $Php, [string] $CacheDirectory) {
    $composer = Get-Command composer -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($composer -and ((& $composer.Source --version --no-ansi) -match '^Composer version 2\.')) {
        return $composer.Source
    }

    $composerPhar = Join-Path $CacheDirectory 'composer.phar'
    if (Test-Path -LiteralPath $composerPhar -PathType Leaf) {
        if ((& $Php $composerPhar --version --no-ansi) -match '^Composer version 2\.') {
            return $composerPhar
        }
    }

    Write-Host 'Installing Composer for this project...'
    $installer = [IO.Path]::GetTempFileName()
    try {
        [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
        $response = Invoke-WebRequest -UseBasicParsing -Uri 'https://composer.github.io/installer.sig'
        $signature = [Text.Encoding]::ASCII.GetString($response.RawContentStream.ToArray()).Trim()
        Invoke-WebRequest -UseBasicParsing -Uri 'https://getcomposer.org/installer' -OutFile $installer
        if ((Get-FileHash -LiteralPath $installer -Algorithm SHA384).Hash -ne $signature) {
            throw 'Composer installer checksum did not match.'
        }
        & $Php $installer "--install-dir=$CacheDirectory" --2 | Out-Host
        if ($LASTEXITCODE -ne 0) { throw 'Composer installation failed.' }
    } finally {
        Remove-Item -LiteralPath $installer -Force -ErrorAction SilentlyContinue
    }

    return $composerPhar
}

function Find-Cloudflared {
    $candidates = @((Join-Path (Get-Location).Path 'cloudflared.exe'))
    $candidates += @(Get-Command cloudflared.exe -CommandType Application -ErrorAction SilentlyContinue |
        Select-Object -ExpandProperty Source)
    $programDirectories = @("$env:LOCALAPPDATA\Programs", $env:ProgramFiles, [Environment]::GetEnvironmentVariable('ProgramFiles(x86)'))
    foreach ($directory in $programDirectories | Where-Object { $_ }) {
        $candidates += Join-Path $directory 'cloudflared\cloudflared.exe'
    }
    $candidates | Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } | Select-Object -First 1
}

function Get-LanIPv4Address {
    Get-NetIPConfiguration |
        Where-Object { $_.NetAdapter.Status -eq 'Up' } |
        Sort-Object @{ Expression = { -not $_.IPv4DefaultGateway } },
            @{ Expression = { -not $_.NetAdapter.HardwareInterface } },
            @{ Expression = { $_.NetIPv4Interface.InterfaceMetric } } |
        ForEach-Object { $_.IPv4Address } |
        Where-Object { $_.AddressState -eq 'Preferred' -and -not $_.SkipAsSource -and $_.IPAddress -notmatch '^(0\.|127\.|169\.254\.)' } |
        Select-Object -First 1 -ExpandProperty IPAddress
}

function Start-Shop([string] $Php, [switch] $QuickTunnel) {
    $origin = 'http://127.0.0.1:8000'
    $bindAddress = '127.0.0.1'
    $publicDirectory = (Resolve-Path -LiteralPath 'public').Path
    $router = (Resolve-Path -LiteralPath 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php').Path
    $server = $null

    if (Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue) {
        throw 'Port 8000 is already in use. Stop the other shop launcher or service on that port, then try again.'
    }

    # Use the compiled assets even if a previous Vite session left public/hot behind.
    $env:SOMTAM_DEV_HOT_FILE = Join-Path (Get-Location).Path 'storage\framework\cache\quick-tunnel-vite.hot'

    if ($QuickTunnel) {
        $cloudflared = Find-Cloudflared
        if (-not $cloudflared) {
            Install-WinGetPackage 'Cloudflare.cloudflared'
            $cloudflared = Find-Cloudflared
        }
        if (-not $cloudflared) { throw 'cloudflared.exe was not found after installation. Add it to PATH or place it beside launcher 4.' }
    } else {
        $lanIp = Get-LanIPv4Address
        if (-not $lanIp) { throw 'No active LAN IPv4 address was found. Connect this computer to Wi-Fi or Ethernet and run launcher 3 again.' }

        $bindAddress = '0.0.0.0'
        $origin = 'http://{0}:8000' -f $lanIp
        $env:APP_URL = $origin
        $env:SOMTAM_DEV_ORIGIN = $origin
        # Load the detected origin even if the installation has a cached Laravel config.
        $env:APP_CONFIG_CACHE = Join-Path (Get-Location).Path ('bootstrap\cache\lan-{0}.php' -f [guid]::NewGuid())
    }

    $loginUrl = "$origin/login"
    Write-Host "Login page: $loginUrl"
    Write-Host 'Keep this window open. Press Ctrl+C to stop.'
    try {
        # Share the launcher's console so closing it also stops PHP.
        $startInfo = [Diagnostics.ProcessStartInfo]::new($Php, ('-S {0}:8000 "{1}"' -f $bindAddress, $router))
        $startInfo.WorkingDirectory = $publicDirectory
        $startInfo.UseShellExecute = $false
        $server = [Diagnostics.Process]::Start($startInfo)

        $listener = @{ LocalAddress = $bindAddress; LocalPort = 8000; State = 'Listen'; OwningProcess = $server.Id }
        $ready = $false
        $deadline = [DateTime]::UtcNow.AddSeconds(15)
        while (-not $server.HasExited -and [DateTime]::UtcNow -lt $deadline) {
            & curl.exe --noproxy '*' --fail --silent --max-time 2 --output NUL $loginUrl
            if ($LASTEXITCODE -eq 0) {
                $ready = [bool] (Get-NetTCPConnection @listener -ErrorAction SilentlyContinue)
                if ($ready) { break }
            }
            Start-Sleep -Milliseconds 250
        }
        if (-not $ready) { throw "The shop server did not become ready at $origin. Verify that launcher 2 completed." }

        if (-not $QuickTunnel) {
            try {
                Start-Process -FilePath $loginUrl -ErrorAction Stop
            } catch {
                Write-Warning "Could not open your default browser. Open $loginUrl manually."
            }

            $server.WaitForExit()
            if ($server.ExitCode -ne 0) { throw 'The shop server stopped with an error.' }
            return
        }

        Write-Host 'Starting Cloudflare Quick Tunnel. Its temporary public URL will open in your browser.'
        & (Join-Path $PSScriptRoot 'start-quick-tunnel.ps1') -Cloudflared $cloudflared -Origin $origin
        if ($LASTEXITCODE -ne 0) { throw "Cloudflare Quick Tunnel stopped with exit code $LASTEXITCODE." }
    } finally {
        if ($server) {
            if (-not $server.HasExited) {
                try {
                    $server.Kill()
                    [void] $server.WaitForExit(5000)
                } catch [InvalidOperationException] {
                    if (-not $server.HasExited) { throw }
                }
            }
            $server.Dispose()
        }
    }
}

$phpIniDirectory = $null
$originalPhpIniScanDir = $env:PHP_INI_SCAN_DIR
$setupLock = $null
try {
    Update-ProcessPath
    if ($Mode -in @('Install', 'Initialize')) {
        $cacheDirectory = Join-Path (Get-Location).Path 'storage\framework\cache'
        $setupLock = [IO.File]::Open((Join-Path $cacheDirectory 'setup-windows.lock'), 'OpenOrCreate', 'ReadWrite', 'None')
    }

    $hasVendor = Test-Path -LiteralPath 'vendor\autoload.php' -PathType Leaf
    $hasBuild = Test-Path -LiteralPath 'public\build\manifest.json' -PathType Leaf
    if ($Mode -ne 'Install' -and -not $hasVendor) {
        throw 'Run launcher 1 to install the project dependencies first.'
    }
    if ($Mode -in @('Serve', 'Tunnel')) {
        if (-not $hasBuild) { throw 'Run launcher 1 to build the frontend first.' }
    }
    if ($Mode -in @('Serve', 'Tunnel', 'Seed')) {
        if (-not (Test-Path -LiteralPath '.env' -PathType Leaf)) {
            throw 'Run launcher 2 to initialize the database first.'
        }
    }

    $extensions = @('pdo_mysql', 'pdo_sqlite', 'fileinfo', 'mbstring', 'openssl')
    if ($Mode -eq 'Install') { $extensions += @('curl', 'zip') }
    $php = Find-ReadyPhp $extensions
    if (-not $php -and $Mode -eq 'Install') {
        Install-WinGetPackage 'PHP.PHP.8.4'
        $php = Find-ReadyPhp $extensions
    }
    if (-not $php) {
        throw "PHP 8.4.1 or newer is required with these extensions: $($extensions -join ', '). Run launcher 1 to check the installation."
    }
    $env:Path = "$(Split-Path -Parent $php);$env:Path"

    switch ($Mode) {
        'Install' {
            Write-Host "Using PHP: $php"
            $npm = Get-ReadyNpm
            if (-not $npm) {
                Install-WinGetPackage 'OpenJS.NodeJS.LTS'
                $npm = Get-ReadyNpm
            }
            if (-not $npm) { throw 'A supported Node.js version with npm could not be found after installation.' }
            Write-Host "Using npm: $npm"

            $composer = Get-ReadyComposer $php $cacheDirectory
            Write-Host "Using Composer: $composer"
            if (-not $hasVendor) {
                $arguments = @('install', '--no-dev', '--no-interaction', '--prefer-dist')
                if ($composer.EndsWith('.phar')) {
                    & $php $composer @arguments
                } else {
                    & $composer @arguments
                }
                if ($LASTEXITCODE -ne 0) { throw 'Composer could not install the PHP dependencies.' }
            }
            if (-not $hasBuild) {
                & $npm ci --include=dev
                if ($LASTEXITCODE -ne 0) { throw 'npm could not install the frontend dependencies.' }
                & $npm run build
                if ($LASTEXITCODE -ne 0) { throw 'The frontend build failed.' }
            }

            Write-Host 'Tools and dependencies are ready. Run launcher 2 for first-time database setup.'
        }
        'Initialize' {
            if (-not (Test-Path -LiteralPath '.env')) {
                Copy-Item -LiteralPath '.env.example' -Destination '.env'
            }

            & $php artisan config:clear
            if ($LASTEXITCODE -ne 0) { throw 'Laravel configuration could not be refreshed.' }
            & $php artisan app:setup-database
            if ($LASTEXITCODE -ne 0) { throw 'Database setup did not finish. See the message above.' }
            Write-Host 'Setup complete. Use launcher 3 for local access or launcher 4 for a Quick Tunnel.'
        }
        'Serve' {
            Start-Shop $php
        }
        'Tunnel' {
            Start-Shop $php -QuickTunnel
        }
        'Seed' {
            & $php artisan db:seed --class=DemoMenuSeeder
            if ($LASTEXITCODE -ne 0) { throw 'Demo data seeding did not finish.' }
            Write-Host 'Demo menu, recipes, and initial stock are ready.'
        }
    }
} catch {
    Write-Host $_.Exception.Message -ForegroundColor Red
    exit 1
} finally {
    if ($setupLock) { $setupLock.Dispose() }
    if ($phpIniDirectory) {
        Remove-Item -LiteralPath (Join-Path $phpIniDirectory 'extensions.ini') -Force -ErrorAction SilentlyContinue
        Remove-Item -LiteralPath $phpIniDirectory -ErrorAction SilentlyContinue
    }
}
