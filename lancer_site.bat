@echo off
start "MariaDB" cmd /k "cd /d mariadb && start-server.bat"
start "PHP" cmd /k "cd /d ChartePHP_InnoSens && php -S localhost:8000"
start "" "http://localhost:8000/index.php"