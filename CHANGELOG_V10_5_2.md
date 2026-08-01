# V10.5.2 — Admisión, carnets y QR

- Se reconstruyó la verificación pública con las columnas reales de la base de datos.
- Se permite verificar por `codigo` o por `id`.
- Se oculta parcialmente el DNI en la consulta pública.
- Se muestra carrera, estado, último puntaje y resultado disponible.
- Se corrigieron los enlaces antiguos de `carnets/verificar.php` y `consultas/verificar_qr.php`.
- La API QR ahora devuelve una URL pública absoluta y valida que el postulante exista.
- Los carnets usan `URL_PUBLICA_QR`, compatible con IP local, túnel HTTPS o hosting.
- Se añadió un script SQL idempotente para índices del módulo de admisión.
