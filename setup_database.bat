@echo off
echo Setting up CarkCom Database...
echo.

REM Check if MySQL is available
mysql --version >nul 2>&1
if errorlevel 1 (
    echo MySQL is not running or not in PATH
    echo Please start MySQL/XAMPP and try again
    pause
    exit /b 1
)

echo Creating database...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS carkcom CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo Importing schema...
mysql -u root carkcom < "database\schema.sql"

echo.
echo Database setup complete!
echo.
echo Default admin credentials:
echo Username: admin
echo Password: password
echo.
pause
