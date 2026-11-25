@echo off
REM Ejecuta "composer install" en cada microservicio y crea su .env
for %%S in (ms-auth ms-conductores ms-vehiculos ms-rutas ms-viajes) do (
    echo ===== %%S =====
    pushd %%S
    if not exist .env copy .env.example .env
    call composer install
    popd
)
echo Listo.
pause
