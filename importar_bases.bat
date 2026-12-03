@echo off
setlocal
REM Importa los 5 schema.sql en MySQL (crea las bases db_auth, db_conductores, db_vehiculos, db_rutas y db_viajes).
REM ATENCION: reemplaza todos los datos de esas 5 bases por los datos de ejemplo.

set MYSQL=mysql
where mysql >nul 2>nul || set MYSQL=C:\xampp\mysql\bin\mysql.exe

if /i not "%MYSQL%"=="mysql" if not exist "%MYSQL%" (
    echo No se encontro mysql.exe. Agregue C:\xampp\mysql\bin al PATH o importe los schema.sql con phpMyAdmin.
    pause
    exit /b 1
)

echo Esto REEMPLAZA los datos de db_auth, db_conductores, db_vehiculos, db_rutas y db_viajes.
set /p CONFIRMA=Escriba SI para continuar: 
if /i not "%CONFIRMA%"=="SI" (
    echo Cancelado.
    exit /b 0
)

set /p CLAVE=Clave de root de MySQL (Enter si no tiene): 
set OPCION=
if not "%CLAVE%"=="" set OPCION=-p%CLAVE%

for %%S in (ms-auth ms-conductores ms-vehiculos ms-rutas ms-viajes) do (
    echo Importando %%S ...
    "%MYSQL%" -u root %OPCION% < %%S\database\schema.sql
    if errorlevel 1 (
        echo ERROR al importar %%S. Revise que MySQL este encendido.
        pause
        exit /b 1
    )
)

echo.
echo Listo. Bases de datos creadas.
pause
