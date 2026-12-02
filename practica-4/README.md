# Práctica programada 4 | SC-502 Ambiente Web Cliente/Servidor
**Integración MVC y JavaScript: CRUD de productos**
Estudiante: Jeremy Acuña Murillo

Se partió de **P03_seguridad** (ejemplo MVC de la semana 12) conservando la autenticación Bearer, los roles
y el CRUD de categorías. Se agregó la entidad **productos** (modelo, controlador, rutas, tabla MySQL y cliente JavaScript).
El cliente usa **jQuery AJAX** (`ajax/index.html`); también se dejó funcionando la variante Fetch (`fetch/index.html`).

## Contenido del ZIP
```
Backend/PP4_Productos_API/              Backend PHP MVC (API REST)
  app/models/Producto.php               NUEVO: acceso a datos con PDO y consultas preparadas
  app/controllers/ProductoController.php NUEVO: validación, códigos HTTP y vista JSON
  app/models/Categoria.php              Ajuste: 409 al eliminar una categoría con productos
  public/index.php                      Ajuste: rutas /productos y /productos/{id}
  config.php                            Ajuste: driver mysql por defecto
  database/instalar.sql                 Script de instalación (categorias + productos)
Frontend/                               Cliente local (se abre con doble clic)
  index.html                            Inicio: elegir jQuery AJAX o Fetch
  PP4_Productos_Cliente/ajax/index.html Cliente jQuery AJAX (categorías + productos)
  PP4_Productos_Cliente/assets/app.js   Lógica de la interfaz (ampliada con productos)
```

## Instalación (XAMPP en Windows)
1. Copiar la carpeta `Backend` a `C:\xampp\htdocs` (contiene la carpeta `PP4_Productos_API`).
2. En XAMPP Control Panel iniciar **Apache** y **MySQL**. PHP 8.1 o superior.
3. Abrir phpMyAdmin (http://localhost/phpmyadmin) → pestaña **Importar** → seleccionar
   `Backend/PP4_Productos_API/database/instalar.sql` → Continuar.
   Crea la base `sc502_categorias_p03` con las tablas `categorias` y `productos` y datos de prueba.
4. Revisar `config.php`: driver `mysql`, usuario `root` y clave vacía (valores por defecto de XAMPP).
5. Abrir `Frontend/index.html` con doble clic y elegir **jQuery AJAX**.

## URL y puertos
- Apache: puerto 80. MySQL/MariaDB: puerto 3306.
- URL base de la API: `http://localhost/Backend/PP4_Productos_API/public/index.php`
- Si Apache usa otro puerto o carpeta, cambiar `Frontend/PP4_Productos_Cliente/assets/config.js`.
- CORS: se conserva la lista de orígenes autorizados (`origins` en `config.php`). `Origin: null` solo para el laboratorio local.

## Datos de prueba
| Usuario | Contraseña | Permisos |
|---|---|---|
| admin | AdminClase2026! | Lectura y escritura |
| consulta | ConsultaClase2026! | Solo lectura |

Cuentas de laboratorio del ejemplo docente; no son credenciales reales.
Categorías: Papeleria, Tecnologia, Limpieza. Productos: 5 registros de ejemplo.

## API de productos (requiere `Authorization: Bearer TOKEN`)
| Método | Recurso | Resultado |
|---|---|---|
| GET | /productos | 200: listado (incluye el nombre de la categoría) |
| GET | /productos/{id} | 200: detalle · 404 si no existe |
| POST | /productos | 201: creado · 422 datos inválidos |
| PUT | /productos/{id} | 200: actualizado · 404 · 422 |
| DELETE | /productos/{id} | 204: eliminado, sin cuerpo · 404 |
| DELETE | /categorias/{id} | 409 si la categoría tiene productos asociados |

Cuerpo JSON de ejemplo: `{"nombre":"Engrapadora","precio":4500.50,"existencias":10,"categoria_id":1}`

Validaciones en el servidor: nombre obligatorio (1-100 caracteres); precio numérico, no negativo y con
máximo dos decimales; existencias entero no negativo; categoría obligatoria y existente.
El rol `consulta` recibe 403 en POST, PUT y DELETE aunque llame a la API directamente.

## Pruebas realizadas
| Prueba | Resultado |
|---|---|
| Crear y consultar | El producto aparece en el listado con su categoría (201 / 200). |
| Editar y eliminar | Los cambios se reflejan sin recargar la página (200 / 204). |
| Persistencia | Al recargar e iniciar sesión de nuevo, los datos permanecen en MySQL. |
| Datos inválidos | Precio -1, existencias 2.5, precio 1.234 o categoría 99 → 422 con mensaje. |
| Integridad | Eliminar "Papeleria" con productos → 409 "la categoria tiene productos asociados". |
| Seguridad (P03) | Con `consulta` no se muestran los formularios y la API responde 403 al escribir. |
| Salida segura | Los datos se insertan con `textContent`, nunca con `innerHTML`. |

## Repositorio
Enlace de GitHub: _(agregar en los comentarios de la entrega)_
