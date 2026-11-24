@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%CD%\scripts\setup-windows.ps1" -Mode Initialize
set "result=%errorlevel%"
popd
pause
exit /b %result%
