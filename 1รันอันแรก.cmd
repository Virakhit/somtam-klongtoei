@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%CD%\scripts\setup-windows.ps1"
if errorlevel 1 goto failed

popd
pause
exit /b 0

:failed
echo.
echo Setup did not finish. Resolve the message above and run this setup file again.
popd
pause
exit /b 1
