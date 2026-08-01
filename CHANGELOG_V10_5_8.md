# V10.5.8 — Dashboard Ejecutivo Profesional

## Cambios realizados

- Dashboard reconstruido con ocho indicadores en tiempo real.
- Gráficos interactivos con Chart.js para carreras, resultados, sexo y recaudación.
- Actualización automática cada 60 segundos sin recargar la página.
- Nuevo endpoint seguro `dashboard/datos.php` con respuesta JSON.
- Tabla de ocupación por carrera con postulantes, admitidos, vacantes y porcentaje.
- Paneles de últimos postulantes y últimos pagos.
- Accesos rápidos visibles según permisos del usuario.
- Diseño adaptable para computadora, tableta y celular.
- Consultas protegidas y compatibilidad cuando la tabla `pagos` no existe.
- Script SQL idempotente con índices para acelerar estadísticas.
