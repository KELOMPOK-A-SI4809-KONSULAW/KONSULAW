# Panduan Infrastruktur Server Produksi, HTTPS/SSL, Cron & Backup/Restore (LAW-29)

Acuan: `docs/fitur.md` (`LAW-29`), `docs/alurpengembangan.md` (`F13`), `TR-05` (HTTPS/SSL), `NFR-03` (Backup & Restore), dan `docs/skenario_alur.md` (`S06`).

---

## 1. Konfigurasi HTTPS / SSL Produksi (`TR-05`)

1. **Konfigurasi `.env` di server produksi** (jangan commit `.env` ke Git):
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://konsulaw.example.id
   APP_FORCE_HTTPS=true
   TRUSTED_PROXIES=*
   ```
   - `AppServiceProvider` otomatis memanggil `URL::forceScheme('https')` saat `APP_FORCE_HTTPS=true` atau saat `APP_ENV=production` dengan `APP_URL` berawalan `https://`.
   - `bootstrap/app.php` membaca `TRUSTED_PROXIES` agar header `X-Forwarded-Proto` dari reverse proxy (Nginx/Cloudflare) dikenali oleh Laravel.

2. **Pasang Virtual Host Nginx + Sertifikat Let's Encrypt**:
   - Salin template `deploy/nginx-konsulaw-ssl.conf` ke `/etc/nginx/sites-available/konsulaw.conf`, ganti domain dan path root `/var/www/konsulaw/public`.
   - Aktifkan situs dan terbitkan sertifikat SSL via Certbot:
     ```bash
     sudo ln -s /etc/nginx/sites-available/konsulaw.conf /etc/nginx/sites-enabled/
     sudo certbot --nginx -d konsulaw.example.id -d www.konsulaw.example.id
     sudo nginx -t && sudo systemctl reload nginx
     ```
   - Pastikan perpanjangan otomatis sertifikat aktif: `sudo certbot renew --dry-run`.

---

## 2. Cron Scheduler Laravel (`php artisan schedule:run`)

Jadwal aktif yang terdaftar pada `routes/console.php` (zona waktu `Asia/Jakarta`):

| Jadwal Cron | Nama Tugas | Fungsi |
|---|---|---|
| `0 0 1 * *` | `reset-kuota-advokat` | Reset `profil_advokat.kuota_terpakai = 0` setiap tanggal 1 pukul 00:00 WIB (`S06`). |
| `* * * * *` | `batalkan-konsultasi-kadaluarsa` | Membatalkan konsultasi `menunggu_pembayaran` dan pembayaran `pending` yang melewati `batas_bayar`. |
| `0 2 * * *` | `backup-database-harian` | Menjalankan `DatabaseBackupService::buatBackup()` setiap hari pukul 02:00 WIB (`NFR-03`). |

Daftarkan satu entri crontab di server Linux (`crontab -e`):
```cron
* * * * * cd /var/www/konsulaw && php artisan schedule:run >> /dev/null 2>&1
```

Verifikasi daftar jadwal kapan saja:
```bash
php artisan schedule:list
```

---

## 3. Backup Database Otomatis (`NFR-03`)

- **Command Artisan:**
  ```bash
  php artisan backup:database
  # Opsi: --connection=mysql --disk=local --retention=14
  ```
- **Script shell operasional (Linux/VPS):**
  ```bash
  chmod +x scripts/backup-db.sh scripts/restore-db.sh
  ./scripts/backup-db.sh
  ```
- **Cara kerja `App\Services\DatabaseBackupService`:**
  - Mendukung `mysql` / `mariadb` (menggunakan `mysqldump` dengan kata sandi melalui variabel lingkungan `MYSQL_PWD` agar tidak terekspos di daftar proses, dengan fallback dump PDO murni) serta `sqlite`.
  - Menyertakan pengaman relasi foreign key (`SET FOREIGN_KEY_CHECKS=0/1` untuk MySQL/MariaDB dan `PRAGMA foreign_keys=OFF/ON` untuk SQLite).
  - Mengompresi hasil dump menjadi `.sql.gz` ke direktori privat `storage/app/private/backups/` dan menghapus arsip lama melebihi masa retensi (default 14 hari).

---

## 4. Prosedur Uji & Eksekusi Restore Database (`NFR-03`)

- **Via Artisan:**
  ```bash
  php artisan backup:restore backups/backup-mysql-20261229-020000.sql.gz
  # Tambahkan --force untuk otomatisasi non-interaktif, atau --connection=mysql
  ```
- **Via script shell Linux/VPS:**
  ```bash
  ./scripts/restore-db.sh backups/backup-mysql-20261229-020000.sql.gz
  ```
- **Keamanan Foreign Key Constraint:**
  - Sebelum menjalankan SQL restore, koneksi menonaktifkan pengecekan sementara (`SET FOREIGN_KEY_CHECKS=0` / `PRAGMA foreign_keys=OFF`), memulihkan seluruh tabel beserta datanya, lalu mengaktifkan kembali pengecekan foreign key dan memverifikasi tidak ada pelanggaran relasi (`PRAGMA foreign_key_check` pada SQLite).
- **Verifikasi otomatis di PHPUnit:**
  - Diuji pada `tests/Feature/InfrastructureBackupSchedulerTest.php` (`test_perintah_backup_membuat_file_arsip_database`, `test_arsip_backup_dapat_direstore_tanpa_kendala_foreign_key`, `test_command_backup_restore_memulihkan_data_tanpa_error_foreign_key`, dan `test_scheduler_menjalankan_backup_database_harian_pukul_dua_pagi`).
  - Catatan: untuk server produksi MySQL/MariaDB, lakukan satu kali uji restore langsung ke database staging sebelum go-live agar izin user database dan ketersediaan biner `mysqldump`/`mysql` terkonfirmasi.
