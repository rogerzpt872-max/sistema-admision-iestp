SISTEMA DE ADMISIÓN IESTP HUANCANÉ - V5 ESTABLE

1. Copiar admision_iestp en C:\xampp\htdocs.
2. Importar sql/bd_admision_iestp.sql.
3. Revisar config/conexion.php.
4. Abrir crear_usuarios_iniciales.php una vez.
5. Eliminar crear_usuarios_iniciales.php.
6. Ingresar con admin/admin123.

ROLES:
Administrador: control total.
Docente: notas y resultados.
Usuario: consulta.
Operador: postulantes, carnets, PDF y Excel de postulantes.

RENIEC:
Modo demo por defecto en config/reniec.php. Para API real configure proveedor autorizado y token.

QR:
El carnet abre verificar.php?id=ID. Para escanear desde celular use la IP local de la PC o un dominio público.
