SISTEMA DE ADMISIÓN IESTP - V8 FINAL MEJORADA

INSTALACIÓN DESDE CERO
1. Copiar la carpeta admision_iestp a C:\xampp\htdocs\
2. Iniciar Apache y MySQL.
3. Importar sql/bd_admision_iestp.sql.
4. Importar sql/actualizar_modulos_pagos_configuracion.sql.
5. Importar sql/actualizacion_v8_completa.sql.
6. Importar sql/actualizacion_v8_final.sql.
7. Abrir http://localhost/admision_iestp/

ACTUALIZACIÓN CONSERVANDO DATOS
Importar solamente:
- sql/actualizacion_v8_completa.sql
- sql/actualizacion_v8_final.sql
Antes de actualizar, realizar una copia de seguridad desde phpMyAdmin.

FUNCIONES PRINCIPALES
- Roles y permisos por acción.
- Auditoría de operaciones.
- Bloqueo por intentos y expiración de sesión.
- Recuperación de contraseña con token de 30 minutos.
- Dashboard y panel exclusivo del Director.
- Caja con serie, numeración, comprobantes, cierre y arqueo.
- Portal del postulante, consulta de notas, carnet y constancias.
- Carnet con QR, código de barras, firma y estado de pago.
- Reportes filtrados por carrera, fecha, estado, sexo y edad.
- Exportación Excel, Word y vista imprimible para PDF.
- Modo oscuro persistente y adaptación responsive.
- Notificaciones periódicas desde la base de datos.

RENIEC
El sistema mantiene el modo de demostración y queda preparado con departamento,
provincia y distrito. La fotografía y datos oficiales requieren una API autorizada
y credenciales válidas; no se incluyen credenciales de terceros.
