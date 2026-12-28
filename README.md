# Control de Entregas (PWA)

Sistema web para registrar entregas de beneficios a socios y evitar entregas duplicadas.
Proyecto desarrollado como parte de mis prácticas preprofesionales.

## Funciones
- Ventanilla de entregas con control de saldo
- Búsqueda de socios
- Reportes por campaña y exportación a CSV

## Tecnologías
PHP, MariaDB/MySQL, JavaScript, Bootstrap.

## Instalación (XAMPP)
1. Copia la carpeta `control-entregas-pwa` en `htdocs`.
2. Crea la base `entregas_demo` e importa `database_demo.sql`.
3. Abre http://localhost/control-entregas-pwa/views/entregas/index.php

Los datos incluidos son ficticios. Prueba con SOC-00001 (pendiente), SOC-00002 (ya recogió) y SOC-00012 (inactivo).

## Pendiente
- Inicio de sesión y roles
- Evitar HTML sin escapar en las vistas
- No mostrar errores de la base de datos al usuario
