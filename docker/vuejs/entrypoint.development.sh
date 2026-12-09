#!/bin/sh
set -e

cd /app

# Install node dependencies on first start (node_modules lives in a named volume, so the
# folder always exists: check for an installed package instead) and when package.json changes
if [ ! -f node_modules/.package-lock.json ] || [ package.json -nt node_modules/.package-lock.json ]; then
    echo "[entrypoint] Installing npm dependencies..."
    npm install
    touch node_modules/.package-lock.json
fi

exec npm run dev -- --host=0.0.0.0 --port=5173
