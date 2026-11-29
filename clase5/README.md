# Clase 5 — Formularios GET y POST con PHP

**Proyecto:** Deftones Fan Site

**Entrega:** procesamiento de formularios, validación en servidor y prevención de XSS.

## Qué incluye

- **GET — búsqueda de discografía:** consulta por nombre, año o descripción. La búsqueda queda en la URL y filtra un catálogo local.
- **POST — envío de opinión:** valida nombre, correo y opinión en PHP. Comprueba el formato del correo, los campos requeridos y los límites de longitud; guarda el nombre y el texto en un archivo JSON local. El correo se valida, pero no se almacena.
- Los errores se explican junto a los campos y el formulario conserva los valores ingresados.
- Después de un envío correcto, el servidor redirige y muestra una confirmación para evitar reenvíos accidentales al actualizar.
- El contenido dinámico se escapa con `htmlspecialchars()` al incorporarlo en HTML. La búsqueda también se recorta y se limita antes de procesarla; el correo se valida con `filter_var()`.
- La opinión se vuelve a escapar al mostrarla, incluso después de cargarla desde el almacenamiento. Esto reduce el riesgo de XSS reflejado y almacenado.
- El formulario POST incluye un token de sesión para validar el origen de la solicitud. La cookie usa `HttpOnly`, `SameSite=Lax` y `Secure` cuando la conexión usa HTTPS.
- El directorio `data/` se excluye de Git y Apache bloquea su acceso directo. Las opiniones se guardan localmente y no se envían a Vercel.

## Cómo probarlo con XAMPP o PHP local

Desde la carpeta raíz del repositorio, ejecutá:

```powershell
php -S 127.0.0.1:4173 -t . server.php
```

Abrí `http://127.0.0.1:4173/clase5/index.php`.

1. En GET, buscá `White Pony` o `2000`; revisá que la consulta aparezca en la URL.
2. En POST, enviá una opinión válida y comprobá el mensaje de éxito y la lista de opiniones.
3. Enviá campos vacíos o un correo inválido; comprobá los mensajes y que los demás valores sigan en el formulario.
4. Probá escribir etiquetas como `<script>alert(1)</script>` en la búsqueda o la opinión: deben mostrarse como texto y no ejecutarse.

## Capturas

- [Búsqueda GET y resultados](capturas/get-busqueda.png)
- [Validación POST y campos conservados](capturas/post-validacion.png)
- [Confirmación POST y opinión guardada](capturas/post-exito.png)

## Alcance

Esta práctica se ejecuta en el servidor PHP local. La rama estática de Vercel publica HTML y no procesa el POST ni guarda opiniones. El código de la entrega vive en `clase5/`; `server.php` solamente permite que el router local atienda `clase5/index.php`.
