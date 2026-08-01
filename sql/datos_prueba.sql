USE bd_admision_iestp;

/* =========================================================
   CONFIGURACIÓN PARA LAS PRUEBAS
========================================================= */

UPDATE configuracion
SET puntaje_aprobatorio = 55.00,
    periodo_admision = '2026'
WHERE id_configuracion = 1;


/* =========================================================
   20 POSTULANTES DE PRUEBA
========================================================= */

INSERT INTO postulantes
(
    codigo_postulante,
    dni,
    apellido_paterno,
    apellido_materno,
    nombres,
    fecha_nacimiento,
    sexo,
    correo,
    celular,
    direccion,
    id_carrera,
    foto,
    estado_postulacion
)
VALUES
(
    'ADM-2026-000001',
    '70000001',
    'QUISPE',
    'MAMANI',
    'JUAN CARLOS',
    '2004-03-12',
    'M',
    'juan.qusipe@gmail.com',
    '987654301',
    'Huancané - Puno',
    1,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000002',
    '70000002',
    'CONDORI',
    'FLORES',
    'MARÍA ELENA',
    '2004-05-21',
    'F',
    'maria.condori@gmail.com',
    '987654302',
    'Huancané - Puno',
    1,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000003',
    '70000003',
    'MAMANI',
    'HUANCA',
    'LUIS ALBERTO',
    '2003-08-09',
    'M',
    'luis.mamani@gmail.com',
    '987654303',
    'Juliaca - Puno',
    1,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000004',
    '70000004',
    'APAZA',
    'CHURA',
    'ROSA ISABEL',
    '2005-01-18',
    'F',
    'rosa.apaza@gmail.com',
    '987654304',
    'Taraco - Puno',
    1,
    NULL,
    'NO ADMITIDO'
),
(
    'ADM-2026-000005',
    '70000005',
    'FLORES',
    'QUISPE',
    'PEDRO MIGUEL',
    '2004-10-05',
    'M',
    'pedro.flores@gmail.com',
    '987654305',
    'Vilquechico - Puno',
    1,
    NULL,
    'EVALUADO'
),

(
    'ADM-2026-000006',
    '70000006',
    'HUANCA',
    'MAMANI',
    'ANA LUCÍA',
    '2003-12-14',
    'F',
    'ana.huanca@gmail.com',
    '987654306',
    'Huancané - Puno',
    2,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000007',
    '70000007',
    'RAMOS',
    'CONDORI',
    'JOSÉ MANUEL',
    '2004-07-07',
    'M',
    'jose.ramos@gmail.com',
    '987654307',
    'Juliaca - Puno',
    2,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000008',
    '70000008',
    'CHURA',
    'FLORES',
    'MILAGROS ANDREA',
    '2005-04-02',
    'F',
    'milagros.chura@gmail.com',
    '987654308',
    'Moho - Puno',
    2,
    NULL,
    'NO ADMITIDO'
),
(
    'ADM-2026-000009',
    '70000009',
    'SUCASACA',
    'APAZA',
    'DIEGO ARMANDO',
    '2004-02-23',
    'M',
    'diego.sucasaca@gmail.com',
    '987654309',
    'Huancané - Puno',
    2,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000010',
    '70000010',
    'MAMANI',
    'CALLA',
    'KATHERINE SOFÍA',
    '2003-09-16',
    'F',
    'katherine.mamani@gmail.com',
    '987654310',
    'Juliaca - Puno',
    2,
    NULL,
    'EVALUADO'
),

(
    'ADM-2026-000011',
    '70000011',
    'QUISPE',
    'CCOPA',
    'EDWIN RENATO',
    '2004-06-30',
    'M',
    'edwin.quispe@gmail.com',
    '987654311',
    'Huancané - Puno',
    3,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000012',
    '70000012',
    'TORRES',
    'MAMANI',
    'LUCERO ESTEFANY',
    '2005-11-11',
    'F',
    'lucero.torres@gmail.com',
    '987654312',
    'Puno - Puno',
    3,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000013',
    '70000013',
    'VILCA',
    'CONDORI',
    'FRANKLIN JESÚS',
    '2003-05-08',
    'M',
    'franklin.vilca@gmail.com',
    '987654313',
    'Taraco - Puno',
    3,
    NULL,
    'NO ADMITIDO'
),
(
    'ADM-2026-000014',
    '70000014',
    'CCAMA',
    'QUISPE',
    'PAOLA ANDREA',
    '2004-01-26',
    'F',
    'paola.ccama@gmail.com',
    '987654314',
    'Huancané - Puno',
    3,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000015',
    '70000015',
    'MAMANI',
    'FLORES',
    'RICHARD ALEXIS',
    '2005-03-17',
    'M',
    'richard.mamani@gmail.com',
    '987654315',
    'Juliaca - Puno',
    3,
    NULL,
    'NO ADMITIDO'
),

(
    'ADM-2026-000016',
    '70000016',
    'CONDORI',
    'HUARACHI',
    'YESSICA MARIBEL',
    '2004-08-04',
    'F',
    'yessica.condori@gmail.com',
    '987654316',
    'Huancané - Puno',
    4,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000017',
    '70000017',
    'APAZA',
    'MAMANI',
    'CARLOS ENRIQUE',
    '2003-02-19',
    'M',
    'carlos.apaza@gmail.com',
    '987654317',
    'Moho - Puno',
    4,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000018',
    '70000018',
    'FLORES',
    'QUISPE',
    'DIANA CAROLINA',
    '2005-07-25',
    'F',
    'diana.flores@gmail.com',
    '987654318',
    'Taraco - Puno',
    4,
    NULL,
    'NO ADMITIDO'
),
(
    'ADM-2026-000019',
    '70000019',
    'HUANCA',
    'CHAMBI',
    'MIGUEL ÁNGEL',
    '2004-04-13',
    'M',
    'miguel.huanca@gmail.com',
    '987654319',
    'Huancané - Puno',
    4,
    NULL,
    'EVALUADO'
),
(
    'ADM-2026-000020',
    '70000020',
    'RAMOS',
    'CALLA',
    'CLAUDIA PATRICIA',
    '2003-10-29',
    'F',
    'claudia.ramos@gmail.com',
    '987654320',
    'Juliaca - Puno',
    4,
    NULL,
    'NO ADMITIDO'
);


/* =========================================================
   20 RESULTADOS DE EXAMEN
========================================================= */

INSERT INTO examenes
(
    id_postulante,
    puntaje,
    resultado,
    fecha_examen,
    observaciones
)
VALUES
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000001'),
    96.50,
    'APROBADO',
    '2026-07-10',
    'Excelente rendimiento.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000002'),
    88.40,
    'APROBADO',
    '2026-07-10',
    'Buen rendimiento.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000003'),
    75.20,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000004'),
    49.80,
    'DESAPROBADO',
    '2026-07-10',
    'No alcanzó el puntaje mínimo.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000005'),
    68.60,
    'APROBADO',
    '2026-07-10',
    NULL
),

(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000006'),
    94.30,
    'APROBADO',
    '2026-07-10',
    'Excelente rendimiento.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000007'),
    86.70,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000008'),
    52.10,
    'DESAPROBADO',
    '2026-07-10',
    'No alcanzó el puntaje mínimo.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000009'),
    79.90,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000010'),
    72.40,
    'APROBADO',
    '2026-07-10',
    NULL
),

(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000011'),
    91.80,
    'APROBADO',
    '2026-07-10',
    'Excelente rendimiento.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000012'),
    83.50,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000013'),
    44.60,
    'DESAPROBADO',
    '2026-07-10',
    'No alcanzó el puntaje mínimo.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000014'),
    77.30,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000015'),
    50.90,
    'DESAPROBADO',
    '2026-07-10',
    'No alcanzó el puntaje mínimo.'
),

(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000016'),
    93.10,
    'APROBADO',
    '2026-07-10',
    'Excelente rendimiento.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000017'),
    81.60,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000018'),
    48.20,
    'DESAPROBADO',
    '2026-07-10',
    'No alcanzó el puntaje mínimo.'
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000019'),
    70.50,
    'APROBADO',
    '2026-07-10',
    NULL
),
(
    (SELECT id_postulante FROM postulantes WHERE dni = '70000020'),
    53.40,
    'DESAPROBADO',
    '2026-07-10',
    'No alcanzó el puntaje mínimo.'
);


/* =========================================================
   ACTUALIZAR ESTADOS SEGÚN EL RESULTADO
========================================================= */

UPDATE postulantes p
INNER JOIN examenes e
    ON p.id_postulante = e.id_postulante
SET p.estado_postulacion =
    CASE
        WHEN e.resultado = 'APROBADO'
            THEN 'EVALUADO'
        WHEN e.resultado = 'DESAPROBADO'
            THEN 'NO ADMITIDO'
        ELSE 'REGISTRADO'
    END;