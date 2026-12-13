# Panduan Deployment, Backup & Pemulihan — Sistem Informasi GASPOL

---

## 1. Spesifikasi Minimum Server Produksi

- **OS:** Linux (Ubuntu 22.04 / 24.04 LTS)
- **Web Server:** Nginx + PHP-FPM `8.5` (minimal PHP `8.3`)
- **Ekstensi PHP Wajib:** `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl`, `bcmath`, `xml`, `curl`, `tokenizer`, `ctype`, `dom`
- **Database:** MySQL `8.0+` (kompatibel penuh minimal MySQL `5.7+`) dengan `utf8mb4_unicode_ci`
- **TLS/HTTPS:** Wajib aktif (TLS 1.2/1.3) dengan redirect HTTP → HTTPS

---

## 2. Konfigurasi Lingkungan Produksi (`.env`)

```dotenv
APP_NAME="Sistem Informasi GASPOL"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://gaspol.ti.unimma.ac.id
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

BCRYPT_ROUNDS=12

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=local
GASPOL_MBKM_URL=https://mbkm.unimma.ac.id/
GASPOL_MAX_UPLOAD_KB=10240
```

---

## 3. Langkah Deployment & Optimasi

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan db:seed --class=PublicationStatusSeeder --force
php artisan db:seed --class=ReadinessTemplateSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 4. Keamanan Server & Private Storage

- Document root Nginx **wajib** mengarah ke folder `public/`.
- `storage/app/private/gaspol` berada di luar web root dan dilayani hanya lewat `GET /dokumen/{documentVersion}/unduh` yang terotorisasi oleh `DocumentVersionPolicy`.
- `SecurityHeadersMiddleware` aktif secara otomatis pada seluruh rute `web` (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`).

---

## 5. Prosedur Backup & Pemulihan (Teruji Live — AC #15)

Skrip operasional tersedia di `scripts/backup.sh` dan `scripts/restore.sh`.

### Menjalankan Backup
```bash
./scripts/backup.sh
# Menghasilkan direktori storage/app/backups/YYYYMMDD_HHMMSS/ berisi:
# - database.sql.gz (mysqldump --single-transaction --routines --triggers)
# - private_storage.tar.gz (arsip storage/app/private/gaspol)
# - checksums.sha256 (integritas SHA-256)
```

### Menjalankan Pemulihan (Restore)
```bash
# Restore ke database & private storage default sesuai .env:
./scripts/restore.sh /path/to/backup_dir

# Atau restore drill ke database uji & folder sementara:
./scripts/restore.sh /path/to/backup_dir gaspol_v2_restore_test /tmp/gaspol_restore_verify
```

### Rekomendasi Penjadwalan Cron Produksi
```cron
# Backup harian pukul 02.00 WIB
0 2 * * * /var/www/gaspol/scripts/backup.sh >> /var/log/gaspol-backup.log 2>&1

# Pengingat mingguan peserta inaktif >14 hari setiap Senin pukul 08.00 WIB
0 8 * * 1 cd /var/www/gaspol && php artisan gaspol:send-inactivity-reminders --days=14 >> /var/log/gaspol-reminders.log 2>&1
```
