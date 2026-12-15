@echo off
setlocal
if /i "%~1"=="--open-browser" goto :OPEN_BROWSER

title Bioskop ^& F^&B Dashboard - Launcher Otomatis
chcp 65001 >nul 2>&1

echo ============================================================
echo   BIOSKOP ^& F^&B - LAUNCHER OTOMATIS (1-KLIK LANGSUNG TAMPIL)
echo ============================================================
echo.

:: 1. Pastikan berada di folder proyek Laravel (berisi file artisan)
set "PROJECT_DIR=%~dp0"
if exist "%PROJECT_DIR%artisan" goto :DIR_OK
if exist "%PROJECT_DIR%bioskop-dashboard-irsyad\artisan" (
    set "PROJECT_DIR=%PROJECT_DIR%bioskop-dashboard-irsyad\"
    goto :DIR_OK
)
echo [ERROR] File "artisan" tidak ditemukan.
echo Pastikan file .bat ini berada di folder proyek Laravel.
goto :FAIL

:DIR_OK
cd /d "%PROJECT_DIR%"

:: 2. Cari PHP >= 8.2 dengan ekstensi pdo_mysql (PATH, C:\xamppnew, C:\xampp, C:\php, Laragon)
set "PHP_BIN="
for /f "delims=" %%I in ('where php 2^>nul') do call :TRY_PHP "%%I"
call :TRY_PHP "C:\xamppnew\php\php.exe"
call :TRY_PHP "C:\xampp\php\php.exe"
call :TRY_PHP "C:\php\php.exe"
for /d %%D in ("C:\laragon\bin\php\php-*") do call :TRY_PHP "%%D\php.exe"

if not defined PHP_BIN (
    echo [ERROR] PHP ^>= 8.2 dengan ekstensi pdo_mysql tidak ditemukan.
    echo Silakan install XAMPP terbaru ^(PHP ^>= 8.2^) terlebih dahulu.
    goto :FAIL
)

echo [OK] PHP siap: "%PHP_BIN%"
for %%F in ("%PHP_BIN%") do set "PATH=%%~dpF;%PATH%"

:: 3. Install dependensi Composer jika folder vendor belum ada
if exist "vendor\autoload.php" (
    echo [OK] Dependensi vendor sudah tersedia.
    goto :VENDOR_OK
)

echo [INFO] Folder vendor belum ada. Menjalankan composer install...
set "COMPOSER_BIN="
set "COMPOSER_PHAR="
for /f "delims=" %%I in ('where composer 2^>nul') do (
    if not defined COMPOSER_BIN set "COMPOSER_BIN=%%I"
    if not defined COMPOSER_PHAR if exist "%%~dpIcomposer.phar" set "COMPOSER_PHAR=%%~dpIcomposer.phar"
)
if not defined COMPOSER_PHAR if exist "composer.phar" set "COMPOSER_PHAR=%PROJECT_DIR%composer.phar"
if not defined COMPOSER_PHAR if exist "C:\php\composer.phar" set "COMPOSER_PHAR=C:\php\composer.phar"
if not defined COMPOSER_PHAR if exist "C:\ProgramData\ComposerSetup\bin\composer.phar" set "COMPOSER_PHAR=C:\ProgramData\ComposerSetup\bin\composer.phar"

set "PHP_ZIP_OPT="
"%PHP_BIN%" -m 2>nul | findstr /I /X "zip" >nul
if errorlevel 1 (
    "%PHP_BIN%" -d extension=zip -m 2>nul | findstr /I /X "zip" >nul
    if not errorlevel 1 set "PHP_ZIP_OPT=-d extension=zip"
)

if defined COMPOSER_PHAR goto :RUN_COMPOSER_PHAR
if defined COMPOSER_BIN goto :RUN_COMPOSER_BIN

echo [ERROR] Composer tidak ditemukan dan folder vendor belum tersedia.
echo Install Composer di https://getcomposer.org/ atau sertakan folder vendor di ZIP.
goto :FAIL

:RUN_COMPOSER_PHAR
"%PHP_BIN%" %PHP_ZIP_OPT% "%COMPOSER_PHAR%" install --no-interaction
if errorlevel 1 goto :COMPOSER_FAIL
echo [OK] Composer install selesai.
goto :VENDOR_OK

:RUN_COMPOSER_BIN
call "%COMPOSER_BIN%" install --no-interaction
if errorlevel 1 goto :COMPOSER_FAIL
echo [OK] Composer install selesai.
goto :VENDOR_OK

:COMPOSER_FAIL
echo [ERROR] Gagal menjalankan composer install. Pastikan internet aktif lalu coba lagi.
goto :FAIL

:VENDOR_OK

:: 4. Buat .env dari .env.example jika belum ada & generate APP_KEY jika kosong
if exist ".env" (
    echo [OK] File .env sudah tersedia.
    goto :ENV_OK
)

if not exist ".env.example" (
    echo [ERROR] File .env maupun .env.example tidak ditemukan.
    goto :FAIL
)
copy /Y ".env.example" ".env" >nul
echo [OK] File .env dibuat otomatis dari .env.example.

:ENV_OK
findstr /R /C:"^APP_KEY=base64:." ".env" >nul 2>&1
if not errorlevel 1 (
    echo [OK] APP_KEY sudah terpasang.
    goto :KEY_OK
)

echo [INFO] Membuat APP_KEY...
"%PHP_BIN%" artisan key:generate --force --no-ansi
if errorlevel 1 (
    echo [ERROR] Gagal menjalankan php artisan key:generate.
    goto :FAIL
)

:KEY_OK

:: 5. Cek MySQL; jika belum menyala, nyalakan otomatis (C:\xamppnew / C:\xampp / Laragon / Service)
set "MYSQL_TRIED_START=0"

:INIT_DB
"%PHP_BIN%" -r "$env=@file('.env',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[];$c=['DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_DATABASE'=>'project_bioskop','DB_USERNAME'=>'root','DB_PASSWORD'=>''];foreach($env as $l){$l=trim($l);if($l===''||$l[0]==='#')continue;$p=explode('=',$l,2);if(count($p)===2&&array_key_exists(trim($p[0]),$c))$c[trim($p[0])]=trim($p[1],' '.chr(34).chr(39));}try{$pdo=new PDO('mysql:host='.$c['DB_HOST'].';port='.$c['DB_PORT'],$c['DB_USERNAME'],$c['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db=str_replace('`','``',$c['DB_DATABASE']);$pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$db.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');try{$pdo->exec('SET GLOBAL event_scheduler = ON');}catch(Throwable $e){}echo '[OK] MySQL aktif, event_scheduler ON & database '.$c['DB_DATABASE'].' siap.'.PHP_EOL;exit(0);}catch(Throwable $e){exit(1);}"
if not errorlevel 1 goto :DB_READY

if "%MYSQL_TRIED_START%"=="1" goto :MYSQL_MANUAL
set "MYSQL_TRIED_START=1"
echo [INFO] MySQL belum aktif. Menyalakan MySQL secara otomatis...

set "MYSQLD_BIN="
set "MYSQL_INI="
call :TRY_MYSQLD "C:\xamppnew\mysql\bin\mysqld.exe" "C:\xamppnew\mysql\bin\my.ini"
call :TRY_MYSQLD "C:\xampp\mysql\bin\mysqld.exe" "C:\xampp\mysql\bin\my.ini"
for /d %%D in ("C:\laragon\bin\mysql\mysql-*") do call :TRY_MYSQLD "%%D\bin\mysqld.exe" "%%D\my.ini"

if defined MYSQLD_BIN goto :START_MYSQLD

net start mysql >nul 2>&1
net start MariaDB >nul 2>&1
net start MySQL80 >nul 2>&1
goto :WAIT_MYSQL

:START_MYSQLD
echo [INFO] Menjalankan MySQL: "%MYSQLD_BIN%"
if defined MYSQL_INI (
    start "MySQL Bioskop" /MIN "%MYSQLD_BIN%" --defaults-file="%MYSQL_INI%" --standalone
) else (
    start "MySQL Bioskop" /MIN "%MYSQLD_BIN%" --standalone
)

:WAIT_MYSQL
echo [INFO] Menunggu layanan MySQL siap menerima koneksi...
"%PHP_BIN%" -r "$env=@file('.env',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[];$c=['DB_HOST'=>'127.0.0.1','DB_PORT'=>'3306','DB_USERNAME'=>'root','DB_PASSWORD'=>''];foreach($env as $l){$l=trim($l);if($l===''||$l[0]==='#')continue;$p=explode('=',$l,2);if(count($p)===2&&array_key_exists(trim($p[0]),$c))$c[trim($p[0])]=trim($p[1],' '.chr(34).chr(39));}foreach(range(1,40) as $i){try{new PDO('mysql:host='.$c['DB_HOST'].';port='.$c['DB_PORT'],$c['DB_USERNAME'],$c['DB_PASSWORD']);exit(0);}catch(Throwable $e){usleep(500000);}}exit(1);"
if not errorlevel 1 goto :INIT_DB

:MYSQL_MANUAL
echo.
echo [PERINGATAN] MySQL gagal dinyalakan otomatis.
echo Silakan nyalakan MySQL di XAMPP Control Panel ^(C:\xamppnew atau C:\xampp^) / Laragon,
echo lalu tekan tombol apa saja untuk melanjutkan...
echo.
pause
goto :INIT_DB

:DB_READY

:: 6. Cek aset frontend Vite (public\build\manifest.json)
if not exist "public\build\manifest.json" (
    echo [INFO] Aset Vite belum dibangun. Menjalankan npm run build...
    where npm >nul 2>&1
    if not errorlevel 1 (
        if not exist "node_modules" call npm install
        call npm run build
    ) else (
        echo [PERINGATAN] npm tidak ditemukan; pastikan folder public\build sudah tersedia.
    )
)

:: 7. Jalankan seluruh Laravel migration + auto-seed bila tenant masih kosong
echo [INFO] Menjalankan seluruh Laravel migration...
"%PHP_BIN%" artisan migrate --force --no-ansi
if errorlevel 1 (
    echo [ERROR] Gagal menjalankan php artisan migrate.
    goto :FAIL
)
"%PHP_BIN%" -r "require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (Illuminate\Support\Facades\DB::table('movie')->count() === 0) { exit(2); }"
if errorlevel 2 (
    echo [INFO] Database tenant masih kosong. Menjalankan DatabaseSeeder...
    "%PHP_BIN%" artisan db:seed --force --no-ansi
)
echo [OK] Database ^& seeder siap.

:: 7. Bersihkan cache Laravel
echo [INFO] Membersihkan cache konfigurasi...
"%PHP_BIN%" artisan optimize:clear --no-ansi >nul 2>&1

:: 8. Cari port kosong mulai dari 8000 sampai 8020
set "PORT=8000"
for /f "delims=" %%P in ('php.exe -r "foreach(range(8000,8020) as $p){$f=@fsockopen('127.0.0.1',$p,$e,$m,0.15);if($f){fclose($f);}else{echo $p;exit(0);}}echo 8000;"') do set "PORT=%%P"

if /i "%~1"=="--check" (
    echo [CHECK] Semua pengecekan, auto-MySQL ^& migration selesai. Port siap pakai: %PORT%
    exit /b 0
)

echo.
echo ============================================================
echo   CineOps POS SaaS Bioskop : http://127.0.0.1:%PORT%
echo   Login Kasir (Admin)      : kasir@cineops.id / password
echo   Login Pembeli            : budi@example.com / 081234567890
echo   MySQL Kasir (Admin)      : mysql -u kasir_bioskop -pKasirPass123! project_bioskop
echo   MySQL Pembeli            : mysql -u pembeli_bioskop -pPembeliPass123! project_bioskop
echo   Scheduler Seat-Lock TTL  : Aktif di latar belakang
echo   Tekan Ctrl + C untuk menghentikan server.
echo ============================================================
echo.

:: 9. Jalankan Laravel Scheduler di background untuk auto-expire seat locks
start "CineOps Scheduler" /MIN "%PHP_BIN%" artisan schedule:work

:: 10. Buka browser otomatis segera setelah server Laravel merespons di port terpilih
start "" /MIN cmd /c call "%~f0" --open-browser %PORT%

:: 10. Jalankan server Laravel
"%PHP_BIN%" artisan serve --host=127.0.0.1 --port=%PORT%
if errorlevel 1 goto :FAIL
goto :EOF

:OPEN_BROWSER
set "TARGET_PORT=%~2"
if not defined TARGET_PORT set "TARGET_PORT=8000"
set "PHP_BIN="
for /f "delims=" %%I in ('where php 2^>nul') do call :TRY_PHP "%%I"
call :TRY_PHP "C:\xamppnew\php\php.exe"
call :TRY_PHP "C:\xampp\php\php.exe"
call :TRY_PHP "C:\php\php.exe"
for /d %%D in ("C:\laragon\bin\php\php-*") do call :TRY_PHP "%%D\php.exe"
if defined PHP_BIN (
    "%PHP_BIN%" -r "foreach(range(1,60) as $i){$f=@fsockopen('127.0.0.1',%TARGET_PORT%,$e,$m,0.2);if($f){fclose($f);usleep(300000);exit(0);}usleep(250000);}exit(1);"
) else (
    timeout /t 3 /nobreak >nul
)
start "" "http://127.0.0.1:%TARGET_PORT%"
exit /b 0

:TRY_PHP
if defined PHP_BIN exit /b 0
if not exist "%~1" exit /b 0
"%~1" -r "exit(version_compare(PHP_VERSION,'8.2.0','>=') && extension_loaded('pdo_mysql') ? 0 : 1);" >nul 2>&1
if not errorlevel 1 set "PHP_BIN=%~1"
exit /b 0

:TRY_MYSQLD
if defined MYSQLD_BIN exit /b 0
if not exist "%~1" exit /b 0
set "MYSQLD_BIN=%~1"
if exist "%~2" set "MYSQL_INI=%~2"
exit /b 0

:FAIL
echo.
echo ============================================================
echo   Aplikasi gagal dijalankan. Lihat pesan error di atas.
echo ============================================================
pause
exit /b 1
