# Canal de Denuncias – PBS Honduras

Formulario web para presentar denuncias de forma confidencial o anónima.
Hecho en PHP (sin frameworks), MariaDB/MySQL, Bootstrap 5 y JavaScript.

## Estado

| Fase | Contenido | Estado |
|---|---|---|
| 1 | Formulario visual | ✅ |
| 2 | Validación en PHP, sesiones, CSRF, pantalla de revisión | ✅ |
| 3 | Pantalla de confirmación y consulta por correo/WhatsApp | ✅ |
| 4 | Base de datos, conexión y modelo | ✅ |
| 5 | Guardado real de denuncias y evidencias | ✅ |

## Instalación local (XAMPP)

1. Copiar la carpeta a `C:\xampp\htdocs\pbs-formularios`.
2. En phpMyAdmin → **Importar** → `database/schema.sql` (sin seleccionar ninguna base).
   Crea la base `pbs_formularios`, las tablas, el catálogo inicial y el usuario de la aplicación.
3. Copiar `config/database.example.php` como `config/database.php` y escribir la contraseña.
4. Abrir `http://localhost:8080/pbs-formularios/public/prueba-conexion.php`: todo debe salir en verde.
5. Abrir `http://localhost:8080/pbs-formularios/public/`.

Recomendado en `php.ini`: `post_max_size = 60M` (5 archivos de 10 MB).

## Estructura

```
app/          Controlador, modelo, vistas y arranque (privado)
config/       Configuración (privado; database.php no se sube)
database/     schema.sql (privado)
public/       Única carpeta accesible desde el navegador
storage/      Evidencias temporales y definitivas (privado; no se sube)
              evidencias/AAAA/DEN-AAAA-NNNN/  una carpeta por denuncia
```

## Seguridad

- Solo `public/` es accesible: el resto está bloqueado con `.htaccess`.
- Consultas preparadas (PDO), protección CSRF, escape de HTML y validación en el servidor.
- Las evidencias se revisan por su contenido real y se guardan con nombres aleatorios fuera de `public/`.
- En modo anónimo la base rechaza guardar datos personales.

## Revisar denuncias

**Panel de administración:** `http://localhost:8080/pbs-formularios/public/admin.php`

- La primera vez pide crear el administrador (solo desde la misma computadora y solo si no existe ninguno).
- Listado con resumen por estado, búsqueda (código, persona denunciada o lugar) y filtros por estado, identificación y categoría.
- Detalle de cada denuncia y evidencias para ver (PDF e imágenes) o descargar.
- Cambio de estado (Recibida, En revisión, Cerrada) desde el detalle, con confirmación. El comentario es obligatorio al cerrar o al reabrir una cerrada. Cada cambio queda en el historial (tabla `historial_estados`) con quién, cuándo y por qué.
- Sesión propia (`PBS_PANEL`), cierre por 15 min de inactividad y bloqueo de 15 min tras 5 intentos fallidos. Valores en `config/app.php` → `panel`.
- Requiere las tablas `administradores` e `historial_estados` (incluidas en `database/schema.sql`).

También se puede revisar en phpMyAdmin → `pbs_formularios` → `vista_denuncias`.
Los archivos de cada denuncia están en `storage/evidencias/AAAA/<código>/`.

## Antes de publicar

- Importar `database/limpiar_pruebas.sql` para borrar las denuncias de prueba y reiniciar la numeración.

- Cambiar `'modo_desarrollo' => false` en `config/app.php`.
- Borrar `public/prueba-conexion.php`.
- Usar una contraseña fuerte para el usuario de la base (también en `database/schema.sql`).
- Incorporar la Política de Privacidad oficial y aprobar categorías y límites con PBS.
