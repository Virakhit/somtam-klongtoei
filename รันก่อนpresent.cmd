@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

set "origin=http://127.0.0.1:8000"
set "cloudflared=%CD%\cloudflared.exe"
if exist "%cloudflared%" goto check_app
set "cloudflared=cloudflared.exe"
where cloudflared.exe >nul 2>&1
if not errorlevel 1 goto check_app
set "cloudflared=%LOCALAPPDATA%\Programs\cloudflared\cloudflared.exe"
if exist "%cloudflared%" goto check_app
echo cloudflared.exe was not found. Install it with:
echo   winget install --id Cloudflare.cloudflared --exact
echo Or place cloudflared.exe next to this file.
goto failed

:check_app
curl.exe --noproxy "*" --fail --silent --max-time 5 --output NUL "%origin%/up"
if errorlevel 1 (
    echo The shop server is unavailable at %origin%.
    echo Start it with: php artisan dev --port=8000
    goto failed
)

if not exist "public\build\manifest.json" (
    echo Build the shop assets first: npm run build
    goto failed
)

echo Keep this window open. The Quick Tunnel URL will open in your default browser.
echo Press Ctrl+C to stop the tunnel.
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File "%CD%\scripts\start-quick-tunnel.ps1" -Cloudflared "%cloudflared%" -Origin "%origin%"
if errorlevel 1 goto failed

popd
exit /b 0

:failed
popd
pause
exit /b 1
