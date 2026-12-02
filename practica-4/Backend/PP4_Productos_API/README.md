# PP4_Productos_API | Apache XAMPP (basado en P03_seguridad)

Copie Backend completo a C:\xampp\htdocs. Inicie Apache en XAMPP. PHP 8.1 o superior.

Base: http://localhost/Backend/PP4_Productos_API/public/index.php

Consulta: http://localhost/Backend/PP4_Productos_API/public/index.php/categorias

Por defecto JSON. Para MySQL, iniciar MySQL en XAMPP e importar database/instalar.sql mediante phpMyAdmin. En config.php cambiar el valor por defecto de driver de json a mysql; revisar DSN, usuario y clave. La base se llama sc502_categorias_p03. No utilizar datos reales.
P03: admin / AdminClase2026! o consulta / ConsultaClase2026!. Tokens opacos de 60 minutos; el cliente mantiene el token en memoria. GET /categorias sin token devuelve 401.

La carpeta public admite solo conexiones locales; app, storage, database y config.php deben devolver 403 directamente. Apache debe permitir .htaccess (AllowOverride All). Si no devuelve 403, detenga Apache y corrija la configuracion antes de continuar. Origin: null solo para laboratorio local. No publicar en Internet. Para reiniciar JSON, detener Apache y borrar storage/categorias.json si existe; conservar seed.json.

## Practica programada 4 (productos)
Productos requiere MySQL: driver mysql por defecto en config.php. Importar database/instalar.sql (crea categorias y productos).
Rutas nuevas: GET/POST /productos y GET/PUT/DELETE /productos/{id}. No se puede eliminar una categoria con productos (409).
