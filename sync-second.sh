#!/usr/bin/env bash
set -e
cd task-manager2
git pull
composer install --no-interaction
php artisan config:clear
echo "task manager2 up to date"
