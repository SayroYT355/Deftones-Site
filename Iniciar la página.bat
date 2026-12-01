@echo off
chcp 65001 >nul
color 0A
title Iniciar la pagina Deftones con PHP

cd /d "%~dp0"
if not exist "server.php" goto missing_server
set "PHP_EXE=%~dp0..\..\php\php.exe"
if not exist "%PHP_EXE%" goto missing_php

"%PHP_EXE%" -r "if (PHP_VERSION_ID < 80100) exit(2); if (!extension_loaded('mysqli')) exit(3); if (!extension_loaded('pdo_mysql')) exit(4);"
if errorlevel 4 goto pdo_mysql_missing
if errorlevel 3 goto mysqli_missing
if errorlevel 2 goto php_version
if errorlevel 1 goto php_runtime

netstat -ano -p tcp | findstr /R /C:":4173 .*LISTENING" >nul
if not errorlevel 1 goto server_already_running

echo Iniciando el servidor PHP local de Deftones...
start "Deftones - Servidor PHP" /D "%~dp0" cmd.exe /k "%PHP_EXE% -S 127.0.0.1:4173 -t . server.php"
timeout /t 5 /nobreak >nul
netstat -ano -p tcp | findstr /R /C:":4173 .*LISTENING" >nul
if errorlevel 1 goto server_failed
start "" "http://127.0.0.1:4173/"
echo.
echo La pagina se abrio en el navegador.
echo Deja abierta la ventana del servidor mientras uses el sitio.
echo Para apagarlo, cierra la ventana del servidor.
echo.
echo Presiona Enter para cerrar este iniciador...
pause >nul
exit /b 0

:missing_server
echo ERROR: No encuentro server.php en la carpeta principal del proyecto.
goto finish_error

:missing_php
echo ERROR: No encuentro PHP de XAMPP en la carpeta esperada.
echo El proyecto necesita C:\xampp\php\php.exe para usar MySQL.
goto finish_error

:php_version
echo ERROR: El PHP de XAMPP debe ser version 8.1 o posterior.
goto finish_error

:mysqli_missing
echo ERROR: La extension mysqli no esta habilitada en el PHP de XAMPP.
echo Activa extension=mysqli en C:\xampp\php\php.ini y reinicia el iniciador.
goto finish_error

:pdo_mysql_missing
echo ERROR: La extension pdo_mysql no esta habilitada en el PHP de XAMPP.
echo Activa extension=pdo_mysql en C:\xampp\php\php.ini y reinicia el iniciador.
goto finish_error

:php_runtime
echo ERROR: PHP no pudo cargar correctamente. Revisa C:\xampp\php\php.ini.
goto finish_error

:server_already_running
echo Ya hay un servidor usando el puerto 4173.
echo Cierra la ventana del servidor anterior y volve a ejecutar este archivo.
goto finish_error

:server_failed
echo ERROR: PHP no quedo escuchando en el puerto 4173.
echo Revisa la ventana "Deftones - Servidor PHP" para ver el error de inicio.
goto finish_error

:finish_error
echo.
echo Presiona Enter para cerrar...
pause >nul
exit /b 1
