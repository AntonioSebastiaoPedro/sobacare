#!/usr/bin/env bash
set -euo pipefail
# Traz o código mais recente antes de tudo; se o pull falhar, o deploy pára aqui.
# O script volta a arrancar porque o próprio pull o pode ter alterado.
if [ -z "${DEPLOY_PULLED:-}" ]; then
  git pull --ff-only
  DEPLOY_PULLED=1 exec "$0" "$@"
fi
DC="docker compose -f compose.yml -f compose.prod.yml"
# No primeiro deploy ainda não há base de dados para guardar.
if $DC ps --status running --services 2>/dev/null | grep -qx postgres; then ./scripts/backup.sh; fi
$DC up -d --build --wait
# A imagem passou a correr como www-data: os ficheiros antigos do volume podem ter sido criados como root.
$DC exec -T -u root app chown -R www-data:www-data storage/app
$DC exec -T app php artisan migrate --force
$DC exec -T app php artisan optimize:clear
$DC exec -T app php artisan optimize
$DC exec -T app php artisan queue:restart
$DC exec -T app php artisan reverb:restart
