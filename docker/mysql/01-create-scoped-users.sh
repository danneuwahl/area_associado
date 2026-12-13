#!/bin/sh
set -eu

valid_identifier() {
    case "$1" in
        ''|*[!a-zA-Z0-9_]* ) return 1 ;;
        * ) return 0 ;;
    esac
}

valid_hex_secret() {
    [ "${#1}" -ge 64 ] || return 1
    case "$1" in
        *[!a-fA-F0-9]* ) return 1 ;;
        * ) return 0 ;;
    esac
}

valid_identifier "$MYSQL_DATABASE" || { echo "MYSQL_DATABASE must contain only letters, numbers, and underscore" >&2; exit 1; }
valid_identifier "$DB_RUNTIME_USER" || { echo "DB_RUNTIME_USER is invalid" >&2; exit 1; }
valid_identifier "$DB_MIGRATION_USER" || { echo "DB_MIGRATION_USER is invalid" >&2; exit 1; }
[ "$DB_RUNTIME_USER" != "$DB_MIGRATION_USER" ] || { echo "Runtime and migration users must be distinct" >&2; exit 1; }
valid_hex_secret "$DB_RUNTIME_PASSWORD" || { echo "DB_RUNTIME_PASSWORD must be at least 64 hexadecimal characters" >&2; exit 1; }
valid_hex_secret "$DB_MIGRATION_PASSWORD" || { echo "DB_MIGRATION_PASSWORD must be at least 64 hexadecimal characters" >&2; exit 1; }

mysql --protocol=socket -uroot -p"$MYSQL_ROOT_PASSWORD" <<SQL
CREATE USER IF NOT EXISTS '${DB_RUNTIME_USER}'@'%' IDENTIFIED BY '${DB_RUNTIME_PASSWORD}';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`${MYSQL_DATABASE}\`.* TO '${DB_RUNTIME_USER}'@'%';
CREATE USER IF NOT EXISTS '${DB_MIGRATION_USER}'@'%' IDENTIFIED BY '${DB_MIGRATION_PASSWORD}';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON \`${MYSQL_DATABASE}\`.* TO '${DB_MIGRATION_USER}'@'%';
FLUSH PRIVILEGES;
SQL
