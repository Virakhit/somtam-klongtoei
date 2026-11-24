param(
    [ValidateSet('Setup', 'Seed', 'Serve')]
    [string] $Mode = 'Setup'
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

function Install-PhpDependencies([string] $Php, [string] $CacheDirectory) {
    $arguments = @('install', '--no-dev', '--no-interaction', '--prefer-dist')
    $composer = Get-Command composer -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($composer -and ((& $composer.Source --version --no-ansi) -match '^Composer version 2\.')) {
        & $composer.Source @arguments
    } else {
        $composerPhar = Join-Path $CacheDirectory 'composer.phar'
        if (-not (Test-Path -LiteralPath $composerPhar -PathType Leaf)) {
            Write-Host 'Installing Composer for this project...'
            $installer = [IO.Path]::GetTempFileName()
            try {
                [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
                $response = Invoke-WebRequest -UseBasicParsing -Uri 'https://composer.github.io/installer.sig'
                $signature = [Text.Encoding]::ASCII.GetString($response.RawContentStream.ToArray()).Trim()
                Invoke-WebRequest -UseBasicParsing -Uri 'https://getcomposer.org/installer' -OutFile $installer
                $sha384 = [Security.Cryptography.SHA384]::Create()
                try {
                    $installerHash = [BitConverter]::ToString($sha384.ComputeHash([IO.File]::ReadAllBytes($installer))).Replace('-', '')
                } finally {
                    $sha384.Dispose()
                }
                if ($installerHash -ne $signature) {
                    throw 'Composer installer checksum did not match.'
                }
                & $Php $installer "--install-dir=$CacheDirectory" --2
                if ($LASTEXITCODE -ne 0) { throw 'Composer installation failed.' }
            } finally {
                Remove-Item -LiteralPath $installer -Force -ErrorAction SilentlyContinue
            }
        }
        & $Php $composerPhar @arguments
    }
    if ($LASTEXITCODE -ne 0) { throw 'Composer could not install the PHP dependencies.' }
}

$phpIniDirectory = $null
$originalPhpIniScanDir = $env:PHP_INI_SCAN_DIR
$setupLock = $null
try {
    Update-ProcessPath
    $hasVendor = Test-Path -LiteralPath 'vendor\autoload.php' -PathType Leaf
    if ($Mode -ne 'Setup' -and (-not $hasVendor -or -not (Test-Path -LiteralPath '.env' -PathType Leaf))) {
        throw 'Run the first-time setup file first.'
    }

    if ($Mode -eq 'Setup') {
        $cacheDirectory = Join-Path (Get-Location).Path 'storage\framework\cache'
        $setupLock = [IO.File]::Open((Join-Path $cacheDirectory 'setup-windows.lock'), 'OpenOrCreate', 'ReadWrite', 'None')
        $hasVendor = Test-Path -LiteralPath 'vendor\autoload.php' -PathType Leaf
    }

    $extensions = @('pdo_sqlite', 'fileinfo', 'mbstring', 'openssl')
    if (-not $hasVendor) { $extensions += @('curl', 'zip') }
    $php = Find-ReadyPhp $extensions
    if (-not $php -and $Mode -eq 'Setup') {
        Install-WinGetPackage 'PHP.PHP.8.4'
        $php = Find-ReadyPhp $extensions
    }
    if (-not $php) {
        throw "PHP 8.4.1 or newer is required with these extensions: $($extensions -join ', ')."
    }
    $env:Path = "$(Split-Path -Parent $php);$env:Path"

    switch ($Mode) {
        'Setup' {
            Write-Host "Using PHP: $php"
            $npm = $null
            if (-not (Test-Path -LiteralPath 'public\build\manifest.json' -PathType Leaf)) {
                $npm = Get-ReadyNpm
                if (-not $npm) {
                    Install-WinGetPackage 'OpenJS.NodeJS.LTS'
                    $npm = Get-ReadyNpm
                }
                if (-not $npm) { throw 'A supported Node.js version with npm could not be found after installation.' }
                Write-Host "Using npm: $npm"
            }

            if (-not (Test-Path -LiteralPath '.env')) {
                Copy-Item -LiteralPath '.env.example' -Destination '.env'
            }
            if (-not $hasVendor) { Install-PhpDependencies $php $cacheDirectory }
            if ($npm) {
                & $npm ci --include=dev
                if ($LASTEXITCODE -ne 0) { throw 'npm could not install the frontend dependencies.' }
                & $npm run build
                if ($LASTEXITCODE -ne 0) { throw 'The frontend build failed.' }
            }

            & $php artisan app:setup-sqlite
            if ($LASTEXITCODE -ne 0) { throw 'SQLite setup did not finish.' }
            Write-Host 'Setup complete. Double-click the file starting with 3 to start the app.'
            Write-Host 'Then open http://127.0.0.1:8000/login and sign in with your administrator account.'
        }
        'Seed' {
            & $php artisan db:seed --class=DemoMenuSeeder --no-interaction
            if ($LASTEXITCODE -ne 0) { throw 'Demo menu seeding did not finish.' }
            Write-Host 'Demo menu, recipe, and inventory seeding complete.'
        }
        'Serve' {
            Write-Host 'Login page: http://127.0.0.1:8000/login'
            $serveArguments = @('serve', '--host=127.0.0.1', '--port=8000')
            # Laravel's reload mode filters out the PHP configuration environment.
            if ($env:PHP_INI_SCAN_DIR -or $env:PHPRC) { $serveArguments += '--no-reload' }
            & $php artisan @serveArguments
            if ($LASTEXITCODE -ne 0) { throw 'The shop server could not start.' }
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
