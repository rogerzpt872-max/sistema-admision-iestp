# Sistema de Admisión IESTP Huancané

Sistema web para administrar el proceso de admisión del IESTP Huancané. Incluye autenticación, roles y permisos, postulantes, carreras, pagos, resultados, reportes, auditoría, configuración institucional, códigos QR y carnets.

## Tecnologías

- PHP 8 y PDO
- MariaDB/MySQL
- HTML5, CSS3 y JavaScript
- Bootstrap
- XAMPP y phpMyAdmin
- FPDF para documentos PDF

## Instalación

1. Copiar la carpeta `admision_iestp` en `C:\xampp\htdocs\`.
2. Iniciar Apache y MySQL desde XAMPP.
3. Abrir `http://localhost/phpmyadmin`.
4. Importar el archivo SQL final incluido en `database/` o `sql/`.
5. Verificar que `config/conexion.php` use la base de datos correcta.
6. Abrir `http://localhost/admision_iestp/`.

## Módulos principales

- Inicio de sesión, recuperación y cambio de contraseña.
- Roles y permisos por tipo de usuario.
- Gestión de postulantes y carreras.
- Registro de pagos y operaciones de caja.
- Registro, publicación y consulta de resultados.
- Reportes PDF y Excel.
- Carnets, códigos QR y verificación pública.
- Auditoría, respaldos y configuración institucional.

## Estructura

- `config/`: conexión y configuración base.
- `includes/`: componentes compartidos y seguridad.
- `usuarios/`, `roles/`: usuarios, roles y permisos.
- `postulantes/`, `carreras/`: proceso de admisión.
- `pagos/`, `caja/`: pagos y caja.
- `resultados/`: notas y resultados.
- `reportes_*`: exportaciones y reportes.
- `database/`, `sql/`: scripts de base de datos.
- `documentacion/`: documentación técnica.

## Seguridad

El sistema utiliza sesiones, consultas preparadas con PDO, control de acceso por roles y contraseñas con `password_hash()`/`password_verify()` en los módulos correspondientes. Antes de publicar el repositorio, no agregue claves API, contraseñas reales ni datos personales.

## Autor

Roy Z. — IESTP Huancané, 2026.
