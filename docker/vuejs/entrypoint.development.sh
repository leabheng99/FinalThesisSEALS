#!/bin/sh
set -e

cd /app

# Install node dependencies on first start (node_modules lives in the bind-mounted folder)
if [ ! -d node_modules ] || [ package.json -nt node_modules ]; then
    echo "[entrypoint] Installing npm dependencies..."
    npm install
    touch node_modules
fi

exec npm run dev -- --host=0.0.0.0 --port=5173
