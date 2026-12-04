@echo off
setlocal
REM Importa database\schema.sql en MySQL: crea la base db_logistica con sus 6 tablas y datos de ejemplo.
REM ATENCION: si la base ya existe, reemplaza los datos de esas tablas por los de ejemplo.

set MYSQL=mysql
where mysql >nul 2>nul || set MYSQL=C:\xampp\mysql\bin\mysql.exe

if /i not "%MYSQL%"=="mysql" if not exist "%MYSQL%" (
    echo No se encontro mysql.exe. Agregue C:\xampp\mysql\bin al PATH o importe database\schema.sql con phpMyAdmin.
    pause
    exit /b 1
)

echo Esto crea la base db_logistica y REEMPLAZA los datos de sus tablas por los de ejemplo.
set /p CONFIRMA=Escriba SI para continuar: 
if /i not "%CONFIRMA%"=="SI" (
    echo Cancelado.
    exit /b 0
)

set /p CLAVE=Clave de root de MySQL (Enter si no tiene): 
set OPCION=
if not "%CLAVE%"=="" set OPCION=-p%CLAVE%

"%MYSQL%" -u root %OPCION% < database\schema.sql
if errorlevel 1 (
    echo ERROR al importar. Revise que MySQL este encendido.
    pause
    exit /b 1
)

echo.
echo Listo. Base de datos db_logistica creada.
pause
