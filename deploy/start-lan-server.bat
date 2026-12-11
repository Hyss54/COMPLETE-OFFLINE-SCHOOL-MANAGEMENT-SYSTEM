@echo off
title EduCore Offline School Management System - LAN Server
cd /D "%~dp0.."

echo [1/3] Checking Laravel configuration caches...
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo [2/3] Starting Offline LAN Server on all network interfaces (Port 8000)...
echo Access from office PCs via http://192.168.1.10:8000 (replace with server LAN IP).
php artisan serve --host=0.0.0.0 --port=8000
