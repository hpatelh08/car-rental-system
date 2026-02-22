@echo off
echo Updating database schema...
echo.

cd /d "c:\xampp\htdocs\car rental system"
"c:\xampp\php\php.exe" "c:\xampp\htdocs\car rental system\add_state_column.php"

echo.
echo Press any key to continue...
pause >nul