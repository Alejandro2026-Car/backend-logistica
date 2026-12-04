@echo off
REM Ejecuta "composer install" en cada microservicio, crea su .env y revisa el entorno.
for %%S in (ms-auth ms-conductores ms-vehiculos ms-rutas ms-viajes) do (
    echo ===== %%S =====
    pushd %%S
    if not exist .env copy .env.example .env
    call composer install
    popd
)

echo.
echo ===== Verificando el entorno =====
echo (Si MySQL esta apagado o aun no importo la base de datos, esas lineas fallaran: es normal.)
php verificar_entorno.php

echo Listo.
pause
