@echo off
setlocal
if /i "%~1"=="--open-browser" goto :OPEN_BROWSER

title CineOps POS Bioskop - Instant Launcher
chcp 65001 >nul 2>&1

set "PROJECT_DIR=%~dp0"
if exist "%PROJECT_DIR%artisan" goto :DIR_OK
if exist "%PROJECT_DIR%bioskop-dashboard-irsyad\artisan" (
    set "PROJECT_DIR=%PROJECT_DIR%bioskop-dashboard-irsyad\"
    goto :DIR_OK
)
echo [ERROR] File "artisan" tidak ditemukan.
pause
exit /b 1

:DIR_OK
cd /d "%PROJECT_DIR%"

:: 1. Cari PHP secepat mungkin (cek lokasi umum dulu tanpa spawn berulang)
set "PHP_BIN="
if exist "C:\php\php.exe" set "PHP_BIN=C:\php\php.exe"
if not defined PHP_BIN if exist "C:\xamppnew\php\php.exe" set "PHP_BIN=C:\xamppnew\php\php.exe"
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN (
    for /f "delims=" %%I in ('where php 2^>nul') do if not defined PHP_BIN set "PHP_BIN=%%I"
)
if not defined PHP_BIN (
    echo [ERROR] PHP tidak ditemukan. Install PHP ^>= 8.2 / XAMPP terlebih dahulu.
    pause
    exit /b 1
)
for %%F in ("%PHP_BIN%") do set "PATH=%%~dpF;%PATH%"

:: 2. Cek vendor, .env, APP_KEY, dan aset Vite hanya bila belum ada
if not exist "vendor\autoload.php" (
    echo [SETUP] Menjalankan composer install...
    call composer install --no-interaction || goto :FAIL
)

if not exist ".env" (
    copy /Y ".env.example" ".env" >nul
)

findstr /R /C:"^APP_KEY=base64:." ".env" >nul 2>&1
if errorlevel 1 (
    "%PHP_BIN%" artisan key:generate --force --no-ansi || goto :FAIL
)

if not exist "public\build\manifest.json" (
    echo [SETUP] Membangun aset frontend Vite...
    where npm >nul 2>&1
    if not errorlevel 1 (
        if not exist "node_modules" call npm install
        call npm run build
    )
)

:: 3. Fast-Check MySQL + tabel ERD + cari port kosong dalam 1 eksekusi PHP (~40ms)
set "MYSQL_TRIED=0"

:CHECK_DB_AND_PORT
set "PORT=8000"
for /f "tokens=1,2 delims==" %%A in ('php.exe -r "$env=@file('.env',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[];$c=['DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_DATABASE'=>'project_bioskop','DB_USERNAME'=>'root','DB_PASSWORD'=>''];foreach($env as $l){$l=trim($l);if($l===''||$l[0]==='#')continue;$p=explode('=',$l,2);if(count($p)===2&&array_key_exists(trim($p[0]),$c))$c[trim($p[0])]=trim($p[1],' '.chr(34).chr(39));}$port=8000;foreach(range(8000,8020) as $p){$f=@fsockopen('127.0.0.1',$p,$e,$m,0.08);if($f){fclose($f);}else{$port=$p;break;}}echo 'PORT='.$port.PHP_EOL;try{$pdo=new PDO('mysql:host='.$c['DB_HOST'].';port='.$c['DB_PORT'],$c['DB_USERNAME'],$c['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db=str_replace('`','``',$c['DB_DATABASE']);$pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$db.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$pdo->exec('USE `'.$db.'`');$has=$pdo->query('SHOW TABLES LIKE '.chr(39).'movie'.chr(39))->fetch();if(!$has){echo 'DB=MIGRATE'.PHP_EOL;exit(0);}$cnt=(int)$pdo->query('SELECT COUNT(*) FROM movie')->fetchColumn();echo 'DB='.($cnt>0?'READY':'SEED').PHP_EOL;}catch(Throwable $e){echo 'DB=DOWN'.PHP_EOL;}"') do (
    if "%%A"=="PORT" set "PORT=%%B"
    if "%%A"=="DB" set "DB_STATE=%%B"
)

if "%DB_STATE%"=="READY" goto :LAUNCH
if "%DB_STATE%"=="MIGRATE" (
    echo [SETUP] Menjalankan migrasi ^& seeder awal...
    "%PHP_BIN%" artisan migrate --force --seed --no-ansi || goto :FAIL
    goto :LAUNCH
)
if "%DB_STATE%"=="SEED" (
    echo [SETUP] Mengisi data awal...
    "%PHP_BIN%" artisan db:seed --force --no-ansi || goto :FAIL
    goto :LAUNCH
)

:: Auto-start MySQL hanya bila sedang mati
if "%MYSQL_TRIED%"=="1" (
    echo [PERINGATAN] Nyalakan MySQL di XAMPP Control Panel lalu tekan tombol apa saja...
    pause >nul
    goto :CHECK_DB_AND_PORT
)
set "MYSQL_TRIED=1"
echo [INFO] Menyalakan MySQL otomatis...
if exist "C:\xamppnew\mysql\bin\mysqld.exe" (
    start "MySQL Bioskop" /MIN "C:\xamppnew\mysql\bin\mysqld.exe" --defaults-file="C:\xamppnew\mysql\bin\my.ini" --standalone
) else if exist "C:\xampp\mysql\bin\mysqld.exe" (
    start "MySQL Bioskop" /MIN "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
) else (
    net start MariaDB >nul 2>&1
    net start mysql >nul 2>&1
)
"%PHP_BIN%" -r "foreach(range(1,30) as $i){try{new PDO('mysql:host=127.0.0.1;port=3306','root','');exit(0);}catch(Throwable $e){usleep(250000);}}"
goto :CHECK_DB_AND_PORT

:LAUNCH
if /i "%~1"=="--check" (
    echo [OK] Instant Check lulus. DB: %DB_STATE% ^| Port: %PORT%
    exit /b 0
)

echo ============================================================
echo   CineOps POS Bioskop : http://127.0.0.1:%PORT%
echo   Kasir (Admin)       : kasir@cineops.id / password
echo   Pembeli             : budi@example.com / 081234567890
echo   Tekan Ctrl + C untuk menghentikan server.
echo ============================================================

start "" /MIN cmd /c call "%~f0" --open-browser %PORT% "%PHP_BIN%"
"%PHP_BIN%" artisan serve --host=127.0.0.1 --port=%PORT%
goto :EOF

:OPEN_BROWSER
set "TARGET_PORT=%~2"
set "PHP_BIN=%~3"
"%PHP_BIN%" -r "foreach(range(1,50) as $i){$f=@fsockopen('127.0.0.1',%TARGET_PORT%,$e,$m,0.1);if($f){fclose($f);exit(0);}usleep(100000);}"
start "" "http://127.0.0.1:%TARGET_PORT%"
exit /b 0

:FAIL
echo [ERROR] Gagal menjalankan CineOps POS.
pause
exit /b 1
