@echo off
title Фортуняшки - PHP Сервер
echo ========================================
echo    Фортуняшки - Печенье с предсказаниями
echo ========================================
echo.
echo Запуск сервера...
echo Сайт будет доступен по адресу:
echo http://localhost:8000
echo.
echo Для остановки закройте это окно или нажмите Ctrl+C
echo ========================================
cd /d C:\xampp\htdocs\fortunyashki
C:\xampp\php\php.exe -S localhost:8000
pause