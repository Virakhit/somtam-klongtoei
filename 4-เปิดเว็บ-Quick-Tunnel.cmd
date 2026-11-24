@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%CD%\scripts\setup-windows.ps1" -Mode Tunnel
set "result=%errorlevel%"
popd
if not "%result%"=="0" pause
exit /b %result%
