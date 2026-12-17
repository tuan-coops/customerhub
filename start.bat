@echo off
setlocal EnableExtensions DisableDelayedExpansion
title EduCare CRM

set "EDUCARE_ROOT=%~dp0"
for %%I in ("%EDUCARE_ROOT%..\educare-runtime") do set "EDUCARE_RUNTIME=%%~fI"
set "EDUCARE_CONFIG=%EDUCARE_RUNTIME%\config.bat"
set "EDUCARE_URL=http://127.0.0.1:8000/consultation.php"

if not exist "%EDUCARE_CONFIG%" goto :not_setup
if not exist "%EDUCARE_RUNTIME%\drive.txt" goto :not_setup
set /p EDUCARE_DRIVE=<"%EDUCARE_RUNTIME%\drive.txt"
call :map_runtime_drive
if errorlevel 1 goto :fail

set "EDUCARE_PHP=%EDUCARE_DRIVE%\php\php.exe"
set "EDUCARE_PHP_INI=%EDUCARE_DRIVE%\php\php.ini"
if not exist "%EDUCARE_RUNTIME%\mysql-bin.txt" goto :not_setup
set /p EDUCARE_MYSQL_BIN=<"%EDUCARE_RUNTIME%\mysql-bin.txt"
set "EDUCARE_MYSQL=%EDUCARE_MYSQL_BIN%\mysql.exe"
set "EDUCARE_MYSQLD=%EDUCARE_MYSQL_BIN%\mysqld.exe"
set "EDUCARE_MYSQL_INI=%EDUCARE_DRIVE%\mysql.ini"
set "EDUCARE_CLIENT_INI=%EDUCARE_DRIVE%\mysql-client.ini"
if not exist "%EDUCARE_PHP%" goto :not_setup
if not exist "%EDUCARE_PHP_INI%" goto :not_setup
if not exist "%EDUCARE_MYSQLD%" goto :not_setup
if not exist "%EDUCARE_CLIENT_INI%" goto :not_setup
if not exist "%EDUCARE_ROOT%assets\vendor\bootstrap.min.css" goto :not_setup
if not exist "%EDUCARE_ROOT%assets\vendor\bootstrap.bundle.min.js" goto :not_setup
if not exist "%EDUCARE_ROOT%assets\vendor\bootstrap-icons.min.css" goto :not_setup
if not exist "%EDUCARE_ROOT%assets\vendor\fonts\bootstrap-icons.woff2" goto :not_setup
"%EDUCARE_MYSQLD%" --version | findstr /c:"Ver 8.0." >nul
if errorlevel 1 (
    echo [ERROR] MySQL Server 8.0 is required. Run setup.bat again.
    goto :fail
)
call "%EDUCARE_CONFIG%"

"%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --execute="SELECT 1" >nul 2>&1
if errorlevel 1 (
    powershell.exe -NoProfile -Command "if (Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue) { exit 1 }"
    if errorlevel 1 (
        echo [ERROR] Port 3307 is occupied by another service.
        goto :fail
    )
    echo [INFO] Starting MySQL 8.0...
    powershell.exe -NoProfile -Command "Start-Process -FilePath $env:EDUCARE_MYSQLD -ArgumentList ('--defaults-file='+$env:EDUCARE_MYSQL_INI) -WorkingDirectory $env:EDUCARE_DRIVE -WindowStyle Hidden"
    if errorlevel 1 goto :fail
    call :wait_for_mysql
    if errorlevel 1 goto :fail
)

"%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --batch --skip-column-names --execute="SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='educare_crm' AND table_name IN ('users','customers','interactions','followups','customer_activities')" > "%EDUCARE_DRIVE%\table-count.txt"
if errorlevel 1 goto :fail
set /p EDUCARE_TABLE_COUNT=<"%EDUCARE_DRIVE%\table-count.txt"
if not "%EDUCARE_TABLE_COUNT%"=="5" (
    echo [ERROR] Database is missing or incomplete. Run setup.bat again.
    goto :fail
)

rem Check the page before reusing port 8000.
powershell.exe -NoProfile -Command "try { $r=Invoke-WebRequest -UseBasicParsing -Uri $env:EDUCARE_URL -TimeoutSec 2; if ($r.StatusCode -ne 200 -or $r.Content -notmatch 'EduCare') { exit 1 } } catch { exit 1 }" >nul 2>&1
if errorlevel 1 (
    powershell.exe -NoProfile -Command "if (Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue) { exit 1 }"
    if errorlevel 1 (
        echo [ERROR] Port 8000 is occupied by another application.
        goto :fail
    )
    echo [INFO] Starting PHP 8.3...
    powershell.exe -NoProfile -Command "Start-Process -FilePath $env:EDUCARE_PHP -ArgumentList @('-c',($env:EDUCARE_PHP_INI),'-S','127.0.0.1:8000','-t',([char]34 + $env:EDUCARE_ROOT + [char]34)) -WorkingDirectory $env:EDUCARE_DRIVE -WindowStyle Hidden"
    if errorlevel 1 goto :fail
    call :wait_for_php
    if errorlevel 1 goto :fail
)

echo [OK] EduCare CRM is ready at %EDUCARE_URL%
start "" "%EDUCARE_URL%"
exit /b 0

:map_runtime_drive
if not defined EDUCARE_DRIVE goto :not_setup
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
exit /b 0

:wait_for_mysql
for /l %%I in (1,1,30) do (
    "%EDUCARE_MYSQL%" --defaults-extra-file="%EDUCARE_CLIENT_INI%" --execute="SELECT 1" >nul 2>&1
    if not errorlevel 1 exit /b 0
    timeout /t 1 /nobreak >nul
)
echo [ERROR] MySQL did not become ready. Check educare-runtime\mysql-error.log.
exit /b 1

:wait_for_php
for /l %%I in (1,1,15) do (
    powershell.exe -NoProfile -Command "try { $r=Invoke-WebRequest -UseBasicParsing -Uri $env:EDUCARE_URL -TimeoutSec 2; if ($r.StatusCode -ne 200 -or $r.Content -notmatch 'EduCare') { exit 1 } } catch { exit 1 }" >nul 2>&1
    if not errorlevel 1 exit /b 0
    timeout /t 1 /nobreak >nul
)
echo [ERROR] PHP did not respond on port 8000.
exit /b 1

:not_setup
echo [ERROR] Setup has not completed. Double-click setup.bat first.
goto :fail

:fail
pause
exit /b 1
