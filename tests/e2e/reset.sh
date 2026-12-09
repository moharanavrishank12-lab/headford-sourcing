#!/bin/bash
# Fresh database with demo data, empty uploads and logs (used before the end-to-end tests).
cd "$(dirname "$0")/../.."
php artisan migrate:fresh --seed --force >/dev/null
rm -rf storage/framework/cache/data/* public/uploads/rfqs public/uploads/products public/uploads/media storage/app/installed.lock
: > storage/logs/laravel.log
