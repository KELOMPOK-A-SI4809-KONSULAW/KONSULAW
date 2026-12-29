#!/usr/bin/env bash
# ==============================================================================
# Konsulaw — Script Backup Database Otomatis (NFR-03 / LAW-29)
# Menjalankan `php artisan backup:database`, memverifikasi integritas arsip gzip,
# dan mencatat log ke storage/logs/backup.log.
# ==============================================================================

set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
LOG_FILE="${APP_DIR}/storage/logs/backup.log"
BACKUP_DIR="${APP_DIR}/storage/app/private/backups"

mkdir -p "$(dirname "${LOG_FILE}")" "${BACKUP_DIR}"

timestamp() {
    date '+%Y-%m-%d %H:%M:%S %Z'
}

echo "[$(timestamp)] Memulai backup database Konsulaw..." | tee -a "${LOG_FILE}"

cd "${APP_DIR}"
"${PHP_BIN}" artisan backup:database --retention="${RETENTION_DAYS}" --no-interaction | tee -a "${LOG_FILE}"

LATEST_ARCHIVE="$(ls -1t "${BACKUP_DIR}"/*.sql.gz 2>/dev/null | head -n 1 || true)"
if [[ -z "${LATEST_ARCHIVE}" ]]; then
    echo "[$(timestamp)] ERROR: File arsip .sql.gz tidak ditemukan di ${BACKUP_DIR}." | tee -a "${LOG_FILE}" >&2
    exit 1
fi

gzip -t "${LATEST_ARCHIVE}"
ARCHIVE_SIZE="$(wc -c < "${LATEST_ARCHIVE}")"

echo "[$(timestamp)] Verifikasi gzip OK: ${LATEST_ARCHIVE} (${ARCHIVE_SIZE} bytes)." | tee -a "${LOG_FILE}"
