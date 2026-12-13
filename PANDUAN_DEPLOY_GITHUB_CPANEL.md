# Panduan Deploy Otomatis GitHub ke cPanel — SopoData BAZNAS Sumbawa

Repository GitHub:
`https://github.com/pahriyadi/sopodata.baznassumbawa.id.git`

---

## 1. Setup Awal di Terminal cPanel (Sekali Saja)

Masuk ke **cPanel &rarr; Terminal**, lalu jalankan:

```bash
cd /home/n1579664/public_html
git clone https://github.com/pahriyadi/sopodata.baznassumbawa.id.git sopodata.baznassumbawa.id
cd sopodata.baznassumbawa.id
```

Lalu pasang dependensi Laravel & buat `.env` produksi:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` (via File Manager / `nano .env`) dan sesuaikan:
- `APP_URL=https://sopodata.baznassumbawa.id`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `DB_DATABASE=...`, `DB_USERNAME=...`, `DB_PASSWORD=...`

Lalu jalankan migrasi & symlink storage:

```bash
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Pastikan **Document Root** subdomain `sopodata.baznassumbawa.id` di cPanel diarahkan ke:
`/home/n1579664/public_html/sopodata.baznassumbawa.id/public`

---

## 2. Pasang Webhook Auto-Deploy di GitHub

1. Buka repository `https://github.com/pahriyadi/sopodata.baznassumbawa.id` &rarr; **Settings** &rarr; **Webhooks** &rarr; **Add webhook**.
2. Isi konfigurasi berikut:
   - **Payload URL**: `https://sopodata.baznassumbawa.id/deploy.php`
   - **Content type**: `application/json`
   - **Secret**: `BaznasSopoData2026_AutoDeploy_99!`
   - **Which events**: `Just the push event`
   - Centang **Active**, lalu klik **Add webhook**.

Setiap kali Anda melakukan `git push origin main` dari komputer lokal, GitHub otomatis memanggil `deploy.php` yang akan menarik kode terbaru, menjalankan `php artisan migrate --force`, dan menyegarkan cache Laravel.

---

## 3. Pemicu Manual (Jika Diperlukan)

Anda juga dapat memicu deploy manual dari browser dengan membuka:
`https://sopodata.baznassumbawa.id/deploy.php?key=BaznasSopoData2026_AutoDeploy_99!`

---

## 4. Jika `proc_open`/`exec` Dinonaktifkan di Server (Opsional Cron)

Jika `deploy.php` mengembalikan status `queued`, tambahkan 1 baris Cron Job di cPanel (setiap menit `* * * * *`):

```bash
* * * * * if [ -f /home/n1579664/public_html/sopodata.baznassumbawa.id/storage/app/.deploy_trigger ]; then rm -f /home/n1579664/public_html/sopodata.baznassumbawa.id/storage/app/.deploy_trigger && cd /home/n1579664/public_html/sopodata.baznassumbawa.id && git fetch origin main && git reset --hard origin/main && git pull origin main && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache >> /home/n1579664/public_html/sopodata.baznassumbawa.id/storage/logs/deploy.log 2>&1; fi
```
