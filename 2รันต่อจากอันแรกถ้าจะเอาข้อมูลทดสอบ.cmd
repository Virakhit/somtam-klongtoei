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

php.exe artisan db:seed --class=DemoMenuSeeder --no-interaction
if errorlevel 1 goto failed

echo Demo menu, recipe, and inventory seeding complete.
popd
pause
exit /b 0

:setup_required
echo Run the first-time setup file before seeding demo data.

:failed
echo Demo menu seeding did not finish.
popd
pause
exit /b 1
