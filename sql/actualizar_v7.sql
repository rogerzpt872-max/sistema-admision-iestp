-- Ejecutar una sola vez sobre bd_admision_iestp existente
USE bd_admision_iestp;

ALTER TABLE postulantes
    ADD COLUMN IF NOT EXISTS estado TINYINT(1) NOT NULL DEFAULT 1
    AFTER firma;

INSERT INTO permisos (codigo, nombre, descripcion) VALUES
('postulantes.buscar','Buscar postulantes','Permite buscar postulantes.'),
('carnets.ver','Ver carnets','Permite consultar carnets.'),
('consultas.nota','Consultar notas','Permite consultar notas por DNI.'),
('reportes.postulantes_pdf','PDF de postulantes','Permite generar el PDF de postulantes.'),
('reportes.postulantes_excel','Excel de postulantes','Permite generar el Excel de postulantes.'),
('reportes.resultados_pdf','PDF de resultados','Permite generar el PDF de resultados.'),
('reportes.resultados_excel','Excel de resultados','Permite generar el Excel de resultados.'),
('reportes.carreras_pdf','PDF de carreras','Permite generar el PDF de carreras.'),
('reportes.carreras_excel','Excel de carreras','Permite generar el Excel de carreras.')
ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), descripcion=VALUES(descripcion);

INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Docente' AND p.codigo IN (
'dashboard.ver','carreras.ver','postulantes.ver','postulantes.buscar','postulantes.crear','postulantes.editar','postulantes.carnet','carnets.ver','resultados.ver','resultados.crear','resultados.editar','consultas.nota','reportes.ver','reportes.postulantes_pdf','reportes.postulantes_excel','reportes.resultados_pdf','reportes.resultados_excel','reportes.carreras_pdf','reportes.carreras_excel');

INSERT IGNORE INTO rol_permisos (id_rol,id_permiso)
SELECT r.id_rol,p.id_permiso FROM roles r CROSS JOIN permisos p
WHERE r.nombre='Usuario' AND p.codigo IN (
'dashboard.ver','postulantes.ver','postulantes.buscar','carnets.ver','resultados.ver','consultas.nota');
