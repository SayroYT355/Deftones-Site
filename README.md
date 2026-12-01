# Deftones — sitio web fan

## Informe académico de desarrollo web

**Autor:** Angel De Piero
**Curso:** 4°3ra CS TT Informática
**Proyecto:** sitio web temático de Deftones para la materia, dirigido al Prof. Artaza
**Fecha de esta edición del informe:** 13 de noviembre de 2026

---

## Resumen

Este proyecto presenta un sitio web multipágina dedicado a Deftones. Reúne información biográfica, discográfica y visual, contenidos educativos sobre el sonido de la banda, videoclips locales y espacios de participación. Se construyó con HTML, CSS y JavaScript, y se incorporó un servidor PHP conectado a MySQL/MariaDB para registrar cuentas y gestionar comentarios y publicaciones.

La versión documentada contiene **14 páginas**, una hoja de estilos común, recursos visuales y audiovisuales locales, navegación compartida y controles interactivos. El Blog utiliza la base configurada para el entorno local; el despliegue estático de Vercel aún no ejecuta el backend PHP.

## Objetivos

- Organizar el contenido del sitio en páginas conectadas mediante una navegación común.
- Presentar la información con una identidad visual coherente y referencias tipográficas y cromáticas asociadas a los álbumes.
- Incorporar controles útiles para la galería, los videoclips, el audio de fondo y la navegación.
- Explicar, mediante la Academia, cómo interactúan voz, guitarras, bajo, batería y capas electrónicas en el sonido de Deftones.
- Implementar una primera versión local de registro, inicio de sesión, comentarios y publicaciones comunitarias.
- Facilitar el inicio del sitio y la sincronización de cambios con scripts de Windows.

## Estructura del proyecto

| Ruta | Función |
|---|---|
| `index.php` | Acceso sencillo que redirige a la portada dentro de `html/`. |
| `html/` | Las 14 páginas del sitio y su navegación interna. |
| `includes/` | Plantillas PHP compartidas para el encabezado, el menú y el pie de página. |
| `includes/security.php` | Configura la sesión, el token CSRF y las cabeceras de seguridad. |
| `config/env.php` | Lee y valida la configuración local del archivo `.env`. |
| `config/database.php` | Abre la conexión MySQL/MariaDB con `mysqli` y `utf8mb4`. |
| `config/conexion.php` | Abre la conexión PDO al esquema normalizado del TP6. |
| `admin/` | CRUD local de publicaciones TP7, conectado a `deftones_blog_tp6`. |
| `auth/` | Registro, inicio/cierre de sesión, panel de usuario y guardián de roles TP8. |
| `.env.example` | Plantilla versionada para crear el archivo `.env` local. |
| `css/style.css` | Estilos compartidos, diseño adaptable, tipografías, animaciones y componentes. |
| `js/site.js` | Navegación y comportamientos comunes del sitio. |
| `js/blog.js` | Formularios de cuenta, comentarios y publicaciones comunitarias. |
| `server.php` | Router PHP, servidor local, sesiones y API del blog. |
| `Iniciar la página.bat` | Inicia el sitio usando PHP 8.1 o posterior de XAMPP con `mysqli` y `pdo_mysql`. |
| `tools/check-database.php` | Comprueba por CLI la conexión y las tablas requeridas. |
| `tools/import-json-to-mysql.php` | Importa una sola vez los usuarios, comentarios y publicaciones JSON a tablas vacías. |
| `.htaccess` / `data/.htaccess` | Añaden cabeceras defensivas en Apache y bloquean el acceso web a los datos JSON. |
| `images/` | Fotografías, portadas, iconos y fondo de Inicio. |
| `videos/` | Archivos MP4 usados por la sección Videoclips. |
| `audio/` | Archivo MP3 de Swerve City para el audio de fondo. |
| `data/comments.json` | Respaldo JSON anterior de comentarios para importar. |
| `data/posts.json` | Respaldo JSON anterior de publicaciones para importar. |
| `data/local-store.json` | Respaldo JSON anterior de cuentas; está excluido de Git. |
| `Github subir y bajar/` | Scripts para actualizar el proyecto y subir cambios. |
| `Iniciar la página.bat` | Inicia el servidor local de PHP y abre el sitio. |
| `docs/capturas/` | Capturas comparativas de las 14 páginas. |

### Modularización con PHP

Yo convertí las páginas de `html/` a PHP y separé las partes repetidas en `includes/header.php`, `includes/nav.php` e `includes/footer.php`. Cada página define su título, descripción y sección activa antes de incluir el encabezado; así el navegador recibe el título correcto y el menú resalta la página actual. El pie compartido carga `js/site.js` y permite incluir scripts adicionales, como `js/blog.js` en el Blog.

### Configuración del entorno local

El nombre del sitio, el correo, el entorno y las credenciales locales de MySQL se guardan en `.env`. El archivo está excluido de Git; para preparar otra copia, se duplica `.env.example` con el nombre `.env` y se completan los valores locales. `config/env.php` valida esas variables y la página de Contacto muestra el correo configurado. Las contraseñas de las cuentas del Blog nunca se guardan en texto plano: se almacenan como hashes.

## Historial de desarrollo

### Sitio multipágina y organización

Se organizaron las páginas dentro de `html/` y se ajustaron las rutas relativas a hojas de estilo, JavaScript, imágenes, audio y video. Se agregó un `index.php` en la carpeta principal para que el proyecto se pueda abrir sin buscar la portada dentro de `html/`.

### Diseño visual e interacción

Se consolidó una interfaz oscura con detalles celestes, bordes finos y tarjetas de contenido. La tipografía general y los colores elegidos para las portadas se conservaron como parte de la identidad del sitio; los tratamientos particulares de cada álbum se usan en Discografía, Academia y Videoclips.

Se añadieron o ajustaron navegación adaptable, indicador de sección activa, animaciones suaves al aparecer los bloques, realce de tarjetas, botón para volver arriba, estados de foco visibles y compatibilidad con la preferencia de movimiento reducido del sistema. Las animaciones de imágenes quedan contenidas dentro de sus tarjetas.

### Audio y video

Se incorporó Swerve City desde `audio/` como audio ambiental al 30 % del volumen, con un botón pequeño de reproducción/pausa. El estado y la posición se guardan en `sessionStorage` para conservar la reproducción al navegar por las páginas.

La sección Videoclips pasó a usar archivos MP4 locales. Cada tarjeta incluye un botón central de reproducción, controles personalizados durante la reproducción y el estilo visual del álbum asociado. La interacción central permite reproducir o pausar el video.

### Galería e integrantes

La Galería mantiene las fotografías en una columna vertical para respetar su proporción. Cada foto conserva un pie separado por un borde y crédito cuando está disponible. Al seleccionar una imagen, se abre una vista ampliada con navegación anterior/siguiente, cierre y contador; se puede recorrer con el teclado.

Integrantes presenta retratos y biografías ampliadas para Chino Moreno, Stephen Carpenter, Abe Cunningham, Frank Delgado, Chi Cheng, Sergio Vega y Fred Sablan. Se ajustó el encuadre de varios retratos para mantener los rostros dentro del cuadro.

### Discografía y Academia

Discografía presenta diez álbumes de estudio como tarjetas enlazadas a Spotify. La tipografía y el color de cada nombre acompañan la estética de su álbum, con tratamiento destacado para Diamond Eyes y otras portadas.

Academia desarrolla una guía para analizar el sonido de la banda. Incluye el diálogo entre las dos guitarras, el contraste vocal de Chino, el groove y el bajo de Abe y Chi, las capas de Frank Delgado y las distintas etapas de bajo. Las menciones a integrantes y discos tienen color y tipografía contextual; el texto usa voseo rioplatense.

### Blog y servidor local

El artículo sobre White Pony se amplió con secciones sobre producción, dinámica e influencia. Se reemplazó la lista fija de comentarios por formularios conectados a la API local.

El registro requiere nombre de usuario único y contraseña. MySQL aplica una restricción de unicidad al nombre; las contraseñas nuevas se guardan usando `password_hash()`, y las cuentas heredadas con scrypt se pueden verificar y migrar al iniciar sesión. La sesión se identifica con una cookie `HttpOnly` y `SameSite=Lax`.

Las personas pueden leer comentarios y publicaciones sin iniciar sesión. Para publicar un comentario o una entrada hace falta una cuenta activa. El autor se muestra como `@usuario` y cada publicación incluye fecha, título y texto. El contenido ingresado se presenta en el navegador como texto mediante `textContent`, no como HTML ejecutable.

Los archivos JSON existentes se conservan como origen de importación y copia de respaldo. La API del Blog usa MySQL/MariaDB para las cuentas, los comentarios y las publicaciones; las credenciales se leen del archivo local `.env`, que no se sube a Git.

### Acceso y sincronización

Se agregaron scripts `.bat` para descargar actualizaciones y subir cambios con un mensaje asociado al nombre de la comisión. También se creó **Iniciar la página.bat**. En la etapa actual inicia el servidor PHP y abre el sitio en el navegador.

### Hitos registrados en Git

El historial local registra la evolución del repositorio. El primer commit del repositorio contiene solo el README inicial; la primera versión completa del sitio es `d5ef1d4`. Luego se registraron la integración con GitHub, el mensaje de presentación y los scripts para actualizar el proyecto. El commit `7133c2b` incorpora el servidor local y el inicio de sesión. Las mejoras de comentarios, publicaciones comunitarias, sus archivos compartibles y este informe pertenecen a la edición actual de trabajo.

## Descripción de las páginas

| Página | Contenido y función principal |
|---|---|
| **Inicio** (`html/index.php`) | Portada con imagen de fondo, presentación de la banda y accesos a Historia y Discografía. Incluye el control discreto de audio ambiental. |
| **Biografía** (`html/biografia.php`) | Historia de la banda, formación, recorrido y material de referencia. |
| **Biografía** (`html/biografia.php`) | Recorrido biográfico por la trayectoria de Deftones y sus distintas etapas. |`n| **Discografía** (`html/discografia.php`) | Diez álbumes de estudio en tarjetas con portadas y enlaces externos de Spotify. |
| **Integrantes** (`html/integrantes.php`) | Retratos, roles musicales y biografías de siete integrantes y exintegrantes. |
| **Tours** (`html/tours.php`) | Calendario informativo y accesos a Galería y entradas. Las fechas presentadas son contenido estático del sitio. |
| **Galería** (`html/galeria.php`) | Veinte imágenes archivísticas en orden vertical, con pies, créditos y visor ampliado. |
| **Videoclips** (`html/videoclips.php`) | Cuatro videoclips servidos desde MP4 locales con reproductor personalizado. |
| **Tienda** (`html/tienda.php`) | Presentación de merchandising y botones de navegación; no procesa pagos. |
| **Noticias** (`html/noticias.php`) | Sección informativa con accesos al calendario y al Blog. |
| **Contacto** (`html/contacto.php`) | Interfaz de formulario de contacto. No está conectada a un servicio de envío. |
| **Academia** (`html/curso.php`) | Guía de escucha y composición sobre las capas rítmicas, vocales, instrumentales y ambientales. |
| **Blog** (`html/blog.php`) | Artículo editorial, comentarios y publicaciones propias de la comunidad. Leer es público; escribir requiere cuenta. |
| **Preguntas frecuentes** (`html/faq.php`) | Respuestas breves sobre el contenido y el propósito del sitio. |
| **Quiénes somos** (`html/nosotros.php`) | Presentación del autor y del propósito académico del proyecto. |

## Partes importantes del código

### HTML: estructura y contenido

Cada archivo de `html/` representa una página. La estructura usa `header`, `nav`, `main`, `article`, `section` y `footer` para separar navegación, contenido y pie. Los encabezados establecen jerarquías; las imágenes incluyen texto alternativo; los botones y campos de formulario tienen etiquetas y nombres accesibles.

El HTML deja el contenido visible y su significado. Por ejemplo, cada álbum es un enlace con nombre accesible, cada retrato usa `figure`/`figcaption`, y los reproductores incluyen `video` y su fuente MP4. La página Blog incluye formularios separados de registro, inicio de sesión, comentario y publicación.

### CSS: identidad y adaptación

`css/style.css` centraliza las variables de color, tipografías, espaciados, bordes, estados de foco y reglas de diseño. La hoja usa cuadrículas y flexbox para organizar tarjetas; las consultas de medios ajustan el menú, la discografía, los formularios y las galerías a pantallas angostas.

Las clases específicas (`.album-name.diamond`, `.video-card--around`, `.member-name.abe`, entre otras) permiten dar un estilo propio a un álbum o integrante sin alterar toda la página. Las transiciones se reducen cuando el dispositivo solicita `prefers-reduced-motion`.

### JavaScript del sitio

`js/site.js` conecta las interacciones compartidas: menú adaptable, animaciones de entrada, tarjetas interactivas, visor de Galería, controles del reproductor, indicador de progreso, botón para volver arriba y audio ambiental persistente entre páginas.

`js/blog.js` realiza solicitudes a la API del mismo origen. Actualiza los formularios según el estado de sesión, obtiene comentarios y publicaciones, y crea cada elemento con `textContent` para mostrar el texto como contenido y no interpretarlo como HTML.

### PHP: servidor y API local

`server.php` reúne el router del servidor local y la API JSON. Usa sesiones PHP, `password_hash`/`password_verify`, consultas `mysqli` preparadas y la base MySQL/MariaDB configurada en `.env`. Las rutas existentes se mantienen:

| Método | Ruta | Uso |
|---|---|---|
| `GET` | `/api/session` | Consulta la sesión actual. |
| `POST` | `/api/register` | Crea una cuenta con nombre único y contraseña protegida con hash. |
| `POST` | `/api/login` | Valida usuario y contraseña e inicia sesión. |
| `POST` | `/api/logout` | Cierra la sesión local. |
| `GET` / `POST` | `/api/comments` | Lee comentarios públicamente o publica uno con sesión iniciada. |
| `GET` / `POST` | `/api/posts` | Lee publicaciones públicamente o crea una entrada con sesión iniciada. |

Las entradas de texto se validan por longitud. La interfaz inserta autores y contenidos mediante nodos de texto. Los archivos JSON anteriores permanecen en `data/` como respaldo; el importador los copia a MySQL sin eliminarlos. Los archivos de `data/` no se entregan como contenido estático: el Blog consulta la base mediante la API, y las solicitudes con rango de bytes permiten adelantar los MP4.

### Seguridad aplicada

- Los endpoints que modifican datos requieren un token CSRF validado en el servidor; se entrega con la página del Blog y se envía en cada solicitud POST.
- El servidor limita el tamaño de las solicitudes, acepta únicamente JSON, formularios URL-encoded o multipart y rechaza campos que no sean texto. También valida UTF-8, campos requeridos, longitudes y el formato permitido del nombre de usuario.
- Las operaciones SQL usan consultas preparadas; los valores enviados por las personas no se concatenan en las sentencias.
- Las sesiones usan modo estricto, regeneran su identificador al autenticar y configuran cookies `HttpOnly` y `SameSite=Lax`; el atributo `Secure` se activa cuando la conexión usa HTTPS.
- Los datos nuevos del Blog se guardan en MySQL. Los JSON locales se usan únicamente para importar el contenido previo y conservar una copia; no son el almacenamiento de la API.
- El sitio configura una política CSP y cabeceras contra MIME sniffing, framing no autorizado y filtración innecesaria del referer. Apache también bloquea el acceso directo a `.env` y a los archivos de `data/`.
- La API usa MySQL con consultas preparadas para reducir el riesgo de inyección SQL. La validación de entradas y la protección de salida contra XSS siguen siendo necesarias.
- Vercel publica una versión estática: sus cabeceras defensivas protegen los archivos servidos, pero no ejecuta el API PHP ni habilita registro, comentarios o publicaciones dinámicas. Esas funciones requieren un servidor PHP y almacenamiento configurado.

## Ejecución

1. Instalá XAMPP con PHP 8.1 o posterior y las extensiones `mysqli` y `pdo_mysql` habilitadas. Sodium solo hace falta para verificar cuentas heredadas que todavía tengan hashes scrypt de la versión Node anterior.
2. Abrí **Iniciar la página.bat** desde la carpeta principal del proyecto. También podés iniciar el servidor desde una terminal con:

   ```powershell
   & 'C:\xampp\php\php.exe' -S 127.0.0.1:4173 -t . server.php
   ```

3. Visitá `http://localhost:4173/`.
4. Dejá abierta la ventana del servidor mientras uses el sitio.

El Blog ya no sincroniza contenido mediante Git. Cada copia local consulta la base de datos configurada en su `.env`; para compartir datos entre equipos se necesita que esas instalaciones apunten a una base común y accesible.

### Preparar MySQL para el Blog

La base local `deftones_blog` usa las tablas `users`, `posts` y `comments`. Para probar la conexión desde PHP, agregá estas variables al `.env` local, conservando las variables `APP_*` que ya existen:

```dotenv
DB_HOST=localhost
DB_NAME=deftones_blog
DB_USER=deftones_app
DB_PASSWORD=la contraseña que configuraste en phpMyAdmin
```

`.env` está excluido de Git; no publiques la contraseña ni la copies a `.env.example`. Con Apache y MySQL iniciados en XAMPP, ejecutá desde la carpeta del proyecto:

```powershell
& 'C:\xampp\php\php.exe' 'tools\check-database.php'
```

Para copiar los datos JSON existentes, primero hacé una exportación de la base `deftones_blog` desde phpMyAdmin como respaldo. Después ejecutá una sola vez:

```powershell
& 'C:\xampp\php\php.exe' 'tools\import-json-to-mysql.php'
```

El importador solo acepta tablas destino vacías y usa una transacción; si algo falla, revierte la operación. Asigna nuevos identificadores compatibles con MySQL, conserva las relaciones usuario-publicación-comentario y no borra los JSON. Tras importar, iniciá sesión nuevamente para que PHP vincule la sesión al identificador nuevo. No vuelvas a ejecutar el importador después de que el Blog empiece a guardar datos en MySQL.

## Alcance y limitaciones

Esta entrega es un prototipo local de una página fan. No incluye servicio de correo, moderación de contenido, recuperación de contraseñas, comercio electrónico real ni publicación del backend PHP en un servicio público. El contacto y el calendario son secciones informativas estáticas. Para habilitar el Blog en Internet hace falta alojar el backend PHP, configurar una base de datos central y conectar el frontend de Vercel.

## Correcciones de acceso y blog personal

En esta edición se reforzó el inicio de sesión y se hizo más visible el espacio para publicar entradas propias:

- Los formularios de registro y acceso declaran `method`, `action`, `autocomplete` y nombres de campo estándar (`username`, `new-password` y `current-password`). Esto ayuda al navegador a ofrecer el guardado y autocompletado de credenciales.
- La página no lee contraseñas guardadas ni cookies desde JavaScript. El administrador de contraseñas del navegador completa los campos; el navegador adjunta automáticamente la cookie de sesión en solicitudes del mismo origen y PHP la valida en el servidor.
- La navegación interna vuelve a cargar los scripts específicos de cada página; así `blog.js` registra los formularios incluso cuando se entra al Blog sin recargar el documento. PHP también acepta el envío HTML estándar como respaldo.
- La comprobación de sesión se ejecuta separada de la carga de comentarios y publicaciones. Si falla la carga de contenido, el estado de acceso no queda trabado como si la persona hubiera cerrado sesión.
- `Tu blog personal` queda visible al comienzo de la página. Después de iniciar sesión, aparece el formulario para publicar y la lista `Mis entradas`; las publicaciones también se muestran en `Blogs de la comunidad`.
- Se corrigió la ruta de Swerve City: las páginas se sirven desde `html/`, mientras el MP3 está en la carpeta raíz `audio/`; el reproductor ahora resuelve la ruta relativa correctamente y mantiene el volumen al 30 %.
- Se migró el backend de Node.js a PHP. Los datos JSON previos se conservan como archivos de respaldo y el importador los lleva a MySQL; los hashes scrypt heredados se verifican con Sodium y se actualizan a `password_hash` al iniciar sesión.
- El iniciador usa el PHP de XAMPP, comprueba la versión y `mysqli`, y avisa si el puerto `4173` ya está ocupado antes de abrir el sitio.

Este apartado registra las correcciones funcionales de la edición actual y no requiere capturas adicionales.

## Clase 5 — Formularios GET y POST, validación y XSS

En [`clase5/`](clase5/) agregué una demostración dinámica con PHP para procesar dos tipos de formulario:

- **GET:** búsqueda de álbumes por nombre, año o descripción; la consulta queda en la URL.
- **POST:** envío de opiniones con validación en el servidor para nombre, correo y texto. El correo se valida, pero no se guarda. Las opiniones se conservan localmente en JSON.

Se muestran errores claros y, si hay una validación fallida, los valores ingresados permanecen en el formulario. La salida dinámica se codifica con `htmlspecialchars()` antes de insertarse en HTML; el correo se valida con `filter_var()`. El formulario POST usa token de sesión, y los datos de opiniones no se suben a Git.

Para probar la entrega, iniciá el servidor desde la raíz con `php -S 127.0.0.1:4173 -t . server.php` y abrí `http://127.0.0.1:4173/clase5/index.php`. La versión dinámica requiere un servidor PHP; Vercel publica la versión HTML estática y no procesa estos formularios.

La descripción, pasos de prueba y capturas están en [`clase5/README.md`](clase5/README.md). Evidencias:

- [Búsqueda GET y resultados](clase5/capturas/get-busqueda.png)
- [Validación POST y campos conservados](clase5/capturas/post-validacion.png)
- [Confirmación POST y opinión guardada](clase5/capturas/post-exito.png)

## TP 6 — Normalización y esquema MySQL

La carpeta [`tp6/`](tp6/) contiene la explicación de normalización del Blog, el esquema DDL y consultas CRUD de demostración. El esquema crea una base separada llamada `deftones_blog_tp6` para no alterar la base local `deftones_blog` usada por la aplicación.

## TP7 — CRUD con PDO

El panel [`admin/`](admin/) integra las operaciones de lectura, alta, edición y baja de publicaciones con el diseño compartido del sitio. Trabaja sobre la tabla `posts` y sus relaciones de `deftones_blog_tp6`; el Blog existente y su base `deftones_blog` no se modifican. Las consultas usan PDO con sentencias preparadas, los formularios validan CSRF y los valores dinámicos se escapan con `htmlspecialchars()`. El panel solo acepta conexiones locales y es para la demostración académica; no lo publiques como panel administrativo de producción.

Para habilitarlo:

1. Importá primero `tp6/schema.sql` y después `tp6/consultas.sql` en phpMyAdmin, si todavía no lo hiciste.
2. En el `.env` local, conservá las variables `DB_*` que ya usa el Blog y agregá `TP6_DB_NAME=deftones_blog_tp6`.
3. El usuario MySQL de `.env` necesita permisos `SELECT`, `INSERT`, `UPDATE` y `DELETE` sobre `deftones_blog_tp6`. Si usás el usuario `deftones_app` y solo tiene acceso a `deftones_blog`, ejecutá en phpMyAdmin como administrador:

   ```sql
   GRANT SELECT, INSERT, UPDATE, DELETE ON deftones_blog_tp6.* TO 'deftones_app'@'localhost';
   ```

   Si ese usuario está definido con otro host o nombre, adaptá el destinatario del `GRANT`.

4. Verificá que XAMPP tenga habilitadas las extensiones `mysqli` y `pdo_mysql`; después iniciá el proyecto con `Iniciar la página.bat`.
5. Abrí `http://127.0.0.1:4173/admin/index.php`. Desde ahí podés crear, editar y eliminar publicaciones; el listado refleja los cambios guardados en MySQL.

## TP8 — Registro, sesión y roles

El módulo [`auth/`](auth/) usa `users`, `roles` y `user_roles` del esquema normalizado `deftones_blog_tp6`. Permite registrarse con nombre, usuario, correo y contraseña; el correo y el nombre de usuario se validan y las contraseñas se guardan con `password_hash(..., PASSWORD_BCRYPT)` y se verifican con `password_verify()`. El rol nunca se recibe desde el formulario: las cuentas nuevas se asignan al rol normal (`usuario`, o `miembro` en la base TP6 existente). El inicio guarda `usuario_id`, `usuario_nombre` y `rol` en la sesión.

Las cookies de sesión usan modo estricto, `HttpOnly`, `SameSite=Lax` y el atributo `Secure` cuando la aplicación se sirve por HTTPS. El acceso a `auth/dashboard.php` requiere una sesión válida; `auth/admin_panel.php` y el CRUD de `admin/` exigen rol administrador. El cierre de sesión se procesa mediante POST con CSRF, elimina la cookie y destruye la sesión. Las cuentas antiguas del Blog y sus formularios comunitarios siguen usando su API anterior; este módulo TP8 se integra como acceso separado desde el Blog.

Para probarlo:

1. Abrí `http://127.0.0.1:4173/html/blog.php` y usá los enlaces **Crear cuenta TP8** e **Iniciar sesión TP8**, o entrá directamente a `auth/registro.php`.
2. Registrá una cuenta. Por defecto obtiene acceso de usuario y puede entrar a `auth/dashboard.php`.
3. Para probar el rol administrador, primero registrá tu cuenta y luego ejecutá en phpMyAdmin como administrador, reemplazando el correo por el tuyo:

   ```sql
   INSERT INTO user_roles (user_id, role_id)
   SELECT u.id, r.id
   FROM users AS u
   INNER JOIN roles AS r ON r.name = 'admin'
   WHERE u.email = 'tu-correo@example.com'
     AND NOT EXISTS (
         SELECT 1
         FROM user_roles AS ur
         WHERE ur.user_id = u.id AND ur.role_id = r.id
     );
   ```

4. Cerrá sesión e iniciá de nuevo para comprobar `auth/admin_panel.php` y el CRUD protegido. El registro público nunca permite asignarse el rol admin.

## Comparativas visuales

Las capturas están hechas en el mismo navegador y tamaño de ventana, y se recortaron para mostrar solo el área del sitio. La referencia **Antes** es la primera versión completa registrada en Git (`d5ef1d4`, 13 de noviembre de 2026); **Después** es la edición actual documentada. El historial no conserva capturas anteriores a ese commit: gran parte del diseño visual ya estaba incorporada en la primera versión registrada, por eso varias comparaciones se ven parecidas. No se presentan imágenes inventadas de una versión antigua.

Abrí cada fila para ver las capturas emparejadas. Los archivos están en `docs/capturas/`.
<details>
<summary>01 · Inicio — Portada, fondo y audio ambiental.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/01-inicio-antes.jpg" alt="Inicio, primera versión registrada" width="100%"></td><td><img src="docs/capturas/01-inicio-despues.jpg" alt="Inicio, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>02 · Biografía — Historia y material de referencia.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/02-biografia-antes.jpg" alt="Biografía, primera versión registrada" width="100%"></td><td><img src="docs/capturas/02-biografia-despues.jpg" alt="Biografía, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>03 · Discografía — Diez álbumes con portadas y enlaces Spotify.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/03-discografia-antes.jpg" alt="Discografía, primera versión registrada" width="100%"></td><td><img src="docs/capturas/03-discografia-despues.jpg" alt="Discografía, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>04 · Integrantes — Retratos, roles y biografías.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/04-integrantes-antes.jpg" alt="Integrantes, primera versión registrada" width="100%"></td><td><img src="docs/capturas/04-integrantes-despues.jpg" alt="Integrantes, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>05 · Tours — Calendario y accesos de gira.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/05-tours-antes.jpg" alt="Tours, primera versión registrada" width="100%"></td><td><img src="docs/capturas/05-tours-despues.jpg" alt="Tours, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>06 · Galería — Fotos verticales, pies y visor ampliado.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/06-galeria-antes.jpg" alt="Galería, primera versión registrada" width="100%"></td><td><img src="docs/capturas/06-galeria-despues.jpg" alt="Galería, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>07 · Videoclips — Reproductores locales con estilo por álbum.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/07-videoclips-antes.jpg" alt="Videoclips, primera versión registrada" width="100%"></td><td><img src="docs/capturas/07-videoclips-despues.jpg" alt="Videoclips, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>08 · Tienda — Presentación de merchandising.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/08-tienda-antes.jpg" alt="Tienda, primera versión registrada" width="100%"></td><td><img src="docs/capturas/08-tienda-despues.jpg" alt="Tienda, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>09 · Noticias — Novedades y enlaces internos.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/09-noticias-antes.jpg" alt="Noticias, primera versión registrada" width="100%"></td><td><img src="docs/capturas/09-noticias-despues.jpg" alt="Noticias, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>10 · Contacto — Formulario visual de contacto.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/10-contacto-antes.jpg" alt="Contacto, primera versión registrada" width="100%"></td><td><img src="docs/capturas/10-contacto-despues.jpg" alt="Contacto, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>11 · Academia — Guía de escucha y composición.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/11-academia-antes.jpg" alt="Academia, primera versión registrada" width="100%"></td><td><img src="docs/capturas/11-academia-despues.jpg" alt="Academia, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>12 · Blog — Artículo, comentarios y publicaciones comunitarias.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/12-blog-antes.jpg" alt="Blog, primera versión registrada" width="100%"></td><td><img src="docs/capturas/12-blog-despues.jpg" alt="Blog, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>13 · Preguntas frecuentes — Preguntas y respuestas del sitio.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/13-preguntas-frecuentes-antes.jpg" alt="Preguntas frecuentes, primera versión registrada" width="100%"></td><td><img src="docs/capturas/13-preguntas-frecuentes-despues.jpg" alt="Preguntas frecuentes, edición actual" width="100%"></td></tr></tbody></table>

</details>

<details>
<summary>14 · Quiénes somos — Presentación académica del autor.</summary>

<table><thead><tr><th>Primera versión registrada</th><th>Edición actual</th></tr></thead><tbody><tr><td><img src="docs/capturas/14-quienes-somos-antes.jpg" alt="Quiénes somos, primera versión registrada" width="100%"></td><td><img src="docs/capturas/14-quienes-somos-despues.jpg" alt="Quiénes somos, edición actual" width="100%"></td></tr></tbody></table>

</details>

## Referencias de implementación

- Páginas y contenido: [`html/`](html/)
- Diseño compartido: [`css/style.css`](css/style.css)
- Interacciones generales: [`js/site.js`](js/site.js)
- Cuenta, comentarios y publicaciones: [`js/blog.js`](js/blog.js), [`server.php`](server.php)
- Respaldos JSON previos del Blog: [`data/comments.json`](data/comments.json), [`data/posts.json`](data/posts.json), [`data/local-store.json`](data/local-store.json)
- Capturas comparativas: [`docs/capturas/`](docs/capturas/)

---

**Desarrollado por Angel De Piero — 4°3ra CS TT Informática.**
