@echo off
REM PHP syntax check for all theme files (PHP bundled with LocalWP).
set "PHP=%APPDATA%\Local\lightning-services\php-8.2.29+0\bin\win64\php.exe"
pushd "%~dp0mironebd"
for /r %%f in (*.php) do "%PHP%" -l "%%f" | findstr /v "No syntax errors"
popd
echo === LINT DONE (blank above = all clean) ===
