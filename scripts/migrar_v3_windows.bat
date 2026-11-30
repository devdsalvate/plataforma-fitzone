@echo off
chcp 65001 >nul
setlocal
set "PHP=%~dp0..\..\..\php\php.exe"
if not exist "%PHP%" (
 echo PHP nao encontrado no XAMPP relativo ao projeto.
 echo Abra o Shell do XAMPP e execute: php scripts\migrate_v3.php
 pause
 exit /b 1
)
pushd "%~dp0.."
"%PHP%" scripts\migrate_v3.php
popd
pause
