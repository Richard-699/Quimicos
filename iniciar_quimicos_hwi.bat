@echo off
chcp 65001 > nul
title Sistema Químicos HWI - Haceb Whirlpool Industrial & UNIMINUTO
cls
echo ===============================================================================
echo            SISTEMA QUÍMICOS HWI · GESTIÓN AMBIENTAL E INVENTARIOS
echo                 Opción de Grado - Semillero IASOFT (UNIMINUTO)
echo ===============================================================================
echo.
echo [1/3] Verificando entorno de ejecución...

REM Verificar si Docker está disponible y corriendo
docker --version >nul 2>&1
if %ERRORLEVEL% equ 0 (
    echo [OK] Docker detectado. Verificando estado de contenedores...
    docker ps | findstr "hwi_apache_php" >nul 2>&1
    if %ERRORLEVEL% equ 0 (
        echo [OK] Los contenedores de Químicos HWI están en ejecución.
    ) else (
        echo [INFO] Iniciando contenedores Docker...
        if exist "..\..\docker-compose.yml" (
            docker compose -f "..\..\docker-compose.yml" up -d
        ) else if exist "docker-compose.yml" (
            docker compose up -d
        )
    )
    echo [2/3] Abriendo aplicativo web en el navegador predeterminado...
    timeout /t 2 >nul
    start http://localhost/Quimicos/
    echo [3/3] Aplicación lista en: http://localhost/Quimicos/
    echo.
    echo Para cerrar, presione cualquier tecla...
    pause >nul
    exit /b 0
)

REM Fallback si no hay Docker (XAMPP tradicional)
echo [INFO] Docker no detectado en PATH. Probando servidor web local...
start http://localhost/Quimicos/
echo.
echo ===============================================================================
echo Si el navegador no abre automáticamente, ingrese manualmente a:
echo http://localhost/Quimicos/
echo ===============================================================================
pause
