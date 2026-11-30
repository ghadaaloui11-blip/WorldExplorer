@echo off
setlocal

REM ---- Settings (change if needed) ----
set DB_HOST=localhost
set DB_PORT=5432
set DB_NAME=catalogue
set DB_USER=postgres
set /p DB_PASS=PostgreSQL password for user postgres: 

REM ---- Make libpq.dll / psql findable (adds any PostgreSQL bin folder that exists) ----
for %%V in (17 16 15 14 13) do (
  if exist "C:\Program Files\PostgreSQL\%%V\bin\psql.exe" set "PATH=%PATH%;C:\Program Files\PostgreSQL\%%V\bin"
)

REM ---- Create the database if it does not exist yet (errors are ignored) ----
set PGPASSWORD=%DB_PASS%
psql -h %DB_HOST% -p %DB_PORT% -U %DB_USER% -c "CREATE DATABASE %DB_NAME%;" 2>nul

REM ---- Use XAMPP's PHP with the local php.ini (PostgreSQL driver enabled) ----
set PHP_EXE=D:\xamp\php\php.exe

echo.
echo Checking PostgreSQL driver...
"%PHP_EXE%" -c "%~dp0php.ini" -m | findstr /i pgsql

echo.
echo Starting service on http://localhost:8002
"%PHP_EXE%" -c "%~dp0php.ini" -S 0.0.0.0:8002 -t "%~dp0." "%~dp0index.php"
