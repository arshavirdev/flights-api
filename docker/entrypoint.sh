#!/bin/bash
set -e

# Run migrations
php artisan migrate --force

# Start the server
php artisan serve --host=0.0.0.0 --port=80
