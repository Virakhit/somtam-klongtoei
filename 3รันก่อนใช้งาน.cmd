@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%CD%\scripts\setup-windows.ps1" -Mode Serve
if errorlevel 1 goto failed

popd
exit /b 0

:failed
popd
pause
exit /b 1
