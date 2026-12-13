#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Sistem Informasi GASPOL — Automated Backup Script (MySQL + Private Storage)
# ==============================================================================

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${ROOT_DIR}/.env"

if [[ ! -f "${ENV_FILE}" ]]; then
    echo "[ERROR] File .env tidak ditemukan di ${ROOT_DIR}" >&2
    exit 1
fi

read_env() {
    local key="$1"
    local val
    val="$(grep -E "^${key}=" "${ENV_FILE}" | tail -n 1 | cut -d '=' -f2- || true)"
    val="${val%\"}"
    val="${val#\"}"
    val="${val%\'}"
    val="${val#\'}"
    echo "${val}"
}

DB_HOST="${DB_HOST:-$(read_env DB_HOST)}"
DB_PORT="${DB_PORT:-$(read_env DB_PORT)}"
DB_DATABASE="${DB_DATABASE:-$(read_env DB_DATABASE)}"
DB_USERNAME="${DB_USERNAME:-$(read_env DB_USERNAME)}"
DB_PASSWORD="${DB_PASSWORD:-$(read_env DB_PASSWORD)}"

MYSQLDUMP_BIN="$(command -v mysqldump || true)"
if [[ -z "${MYSQLDUMP_BIN}" && -x "/Applications/MAMP/Library/bin/mysqldump" ]]; then
    MYSQLDUMP_BIN="/Applications/MAMP/Library/bin/mysqldump"
fi

if [[ -z "${MYSQLDUMP_BIN}" ]]; then
    echo "[ERROR] Binary mysqldump tidak ditemukan." >&2
    exit 1
fi

TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP_BASE="${1:-${ROOT_DIR}/storage/app/backups}"
BACKUP_DIR="${BACKUP_BASE}/${TIMESTAMP}"
PRIVATE_DIR="${ROOT_DIR}/storage/app/private/gaspol"

mkdir -p "${BACKUP_DIR}"
mkdir -p "${PRIVATE_DIR}"

echo "[INFO] Memulai backup GASPOL ke ${BACKUP_DIR}..."

# 1. Backup MySQL Database
MYSQL_PWD="${DB_PASSWORD}" "${MYSQLDUMP_BIN}" \
    --host="${DB_HOST}" \
    --port="${DB_PORT}" \
    --user="${DB_USERNAME}" \
    --single-transaction \
    --routines \
    --triggers \
    --default-character-set=utf8mb4 \
    "${DB_DATABASE}" | gzip -9 > "${BACKUP_DIR}/database.sql.gz"

# 2. Backup Private Storage Documents
tar -czf "${BACKUP_DIR}/private_storage.tar.gz" -C "${ROOT_DIR}/storage/app/private" gaspol

# 3. Generate SHA-256 Checksums
(
    cd "${BACKUP_DIR}"
    if command -v shasum >/dev/null 2>&1; then
        shasum -a 256 database.sql.gz private_storage.tar.gz > checksums.sha256
    else
        sha256sum database.sql.gz private_storage.tar.gz > checksums.sha256
    fi
)

echo "[OK] Backup berhasil dibuat:"
ls -lh "${BACKUP_DIR}"
echo "BACKUP_DIR=${BACKUP_DIR}"
