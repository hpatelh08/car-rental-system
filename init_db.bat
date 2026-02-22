@echo off
echo Initializing Car Rental Database...
echo.

"c:\xampp\mysql\bin\mysql.exe" -u root -e "DROP DATABASE IF EXISTS car_rental;"
echo Database dropped if existed.

"c:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE car_rental;"
echo Database created.

"c:\xampp\mysql\bin\mysql.exe" -u root car_rental < init_database.sql
echo Database schema and data imported.

echo.
echo Database initialization completed!
pause