@echo off
setlocal
cd /d "%~dp0"
where php >nul 2>nul || (echo Installeer PHP 8.5 met SQLite en GD. Zie LEESMIJ.txt. & goto error)
if not exist "vendor\autoload.php" (
    where composer >nul 2>nul || (echo Installeer Composer 2. Zie LEESMIJ.txt. & goto error)
    call composer install --prefer-dist --no-interaction || goto error
)
if not exist ".env" copy ".env.example" ".env" >nul
if not exist "database\database.sqlite" type nul > "database\database.sqlite"
if not exist "public\build\manifest.json" (
    where npm >nul 2>nul || (echo Installeer Node.js LTS voor de eerste build. & goto error)
    call npm ci || goto error
    call npm run build || goto error
)
php artisan portfolio:setup --admin || goto error
echo Open http://127.0.0.1:8080 en laat dit venster open. Stop de server met Ctrl+C.
start "" /b powershell.exe -NoProfile -WindowStyle Hidden -Command "for ($i=0; $i -lt 20; $i++) { try { $null = Invoke-WebRequest -UseBasicParsing -Uri 'http://127.0.0.1:8080/up' -TimeoutSec 2; Start-Process 'http://127.0.0.1:8080/'; break } catch { Start-Sleep -Milliseconds 500 } }"
php artisan serve --host=127.0.0.1 --port=8080 --tries=1 --no-interaction
if errorlevel 1 goto error
exit /b 0

:error
echo De start is onderbroken. Kijk naar de melding hierboven.
pause
exit /b 1
