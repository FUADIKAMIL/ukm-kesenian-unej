@echo off
setlocal
cd /d "%~dp0"
if exist "%~dp0..\.ukm-tools\php.ini" set "PHPRC=%~dp0..\.ukm-tools"
if exist "D:\Applications\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" set "PATH=D:\Applications\laragon\bin\php\php-8.3.30-Win32-vs16-x64;%PATH%"
if "%~1"=="" (
    php artisan serve --host=127.0.0.1 --port=3000 --no-reload
) else (
    php artisan %*
)
