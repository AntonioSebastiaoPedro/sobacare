#!/usr/bin/env bash
# Backup diário da base de dados e dos ficheiros (anexos), guardando no máximo os 2 mais recentes (e nenhum com mais de 30 dias).
# Os backups têm dados pessoais de saúde: só o dono os pode ler.
# Com BACKUP_AGE_RECIPIENT definido (chave pública do age), ficam também cifrados; a chave privada
# deve ficar fora deste servidor.
set -euo pipefail
umask 077
COMPOSE="${COMPOSE:-docker compose -f compose.yml -f compose.prod.yml}"
mkdir -p backups
chmod 700 backups
stamp="$(date +%F-%H%M)"
KEEP=2
BACKUP_AGE_RECIPIENT="${BACKUP_AGE_RECIPIENT:-$(grep -E '^BACKUP_AGE_RECIPIENT=' .env 2>/dev/null | cut -d= -f2- || true)}"

encrypt() {
  if [ -n "${BACKUP_AGE_RECIPIENT:-}" ]; then age -r "$BACKUP_AGE_RECIPIENT"; else cat; fi
}
ext=""
if [ -n "${BACKUP_AGE_RECIPIENT:-}" ]; then
  command -v age >/dev/null || { echo "BACKUP_AGE_RECIPIENT definido mas o age não está instalado." >&2; exit 1; }
  ext=".age"
else
  echo "AVISO: backups SEM cifra. Defina BACKUP_AGE_RECIPIENT no .env para os cifrar (dados pessoais de saúde)." >&2
fi

# Escreve em ficheiros temporários e só lhes dá o nome final quando os dois estão completos:
# um backup que falhe a meio não pode ocupar o lugar de um bom.
db="db-$stamp.sql.gz$ext"
files="files-$stamp.tar.gz$ext"
trap 'rm -f "backups/.tmp-$db" "backups/.tmp-$files"' EXIT
$COMPOSE exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip | encrypt > "backups/.tmp-$db"
$COMPOSE exec -T app tar czf - -C storage/app . | encrypt > "backups/.tmp-$files"
mv "backups/.tmp-$db" "backups/$db"
mv "backups/.tmp-$files" "backups/$files"

# A política de privacidade promete que as cópias não passam dos 30 dias.
find backups \( -name 'db-*.gz*' -o -name 'files-*.gz*' \) -mtime +30 -delete
# Os nomes têm a data e a hora, por isso a ordem alfabética é a cronológica.
for prefix in db files; do
  find backups -maxdepth 1 -name "$prefix-*.gz*" | sort -r | tail -n +$((KEEP + 1)) | xargs -r rm -f
done
echo "backups/$db"
echo "backups/$files"
