@echo off
REM Register this script in Windows Task Scheduler (Daily at 17:30)
cd /D "%~dp0.."
php artisan sms:backup --scope=full >> storage\logs\backup-scheduler.log 2>&1
