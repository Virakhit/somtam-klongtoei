@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

where php.exe >nul 2>&1
if errorlevel 1 (
    echo Install PHP 8.4.1 or newer and add php.exe to PATH.
    goto failed
)

php.exe -r "exit(PHP_VERSION_ID >= 80401 && extension_loaded('pdo_sqlite') ? 0 : 1);"
if errorlevel 1 (
    echo Setup requires PHP 8.4.1 or newer with the pdo_sqlite extension enabled in php.ini.
    goto failed
)

if not exist ".env" (
    copy /-Y ".env.example" ".env" >nul
    if errorlevel 1 goto failed
)

if not exist "vendor\autoload.php" (
    where composer >nul 2>&1
    if errorlevel 1 (
        echo Install Composer and add it to PATH.
        goto failed
    )
    call composer install --no-dev --no-interaction --prefer-dist
    if errorlevel 1 goto failed
)

if not exist "public\build\manifest.json" (
    where npm.cmd >nul 2>&1
    if errorlevel 1 (
        echo Install Node.js 22.12 or newer with npm and add it to PATH.
        goto failed
    )
    call npm.cmd ci --include=dev
    if errorlevel 1 goto failed
    call npm.cmd run build
    if errorlevel 1 goto failed
)

php.exe artisan app:setup-sqlite
if errorlevel 1 goto failed

echo.
echo Setup complete. To start the app, open a terminal in this folder and run:
echo     php artisan serve --host=127.0.0.1 --port=8000
echo Then open http://127.0.0.1:8000/login and choose Admin.
popd
pause
exit /b 0

:failed
echo.
echo Setup did not finish. Resolve the message above and run this setup file again.
popd
pause
exit /b 1
