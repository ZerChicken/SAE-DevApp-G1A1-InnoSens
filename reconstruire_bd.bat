@echo off
cd /d "%~dp0mariadb"

for /r %%f in (mysql.exe) do if exist "%%f" set "MYSQL=%%f"

"%MYSQL%" -u root -proot --default-character-set=utf8mb4 -e "SOURCE ../ChartePHP_InnoSens/sql/scriptCreationBDInnoSens.sql; SOURCE ../ChartePHP_InnoSens/sql/scriptInsertionsBDInnoSens.sql;"

echo Base de donnees initialisee.
pause