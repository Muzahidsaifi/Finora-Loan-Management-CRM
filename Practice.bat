@echo off
setlocal
if not exist "C:\xampp\php\php.exe" (
 echo PHP missing from C:\xampp\php
 pause
 exit /b 1
)
"C:\xampp\php\php.exe" "%~dp0finora-local.php" practice
pause
