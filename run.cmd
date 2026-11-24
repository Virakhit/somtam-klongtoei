@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

where php.exe >nul 2>&1
if errorlevel 1 (
    echo Install PHP 8.4.1 or newer and add php.exe to PATH.
    goto failed
)

if not exist ".env" goto setup_required
if not exist "vendor\autoload.php" goto setup_required

echo Login page: http://127.0.0.1:8000/login
php.exe artisan serve --host=127.0.0.1 --port=8000
if errorlevel 1 goto failed

popd
exit /b 0

:setup_required
echo Run the first-time setup file before starting the app.

:failed
popd
pause
exit /b 1
