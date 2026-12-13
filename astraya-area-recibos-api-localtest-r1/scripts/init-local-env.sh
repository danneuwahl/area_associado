#!/bin/sh
set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
ENV_FILE="$ROOT_DIR/.env"

if [ -e "$ENV_FILE" ]; then
    echo ".env already exists; leaving it unchanged." >&2
    exit 1
fi
if ! command -v openssl >/dev/null 2>&1; then
    echo "OpenSSL is required to generate local-only secrets." >&2
    exit 1
fi

umask 077
APP_SECRET=$(openssl rand -hex 32)
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 32)
DB_RUNTIME_PASSWORD=$(openssl rand -hex 32)
DB_MIGRATION_PASSWORD=$(openssl rand -hex 32)

cat > "$ENV_FILE" <<EOF
APP_ENV=local
APP_BASE_PATH=/area_associado
APP_SECRET=$APP_SECRET
APP_DEMO_MODE=false
APP_COOKIE_SECURE=false
APP_TIMEZONE=America/Sao_Paulo
MYSQL_DATABASE=area_associado_astraya
MYSQL_ROOT_PASSWORD=$MYSQL_ROOT_PASSWORD
DB_RUNTIME_USER=area_runtime
DB_RUNTIME_PASSWORD=$DB_RUNTIME_PASSWORD
DB_MIGRATION_USER=area_migrate
DB_MIGRATION_PASSWORD=$DB_MIGRATION_PASSWORD
EOF
chmod 600 "$ENV_FILE"
echo "Generated local-only .env with mode 0600. Secret values were not printed."
