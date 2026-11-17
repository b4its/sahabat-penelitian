#!/usr/bin/env bash
set -e

# Fix permissions on storage and bootstrap/cache if directories exist
if [ -d "/var/www/html/storage" ]; then
    chmod -R 775 /var/www/html/storage 2>/dev/null || true
fi

if [ -d "/var/www/html/bootstrap/cache" ]; then
    chmod -R 775 /var/www/html/bootstrap/cache 2>/dev/null || true
fi

# Start reverse bridge listener if present
if [ -f "/var/www/html/docker/bridge/container_listener.py" ]; then
    pkill -f container_listener.py 2>/dev/null || true
    python3 /var/www/html/docker/bridge/container_listener.py &
fi

exec "$@"
