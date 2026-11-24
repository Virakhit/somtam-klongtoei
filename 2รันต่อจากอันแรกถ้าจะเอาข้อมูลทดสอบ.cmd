@echo off
setlocal DisableDelayedExpansion
pushd "%~dp0" || exit /b 1

powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%CD%\scripts\setup-windows.ps1" -Mode Seed
if errorlevel 1 goto failed

popd
pause
exit /b 0

:failed
echo Demo menu seeding did not finish.
popd
pause
exit /b 1
