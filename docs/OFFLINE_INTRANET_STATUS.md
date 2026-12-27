# BEL SBU Project Management Portal — Offline Intranet Deployment Status

**Stack:** Apache `2.4.72` + PHP `8.3.38` + Laravel `13.49.0` + MySQL `8.4.3`  
**Mode:** 100% Offline Internal Intranet (zero CDNs, zero external SMTP, zero cloud services)  
**Live LAN URL:** `http://192.168.31.81/` *(or `http://localhost/` on the host PC)*  
**App Directory:** `C:\laragon\www\bel-sbu-portal`  
**Apache VirtualHost:** `C:\laragon\etc\apache2\sites-enabled\00-default.conf` *(DocumentRoot strictly `/public`; `.env`, dotfiles, `.log`, `.sql`, `.ini`, `.bak`, `.ps1`, `.bat`, `.sh` denied)*  
**Offline Backups Folder:** `C:\bel-backups\`

## URLs for Intranet Users (Same LAN / Wi-Fi, No Internet Required)
- Portal Home: `http://192.168.31.81/`
- Sign In: `http://192.168.31.81/login`
- Sign Up (Admin-Approved Request): `http://192.168.31.81/register`
- Design System: `http://192.168.31.81/design-system`
- Health Check (redacted on LAN, full on localhost / Super Admin): `http://192.168.31.81/health`

## First-Time Admin Bootstrap
```powershell
$env:Path = "C:\laragon\bin\php\php-8.3.38-Win32-vs16-x64;$env:Path"
cd C:\laragon\www\bel-sbu-portal
php artisan bel:create-super-admin
```

## Move to Another Completely Offline Office PC (USB Bundle)
1. Copy the official signed **Laragon** installer (`.exe`) + the entire **`C:\laragon\www\bel-sbu-portal`** folder (**including `vendor/`**) + the latest `.sql` backup from **`C:\bel-backups\`** onto a USB drive.
2. On the offline office PC (internet disconnected):
   - Install Laragon → click **Start All**.
   - Paste `bel-sbu-portal` into `C:\laragon\www\bel-sbu-portal`.
   - Restore the database:
     ```powershell
     C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS bel_sbu_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
     Get-Content C:\bel-backups\bel_sbu_portal_YYYYMMDD_HHMMSS.sql | C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root bel_sbu_portal
     ```
   - Update `APP_URL=http://<OFFICE_SERVER_LAN_IP>` inside `.env` and `ServerName <OFFICE_SERVER_LAN_IP>` in `C:\laragon\etc\apache2\sites-enabled\00-default.conf`.
   - Run `php artisan config:clear` and `php artisan view:clear`.
   - Restart Apache in Laragon.

## Daily Offline Maintenance Commands
- **Database backup:**
  ```powershell
  C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe -u root --single-transaction --routines --triggers bel_sbu_portal > "C:\bel-backups\bel_sbu_portal_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"
  ```
- **Due-soon task notifications (tasks due within 2 days):**
  ```powershell
  php C:\laragon\www\bel-sbu-portal\artisan bel:notify-due-tasks
  ```
- **Database security hardening before shared LAN go-live:**
  ```sql
  CREATE USER 'bel_app_user'@'localhost' IDENTIFIED BY 'REPLACE_WITH_STRONG_PASSWORD';
  GRANT SELECT, INSERT, UPDATE, DELETE ON bel_sbu_portal.* TO 'bel_app_user'@'localhost';
  REVOKE UPDATE, DELETE ON bel_sbu_portal.audit_logs FROM 'bel_app_user'@'localhost';
  FLUSH PRIVILEGES;
  ```
