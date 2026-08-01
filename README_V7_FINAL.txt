ADMISIÓN IESTP v7 - VERSIÓN CONSOLIDADA

INSTALACIÓN LIMPIA
1. Copie la carpeta admision_iestp_v7_final como C:\xampp1\htdocs\admision_iestp
2. Cree o seleccione la base bd_admision_iestp en phpMyAdmin.
3. Importe sql/bd_admision_iestp.sql.
4. Abra http://localhost/admision_iestp/login.php

ACTUALIZACIÓN DE UNA BASE YA IMPORTADA
- Importe sql/actualizar_v7.sql.
- Cierre sesión y vuelva a iniciar para recargar los permisos.

CAMBIOS PRINCIPALES
- Login carga permisos desde rol_permisos.
- SQL corregido y alineado con el código.
- Se agregó postulantes.estado para eliminación lógica.
- Se agregaron permisos de consultas, carnets y reportes.
- Archivos antiguos redirigen a módulos canónicos.
- Se verificó la sintaxis de todos los PHP.

NOTA
La prueba final de Apache/MySQL debe realizarse en el XAMPP del usuario.
