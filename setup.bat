@echo off
setlocal EnableExtensions DisableDelayedExpansion
title EduCare CRM - Setup

rem Run once on Windows x64. Runtime and database data live beside this project.
set "EDUCARE_ROOT=%~dp0"
for %%I in ("%EDUCARE_ROOT%..\educare-runtime") do set "EDUCARE_RUNTIME=%%~fI"
set "EDUCARE_CONFIG=%EDUCARE_RUNTIME%\config.bat"
set "EDUCARE_DB_PORT=3307"

echo EduCare CRM setup
echo.
if not exist "%EDUCARE_ROOT%database\educare_crm.sql" (
    echo [ERROR] Missing database\educare_crm.sql. Copy the complete project folder.
    goto :fail
)
if /i not "%PROCESSOR_ARCHITECTURE%"=="AMD64" if /i not "%PROCESSOR_ARCHITEW6432%"=="AMD64" (
    echo [ERROR] This setup requires 64-bit Windows on an x64 processor.
    goto :fail
)
where powershell.exe >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Windows PowerShell is required.
    goto :fail
)
if not exist "%EDUCARE_RUNTIME%" mkdir "%EDUCARE_RUNTIME%"
if errorlevel 1 goto :fail
call :map_runtime_drive
if errorlevel 1 goto :fail

set "EDUCARE_PHP=%EDUCARE_DRIVE%\php\php.exe"
set "EDUCARE_PHP_INI=%EDUCARE_DRIVE%\php\php.ini"
set "EDUCARE_MYSQL_INI=%EDUCARE_DRIVE%\mysql.ini"
set "EDUCARE_CLIENT_INI=%EDUCARE_DRIVE%\mysql-client.ini"
set "EDUCARE_DATA=%EDUCARE_DRIVE%\data"

if not exist "%WINDIR%\System32\vcruntime140_1.dll" (
    echo [INFO] Installing Microsoft Visual C++ runtime...
    call :download "https://aka.ms/vs/17/release/vc_redist.x64.exe" "%EDUCARE_RUNTIME%\vc_redist.x64.exe"
    if errorlevel 1 goto :fail
    call :install_vc
    if errorlevel 1 goto :fail
    if not exist "%WINDIR%\System32\vcruntime140_1.dll" (
        echo [ERROR] Visual C++ runtime is still missing. Run setup.bat as Administrator.
        goto :fail
    )
)

if not exist "%EDUCARE_PHP%" (
    echo [INFO] Downloading PHP 8.3.37...
    call :download "https://downloads.php.net/~windows/releases/archives/php-8.3.37-Win32-vs16-x64.zip" "%EDUCARE_RUNTIME%\php.zip"
    if errorlevel 1 goto :fail
    powershell.exe -NoProfile -Command "Add-Type -AssemblyName System.IO.Compression.FileSystem; $dest=Join-Path $env:EDUCARE_RUNTIME 'php'; if (Test-Path -LiteralPath $dest) { Remove-Item -LiteralPath $dest -Recurse -Force }; [IO.Compression.ZipFile]::ExtractToDirectory($env:EDUCARE_DOWNLOAD_PATH,$dest)"
    if errorlevel 1 goto :fail
)
if not exist "%EDUCARE_PHP%" (
    echo [ERROR] PHP extraction failed.
    goto :fail
)
powershell.exe -NoProfile -Command "$lines=@(('extension_dir='+$env:EDUCARE_DRIVE+'/php/ext'),'extension=pdo_mysql','extension=mbstring','date.timezone=Asia/Ho_Chi_Minh'); [IO.File]::WriteAllText($env:EDUCARE_PHP_INI,($lines -join [Environment]::NewLine),(New-Object System.Text.UTF8Encoding($false)))"
if errorlevel 1 goto :fail
"%EDUCARE_PHP%" -c "%EDUCARE_PHP_INI%" -r "exit(PHP_VERSION_ID >= 80300 && extension_loaded('pdo_mysql') && extension_loaded('mbstring') ? 0 : 1);"
if errorlevel 1 (
    echo [ERROR] PHP or required extensions could not start.
    goto :fail
)

call :detect_mysql_80
if errorlevel 1 goto :fail
if not defined EDUCARE_MYSQL_BIN (
    echo [INFO] Downloading MySQL Server 8.0.43. This file is about 244 MB...
    call :download "https://cdn.mysql.com/archives/mysql-8.0/mysql-8.0.43-winx64.zip" "%EDUCARE_RUNTIME%\mysql.zip"
    if errorlevel 1 goto :fail
    powershell.exe -NoProfile -Command "Add-Type -AssemblyName System.IO.Compression.FileSystem; $dest=Join-Path $env:EDUCARE_RUNTIME 'mysql'; if (Test-Path -LiteralPath $dest) { Remove-Item -LiteralPath $dest -Recurse -Force }; [IO.Compression.ZipFile]::ExtractToDirectory($env:EDUCARE_DOWNLOAD_PATH,$dest)"
    if errorlevel 1 goto :fail
    set "EDUCARE_MYSQL_BIN=%EDUCARE_DRIVE%\mysql\mysql-8.0.43-winx64\bin"
)
set "EDUCARE_MYSQL=%EDUCARE_MYSQL_BIN%\mysql.exe"
set "EDUCARE_MYSQLD=%EDUCARE_MYSQL_BIN%\mysqld.exe"
if not exist "%EDUCARE_MYSQLD%" (
    echo [ERROR] MySQL extraction failed.
    goto :fail
)
"%EDUCARE_MYSQLD%" --version | findstr /c:"Ver 8.0." >nul
if errorlevel 1 (
    echo [ERROR] MySQL Server 8.0 could not start.
    goto :fail
)
> "%EDUCARE_RUNTIME%\mysql-bin.txt" echo %EDUCARE_MYSQL_BIN%

rem The mapped drive gives PHP and MySQL an ASCII path on Windows.
powershell.exe -NoProfile -Command "$d=$env:EDUCARE_DRIVE; $base=[IO.Path]::GetDirectoryName($env:EDUCARE_MYSQL_BIN).Replace('\','/'); $lines=@('[mysqld]',('basedir='+[char]34+$base+[char]34),('datadir='+$d+'/data'),'port=3307','bind-address=127.0.0.1','mysqlx=0','character-set-server=utf8mb4',('log-error='+$d+'/mysql-error.log')); [IO.File]::WriteAllText($env:EDUCARE_MYSQL_INI,($lines -join [Environment]::NewLine),(New-Object System.Text.UTF8Encoding($false)))"
if errorlevel 1 goto :fail

if exist "%EDUCARE_CONFIG%" goto :configured_mysql
call :initialize_mysql
if errorlevel 1 goto :fail
goto :mysql_ready

:configured_mysql
call "%EDUCARE_CONFIG%"
if not defined EDUCARE_DB_PASS (
    echo [ERROR] Database configuration is incomplete.
    goto :fail
)
if not exist "%EDUCARE_CLIENT_INI%" (
    echo [ERROR] Database client configuration is missing.
    goto :fail
)
call :start_mysql_with_password
if errorlevel 1 goto :fail

:mysql_ready
"%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --batch --skip-column-names --execute="SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='educare_crm'" > "%EDUCARE_DRIVE%\schema-count.txt"
if errorlevel 1 goto :fail
set /p EDUCARE_SCHEMA_COUNT=<"%EDUCARE_DRIVE%\schema-count.txt"
if "%EDUCARE_SCHEMA_COUNT%"=="0" (
    > "%EDUCARE_DRIVE%\database-created-by-setup.txt" echo educare_crm
    call :import_database
    if errorlevel 1 goto :fail
) else (
    echo [INFO] Database already exists. Checking its tables...
)
call :verify_database
if errorlevel 1 goto :fail
if exist "%EDUCARE_DRIVE%\database-created-by-setup.txt" (
    call :seed_demo
    if errorlevel 1 goto :fail
)
call :prepare_web_assets
if errorlevel 1 goto :fail
echo.
echo [OK] Setup complete. Double-click start.bat to run EduCare CRM.
pause
exit /b 0

:download
set "EDUCARE_DOWNLOAD_URL=%~1"
set "EDUCARE_DOWNLOAD_PATH=%~2"
powershell.exe -NoProfile -Command "$ProgressPreference='SilentlyContinue'; [Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; Invoke-WebRequest -Uri $env:EDUCARE_DOWNLOAD_URL -OutFile $env:EDUCARE_DOWNLOAD_PATH -ErrorAction Stop"
if errorlevel 1 echo [ERROR] Download failed: %EDUCARE_DOWNLOAD_URL%
exit /b %errorlevel%

:prepare_web_assets
echo [INFO] Preparing Bootstrap and icons for local use...
if not exist "%EDUCARE_ROOT%assets\vendor\fonts" mkdir "%EDUCARE_ROOT%assets\vendor\fonts"
if errorlevel 1 exit /b 1
call :ensure_asset "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" "%EDUCARE_ROOT%assets\vendor\bootstrap.min.css"
if errorlevel 1 exit /b 1
call :ensure_asset "https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" "%EDUCARE_ROOT%assets\vendor\bootstrap.bundle.min.js"
if errorlevel 1 exit /b 1
call :ensure_asset "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" "%EDUCARE_ROOT%assets\vendor\bootstrap-icons.min.css"
if errorlevel 1 exit /b 1
call :ensure_asset "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2" "%EDUCARE_ROOT%assets\vendor\fonts\bootstrap-icons.woff2"
if errorlevel 1 exit /b 1
call :ensure_asset "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff" "%EDUCARE_ROOT%assets\vendor\fonts\bootstrap-icons.woff"
exit /b 0

:ensure_asset
if exist "%~2" exit /b 0
call :download "%~1" "%~2"
if errorlevel 1 exit /b 1
if not exist "%~2" exit /b 1
exit /b 0

:detect_mysql_80
if exist "%EDUCARE_RUNTIME%\mysql-bin.txt" set /p EDUCARE_MYSQL_BIN=<"%EDUCARE_RUNTIME%\mysql-bin.txt"
if defined EDUCARE_MYSQL_BIN if exist "%EDUCARE_MYSQL_BIN%\mysqld.exe" (
    "%EDUCARE_MYSQL_BIN%\mysqld.exe" --version | findstr /c:"Ver 8.0." >nul
    if not errorlevel 1 exit /b 0
)
set "EDUCARE_MYSQL_BIN="
call :try_mysql_bin "C:\Program Files\MySQL\MySQL Server 8.0\bin"
if defined EDUCARE_MYSQL_BIN exit /b 0
call :try_mysql_bin "D:\Program Files\MySQL\MySQL Server 8.0\bin"
if defined EDUCARE_MYSQL_BIN exit /b 0
call :try_mysql_bin "%EDUCARE_DRIVE%\mysql\mysql-8.0.43-winx64\bin"
exit /b 0

:try_mysql_bin
if not exist "%~1\mysqld.exe" exit /b 0
if not exist "%~1\mysql.exe" exit /b 0
"%~1\mysqld.exe" --version | findstr /c:"Ver 8.0." >nul
if not errorlevel 1 set "EDUCARE_MYSQL_BIN=%~1"
exit /b 0

:install_vc
"%EDUCARE_RUNTIME%\vc_redist.x64.exe" /install /quiet /norestart
if "%errorlevel%"=="0" exit /b 0
if "%errorlevel%"=="3010" exit /b 0
echo [ERROR] Visual C++ runtime installation failed. Run setup.bat as Administrator.
exit /b 1

:map_runtime_drive
if not exist "%EDUCARE_RUNTIME%\install-id.txt" (
    powershell.exe -NoProfile -Command "[IO.File]::WriteAllText(($env:EDUCARE_RUNTIME+'\install-id.txt'),[Guid]::NewGuid().ToString('N'))"
    if errorlevel 1 exit /b 1
)
if exist "%EDUCARE_RUNTIME%\drive.txt" set /p EDUCARE_DRIVE=<"%EDUCARE_RUNTIME%\drive.txt"
if not defined EDUCARE_DRIVE (
    for %%D in (Z Y X W V U T S R Q) do if not defined EDUCARE_DRIVE if not exist "%%D:\" set "EDUCARE_DRIVE=%%D:"
)
if not defined EDUCARE_DRIVE (
    echo [ERROR] No free drive letter is available for the runtime.
    exit /b 1
)
if exist "%EDUCARE_DRIVE%\" (
    if not exist "%EDUCARE_DRIVE%\install-id.txt" (
        echo [ERROR] %EDUCARE_DRIVE% is occupied by another drive.
        exit /b 1
    )
    fc /b "%EDUCARE_RUNTIME%\install-id.txt" "%EDUCARE_DRIVE%\install-id.txt" >nul
    if errorlevel 1 (
        echo [ERROR] %EDUCARE_DRIVE% belongs to another project.
        exit /b 1
    )
) else (
    subst.exe "%EDUCARE_DRIVE%" "%EDUCARE_RUNTIME%"
    if errorlevel 1 exit /b 1
)
> "%EDUCARE_RUNTIME%\drive.txt" echo %EDUCARE_DRIVE%
exit /b 0

:initialize_mysql
rem Empty root password exists only while the new data directory is initialized.
powershell.exe -NoProfile -Command "if (Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue) { exit 1 }"
if errorlevel 1 (
    echo [ERROR] Port 3307 is already in use. Close the other service and retry.
    exit /b 1
)
if not exist "%EDUCARE_DATA%\auto.cnf" (
    echo [INFO] Initializing MySQL 8.0 data directory...
    if not exist "%EDUCARE_DATA%" mkdir "%EDUCARE_DATA%"
    "%EDUCARE_MYSQLD%" --defaults-file="%EDUCARE_MYSQL_INI%" --initialize-insecure --console
    if errorlevel 1 exit /b 1
)
powershell.exe -NoProfile -Command "Start-Process -FilePath $env:EDUCARE_MYSQLD -ArgumentList ('--defaults-file='+$env:EDUCARE_MYSQL_INI) -WorkingDirectory $env:EDUCARE_DRIVE -WindowStyle Hidden"
if errorlevel 1 exit /b 1
call :wait_for_empty_root
if errorlevel 1 exit /b 1
for /f "delims=" %%P in ('powershell.exe -NoProfile -Command "$bytes=New-Object byte[] 24; [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes); [BitConverter]::ToString($bytes).Replace('-','').ToLowerInvariant()"') do set "EDUCARE_DB_PASS=%%P"
if not defined EDUCARE_DB_PASS exit /b 1
echo [INFO] Setting a local MySQL password...
"%EDUCARE_MYSQL%" --protocol=TCP --host=127.0.0.1 --port=3307 --user=root --execute="ALTER USER 'root'@'localhost' IDENTIFIED BY '%EDUCARE_DB_PASS%';"
if errorlevel 1 exit /b 1
set "EDUCARE_DB_USER=root"
powershell.exe -NoProfile -Command "$q=[char]34; @('@echo off',('set '+$q+'EDUCARE_DB_USER=root'+$q),('set '+$q+'EDUCARE_DB_PASS='+$env:EDUCARE_DB_PASS+$q),('set '+$q+'EDUCARE_DB_PORT=3307'+$q)) | Set-Content -LiteralPath $env:EDUCARE_CONFIG -Encoding ASCII; @('[client]','user=root',('password='+$env:EDUCARE_DB_PASS),'host=127.0.0.1','port=3307','protocol=tcp','default-character-set=utf8mb4') | Set-Content -LiteralPath $env:EDUCARE_CLIENT_INI -Encoding ASCII"
if errorlevel 1 exit /b 1
exit /b 0

:wait_for_empty_root
for /l %%I in (1,1,30) do (
    "%EDUCARE_MYSQL%" --protocol=TCP --host=127.0.0.1 --port=3307 --user=root --execute="SELECT 1" >nul 2>&1
    if not errorlevel 1 exit /b 0
    timeout /t 1 /nobreak >nul
)
echo [ERROR] MySQL did not become ready. Check educare-runtime\mysql-error.log.
exit /b 1

:start_mysql_with_password
"%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --execute="SELECT 1" >nul 2>&1
if not errorlevel 1 exit /b 0
powershell.exe -NoProfile -Command "if (Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue) { exit 1 }"
if errorlevel 1 (
    echo [ERROR] Port 3307 is occupied by another service.
    exit /b 1
)
powershell.exe -NoProfile -Command "Start-Process -FilePath $env:EDUCARE_MYSQLD -ArgumentList ('--defaults-file='+$env:EDUCARE_MYSQL_INI) -WorkingDirectory $env:EDUCARE_DRIVE -WindowStyle Hidden"
if errorlevel 1 exit /b 1
for /l %%I in (1,1,30) do (
    "%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --execute="SELECT 1" >nul 2>&1
    if not errorlevel 1 exit /b 0
    timeout /t 1 /nobreak >nul
)
echo [ERROR] MySQL did not become ready. Check educare-runtime\mysql-error.log.
exit /b 1

:import_database
echo [INFO] Creating database and tables...
pushd "%EDUCARE_ROOT%"
"%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --default-character-set=utf8mb4 < "database\educare_crm.sql"
set "EDUCARE_IMPORT_RESULT=%errorlevel%"
popd
exit /b %EDUCARE_IMPORT_RESULT%

:seed_demo
echo [INFO] Checking demo data...
pushd "%EDUCARE_ROOT%"
"%EDUCARE_PHP%" -c "%EDUCARE_PHP_INI%" "database\seed_demo_data.php"
set "EDUCARE_SEED_RESULT=%errorlevel%"
popd
exit /b %EDUCARE_SEED_RESULT%

:verify_database
"%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --batch --skip-column-names --execute="SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='educare_crm' AND table_name IN ('users','customers','interactions','followups','customer_activities')" > "%EDUCARE_DRIVE%\table-count.txt"
if errorlevel 1 exit /b 1
set /p EDUCARE_TABLE_COUNT=<"%EDUCARE_DRIVE%\table-count.txt"
if not "%EDUCARE_TABLE_COUNT%"=="5" (
    echo [ERROR] Database educare_crm exists but is incomplete.
    echo [ERROR] Inspect it manually. Setup will not delete its data.
    exit /b 1
)
echo [OK] MySQL 8.0 and educare_crm are ready.
exit /b 0

:fail
echo.
echo [ERROR] Setup stopped. Fix the message above and run setup.bat again.
pause
exit /b 1
