#!/bin/sh
set -e
cd "$(dirname "$0")"

if ! docker compose version >/dev/null 2>&1; then
    echo "Docker with Compose is required: https://docs.docker.com/get-docker/" >&2
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    echo "Docker is installed but not reachable. Start it, then run this again." >&2
    exit 1
fi

if ! docker compose up --detach --build --wait; then
    echo "KejaPad did not start. See the error above, or run: docker compose logs app" >&2
    echo "If port 8000 is taken, set APP_PORT=8001 in .env and run this again." >&2
    exit 1
fi

echo
echo "KejaPad is running at http://localhost:$(docker compose port app 8080 | cut -d: -f2)"
echo "Sign in as landlord@kejapad.test with the password: password"
echo "Stop it with: docker compose down"
