@echo off
setlocal
cd /d "%~dp0"

docker compose version >nul 2>&1
if errorlevel 1 (
    echo Docker Desktop is required: https://docs.docker.com/get-docker/
    exit /b 1
)

docker info >nul 2>&1
if errorlevel 1 (
    echo Docker is installed but not reachable. Start Docker Desktop, then run this again.
    exit /b 1
)

docker compose up --detach --build --wait
if errorlevel 1 (
    echo KejaPad did not start. See the error above, or run: docker compose logs app
    echo If port 8000 is taken, set APP_PORT=8001 in .env and run this again.
    exit /b 1
)

echo.
for /f "tokens=2 delims=:" %%a in ('docker compose port app 8080') do echo KejaPad is running at http://localhost:%%a
echo Sign in as landlord@kejapad.test with the password: password
echo Stop it with: docker compose down
