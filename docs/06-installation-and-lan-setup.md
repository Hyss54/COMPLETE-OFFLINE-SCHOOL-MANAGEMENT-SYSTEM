# Installation & Local Area Network (LAN) Server Configuration Guide

## 1. Dedicated School Server Requirements
- **OS**: Windows Server / Windows 10–11 Pro, or Ubuntu 22.04/24.04 LTS
- **PHP**: PHP 8.3+ recommended (verified compatible with PHP 8.2.33+) with `pdo_mysql`, `mbstring`, `openssl`, `gd`, `zip`, `bcmath`, `fileinfo`, `xml`, `tokenizer`
- **Database**: MariaDB 10.4+ / 11.x or MySQL 8.0+ (InnoDB engine; SQLite is NOT supported for multi-user LAN deployment)
- **Web Server**: Apache 2.4+ ([apache-vhost.conf](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/deploy/apache-vhost.conf)) or Nginx + PHP-FPM ([nginx-site.conf](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/deploy/nginx-site.conf))
- **Network**: Static LAN IP assigned on the school router/switch (example: `192.168.1.10`)

---

## 2. Step-by-Step Server Installation
1. Copy the application folder to the dedicated server (e.g. `C:\xampp\htdocs\COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM` or `/var/www/school-sms`).
2. Configure `.env` from `.env.example`:
   ```ini
   APP_NAME="EduCore Offline SMS"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=http://192.168.1.10

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=school_sms
   DB_USERNAME=sms_app
   DB_PASSWORD=<strong-local-db-password>
   ```
3. Create MariaDB databases & dedicated DB user:
   ```sql
   CREATE DATABASE school_sms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE school_sms_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Initialize application key, schema, and seed data:
   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   ```
5. Cache routes, config, and views for fast LAN response:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 3. LAN & Firewall Configuration
- **Apache / Nginx**: Deploy [apache-vhost.conf](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/deploy/apache-vhost.conf) or [nginx-site.conf](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/deploy/nginx-site.conf) pointing `DocumentRoot` to `public/`.
- **Quick Windows Launcher**: Double-click [start-lan-server.bat](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/deploy/start-lan-server.bat) to start on port `8000`.
- **Windows Firewall**: Open TCP Port `80` (or `8000`) on the **Private** network profile only. Never expose MariaDB port `3306` externally unless required.
- **Office Workstations**: Open Chrome/Edge/Firefox and navigate to `http://192.168.1.10` (or `http://192.168.1.10:8000`).
- **Scheduled Daily Backups**: Register [run-daily-backup.bat](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/deploy/run-daily-backup.bat) in Windows Task Scheduler (or Linux cron `* * * * * php /var/www/school-sms/artisan schedule:run`).

---

## 4. Initial Super Administrator Sign-In
- **Username**: `superadmin`
- **Initial Password**: `Admin@2026!` *(Change immediately after first login under **My Profile & Password**.)*
