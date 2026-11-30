@echo off
chcp 65001 >nul
setlocal
set "PHP=%~dp0..\..\..\php\php.exe"
if not exist "%PHP%" (
 echo Nao foi possivel localizar php.exe do XAMPP.
 echo Abra o Shell do XAMPP e execute: php scripts\verificar_instalacao.php
 pause
 exit /b 1
)
pushd "%~dp0.."
"%PHP%" scripts\verificar_instalacao.php
popd
pause
