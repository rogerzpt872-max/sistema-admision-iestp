# V10.5.5 — Seguridad y optimización

- Los límites de sesión, intentos de login y bloqueo ahora se leen desde el panel de configuración.
- Se agregó `config/seguridad.php` como punto único para parámetros de seguridad.
- La duración configurada en minutos controla realmente la expiración por inactividad.
- El bloqueo de cuentas usa los valores actuales de `intentos_login` y `minutos_bloqueo`.
- La auditoría respeta el interruptor `auditoria_activa`.
- Se añadieron índices opcionales para autenticación y consultas de auditoría.
- Se mantuvieron valores predeterminados seguros cuando la tabla de configuración no está disponible.
- Versión actualizada a 10.5.5.
