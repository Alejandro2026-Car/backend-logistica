#!/bin/bash
# Levanta los 5 microservicios en segundo plano (Ctrl+C los detiene)
trap 'kill 0' EXIT
(cd ms-auth        && php -S localhost:8001 -t public) &
(cd ms-conductores && php -S localhost:8002 -t public) &
(cd ms-vehiculos   && php -S localhost:8003 -t public) &
(cd ms-rutas       && php -S localhost:8004 -t public) &
(cd ms-viajes      && php -S localhost:8005 -t public) &
wait
