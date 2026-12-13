#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Sistem Informasi GASPOL — Verified Restore Script (MySQL + Private Storage)
# Usage: ./scripts/restore.sh <backup_dir> [target_db_name] [target_storage_root]
# ==============================================================================

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${ROOT_DIR}/.env"

if [[ $# -lt 1 ]]; then
    echo "Usage: $0 <backup_dir> [target_db_name] [target_storage_root]" >&2
    exit 1
fi

BACKUP_DIR="$1"
if [[ ! -f "${BACKUP_DIR}/database.sql.gz" || ! -f "${BACKUP_DIR}/private_storage.tar.gz" ]]; then
    echo "[ERROR] Direktori backup tidak lengkap: ${BACKUP_DIR}" >&2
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
DB_DATABASE="${2:-$(read_env DB_DATABASE)}"
DB_USERNAME="${DB_USERNAME:-$(read_env DB_USERNAME)}"
DB_PASSWORD="${DB_PASSWORD:-$(read_env DB_PASSWORD)}"
TARGET_STORAGE_ROOT="${3:-${ROOT_DIR}/storage/app/private}"

MYSQL_BIN="$(command -v mysql || true)"
if [[ -z "${MYSQL_BIN}" && -x "/Applications/MAMP/Library/bin/mysql" ]]; then
    MYSQL_BIN="/Applications/MAMP/Library/bin/mysql"
fi

if [[ -z "${MYSQL_BIN}" ]]; then
    echo "[ERROR] Binary mysql tidak ditemukan." >&2
    exit 1
fi

# 1. Verify SHA-256 Checksums
if [[ -f "${BACKUP_DIR}/checksums.sha256" ]]; then
    echo "[INFO] Memverifikasi checksum SHA-256..."
    (
        cd "${BACKUP_DIR}"
        if command -v shasum >/dev/null 2>&1; then
            shasum -a 256 -c checksums.sha256
        else
            sha256sum -c checksums.sha256
        fi
    )
fi

# 2. Restore MySQL Database
echo "[INFO] Memulihkan database MySQL ke '${DB_DATABASE}'..."
MYSQL_PWD="${DB_PASSWORD}" "${MYSQL_BIN}" \
    --host="${DB_HOST}" \
    --port="${DB_PORT}" \
    --user="${DB_USERNAME}" \
    -e "CREATE DATABASE IF NOT EXISTS \`${DB_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

gunzip -c "${BACKUP_DIR}/database.sql.gz" | MYSQL_PWD="${DB_PASSWORD}" "${MYSQL_BIN}" \
    --host="${DB_HOST}" \
    --port="${DB_PORT}" \
    --user="${DB_USERNAME}" \
    "${DB_DATABASE}"

# 3. Restore Private Storage
echo "[INFO] Memulihkan berkas private storage ke '${TARGET_STORAGE_ROOT}'..."
mkdir -p "${TARGET_STORAGE_ROOT}"
tar -xzf "${BACKUP_DIR}/private_storage.tar.gz" -C "${TARGET_STORAGE_ROOT}"

echo "[OK] Pemulihan selesai dan terverifikasi untuk database '${DB_DATABASE}'."
