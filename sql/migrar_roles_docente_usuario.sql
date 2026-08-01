USE bd_admision_iestp;

START TRANSACTION;

UPDATE roles
SET nombre = 'Docente',
    descripcion = 'Puede registrar y editar postulantes y resultados, generar carnets y reportes.'
WHERE nombre = 'Usuario';

UPDATE roles
SET nombre = 'Usuario',
    descripcion = 'Acceso de consulta sin modificar información.'
WHERE nombre = 'Cliente';

COMMIT;
