# Canal de Denuncias - PBS Honduras

Aplicación web para presentar denuncias de forma confidencial o anónima. El personal autorizado puede revisar los casos, consultar evidencias y registrar cambios de estado desde un panel privado.

Desarrollada en PHP sin frameworks, MariaDB/MySQL, Bootstrap 5 y JavaScript.

## Estado

| Fase | Contenido | Estado |
|---|---|---|
| 1 | Formulario, selección de categoría y tipo de denuncia | Implementada |
| 2 | Validación en PHP, sesiones, protección CSRF y revisión | Implementada |
| 3 | Confirmación con código y enlaces de contacto por correo y WhatsApp | Implementada |
| 4 | Conexión mediante PDO, tablas y catálogo inicial | Implementada |
| 5 | Registro de denuncias y almacenamiento de evidencias | Implementada |

El proyecto también incluye el panel administrativo, la gestión de usuarios por rol y los historiales de cambios. Antes de publicar queda pendiente validar con PBS la política de privacidad, los canales de contacto, las categorías y los límites del formulario.

## Instalación local (XAMPP)

### 1. Preparar el entorno

1. Copia la carpeta completa en `C:\xampp\htdocs\pbs-formularios`. Comprueba que exista `public\index.php` dentro de ella y que se hayan copiado los archivos ocultos `.htaccess`.
2. Abre el panel de XAMPP e inicia **Apache** y **MySQL**. Apache sirve las páginas PHP y el segundo servicio administra la base de datos.
3. Revisa el puerto de Apache. Los enlaces de esta guía usan **8080**. Si usas el puerto 80, elimina `:8080` de cada dirección. El puerto de la base se configura por separado.
4. Utiliza PHP 8.1 o superior y comprueba que estén habilitadas las extensiones `pdo_mysql`, `fileinfo` y `mbstring`. Se utilizan para conectar con la base, identificar archivos y medir textos con caracteres acentuados.

En XAMPP, abre **Config → PHP (php.ini)** desde la fila de Apache. Busca las siguientes directivas y ajusta sus valores si son inferiores a los recomendados.

```ini
upload_max_filesize = 10M
post_max_size = 60M
max_file_uploads = 5
```

El formulario acepta hasta cinco archivos de 10 MB cada uno. El límite de 60 MB deja espacio para los demás campos de la solicitud. Guarda los cambios y reinicia Apache. Si modificas los límites de la aplicación, revisa también estos valores.

### 2. Crear la base de datos

1. Entra en [phpMyAdmin](http://localhost:8080/phpmyadmin/) con una cuenta que pueda crear bases, usuarios y permisos.
2. Desde la página principal, sin seleccionar una base, abre **Importar**.
3. Selecciona [database/schema.sql](database/schema.sql) y pulsa **Importar** o **Continuar**, según la versión.
4. Abre `pbs_formularios` y verifica que aparezcan las ocho tablas y la vista `vista_denuncias`. Comprueba que `categorias` y `tipos_denuncia` tengan registros.

El script crea también el usuario de conexión de la aplicación. La primera cuenta del panel se crea después, desde el navegador.

**Si ya existe una instalación anterior a los roles**, haz una copia de seguridad e importa [database/actualizar_roles.sql](database/actualizar_roles.sql). Si todavía no hay un superadministrador, el script asigna ese rol a la cuenta más antigua. Verifica a quién pertenece antes de habilitar el acceso. Las instalaciones nuevas ya incluyen los roles.

### 3. Configurar la conexión

Copia [config/database.example.php](config/database.example.php) como `config/database.php` si aún no existe. Si ya tienes una configuración local, conserva el archivo y revisa sus valores.

| Parámetro | Qué colocar |
|---|---|
| `host` | Dirección del servidor de base de datos, por ejemplo `127.0.0.1`. |
| `puerto` | Puerto de MySQL/MariaDB indicado en XAMPP, habitualmente `3306`. |
| `base` | `pbs_formularios`. |
| `usuario` | Cuenta de la aplicación creada por el esquema, por defecto `pbs2026`. |
| `contrasena` | Contraseña vigente de esa cuenta en el servidor. |
| `charset` | `utf8mb4` para almacenar correctamente tildes y otros caracteres. |

Guarda el archivo localmente. Está excluido de Git para evitar que se publiquen las credenciales.

### 4. Comprobar la instalación

Abre [Prueba de conexión](http://localhost:8080/pbs-formularios/public/prueba-conexion.php) con `modo_desarrollo` activado en [config/app.php](config/app.php). La pantalla muestra el resultado de cada comprobación.

| Si falla esta comprobación | Qué revisar |
|---|---|
| Versión de PHP, PDO MySQL o Fileinfo | Confirma qué archivo `php.ini` usa Apache y reinicia el servicio tras editarlo. |
| Conexión | Verifica que MySQL esté iniciado y compara los datos de conexión con los del servidor. |
| Tablas, vista o catálogo | Revisa el resultado de la importación y que la aplicación apunte a la base correcta. |
| Permisos de la cuenta | Comprueba los permisos asignados por el esquema al usuario de la aplicación. |
| Escritura en las carpetas | Confirma que existan `storage/temporal/` y `storage/evidencias/` y que Apache pueda escribir en ambas. |

La página también muestra la versión del servidor, el usuario conectado y las horas de PHP y de la base. La zona horaria configurada es `America/Tegucigalpa`.

Aunque todos los indicadores estén en verde, comprueba por separado el acceso al panel. La prueba revisa las tablas del formulario y la vista, pero no verifica `administradores`, `historial_estados` ni `historial_usuarios`.

## Pantallas del formulario

### 1. Presentar una denuncia

Abre el [formulario público](http://localhost:8080/pbs-formularios/public/). La pantalla explica la confidencialidad, el seguimiento y el uso responsable del canal.

1. **Selecciona la modalidad.** En una denuncia confidencial debes escribir nombre, apellidos, correo y teléfono. El correo debe ser válido y el teléfono debe contener al menos siete dígitos. En una denuncia anónima se omiten estos campos y el servidor descarta sus valores.
2. **Elige la categoría y el tipo.** Al seleccionar una categoría se actualizan los tipos disponibles. Si cambias de categoría, revisa de nuevo el tipo antes de continuar.
3. **Describe el incidente.** Indica el lugar, la persona denunciada y los hechos. La fecha es opcional y no puede ser futura. El lugar y la persona admiten hasta 200 caracteres cada uno y la descripción hasta 5,000.
4. **Agrega evidencias si las tienes.** Se admiten PDF, JPG, JPEG, PNG, DOC y DOCX. Revisa los nombres de los archivos y retira los que hayas seleccionado por error. Si buscas mantener el anonimato, evita incluir datos que te identifiquen en el relato o en los documentos.
5. Pulsa **Siguiente**. PHP valida los campos y los adjuntos. Si aparece un error, corrige el dato señalado y vuelve a continuar.

### 2. Revisar y enviar

La pantalla de revisión muestra el resumen de los datos y los archivos seleccionados. Usa **Editar** en la sección correspondiente para corregir información. Al volver, comprueba que los adjuntos sean los esperados.

En este punto la denuncia sigue siendo un borrador. Los datos se conservan en la sesión y los archivos permanecen en `storage/temporal/`. El plazo configurado para los borradores es de una hora.

Pulsa **Enviar denuncia** para registrar el caso. El sistema genera un código consecutivo por año, guarda los datos y organiza las evidencias en la carpeta del caso.

### 3. Confirmación y seguimiento

Guarda el código que aparece en pantalla antes de pulsar **Finalizar**. Por ejemplo, `DEN-2026-0001` identifica la primera denuncia numerada de 2026. Los enlaces de correo y WhatsApp permiten contactar a PBS con el código para consultar el estado. La consulta requiere enviar el mensaje desde la aplicación de correo o WhatsApp.

## Estructura

| Carpeta | Contenido |
|---|---|
| `app/` | Arranque, conexión, funciones auxiliares, controladores, modelos y vistas. |
| `config/` | Opciones generales y credenciales locales de conexión. |
| `database/` | Esquema inicial, actualización de roles y limpieza de pruebas. |
| `public/` | Puntos de entrada del navegador, estilos, JavaScript y logotipo. |
| `storage/` | Archivos temporales y evidencias definitivas, fuera del directorio público. |

### Cómo se procesa una solicitud

Al pulsar **Siguiente**, el navegador envía el formulario a `public/index.php?accion=revisar`. El controlador comprueba los datos y prepara el borrador. La acción `revision` muestra el resumen. Al confirmar, la acción `enviar` utiliza el modelo para registrar el caso y después se muestra la confirmación. Esta separación permite corregir el formulario antes de generar un código.

### Entradas y configuración

| Archivo | Función |
|---|---|
| [public/index.php](public/index.php) | Dirige las acciones del formulario, edición, revisión, envío, confirmación y finalización. |
| [public/admin.php](public/admin.php) | Recibe las solicitudes del panel y las dirige al controlador administrativo. |
| [public/prueba-conexion.php](public/prueba-conexion.php) | Ejecuta el diagnóstico temporal del entorno local. |
| [app/bootstrap.php](app/bootstrap.php) | Prepara la configuración, la zona horaria, el manejo de errores y la sesión. |
| [app/Database.php](app/Database.php) | Abre la conexión PDO que utilizan los modelos. |
| [app/helpers.php](app/helpers.php) | Reúne funciones para cargar vistas, redirigir, gestionar mensajes, validar tokens, escapar HTML y preparar enlaces de contacto. |
| [config/app.php](config/app.php) | Centraliza contactos, sesiones, reglas del panel, formatos de archivo, rutas y límites de texto. |

### Controladores y modelos

Los controladores deciden qué acción ejecutar y qué pantalla mostrar. Los modelos contienen las consultas y operaciones sobre la base de datos.

| Archivo | Responsabilidad |
|---|---|
| [DenunciaController.php](app/controllers/DenunciaController.php) | Carga el catálogo, valida los campos, conserva el borrador, procesa los adjuntos y coordina el envío. |
| [AdminController.php](app/controllers/AdminController.php) | Controla el acceso, comprueba permisos y atiende las solicitudes de casos, evidencias, usuarios y contraseñas. |
| [Denuncia.php](app/models/Denuncia.php) | Consulta categorías y tipos, obtiene el siguiente número anual y registra la denuncia y sus evidencias. |
| [Administrador.php](app/models/Administrador.php) | Busca cuentas, crea la cuenta inicial y registra intentos de acceso e ingresos. |
| [ConsultaDenuncias.php](app/models/ConsultaDenuncias.php) | Obtiene los totales, el listado filtrado, el detalle y los datos de las evidencias. |
| [GestionDenuncias.php](app/models/GestionDenuncias.php) | Actualiza el estado del caso y registra y consulta su historial. |
| [GestionUsuarios.php](app/models/GestionUsuarios.php) | Administra cuentas, roles, activación, contraseñas temporales e historial de usuarios. |

### Vistas y recursos visuales

Las rutas de la siguiente tabla parten de `app/views/`.

| Ubicación | Pantallas y componentes |
|---|---|
| `layouts/` | `header.php` y `footer.php` contienen la estructura compartida del formulario público. |
| `denuncias/` | `formulario.php` recoge la información, `revision.php` presenta el resumen y `confirmacion.php` muestra el código y los canales de contacto. |
| `denuncias/partials/` | `encabezado.php` presenta el encabezado del proceso y `panel-seguridad.php` muestra los avisos de seguridad. |
| `admin/layout/` | `header.php` y `footer.php` comparten la navegación y los recursos del panel. |
| `admin/` | `configurar.php` crea la primera cuenta, `login.php` permite ingresar y `contrasena.php` permite cambiar la clave. |
| `admin/` | `listado.php` muestra los filtros y resultados. `detalle.php` reúne datos del caso, evidencias, estado e historial. |
| `admin/` | `usuarios.php` lista cuentas, `usuario_nuevo.php` permite crearlas, `usuario.php` permite administrarlas y `usuario_acceso.php` presenta los datos de acceso temporal. |
| `error.php` y `admin/error.php` | Informan de errores en el formulario y el panel, respectivamente. |

En `public/assets/css/`, los estilos comunes están en `global.css`, los del formulario en `denuncias.css` y los del panel en `panel.css`. El logotipo se encuentra en `public/assets/img/logo-pbs.png`.

En `public/assets/js/`, `denuncias.js` actualiza los campos según la modalidad, llena los tipos de denuncia y controla el contador y la selección de archivos. El archivo `panel.js` gestiona interacciones del panel, entre ellas la validación del comentario al cambiar de estado.

### Base de datos y almacenamiento

| Tabla o vista | Qué contiene |
|---|---|
| `categorias` y `tipos_denuncia` | Opciones del formulario y relación entre cada tipo y su categoría. |
| `contador_codigos` | Consecutivo que permite numerar los casos de cada año. |
| `denuncias` | Código, modalidad, datos del incidente, estado y datos de contacto cuando corresponde. |
| `evidencias` | Referencias a los archivos vinculados con cada denuncia. |
| `administradores` | Cuentas del panel, roles, contraseñas protegidas y datos de acceso. |
| `historial_estados` | Cambios de estado de las denuncias, con responsable, fecha y comentario. |
| `historial_usuarios` | Registro de las acciones realizadas sobre las cuentas del panel. |
| `vista_denuncias` | Vista de consulta que reúne datos de los casos para facilitar su lectura en phpMyAdmin. |

Por ejemplo, los adjuntos de `DEN-2026-0001` se guardan en `storage/evidencias/2026/DEN-2026-0001/`. Para respaldar casos completos, conserva tanto la base como la carpeta de evidencias.

## Seguridad

- Los archivos `.htaccess` restringen el acceso a los directorios privados. Comprueba que Apache aplique esas reglas y que una solicitud directa a `/pbs-formularios/app/` sea rechazada.
- El servidor valida los datos, usa consultas preparadas con PDO y comprueba tokens CSRF en los formularios protegidos. Las vistas escapan el texto al mostrarlo como HTML.
- El controlador descarta los campos personales en la modalidad anónima. La base también restringe el registro de esos datos.
- Los adjuntos se revisan por tamaño, extensión y tipo MIME y se guardan con nombres aleatorios fuera de `public/`.
- El formulario utiliza la sesión `PBS_DENUNCIAS` y el panel utiliza `PBS_PANEL`. El panel cierra la sesión tras 15 minutos de inactividad y bloquea el acceso durante 15 minutos después de cinco intentos fallidos. Estos valores se ajustan en `config/app.php`, sección `panel`.

## Revisar denuncias

### 1. Configurar el primer acceso

Abre el [panel de administración](http://localhost:8080/pbs-formularios/public/admin.php) desde la computadora donde está instalado XAMPP. Si aún no hay cuentas, aparecerá la configuración inicial. Registra el nombre, el usuario y una contraseña de al menos 10 caracteres. Confírmala y guarda la cuenta.

El primer usuario tendrá el rol de superadministrador. En los siguientes accesos se mostrará la pantalla de inicio de sesión. Para cambiar tu contraseña, selecciona tu nombre en el menú del panel.

### 2. Localizar un caso

El listado muestra el total y los casos recibidos, en revisión y cerrados. Busca por código, persona denunciada o lugar. Puedes combinar la búsqueda con filtros de estado, modalidad de identificación y categoría. La configuración inicial muestra 20 denuncias por página.

Abre el detalle para consultar el relato, los datos de contacto disponibles y los adjuntos. Los PDF y las imágenes se pueden visualizar desde el panel. También puedes descargar las evidencias.

### 3. Registrar un cambio de estado

1. Abre la denuncia y revisa su estado actual y los cambios anteriores.
2. Selecciona el nuevo estado entre **Recibida**, **En revisión** y **Cerrada**.
3. Escribe un comentario de hasta 1,000 caracteres. Es obligatorio al cerrar el caso o al reabrir uno cerrado.
4. Confirma la operación y revisa el historial. Debe aparecer el cambio con la cuenta responsable, la fecha y el comentario registrado.

### 4. Administrar usuarios

| Permiso | Superadministrador | Administrador | Solo lectura |
|---|---|---|---|
| Consultar denuncias y descargar evidencias | Sí | Sí | Sí |
| Cambiar el estado de un caso | Sí | Sí | No |
| Crear y administrar otras cuentas | Sí | No | No |
| Cambiar la contraseña propia | Sí | Sí | Sí |

Desde **Usuarios**, el superadministrador puede crear una cuenta indicando nombre, usuario y rol. El usuario admite de 3 a 50 caracteres entre letras sin tilde, números, puntos, guiones y guiones bajos.

Entrega la contraseña temporal por un canal privado. La persona deberá cambiarla al ingresar. Desde el detalle de la cuenta se puede modificar el rol, desactivar o reactivar el acceso, generar otra contraseña temporal y consultar el historial.

### 5. Comprobar el recorrido completo

En una instalación de pruebas, presenta una denuncia anónima con datos ficticios y un PDF sin información sensible. Edita un campo antes de enviar y guarda el código obtenido. Búscalo en el panel y comprueba que se haya guardado la corrección, que los datos personales estén vacíos y que el PDF abra correctamente. Cambia el estado a **En revisión** y comprueba el historial.

## Antes de publicar

- [ ] Verificar con PBS el texto oficial de privacidad, las categorías, los contactos y los límites de adjuntos. El aviso de privacidad del formulario aún es provisional.
- [ ] Configurar una contraseña fuerte para la cuenta de base de datos y actualizar `config/database.php`. Evitar que las credenciales de producción queden en archivos SQL versionados.
- [ ] Establecer `'modo_desarrollo' => false` en `config/app.php` y retirar `public/prueba-conexion.php` del servidor.
- [ ] Comprobar las restricciones de acceso a carpetas privadas y probar los permisos de cada rol.
- [ ] Respaldar la base y las evidencias antes de retirar datos de prueba.

> **Advertencia sobre [database/limpiar_pruebas.sql](database/limpiar_pruebas.sql).** Este script elimina todas las denuncias, sus registros de evidencias y el historial de estados. También reinicia la numeración. Úsalo únicamente en una base que contenga exclusivamente pruebas. Conserva los catálogos y las cuentas del panel. Los archivos físicos permanecen en el disco. Si corresponde, retira por separado las carpetas de años que solo contengan pruebas y conserva `.gitkeep`.
