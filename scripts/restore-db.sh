#!/usr/bin/env bash
# ==============================================================================
# Konsulaw — Script Restore Database Aman terhadap Foreign Key (NFR-03 / LAW-29)
# Penggunaan:
#   ./scripts/restore-db.sh backups/backup-mysql-20261229-020000.sql.gz
#   ./scripts/restore-db.sh /path/lengkap/ke/backup.sql.gz --connection=mysql
# ==============================================================================

set -euo pipefail

if [[ $# -lt 1 ]]; then
    echo "Penggunaan: $0 <path-relatif-di-storage/app/private/backups> [--connection=<nama>]" >&2
    exit 1
fi

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
ARCHIVE_PATH="$1"
shift || true

FULL_PATH="${ARCHIVE_PATH}"
if [[ ! -f "${FULL_PATH}" ]]; then
    FULL_PATH="${APP_DIR}/storage/app/private/${ARCHIVE_PATH}"
fi

if [[ ! -f "${FULL_PATH}" ]]; then
    echo "ERROR: Arsip backup tidak ditemukan: ${ARCHIVE_PATH}" >&2
    exit 1
fi

if [[ "${FULL_PATH}" == *.gz ]]; then
    echo "Memeriksa integritas kompresi gzip..."
    gzip -t "${FULL_PATH}"
fi

cd "${APP_DIR}"
REL_PATH="${FULL_PATH#${APP_DIR}/storage/app/private/}"

echo "Menjalankan pemulihan database dari ${REL_PATH}..."
"${PHP_BIN}" artisan backup:restore "${REL_PATH}" --force "$@"
echo "Restore database Konsulaw selesai."
